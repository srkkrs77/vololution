<?php
/**
 * VoloLution Store — установщик пакета / Package installer.
 *
 * Оркестратор установки: скачивание или приём ZIP, проверка архива, копирование
 * файлов в корень сайта, выполнение SQL пакета с обязательным сбросом
 * sql_mode, установка элементов из дескрипторов .tpl, привязка событий
 * плагинов и очистка кэша CMS.
 * Installation orchestrator: download or accept a ZIP, validate the archive,
 * copy files into the site root, run the package SQL with a mandatory sql_mode
 * reset, install elements from the .tpl descriptors, bind plugin events and
 * purge the CMS cache.
 *
 * Принципы / Principles:
 *  - никаких mysql_* — только штатный $modx->db (PHP 8.5 совместим);
 *    no mysql_* calls — the native $modx->db only (PHP 8.5 compatible);
 *  - SET SESSION sql_mode='' выполняется на том же соединении до первого SQL
 *    пакета, прежний режим восстанавливается в finally;
 *    SET SESSION sql_mode='' runs on the same connection before the first
 *    package SQL statement and the previous mode is restored in finally;
 *  - элементы пишутся в site_snippets, site_plugins, site_modules,
 *    site_htmlsnippets с созданием или обновлением по имени;
 *    elements are written into site_snippets, site_plugins, site_modules and
 *    site_htmlsnippets, created or updated by name;
 *  - код элемента извлекается из дескриптора с устойчивостью к BOM, пустым
 *    строкам, маркеру без «//» и отсутствию блока PHPDoc;
 *    the element code is extracted from a descriptor tolerating a BOM, blank
 *    lines, a marker without "//" and a missing PHPDoc block;
 *  - после успешной установки вызывается $modx->clearCache('full').
 *    $modx->clearCache('full') is called after a successful installation.
 *
 * @package  Vololution\Store
 * @version  2.0.1
 */

declare(strict_types=1);

namespace Vololution\Store;

// Стандартные классы PHP / Standard PHP classes
use Throwable;

/**
 * Установщик пакетов VoloLution Store / The VoloLution Store package installer.
 *
 * Контракт с точкой входа store.php:
 * The contract with the store.php entry point:
 *  - installFromCatalog(array $entry, array $options): array
 *  - installFromUpload(array $file, array $options): array
 *
 * Результат установки / The installation result:
 *  id, version, source, title, action, installed_at, warnings,
 *  files, bytes, elements, sql
 */
class PackageInstaller
{
    // -----------------------------------------------------------------------
    // Константы / Constants
    // -----------------------------------------------------------------------

    /** Карта типов элементов на таблицы БД / Element type to DB table map */
    private const ELEMENT_TABLES = [
        'snippet' => 'site_snippets',
        'plugin'  => 'site_plugins',
        'module'  => 'site_modules',
        'chunk'   => 'site_htmlsnippets',
    ];

    /** Колонка с кодом элемента по типу / The code column per element type */
    private const ELEMENT_CODE_COLUMN = [
        'snippet' => 'snippet',
        'plugin'  => 'plugincode',
        'module'  => 'modulecode',
        'chunk'   => 'snippet',
    ];

    /** Максимальное число выполняемых SQL-инструкций на файл / Maximum SQL statements per file */
    private const MAX_SQL_STATEMENTS = 5000;

    /** BOM UTF-8 / The UTF-8 BOM */
    private const BOM_UTF8 = "\xEF\xBB\xBF";

    // -----------------------------------------------------------------------
    // Состояние / State
    // -----------------------------------------------------------------------

    /** Контекст MODX / The MODX context */
    private object $modx;

    /** Полная конфигурация модуля / The full module configuration */
    private array $config = [];

    /** Секция package конфигурации / The package config section */
    private array $packageConfig = [];

    /** Секция install конфигурации / The install config section */
    private array $installConfig = [];

    /**
     * Предупреждения установки / Installation warnings.
     *
     * @var array<int, string>
     */
    private array $warnings = [];

    /**
     * Кэш колонок таблиц / Table columns cache.
     *
     * @var array<string, array<int, string>>
     */
    private array $columnsCache = [];

    // -----------------------------------------------------------------------
    // Конструктор / Constructor
    // -----------------------------------------------------------------------

    /**
     * @param object               $modx   Контекст MODX / The MODX context
     * @param array<string, mixed> $config Полная конфигурация модуля / The full module configuration
     */
    public function __construct(object $modx, array $config)
    {
        $this->modx          = $modx;
        $this->config        = $config;
        $this->packageConfig = (array) ($config['package'] ?? []);
        $this->installConfig = (array) ($config['install'] ?? []);
    }

    // -----------------------------------------------------------------------
    // Публичные точки входа / Public entry points
    // -----------------------------------------------------------------------

    /**
     * Установить пакет из каталога / Install a package from the catalog.
     *
     * Адрес архива берётся из catalog_url() либо собирается из поля file
     * через base_url. Версия и контрольная сумма берутся только из записи
     * каталога — данные формы игнорируются.
     * The archive address comes from catalog_url() or is built from the file
     * field via base_url. The version and checksum come from the catalog entry
     * only — form data is ignored.
     *
     * @param  array<string, mixed> $entry   Запись каталога / The catalog entry
     * @param  array<string, mixed> $options Опции: overwrite, reinstall / Options: overwrite, reinstall
     * @return array<string, mixed>
     */
    public function installFromCatalog(array $entry, array $options = []): array
    {
        $packageId = (string) ($entry['id'] ?? ($entry['alias'] ?? ''));

        // Адрес архива / The archive URL
        $url = $this->catalogUrl($entry);
        if ($url === '') {
            throw StoreException::install(
                'В каталоге не указан адрес архива пакета (поле file). / '
                . 'The catalog entry has no archive URL (the file field).',
                ['package' => $packageId, 'stage' => 'catalog']
            );
        }

        // Ожидаемая контрольная сумма / The expected checksum
        $checksum = strtolower(trim((string) ($entry['sha256'] ?? '')));

        // Временный файл архива / The temporary archive file
        $tmpDir  = $this->ensureDir($this->tempDir());
        $zipPath = $tmpDir . '/' . $this->safeFileName($packageId !== '' ? $packageId : 'package') . '.zip';

        try {
            // Скачивание с проверкой размера / Download with a size check
            $this->download($url, $zipPath);

            // Проверка контрольной суммы, если она задана / Checksum verification when provided
            if (preg_match('/^[a-f0-9]{64}$/', $checksum) === 1) {
                $actual = hash_file('sha256', $zipPath);
                if (!is_string($actual) || !hash_equals($checksum, strtolower($actual))) {
                    throw StoreException::install(
                        'Контрольная сумма архива не совпадает. / The archive checksum does not match.',
                        ['package' => $packageId, 'stage' => 'download']
                    );
                }
            }

            $identity = [
                'id'      => $packageId,
                'version' => (string) ($entry['version'] ?? ''),
                'name'    => (string) ($entry['name'] ?? ($entry['title'] ?? $packageId)),
                'type'    => (string) ($entry['type'] ?? ''),
                'source'  => 'catalog',
            ];

            return $this->installFromZip($zipPath, $identity, $options);
        } finally {
            // Временный архив удаляем всегда / The temporary archive is always removed
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    /**
     * Установить пакет из локального ZIP / Install a package from a local ZIP.
     *
     * @param  array<string, mixed> $file    Элемент $_FILES / The $_FILES entry
     * @param  array<string, mixed> $options Опции установки / Installation options
     * @return array<string, mixed>
     */
    public function installFromUpload(array $file, array $options = []): array
    {
        // Ошибка загрузки / An upload error
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            throw StoreException::install(
                'Файл не загружен, код ошибки: ' . $uploadError . '. / The file was not uploaded, error code: ' . $uploadError . '.',
                ['stage' => 'upload']
            );
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');

        // Файл обязан быть результатом загрузки / The file must be an upload result
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw StoreException::install(
                'Некорректная загрузка файла. / The file upload is invalid.',
                ['stage' => 'upload']
            );
        }

        // Ограничение размера / The size limit
        $maxBytes = max(1024, (int) ($this->packageConfig['max_zip_bytes'] ?? 67108864));
        $size     = (int) ($file['size'] ?? @filesize($tmpName));
        if ($size > $maxBytes) {
            throw StoreException::install(
                'Архив превышает допустимый размер. / The archive exceeds the allowed size.',
                ['stage' => 'upload', 'size' => $size, 'limit' => $maxBytes]
            );
        }

        // Переносим в рабочую папку модуля / Move it into the module working directory
        $tmpDir  = $this->ensureDir($this->tempDir());
        $zipPath = $tmpDir . '/upload-' . bin2hex(random_bytes(8)) . '.zip';

        if (!@move_uploaded_file($tmpName, $zipPath)) {
            throw StoreException::install(
                'Не удалось сохранить загруженный файл. / Cannot store the uploaded file.',
                ['stage' => 'upload']
            );
        }

        try {
            // Для локального ZIP идентичность определяет сам архив
            // For a local ZIP the archive itself defines the identity
            return $this->installFromZip($zipPath, [], array_merge($options, ['source' => 'local']));
        } finally {
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    /**
     * Адрес архива из записи каталога / The archive URL from a catalog entry.
     *
     * Поддерживаются оба имени поля: file (каталог) и archive_url (совместимость).
     * Both field names are supported: file (the catalog) and archive_url (compat).
     *
     * @param  array<string, mixed> $entry Запись каталога / The catalog entry
     * @return string Пустая строка, если адрес не задан / An empty string when no address is set
     */
    private function catalogUrl(array $entry): string
    {
        // Прямые поля с готовым адресом / Direct fields holding a ready URL
        foreach (['archive_url', 'url', 'download'] as $field) {
            $value = trim((string) ($entry[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        // Поле file: абсолютный адрес или имя архива / The file field: an absolute URL or a name
        $file = trim((string) ($entry['file'] ?? ''));
        if ($file === '') {
            return '';
        }

        // Абсолютный адрес используем как есть / An absolute URL is used as is
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $file) === 1) {
            return $file;
        }

        // Собираем адрес из base_url каталога / Build the address from the catalog base_url
        $baseUrl = trim((string) ($this->config['catalog']['archive_base_url'] ?? ''));
        if ($baseUrl === '') {
            return '';
        }

        // Кодируем сегменты пути, не трогая слеши / Encode the path segments while keeping the slashes
        $segments = array_map(
            static fn(string $segment): string => rawurlencode($segment),
            explode('/', ltrim($file, '/'))
        );

        return rtrim($baseUrl, '/') . '/' . implode('/', $segments);
    }

    // -----------------------------------------------------------------------
    // Основной сценарий установки / The main installation flow
    // -----------------------------------------------------------------------

    /**
     * Установить пакет из ZIP-файла / Install a package from a ZIP file.
     *
     * Порядок шагов / The step order:
     *  1. проверка архива и структуры;
     *     archive and layout validation;
     *  2. распаковка во временный каталог;
     *     extraction into a temporary directory;
     *  3. копирование assets/ в корень сайта (с резервом перезаписанного);
     *     copying assets/ into the site root (with a backup of overwritten files);
     *  4. выполнение SQL пакета после SET SESSION sql_mode='';
     *     running the package SQL after SET SESSION sql_mode='';
     *  5. установка элементов из дескрипторов и привязка событий;
     *     installing the descriptor elements and binding events;
     *  6. очистка кэша CMS;
     *     purging the CMS cache.
     *
     * @param  string               $zipPath  Путь к ZIP / Path to the ZIP
     * @param  array<string, mixed> $identity Заранее известная идентичность / A pre-known identity
     * @param  array<string, mixed> $options  Опции установки / Installation options
     * @return array<string, mixed>
     */
    private function installFromZip(string $zipPath, array $identity, array $options): array
    {
        $source    = (string) ($options['source'] ?? ($identity['source'] ?? 'catalog'));
        $overwrite = array_key_exists('overwrite', $options) ? (bool) $options['overwrite'] : $this->canOverwrite();
        $reinstall = (bool) ($options['reinstall'] ?? false);

        // 1. Проверка архива / 1. Archive validation
        $archive = new PackageArchive($this->config);
        $archive->open($zipPath);

        try {
            // Идентичность из архива дополняет данные каталога
            // The identity from the archive complements the catalog data
            $archiveIdentity = $archive->identity();

            foreach ((array) ($archiveIdentity['warnings'] ?? []) as $identityWarning) {
                $this->warn((string) $identityWarning);
            }

            $packageId = (string) ($identity['id'] ?? '');
            if ($packageId === '') {
                $packageId = (string) ($archiveIdentity['id'] ?? '');
            }

            // Версия: каталог важнее архива, но пустое значение недопустимо
            // The version: the catalog wins over the archive, but an empty value is not allowed
            $packageVersion = (string) ($identity['version'] ?? '');
            if ($packageVersion === '') {
                $packageVersion = (string) ($archiveIdentity['version'] ?? '');
            }

            $packageTitle = (string) ($identity['name'] ?? '');
            if ($packageTitle === '') {
                $packageTitle = (string) ($archiveIdentity['name'] ?? $packageId);
            }

            foreach ($archive->issues() as $archiveIssue) {
                $this->warn((string) $archiveIssue);
            }

            if ($packageId === '') {
                throw StoreException::install(
                    'Не удалось определить идентификатор пакета. / Cannot determine the package identifier.',
                    ['stage' => 'identity']
                );
            }

            if ($packageVersion === '') {
                $this->warn('Версия пакета не определена, реестр обновится значением "unknown". / '
                    . 'The package version is unknown, the registry entry will be "unknown".');
                $packageVersion = 'unknown';
            }

            // Структура должна содержать assets/ или install/ / The layout must contain assets/ or install/
            $structure = $archive->structure();
            if (empty($structure['has_assets']) && empty($structure['has_install'])) {
                throw StoreException::install(
                    'В архиве нет каталогов assets/ или install/. / The archive has neither assets/ nor install/.',
                    ['package' => $packageId, 'stage' => 'structure']
                );
            }

            // 2. Распаковка / 2. Extraction
            $workDir = rtrim($this->ensureDir($this->tempDir()), '/') . '/unpack-' . bin2hex(random_bytes(6));
            $this->ensureDir($workDir);
            $archive->extractTo($workDir, ['overwrite' => true, 'clean' => false]);

            try {
                // 3. Копирование файлов пакета в корень сайта / 3. Copying the package files into the site root
                $assetsDir = rtrim($workDir, '/') . '/' . trim((string) ($this->packageConfig['assets_dir'] ?? 'assets'), '/');
                $fileStats = ['written' => 0, 'skipped' => 0, 'backed_up' => 0, 'bytes' => 0];

                if (is_dir($assetsDir)) {
                    $fileStats = $this->copyTree($assetsDir, rtrim(MODX_BASE_PATH, '/'));
                } else {
                    $this->warn('В пакете нет каталога assets/, файлы не скопированы. / '
                        . 'The package has no assets/ directory, no files were copied.');
                }

                // 4. SQL пакета / 4. The package SQL
                $sqlStats = $this->runSqlFiles($archive, $packageId);

                // 5. Элементы из дескрипторов / 5. Descriptor elements
                $elementStats = $this->installElements($archive, $packageId, $overwrite);

                // 6. Очистка кэша CMS / 6. CMS cache purge
                $this->clearCmsCache();
            } finally {
                // Временный каталог распаковки удаляем всегда / The unpack directory is always removed
                $this->removeDir($workDir);
            }

            $action = $reinstall ? 'reinstall' : 'install';

            return [
                'id'           => $packageId,
                'version'      => $packageVersion,
                'title'        => $packageTitle,
                'type'         => (string) ($identity['type'] ?? ($archiveIdentity['type'] ?? '')),
                'source'       => $source,
                'action'       => $action,
                'installed_at' => gmdate('c'),
                'files'        => (int) ($fileStats['written'] ?? 0),
                'bytes'        => (int) ($fileStats['bytes'] ?? 0),
                'elements'     => $elementStats,
                'sql'          => $sqlStats,
                'warnings'     => $this->warnings,
            ];
        } finally {
            $archive->close();
        }
    }

    // -----------------------------------------------------------------------
    // Скачивание архива / Archive download
    // -----------------------------------------------------------------------

    /**
     * Скачать архив пакета / Download the package archive.
     *
     * @param  string $url    Адрес архива / The archive URL
     * @param  string $target Путь сохранения / The destination path
     * @return void
     */
    private function download(string $url, string $target): void
    {
        // Разрешены только настроенные схемы, по умолчанию https
        // Only the configured schemes are allowed, https by default
        $parts   = @parse_url($url);
        $allowed = array_map(
            'strtolower',
            (array) ($this->config['catalog']['allowed_schemes'] ?? ['https'])
        );

        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
            || !in_array(strtolower((string) $parts['scheme']), $allowed, true)) {
            throw StoreException::install(
                'Недопустимый адрес архива пакета. / The package archive URL is not allowed.',
                ['stage' => 'download']
            );
        }

        $maxBytes = max(1024, (int) ($this->packageConfig['max_zip_bytes'] ?? 67108864));
        $timeout  = max(5, (int) ($this->config['catalog']['timeout'] ?? 30));

        // cURL предпочтителен / cURL is preferred
        if (function_exists('curl_init')) {
            $handle = @fopen($target, 'wb');
            if ($handle === false) {
                throw StoreException::install(
                    'Не удалось открыть файл для записи архива. / Cannot open the file to write the archive.',
                    ['stage' => 'download']
                );
            }

            $curl = @curl_init();
            if ($curl === false) {
                fclose($handle);
                throw StoreException::install(
                    'Не удалось инициализировать cURL. / Cannot initialise cURL.',
                    ['stage' => 'download']
                );
            }

            @curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_FILE           => $handle,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_USERAGENT      => 'VoloLution-Store/2.0 (+PHP)',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $ok     = @curl_exec($curl);
            $status = (int) @curl_getinfo($curl, CURLINFO_HTTP_CODE);
            @curl_close($curl);
            fclose($handle);

            if ($ok === false || $status !== 200) {
                @unlink($target);
                throw StoreException::install(
                    'Не удалось скачать архив пакета (HTTP ' . $status . '). / Cannot download the package archive (HTTP ' . $status . ').',
                    ['stage' => 'download']
                );
            }

            if ((int) @filesize($target) > $maxBytes) {
                @unlink($target);
                throw StoreException::install(
                    'Скачанный архив превышает допустимый размер. / The downloaded archive exceeds the allowed size.',
                    ['stage' => 'download']
                );
            }

            return;
        }

        // Резервный путь без cURL / The cURL-free fallback
        $context = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => $timeout, 'user_agent' => 'VoloLution-Store/2.0 (+PHP)'],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $body = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
        if (!is_string($body) || $body === '' || strlen($body) > $maxBytes) {
            throw StoreException::install(
                'Не удалось скачать архив пакета. / Cannot download the package archive.',
                ['stage' => 'download']
            );
        }

        if (@file_put_contents($target, $body) === false) {
            throw StoreException::install(
                'Не удалось сохранить скачанный архив. / Cannot store the downloaded archive.',
                ['stage' => 'download']
            );
        }
    }

    // -----------------------------------------------------------------------
    // Копирование файлов / File copying
    // -----------------------------------------------------------------------

    /**
     * Рекурсивно скопировать каталог / Recursively copy a directory.
     *
     * @param  string $source   Исходный каталог / The source directory
     * @param  string $destRoot Корень назначения / The destination root
     * @return array<string, int> written, skipped, backed_up, bytes
     */
    private function copyTree(string $source, string $destRoot): array
    {
        $stats = ['written' => 0, 'skipped' => 0, 'backed_up' => 0, 'bytes' => 0];

        $source   = rtrim($source, '/');
        $destRoot = rtrim($destRoot, '/');
        if (!is_dir($source) || $destRoot === '') {
            return $stats;
        }

        // Каталог резервных копий на этот запуск / The backup directory for this run
        $backupBase = rtrim((string) ($this->config['paths']['work'] ?? ''), '/')
            . '/backup/' . gmdate('Ymd-His');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));

            // Мусор систем контроля версий и macOS / VCS and macOS junk
            if (preg_match('#(^|/)(\.git|\.svn|__MACOSX)(/|$)#', $relative) === 1
                || basename($relative) === '.DS_Store') {
                continue;
            }

            $target = $destRoot . '/' . $relative;

            // Каталоги создаём и идём дальше / Directories are created and the loop continues
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    @mkdir($target, 0755, true);
                }
                continue;
            }

            // Символические ссылки в пакете не поддерживаются / Symlinks are not supported in packages
            if ($item->isLink()) {
                $this->warn('Символическая ссылка пропущена / A symbolic link was skipped: ' . $relative);
                continue;
            }

            $parent = dirname($target);
            if (!is_dir($parent) && !@mkdir($parent, 0755, true) && !is_dir($parent)) {
                $this->warn('Каталог не создан / The directory was not created: ' . $relative);
                $stats['skipped']++;
                continue;
            }

            // Перезапись существующего файла / Overwriting an existing file
            if (is_file($target)) {
                if (!$this->canOverwrite()) {
                    $stats['skipped']++;
                    continue;
                }

                // Резервная копия перед перезаписью / A backup copy before overwriting
                $backupFile   = $backupBase . '/' . $relative;
                $backupParent = dirname($backupFile);
                if (!is_dir($backupParent)) {
                    @mkdir($backupParent, 0755, true);
                }
                if (@copy($target, $backupFile)) {
                    $stats['backed_up']++;
                }
            }

            if (@copy($item->getPathname(), $target)) {
                @chmod($target, 0644);
                $stats['written']++;
                $stats['bytes'] += (int) $item->getSize();
            } else {
                $this->warn('Файл не скопирован / The file was not copied: ' . $relative);
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    /**
     * Разрешена ли перезапись файлов / Whether file overwriting is allowed.
     *
     * @return bool
     */
    private function canOverwrite(): bool
    {
        return (bool) ($this->installConfig['overwrite_files'] ?? true);
    }

    // -----------------------------------------------------------------------
    // Выполнение SQL пакета / Running the package SQL
    // -----------------------------------------------------------------------

    /**
     * Выполнить все SQL-файлы пакета / Execute every package SQL file.
     *
     * Обязательный сброс sql_mode выполняется на том же соединении до первой
     * инструкции пакета; исходный режим восстанавливается в finally.
     * The mandatory sql_mode reset runs on the same connection before the first
     * package statement; the original mode is restored in finally.
     *
     * @param  PackageArchive $archive   Разобранный архив / The opened archive
     * @param  string         $packageId Идентификатор пакета / The package identifier
     * @return array<string, mixed>
     */
    private function runSqlFiles(PackageArchive $archive, string $packageId): array
    {
        $stats = [
            'files'      => [],
            'statements' => 0,
            'errors'     => [],
            'sql_mode'   => '',
            'restored'   => false,
        ];

        $sqlFiles = $archive->sqlFiles();
        if ($sqlFiles === []) {
            return $stats;
        }

        // Прежний режим и флаг применения / The previous mode and the applied flag
        $previousMode       = $this->currentSqlMode();
        $stats['sql_mode']  = $previousMode ?? '';
        $applied            = false;

        try {
            // Сброс строгого режима MySQL 8.x / Resetting the strict MySQL 8.x mode
            if ((bool) ($this->installConfig['reset_sql_mode'] ?? true)) {
                $statement = (string) ($this->installConfig['sql_mode_statement'] ?? "SET SESSION sql_mode=''");

                if (!$this->execRaw($statement)) {
                    throw StoreException::install(
                        'Не удалось сбросить sql_mode. / Cannot reset sql_mode.',
                        ['package' => $packageId, 'stage' => 'sql_mode']
                    );
                }

                $applied = true;
            }

            foreach ($sqlFiles as $sqlFile) {
                $content = $archive->readEntry($sqlFile, 8 * 1024 * 1024);
                if ($content === null) {
                    $stats['errors'][] = $sqlFile . ': файл не прочитан / the file could not be read';
                    continue;
                }

                $statements = $this->splitStatements($content);
                if (count($statements) > self::MAX_SQL_STATEMENTS) {
                    $stats['errors'][] = $sqlFile . ': слишком много инструкций / too many statements';
                    continue;
                }

                $errorsBefore = count($stats['errors']);

                foreach ($statements as $index => $statement) {
                    if (!$this->execRaw($statement)) {
                        $stats['errors'][] = $sqlFile . ' #' . ($index + 1) . ': ' . $this->dbError();
                        continue;
                    }
                    $stats['statements']++;
                }

                $stats['files'][] = [
                    'file'       => $sqlFile,
                    'statements' => count($statements),
                    'errors'     => count($stats['errors']) - $errorsBefore,
                ];
            }
        } finally {
            // Восстановление исходного режима / Restoring the original mode
            if ($applied
                && (bool) ($this->installConfig['restore_sql_mode'] ?? true)
                && $previousMode !== null) {
                $restored          = $this->execRaw('SET SESSION sql_mode=' . $this->quote($previousMode));
                $stats['restored'] = $restored;

                if (!$restored) {
                    $this->warn('Не удалось восстановить sql_mode. / Cannot restore sql_mode.');
                }
            }
        }

        // Ошибки SQL не отменяют установку, но становятся предупреждениями
        // SQL errors do not cancel the installation but become warnings
        foreach ($stats['errors'] as $sqlError) {
            $this->warn('SQL: ' . (string) $sqlError);
        }

        return $stats;
    }

    /**
     * Текущий режим sql_mode сессии / The current session sql_mode.
     *
     * @return string|null null, если прочитать не удалось / null when it cannot be read
     */
    private function currentSqlMode(): ?string
    {
        $value = $this->dbValue('SELECT @@SESSION.sql_mode');

        return is_string($value) ? $value : null;
    }

    /**
     * Разбить SQL-скрипт на инструкции / Split a SQL script into statements.
     *
     * Учитываются кавычки, экранирование и комментарии; `DELIMITER` не
     * поддерживается намеренно (пакеты VoloLution / Evo его не используют).
     * Quotes, escaping and comments are honoured; `DELIMITER` is intentionally
     * unsupported (VoloLution / Evo packages do not use it).
     *
     * @param  string $sql Тело SQL-файла / The SQL file body
     * @return array<int, string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer     = '';
        $length     = strlen($sql);

        $inSingle       = false;
        $inDouble       = false;
        $inBacktick     = false;
        $inLineComment  = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            // Строчный комментарий / A line comment
            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                    $buffer .= $char;
                }
                continue;
            }

            // Блочный комментарий / A block comment
            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            // Внутри кавычек разбираем только закрывающую кавычку и экранирование
            // Inside quotes only the closing quote and escaping matter
            if ($inSingle || $inDouble || $inBacktick) {
                $buffer .= $char;

                if ($char === '\\' && ($inSingle || $inDouble) && $next !== '') {
                    $buffer .= $next;
                    $i++;
                    continue;
                }

                if ($inSingle && $char === "'") {
                    $inSingle = false;
                } elseif ($inDouble && $char === '"') {
                    $inDouble = false;
                } elseif ($inBacktick && $char === '`') {
                    $inBacktick = false;
                }

                continue;
            }

            // Начало комментариев / The start of comments
            if (($char === '-' && $next === '-') || $char === '#') {
                $inLineComment = true;
                if ($char === '-') {
                    $i++;
                }
                continue;
            }

            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }

            // Начало строковых литералов / The start of string literals
            if ($char === "'" || $char === '"' || $char === '`') {
                $inSingle   = $char === "'";
                $inDouble   = $char === '"';
                $inBacktick = $char === '`';
                $buffer .= $char;
                continue;
            }

            // Конец инструкции / The end of a statement
            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        // Последняя инструкция без точки с запятой / The trailing statement without a semicolon
        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    // -----------------------------------------------------------------------
    // Установка элементов / Element installation
    // -----------------------------------------------------------------------

    /**
     * Установить элементы из дескрипторов .tpl / Install the .tpl descriptor elements.
     *
     * Поддерживаются сниппеты, плагины, модули и чанки. Для плагинов
     * дополнительно выполняется привязка событий из `@internal @events`.
     * Snippets, plugins, modules and chunks are supported. For plugins the
     * events from `@internal @events` are bound additionally.
     *
     * @param  PackageArchive $archive   Разобранный архив / The opened archive
     * @param  string         $packageId Идентификатор пакета / The package identifier
     * @param  bool           $overwrite Перезаписывать существующие / Whether to overwrite existing entries
     * @return array<string, mixed>
     */
    private function installElements(PackageArchive $archive, string $packageId, bool $overwrite): array
    {
        $stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'items'   => [],
            'events'  => [],
        ];

        $descriptors = $archive->descriptors();
        if ($descriptors === []) {
            $this->warn('В пакете нет дескрипторов элементов для установки. / '
                . 'The package has no element descriptors to install.');
            return $stats;
        }

        $marker = (string) ($this->packageConfig['descriptor_marker'] ?? '//<?php');

        foreach ($descriptors as $descriptor) {
            $name = (string) ($descriptor['id'] ?? '');
            $file = (string) ($descriptor['file'] ?? '');

            // Тип определяем по дескриптору, при пустом значении — по пути
            // The type comes from the descriptor; when empty, from the path
            $type = strtolower((string) ($descriptor['type'] ?? ''));
            if ($type === '') {
                $type = $this->typeFromDescriptorPath($file);
            }

            // Неизвестный тип пропускаем с предупреждением / An unknown type is skipped with a warning
            if (!isset(self::ELEMENT_TABLES[$type])) {
                $this->warn('Тип элемента не поддерживается / The element type is not supported: ' . $type . ' (' . $file . ')');
                $stats['skipped']++;
                continue;
            }

            if ($name === '') {
                $stats['skipped']++;
                continue;
            }

            // Пропуск по требованию / Skipping on demand
            if (!$overwrite && $this->elementExists($type, $name)) {
                $stats['skipped']++;
                continue;
            }

            // Содержимое дескриптора / The descriptor content
            $content = $archive->readEntry($file, 4 * 1024 * 1024);
            if ($content === null) {
                $this->warn('Дескриптор не прочитан / The descriptor could not be read: ' . $file);
                $stats['skipped']++;
                continue;
            }

            // Код элемента без маркера и BOM / The element code without the marker and BOM
            $code = $this->elementCode($content, $marker);

            // Установка элемента / Installing the element
            $result = $this->upsertElement($type, $descriptor, $code, $content);

            if ($result['action'] === 'created') {
                $stats['created']++;
            } elseif ($result['action'] === 'updated') {
                $stats['updated']++;
            } else {
                $stats['skipped']++;
            }

            $stats['items'][] = [
                'type'   => $type,
                'name'   => $name,
                'action' => $result['action'],
                'id'     => $result['id'],
            ];

            // Привязка событий плагина / Binding the plugin events
            if ($type === 'plugin' && $result['id'] > 0) {
                $events = $this->descriptorEvents($content);
                if ($events !== []) {
                    $bound             = $this->bindPluginEvents($result['id'], $events);
                    $stats['events'][] = ['plugin' => $name, 'plugin_id' => $result['id'], 'events' => $bound];
                }
            }
        }

        return $stats;
    }

    /**
     * Определить тип элемента по пути дескриптора / Determine the element type from the descriptor path.
     *
     * @param  string $file Путь дескриптора / The descriptor path
     * @return string
     */
    private function typeFromDescriptorPath(string $file): string
    {
        $lower = strtolower($file);

        foreach (array_keys(self::ELEMENT_TABLES) as $candidate) {
            // Каталоги в пакетах во множественном числе / The package directories are plural
            if (str_contains($lower, '/' . $candidate . 's/')) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Извлечь код элемента из дескриптора / Extract the element code from a descriptor.
     *
     * Снимается BOM, ведущие пустые строки и маркер `//<?php`; остальное —
     * код элемента. Блок PHPDoc остаётся частью кода: Evo хранит его как есть.
     * A BOM, leading blank lines and the `//<?php` marker are stripped; the rest
     * is the element code. The PHPDoc block stays part of the code as Evo keeps it.
     *
     * @param  string $content Содержимое .tpl / The .tpl content
     * @param  string $marker  Маркер начала / The start marker
     * @return string
     */
    private function elementCode(string $content, string $marker): string
    {
        // BOM удаляем, в том числе двойной / Strip a BOM, including a doubled one
        while (str_starts_with($content, self::BOM_UTF8)) {
            $content = substr($content, strlen(self::BOM_UTF8));
        }

        // Ведущие пустые строки и пробелы / Leading blank lines and spaces
        $content = ltrim($content, " \t\r\n");

        // Маркер начала — первая строка дескриптора / The start marker is the first descriptor line
        if (str_starts_with($content, $marker)) {
            $content = substr($content, strlen($marker));
            $content = ltrim($content, " \t\r\n");
        } elseif (str_starts_with($content, '<?php')) {
            // Вариант без «//» / The variant without "//"
            $content = substr($content, strlen('<?php'));
            $content = ltrim($content, " \t\r\n");
        }

        return $content;
    }

    /**
     * Извлечь список событий плагина / Extract the plugin event list.
     *
     * @param  string $content Содержимое .tpl / The .tpl content
     * @return array<int, string>
     */
    private function descriptorEvents(string $content): array
    {
        // События объявляются как @events OnX,OnY или @internal @events OnX
        // Events are declared as @events OnX,OnY or @internal @events OnX
        if (preg_match('/@events\s+([^\r\n*]+)/i', $content, $matches) !== 1) {
            return [];
        }

        $events = [];
        foreach (preg_split('/[,\s]+/', (string) $matches[1]) ?: [] as $event) {
            $event = trim($event);
            if ($event === '') {
                continue;
            }
            $events[] = $event;
        }

        return array_values(array_unique($events));
    }

    /**
     * Есть ли элемент с таким именем / Whether an element with the name exists.
     *
     * @param  string $type Тип элемента / The element type
     * @param  string $name Имя элемента / The element name
     * @return bool
     */
    private function elementExists(string $type, string $name): bool
    {
        $table = $this->table(self::ELEMENT_TABLES[$type] ?? '');
        if ($table === '') {
            return false;
        }

        $id = $this->dbValue(
            'SELECT id FROM ' . $table . ' WHERE name = ' . $this->quote($name) . ' LIMIT 1'
        );

        return $id !== null && $id !== false && (int) $id > 0;
    }

    /**
     * Создать или обновить элемент / Create or update an element.
     *
     * Запись выполняется по имени: так работает и первая установка,
     * и переустановка. Состав колонок определяется по фактической схеме
     * таблицы, поэтому пакет не ломается на отличающихся сборках.
     * The write is keyed by name: this covers both the first installation and
     * a reinstall. The column set is derived from the actual table schema, so a
     * package does not break on differing builds.
     *
     * @param  string               $type       Тип элемента / The element type
     * @param  array<string, mixed> $descriptor Разобранный дескриптор / The parsed descriptor
     * @param  string               $code       Код элемента / The element code
     * @param  string               $raw        Исходный дескриптор / The raw descriptor
     * @return array{action: string, id: int}
     */
    private function upsertElement(string $type, array $descriptor, string $code, string $raw): array
    {
        $tableName = self::ELEMENT_TABLES[$type] ?? '';
        $table     = $this->table($tableName);

        if ($table === '') {
            $this->warn('Неизвестная таблица элемента / Unknown element table: ' . $tableName);
            return ['action' => 'skipped', 'id' => 0];
        }

        $name        = (string) ($descriptor['id'] ?? '');
        $description = (string) ($descriptor['name'] ?? $name);
        $codeColumn  = self::ELEMENT_CODE_COLUMN[$type] ?? 'snippet';

        // Базовый набор данных / The base data set
        $data = [
            'name'        => $name,
            'description' => $description,
            'disabled'    => !empty($descriptor['disabled']) ? 1 : 0,
            'locked'      => 0,
        ];
        $data[$codeColumn] = $code;

        // Категория менеджера: id из site_categories / The manager category: an id from site_categories
        $managerCategory = (string) ($descriptor['manager_category'] ?? '');
        if ($managerCategory !== '') {
            $categoryId = $this->ensureCategory($managerCategory);
            if ($categoryId > 0) {
                $data['category'] = $categoryId;
            }
        }

        // GUID модуля, если он объявлен в дескрипторе / The module GUID when declared
        if (preg_match('/@guid\s+([^\s*]+)/i', $raw, $guidMatch) === 1) {
            $data['guid'] = trim((string) $guidMatch[1]);
        }

        // Свойства элемента / The element properties
        $properties = $this->descriptorProperties($raw);
        if ($properties !== '') {
            $data['properties'] = $properties;
        }

        // Оставляем только реально существующие колонки / Keep only the columns that really exist
        $columns = $this->tableColumns($tableName);
        if ($columns === []) {
            $this->warn('Не удалось прочитать схему таблицы / Cannot read the table schema: ' . $tableName);
            return ['action' => 'skipped', 'id' => 0];
        }

        $data = array_intersect_key($data, array_flip($columns));

        if ($data === [] || !isset($data['name'])) {
            $this->warn('Не удалось сопоставить колонки элемента / Cannot map the element columns: ' . $tableName);
            return ['action' => 'skipped', 'id' => 0];
        }

        // Существующая запись по имени / The existing entry by name
        $existingId = (int) ($this->dbValue(
            'SELECT id FROM ' . $table . ' WHERE name = ' . $this->quote($name) . ' LIMIT 1'
        ) ?? 0);

        if ($existingId > 0) {
            $sets = [];
            foreach ($data as $column => $value) {
                $sets[] = '`' . $column . '` = ' . $this->quoteSqlValue($value);
            }

            $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets)
                . ' WHERE id = ' . $existingId . ' LIMIT 1';

            if (!$this->execRaw($sql)) {
                $this->warn('Элемент не обновлён / The element was not updated: ' . $name . ' — ' . $this->dbError());
                return ['action' => 'skipped', 'id' => $existingId];
            }

            return ['action' => 'updated', 'id' => $existingId];
        }

        // Новая запись / A new entry
        $names  = [];
        $values = [];
        foreach ($data as $column => $value) {
            $names[]  = '`' . $column . '`';
            $values[] = $this->quoteSqlValue($value);
        }

        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';

        if (!$this->execRaw($sql)) {
            $this->warn('Элемент не создан / The element was not created: ' . $name . ' — ' . $this->dbError());
            return ['action' => 'skipped', 'id' => 0];
        }

        return ['action' => 'created', 'id' => $this->lastInsertId()];
    }

    /**
     * Получить id категории по имени, создав её при необходимости / Get a category id by name, creating it when needed.
     *
     * @param  string $name Имя категории / The category name
     * @return int
     */
    private function ensureCategory(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }

        $table = $this->table('site_categories');
        if ($table === '') {
            return 0;
        }

        // Существующая категория / An existing category
        $existing = (int) ($this->dbValue(
            'SELECT id FROM ' . $table . ' WHERE category = ' . $this->quote($name) . ' LIMIT 1'
        ) ?? 0);

        if ($existing > 0) {
            return $existing;
        }

        // Новая категория / A new category
        if (!$this->execRaw('INSERT INTO ' . $table . ' (category) VALUES (' . $this->quote($name) . ')')) {
            $this->warn('Категория не создана / The category was not created: ' . $name);
            return 0;
        }

        return $this->lastInsertId();
    }

    /**
     * Извлечь свойства элемента из дескриптора / Extract the element properties from a descriptor.
     *
     * @param  string $raw Исходный дескриптор / The raw descriptor
     * @return string JSON-строка свойств или пустая строка / A JSON property string or an empty string
     */
    private function descriptorProperties(string $raw): string
    {
        // Свойства объявляются как @properties {"key":"value"} / Properties are declared as @properties {...}
        if (preg_match('/@properties\s+(\{.*?\})\s*$/ms', $raw, $matches) !== 1) {
            return '';
        }

        $value = trim((string) $matches[1]);
        if ($value === '') {
            return '';
        }

        // Валидный JSON сохраняем как есть / A valid JSON value is stored as is
        json_decode($value);

        return json_last_error() === JSON_ERROR_NONE ? $value : '';
    }

    /**
     * Привязать события к плагину / Bind events to a plugin.
     *
     * @param  int                $pluginId Идентификатор плагина / The plugin id
     * @param  array<int, string> $events   Имена событий / Event names
     * @return array<int, string>            Привязанные события / The bound events
     */
    private function bindPluginEvents(int $pluginId, array $events): array
    {
        $bound = [];

        $eventsTable = $this->table('site_plugin_events');
        $systemTable = $this->table('site_system_events');

        if ($eventsTable === '' || $systemTable === '') {
            $this->warn('Таблицы событий недоступны, привязка пропущена. / '
                . 'The event tables are unavailable, binding was skipped.');
            return $bound;
        }

        $eventColumns  = $this->tableColumns('site_plugin_events');
        $systemColumns = $this->tableColumns('site_system_events');

        if ($eventColumns === [] || $systemColumns === []) {
            $this->warn('Схема таблиц событий недоступна, привязка пропущена. / '
                . 'The event table schema is unavailable, binding was skipped.');
            return $bound;
        }

        foreach ($events as $event) {
            $event = trim($event);
            if ($event === '') {
                continue;
            }

            // id события по имени, при отсутствии — создаём
            // The event id by name, created when missing
            $eventId = (int) ($this->dbValue(
                'SELECT id FROM ' . $systemTable . ' WHERE name = ' . $this->quote($event) . ' LIMIT 1'
            ) ?? 0);

            if ($eventId <= 0) {
                if (!in_array('name', $systemColumns, true)) {
                    $this->warn('Событие не найдено / The event was not found: ' . $event);
                    continue;
                }

                if (!$this->execRaw('INSERT INTO ' . $systemTable . ' (name) VALUES (' . $this->quote($event) . ')')) {
                    $this->warn('Событие не создано / The event was not created: ' . $event);
                    continue;
                }

                $eventId = $this->lastInsertId();
            }

            if ($eventId <= 0) {
                continue;
            }

            // Уже привязано? / Already bound?
            $alreadyBound = $this->dbValue(
                'SELECT pluginid FROM ' . $eventsTable
                . ' WHERE pluginid = ' . $pluginId . ' AND eventid = ' . $eventId . ' LIMIT 1'
            );

            if ($alreadyBound !== null && $alreadyBound !== false) {
                $bound[] = $event;
                continue;
            }

            // Новая привязка / A new binding
            $row = ['pluginid' => $pluginId, 'eventid' => $eventId];
            if (in_array('priority', $eventColumns, true)) {
                $row['priority'] = 0;
            }

            $row = array_intersect_key($row, array_flip($eventColumns));

            $names  = [];
            $values = [];
            foreach ($row as $column => $value) {
                $names[]  = '`' . $column . '`';
                $values[] = $this->quoteSqlValue($value);
            }

            $sql = 'INSERT INTO ' . $eventsTable . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';

            if ($this->execRaw($sql)) {
                $bound[] = $event;
            } else {
                $this->warn('Событие не привязано / The event was not bound: ' . $event . ' — ' . $this->dbError());
            }
        }

        return $bound;
    }

    // -----------------------------------------------------------------------
    // Работа с БД через штатный $modx->db / DB access through the native $modx->db
    // -----------------------------------------------------------------------

    /**
     * Полное имя таблицы с префиксом / The full table name with the prefix.
     *
     * @param  string $name Имя таблицы / The table name
     * @return string       Пустая строка, если имя не задано / An empty string when the name is empty
     */
    private function table(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        // getFullTableName добавляет префикс и обратные кавычки не нужны
        // getFullTableName adds the prefix, backticks are not required
        return (string) $this->modx->getFullTableName($name);
    }

    /**
     * Выполнить произвольный SQL / Execute an arbitrary SQL statement.
     *
     * @param  string $sql Инструкция / The statement
     * @return bool
     */
    private function execRaw(string $sql): bool
    {
        $sql = trim($sql);
        if ($sql === '') {
            return true;
        }

        $result = $this->modx->db->query($sql);

        return $result !== false && $result !== null;
    }

    /**
     * Получить одно значение из БД / Fetch a single value from the DB.
     *
     * @param  string $sql Запрос / The query
     * @return mixed
     */
    private function dbValue(string $sql)
    {
        $result = $this->modx->db->query($sql);
        if ($result === false || $result === null) {
            return null;
        }

        $row = $this->modx->db->getRow($result);
        if (!is_array($row) || $row === []) {
            return null;
        }

        return reset($row);
    }

    /**
     * Текст последней ошибки БД / The last DB error text.
     *
     * @return string
     */
    private function dbError(): string
    {
        if (method_exists($this->modx->db, 'getLastError')) {
            $error = $this->modx->db->getLastError();
            if (is_string($error) && $error !== '') {
                return $error;
            }
        }

        if (isset($this->modx->db->conn) && $this->modx->db->conn instanceof \mysqli) {
            $error = @$this->modx->db->conn->error;
            if (is_string($error) && $error !== '') {
                return $error;
            }
        }

        return 'unknown DB error';
    }

    /**
     * Экранировать строку для SQL / Escape a string for SQL.
     *
     * @param  string $value Значение / The value
     * @return string        Экранированное значение в кавычках / The escaped quoted value
     */
    private function quote(string $value): string
    {
        // Штатный escape DBAPI Evo: escape() возвращает уже готовую строку
        // The native Evo DBAPI escape: escape() returns the string ready to be quoted
        if (method_exists($this->modx->db, 'escape')) {
            /** @var mixed $escaped */
            $escaped = $this->modx->db->escape($value);

            // escape() в разных сборках возвращает строку с кавычками или без
            // escape() returns a quoted or an unquoted string depending on the build
            if (is_string($escaped) && $escaped !== '') {
                $trimmed = trim($escaped);

                if (str_starts_with($trimmed, "'") && str_ends_with($trimmed, "'")) {
                    return $trimmed;
                }

                if (!str_starts_with($trimmed, "'")) {
                    return "'" . $escaped . "'";
                }
            }
        }

        // Резерв: mysqli на том же соединении / Fallback: mysqli on the same connection
        if (isset($this->modx->db->conn) && $this->modx->db->conn instanceof \mysqli) {
            return "'" . $this->modx->db->conn->real_escape_string($value) . "'";
        }

        // Последний резерв: ручное экранирование / The last resort: manual escaping
        return "'" . str_replace(
            ['\\', "\0", "\n", "\r", "'", '"', "\x1a"],
            ['\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z'],
            $value
        ) . "'";
    }

    /**
     * Экранировать значение с учётом типа / Escape a value considering its type.
     *
     * @param  mixed $value Значение / The value
     * @return string       Готовый SQL-литерал / A ready SQL literal
     */
    private function quoteSqlValue($value): string
    {
        // Числа передаём как есть / Numbers are passed as is
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value === null) {
            return 'NULL';
        }

        return $this->quote((string) $value);
    }

    /**
     * Идентификатор последней вставки / The last insert id.
     *
     * @return int
     */
    private function lastInsertId(): int
    {
        if (method_exists($this->modx->db, 'getInsertId')) {
            return (int) $this->modx->db->getInsertId();
        }

        $value = $this->dbValue('SELECT LAST_INSERT_ID()');

        return (int) ($value ?? 0);
    }

    /**
     * Колонки таблицы по фактической схеме / The table columns from the actual schema.
     *
     * @param  string $tableName Имя таблицы без префикса / The table name without the prefix
     * @return array<int, string>
     */
    private function tableColumns(string $tableName): array
    {
        $key = strtolower(trim($tableName));
        if ($key === '') {
            return [];
        }

        if (isset($this->columnsCache[$key])) {
            return $this->columnsCache[$key];
        }

        $table   = $this->table($tableName);
        $columns = [];

        $result = $this->modx->db->query('SHOW COLUMNS FROM ' . $table);
        if ($result !== false && $result !== null) {
            while ($row = $this->modx->db->getRow($result)) {
                if (is_array($row) && isset($row['Field'])) {
                    $columns[] = (string) $row['Field'];
                }
            }
        }

        $this->columnsCache[$key] = $columns;

        return $columns;
    }

    // -----------------------------------------------------------------------
    // Кэш CMS / The CMS cache
    // -----------------------------------------------------------------------

    /**
     * Очистить кэш CMS / Purge the CMS cache.
     *
     * Обязательный шаг после успешной установки или обновления: обновляет
     * siteCache.idx.php, сниппеты, плагины и настройки.
     * A mandatory step after a successful install or update: refreshes
     * siteCache.idx.php, snippets, plugins and settings.
     *
     * @return void
     */
    private function clearCmsCache(): void
    {
        if (!(bool) ($this->installConfig['clear_cache'] ?? true)) {
            return;
        }

        $type = (string) ($this->installConfig['clear_cache_type'] ?? 'full');

        try {
            $this->modx->clearCache($type);
        } catch (Throwable $error) {
            // Кэш не очистился — установка всё равно успешна / Cache purge failed, the install still succeeded
            $this->warn('Ошибка очистки кэша / The cache purge failed: ' . $error->getMessage());
        }
    }

    // -----------------------------------------------------------------------
    // Вспомогательные методы / Helpers
    // -----------------------------------------------------------------------

    /**
     * Добавить предупреждение / Record a warning.
     *
     * @param  string $message Текст / The text
     * @return void
     */
    private function warn(string $message): void
    {
        $message = trim($message);
        if ($message !== '') {
            $this->warnings[] = $message;
        }
    }

    /**
     * Каталог временных файлов модуля / The module temporary directory.
     *
     * @return string
     */
    private function tempDir(): string
    {
        $tmp = (string) ($this->config['paths']['tmp'] ?? (MODX_BASE_PATH . 'assets/modules/store/work/tmp/'));

        return rtrim($tmp, '/') . '/' . gmdate('Ymd');
    }

    /**
     * Создать каталог и проверить право записи / Create a directory and verify write access.
     *
     * @param  string $dir Путь / The path
     * @return string      Нормализованный путь / The normalised path
     */
    private function ensureDir(string $dir): string
    {
        $dir = rtrim(str_replace('\\', '/', $dir), '/');

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw StoreException::install(
                'Не удалось создать рабочий каталог. / Cannot create the working directory.',
                ['stage' => 'prepare', 'dir' => $dir]
            );
        }

        if (!is_writable($dir)) {
            throw StoreException::install(
                'Рабочий каталог недоступен для записи. / The working directory is not writable.',
                ['stage' => 'prepare', 'dir' => $dir]
            );
        }

        return $dir;
    }

    /**
     * Безопасное имя файла из идентификатора / A safe file name from an identifier.
     *
     * @param  string $name Исходное имя / The raw name
     * @return string
     */
    private function safeFileName(string $name): string
    {
        $name = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $name);
        $name = trim($name, '-.');

        return $name !== '' ? $name : 'package';
    }

    /**
     * Рекурсивно удалить каталог / Recursively remove a directory.
     *
     * @param  string $dir Каталог / The directory
     * @return void
     */
    private function removeDir(string $dir): void
    {
        $dir = rtrim(str_replace('\\', '/', $dir), '/');
        if ($dir === '' || !is_dir($dir) || strlen($dir) < 6) {
            return;
        }

        $items = @scandir($dir);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_dir($path) && !is_link($path)) {
                $this->removeDir($path);
                continue;
            }

            @unlink($path);
        }

        @rmdir($dir);
    }
}