<?php
/**
 * VoloLution Store — установщик пакета / Package installer.
 *
 * Оркестратор установки: скачивание или приём ZIP, проверка архива, копирование
 * файлов в каталог ассетов сайта, выполнение SQL пакета с обязательным сбросом
 * sql_mode, установка элементов из дескрипторов .tpl, привязка событий
 * плагинов и очистка кэша CMS.
 * Installation orchestrator: download or accept a ZIP, validate the archive,
 * copy files into the site assets directory, run the package SQL with a mandatory
 * sql_mode reset, install elements from the .tpl descriptors, bind plugin events
 * and purge the CMS cache.
 *
 * Принципы / Principles:
 *  - никаких mysql_* — только штатный $modx->db (PHP 8.5 совместим);
 *    no mysql_* calls — the native $modx->db only (PHP 8.5 compatible);
 *  - SET SESSION sql_mode='' выполняется на том же соединении до первого SQL
 *    пакета, прежний режим восстанавливается в finally;
 *    SET SESSION sql_mode='' runs on the same connection before the first
 *    package SQL statement and the previous mode is restored in finally;
 *  - имена таблиц и колонок строго по ядру Evolution CMS 1.4.37;
 *    the table and column names follow the Evolution CMS 1.4.37 core exactly;
 *  - после успешной установки вызывается $modx->clearCache('full').
 *    $modx->clearCache('full') is called after a successful installation;
 *  - ZipArchive закрывается ДО удаления временных файлов, иначе на Windows
 *    удаление блокируется открытым дескриптором;
 *    ZipArchive is closed BEFORE the temporary files are removed, otherwise
 *    Windows blocks the removal because of the open handle;
 *  - рабочее хранилище work/ чистится от старых остатков при каждой установке.
 *    the work/ storage is purged of old leftovers on every installation.
 *
 * Имена таблиц ядра Evolution CMS 1.4.37 (проверено по install/setup.sql):
 * Evolution CMS 1.4.37 core table names (verified against install/setup.sql):
 *  categories            ← категории элементов (НЕ site_categories)
 *  site_snippets         ← сниппеты / snippets
 *  site_plugins          ← плагины / plugins
 *  site_modules          ← модули / modules
 *  site_htmlsnippets     ← чанки / chunks
 *  system_eventnames     ← имена системных событий (НЕ site_system_events)
 *  site_plugin_events    ← привязка плагинов к событиям / plugin-event bindings
 *
 * Колонки ядра / The core columns:
 *  system_eventnames:  id, name, service, groupname
 *  site_plugin_events: pluginid, evtid, priority
 *                      Внимание: колонка ID события называется evtid,
 *                      а не eventid — на этом падала привязка.
 *                      Note: the event id column is evtid, not eventid —
 *                      this is what broke the event binding.
 *
 * @package  Vololution\Store
 * @version  2.0.6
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

    /**
     * Карта типов элементов на таблицы БД / Element type to DB table map.
     *
     * Имена строго по ядру Evolution CMS 1.4.37.
     * The names follow the Evolution CMS 1.4.37 core exactly.
     */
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

    /**
     * Таблицы категорий в порядке предпочтения / The category tables in preference order.
     *
     * В Evolution CMS 1.4 таблица называется `categories`.
     * In Evolution CMS 1.4 the table is named `categories`.
     */
    private const CATEGORY_TABLES = ['categories', 'site_categories'];

    /**
     * Таблица имён системных событий / The system event names table.
     *
     * Колонки ядра: id, name, service, groupname.
     * The core columns: id, name, service, groupname.
     */
    private const EVENTS_TABLE = 'system_eventnames';

    /**
     * Таблица привязки событий к плагинам / The plugin-event binding table.
     *
     * Колонки ядра: pluginid, evtid, priority. Первичный ключ — пара
     * (pluginid, evtid), поэтому повторная вставка той же пары даёт ошибку
     * Duplicate entry, и её нужно отсекать проверкой до INSERT.
     * The core columns: pluginid, evtid, priority. The primary key is the
     * (pluginid, evtid) pair, so inserting the same pair again raises a
     * Duplicate entry error that must be filtered before the INSERT.
     */
    private const PLUGIN_EVENTS_TABLE = 'site_plugin_events';

    /**
     * Возможные имена колонки ID события / The possible event id column names.
     *
     * Первым идёт точное имя ядра `evtid`. Остальные варианты оставлены как
     * совместимость с форками и старыми дампами.
     * The core name `evtid` comes first. The other variants stay as
     * compatibility with forks and older dumps.
     */
    private const EVENT_ID_COLUMNS = ['evtid', 'eventid'];

    /** Максимальное число выполняемых SQL-инструкций на файл / Maximum SQL statements per file */
    private const MAX_SQL_STATEMENTS = 5000;

    /** BOM UTF-8 / The UTF-8 BOM */
    private const BOM_UTF8 = "\xEF\xBB\xBF";

    /** Время жизни временных файлов в секундах: 1 день / Temp file lifetime in seconds: 1 day */
    private const TMP_TTL_SECONDS = 86400;

    /** Время жизни резервных копий по умолчанию в днях / Default backup lifetime in days */
    private const BACKUP_TTL_DAYS = 14;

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

    /** Найденная таблица категорий или null, пока не определена / The resolved category table or null */
    private ?string $categoryTableCache = null;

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

            // installFromZip() закрывает ZipArchive в своём finally ДО возврата управления,
            // поэтому здесь дескриптор архива уже свободен и файл удаляется на Windows.
            // installFromZip() closes ZipArchive in its own finally BEFORE returning,
            // so the archive handle is already free here and the file can be removed on Windows.
            return $this->installFromZip($zipPath, $identity, $options);
        } finally {
            // Временный архив удаляем всегда / The temporary archive is always removed
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }

            // Каталог tmp/YYYYMMDD удаляем, если он стал пустым
            // The tmp/YYYYMMDD directory is removed when it becomes empty
            $this->removeEmptyDir($tmpDir);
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

            // Каталог tmp/YYYYMMDD удаляем, если он стал пустым
            // The tmp/YYYYMMDD directory is removed when it becomes empty
            $this->removeEmptyDir($tmpDir);
        }
    }

    /**
     * Адрес архива из записи каталога / The archive URL from a catalog entry.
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
     * @param  string               $zipPath  Путь к ZIP / Path to the ZIP
     * @param  array<string, mixed> $identity Заранее известная идентичность / A pre-known identity
     * @param  array<string, mixed> $options  Опции установки / Installation options
     * @return array<string, mixed>
     */
    private function installFromZip(string $zipPath, array $identity, array $options): array
    {
        // Лёгкий сборщик мусора: чистим следы прерванных установок и старые бэкапы
        // A light garbage collector: purge the traces of interrupted installs and old backups
        $this->cleanupWorkStorage();

        $source    = (string) ($options['source'] ?? ($identity['source'] ?? 'catalog'));
        $overwrite = array_key_exists('overwrite', $options) ? (bool) $options['overwrite'] : $this->canOverwrite();
        $reinstall = (bool) ($options['reinstall'] ?? false);

        // 1. Проверка архива / 1. Archive validation
        $archive = new PackageArchive($this->config);
        $archive->open($zipPath);

        // Каталог распаковки: пустая строка означает «ещё не создан»
        // The unpack directory: an empty string means "not created yet"
        $workDir = '';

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

            // 3. Копирование файлов пакета в каталог ассетов сайта / 3. Copying the package files into the site assets directory
            // Имя каталога ассетов обязательно сохраняется в целевом пути: подпапки
            // пакета (plugins/, snippets/, modules/) должны попасть в assets/..., а не в корень сайта.
            // The assets directory name is always kept in the target path: the package
            // subdirectories (plugins/, snippets/, modules/) must land in assets/..., not in the site root.
            $assetsDirName = trim((string) ($this->packageConfig['assets_dir'] ?? 'assets'), '/');
            $assetsDir     = rtrim($workDir, '/') . '/' . $assetsDirName;
            $fileStats     = ['written' => 0, 'skipped' => 0, 'backed_up' => 0, 'bytes' => 0];

            if ($assetsDirName !== '' && is_dir($assetsDir)) {
                // Цель: корень сайта + имя каталога ассетов / The target: the site root plus the assets directory name
                $assetsTarget = rtrim(MODX_BASE_PATH, '/') . '/' . $assetsDirName;

                // Третий аргумент сохраняет сегмент assets_dirName в резервных копиях:
                // work/backup/YYYYmmdd-HHMMSS/assets/...
                // The third argument keeps the assets_dirName segment in the backups:
                // work/backup/YYYYmmdd-HHMMSS/assets/...
                $fileStats = $this->copyTree($assetsDir, $assetsTarget, $assetsDirName);
            } else {
                $this->warn('В пакете нет каталога ' . $assetsDirName . '/, файлы не скопированы. / '
                    . 'The package has no ' . $assetsDirName . '/ directory, no files were copied.');
            }

            // 4. SQL пакета / 4. The package SQL
            $sqlStats = $this->runSqlFiles($archive, $packageId);

            // 5. Элементы из дескрипторов / 5. Descriptor elements
            $elementStats = $this->installElements($archive, $packageId, $overwrite);

            // 6. Очистка кэша CMS / 6. CMS cache purge
            $this->clearCmsCache();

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
            // Порядок важен: сначала закрываем архив, потом удаляем файлы.
            // На Windows открытый дескриптор ZipArchive блокирует удаление.
            // The order matters: close the archive first, remove the files afterwards.
            // On Windows the open ZipArchive handle blocks the removal.
            $archive->close();

            if ($workDir !== '') {
                $this->removeDir($workDir);

                // Родительский каталог tmp/YYYYMMDD удаляем, если он стал пустым
                // The parent tmp/YYYYMMDD directory is removed when it becomes empty
                $this->removeEmptyDir(dirname($workDir));
            }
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
     * @param  string $source        Исходный каталог / The source directory
     * @param  string $destRoot      Корень назначения / The destination root
     * @param  string $backupSegment Сегмент пути в резервных копиях, например assets /
     *                               The path segment used in the backups, e.g. assets
     * @return array<string, int> written, skipped, backed_up, bytes
     */
    private function copyTree(string $source, string $destRoot, string $backupSegment = ''): array
    {
        $stats = ['written' => 0, 'skipped' => 0, 'backed_up' => 0, 'bytes' => 0];

        $source   = rtrim(str_replace('\\', '/', $source), '/');
        $destRoot = rtrim(str_replace('\\', '/', $destRoot), '/');
        if (!is_dir($source) || $destRoot === '') {
            return $stats;
        }

        // Сегмент пути для резервных копий / The path segment for the backups
        $backupSegment = trim(str_replace('\\', '/', $backupSegment), '/');

        // Каталог резервных копий на этот запуск / The backup directory for this run
        $backupBase = rtrim((string) ($this->config['paths']['work'] ?? ''), '/')
            . '/backup/' . gmdate('Ymd-His');

        // Сегмент assets сохраняется в резервной копии: backup/YYYYmmdd-HHMMSS/assets/...
        // The assets segment is kept in the backup: backup/YYYYmmdd-HHMMSS/assets/...
        if ($backupSegment !== '') {
            $backupBase .= '/' . $backupSegment;
        }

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
        $previousMode      = $this->currentSqlMode();
        $stats['sql_mode'] = $previousMode ?? '';
        $applied           = false;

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

            // Тип определяем по дескриптору и очищаем от лишних символов (запятых, пробелов)
            // Determine the element type from the descriptor and strip extra punctuation (commas, spaces)
            $rawType = strtolower(trim((string) ($descriptor['type'] ?? ''), " \t\n\r\0\x0B,;:|"));
            $type = match ($rawType) {
                'snippet', 'snippets'   => 'snippet',
                'plugin', 'plugins'     => 'plugin',
                'module', 'modules'     => 'module',
                'chunk', 'chunks'       => 'chunk',
                'tv', 'tvs', 'tmplvar', 'tmplvars' => 'tv',
                default                 => '',
            };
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

        // Категория менеджера: id из таблицы categories / The manager category: an id from the categories table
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
            $this->warn('Таблица элемента не найдена или недоступна / '
                . 'The element table is missing or unavailable: ' . $tableName);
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
     * Имя таблицы категорий / The category table name.
     *
     * @return string Имя таблицы без префикса или пустая строка / The unprefixed table name or an empty string
     */
    private function categoryTableName(): string
    {
        // Повторное определение не нужно / A second resolution is unnecessary
        if ($this->categoryTableCache !== null) {
            return $this->categoryTableCache;
        }

        $this->categoryTableCache = '';

        foreach (self::CATEGORY_TABLES as $candidate) {
            if ($this->tableColumns($candidate) !== []) {
                $this->categoryTableCache = $candidate;
                break;
            }
        }

        if ($this->categoryTableCache === '') {
            $this->warn('Таблица категорий не найдена / The category table was not found: categories');
        } elseif ($this->categoryTableCache !== self::CATEGORY_TABLES[0]) {
            $this->warn('Используется нестандартная таблица категорий / '
                . 'A non-standard category table is used: ' . $this->categoryTableCache);
        }

        return $this->categoryTableCache;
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

        // Фактическое имя таблицы категорий / The actual category table name
        $tableName = $this->categoryTableName();
        if ($tableName === '') {
            return 0;
        }

        $table   = $this->table($tableName);
        $columns = $this->tableColumns($tableName);

        // Колонки обязательны: id и category / Both columns are mandatory: id and category
        if (!in_array('id', $columns, true) || !in_array('category', $columns, true)) {
            $this->warn('Схема таблицы категорий не соответствует ядру / '
                . 'The category table schema does not match the core: ' . $tableName);
            return 0;
        }

        // Существующая категория / An existing category
        $existing = (int) ($this->dbValue(
            'SELECT id FROM ' . $table . ' WHERE category = ' . $this->quote($name) . ' LIMIT 1'
        ) ?? 0);

        if ($existing > 0) {
            return $existing;
        }

        // Новая категория: заполняем только существующие колонки / A new category: only existing columns are filled
        $insertColumns = ['category' => $name];
        if (in_array('rank', $columns, true)) {
            $insertColumns['rank'] = 0;
        }

        $names  = [];
        $values = [];
        foreach ($insertColumns as $column => $value) {
            $names[]  = '`' . $column . '`';
            $values[] = $this->quoteSqlValue($value);
        }

        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';

        if (!$this->execRaw($sql)) {
            $this->warn('Категория не создана / The category was not created: ' . $name . ' — ' . $this->dbError());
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
     * Имя колонки ID события в таблице привязки / The event id column name in the binding table.
     *
     * В ядре Evolution CMS 1.4.37 это `evtid`; вариант `eventid` поддерживается
     * только для форков и старых дампов.
     * In the Evolution CMS 1.4.37 core this is `evtid`; the `eventid` variant is
     * supported for forks and older dumps only.
     *
     * @return string Пустая строка, если колонки нет / An empty string when the column is missing
     */
    private function eventIdColumn(): string
    {
        $columns = $this->tableColumns(self::PLUGIN_EVENTS_TABLE);
        if ($columns === []) {
            return '';
        }

        foreach (self::EVENT_ID_COLUMNS as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Привязать события к плагину / Bind events to a plugin.
     *
     * Имена событий живут в `system_eventnames` (id, name, service, groupname),
     * привязка — в `site_plugin_events` (pluginid, evtid, priority).
     * Первичный ключ таблицы привязки — пара (pluginid, evtid), поэтому наличие
     * проверяется до INSERT, иначе MySQL вернёт Duplicate entry.
     * The event names live in `system_eventnames` (id, name, service, groupname),
     * the bindings live in `site_plugin_events` (pluginid, evtid, priority).
     * The binding table primary key is the (pluginid, evtid) pair, so existence is
     * checked before the INSERT, otherwise MySQL returns Duplicate entry.
     *
     * @param  int                $pluginId Идентификатор плагина / The plugin id
     * @param  array<int, string> $events   Имена событий / Event names
     * @return array<int, string>            Привязанные события / The bound events
     */
    private function bindPluginEvents(int $pluginId, array $events): array
    {
        $bound = [];

        // Плагин обязан иметь корректный id / The plugin must have a valid id
        if ($pluginId <= 0) {
            $this->warn('Некорректный id плагина, привязка событий пропущена / '
                . 'Invalid plugin id, event binding was skipped: ' . $pluginId);
            return $bound;
        }

        $eventsTable = $this->table(self::PLUGIN_EVENTS_TABLE);
        $systemTable = $this->table(self::EVENTS_TABLE);

        if ($eventsTable === '' || $systemTable === '') {
            $this->warn('Таблицы событий недоступны, привязка пропущена. / '
                . 'The event tables are unavailable, binding was skipped.');
            return $bound;
        }

        $eventColumns  = $this->tableColumns(self::PLUGIN_EVENTS_TABLE);
        $systemColumns = $this->tableColumns(self::EVENTS_TABLE);

        if ($eventColumns === [] || $systemColumns === []) {
            $this->warn('Схема таблиц событий недоступна, привязка пропущена / '
                . 'The event table schema is unavailable, binding was skipped: '
                . self::PLUGIN_EVENTS_TABLE . ', ' . self::EVENTS_TABLE);
            return $bound;
        }

        // Колонка ID события: в ядре evtid / The event id column: evtid in the core
        $eventIdColumn = $this->eventIdColumn();
        if ($eventIdColumn === '') {
            $this->warn('В ' . self::PLUGIN_EVENTS_TABLE . ' нет колонки evtid / '
                . 'The evtid column is missing in ' . self::PLUGIN_EVENTS_TABLE);
            return $bound;
        }

        // Имя события обязательно в таблице имён / The event name is required in the names table
        if (!in_array('name', $systemColumns, true)) {
            $this->warn('Нет колонки name в ' . self::EVENTS_TABLE . ' / '
                . 'The name column is missing in ' . self::EVENTS_TABLE);
            return $bound;
        }

        // Колонка pluginid обязательна в привязке / The pluginid column is mandatory in the binding table
        if (!in_array('pluginid', $eventColumns, true)) {
            $this->warn('В ' . self::PLUGIN_EVENTS_TABLE . ' нет колонки pluginid / '
                . 'The pluginid column is missing in ' . self::PLUGIN_EVENTS_TABLE);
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
                // Заполняем только существующие колонки: в ядре это name,
                // service и groupname; последние две имеют значения по умолчанию.
                // Only existing columns are filled: in the core these are name,
                // service and groupname; the latter two have default values.
                $insertColumns = ['name' => $event];

                if (in_array('service', $systemColumns, true)) {
                    $insertColumns['service'] = 1;
                }
                if (in_array('groupname', $systemColumns, true)) {
                    $insertColumns['groupname'] = '';
                }

                $insertColumns = array_intersect_key($insertColumns, array_flip($systemColumns));

                $names  = [];
                $values = [];
                foreach ($insertColumns as $column => $value) {
                    $names[]  = '`' . $column . '`';
                    $values[] = $this->quoteSqlValue($value);
                }

                $sql = 'INSERT INTO ' . $systemTable
                    . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';

                if (!$this->execRaw($sql)) {
                    $this->warn('Событие не создано / The event was not created: ' . $event . ' — ' . $this->dbError());
                    continue;
                }

                $eventId = $this->lastInsertId();
            }

            if ($eventId <= 0) {
                $this->warn('Не удалось получить id события / Cannot resolve the event id: ' . $event);
                continue;
            }

            // Уже привязано? Проверка ДО вставки: первичный ключ (pluginid, evtid)
            // Already bound? The check runs BEFORE the insert: the primary key is (pluginid, evtid)
            $alreadyBound = $this->dbValue(
                'SELECT pluginid FROM ' . $eventsTable
                . ' WHERE pluginid = ' . $pluginId
                . ' AND `' . $eventIdColumn . '` = ' . $eventId
                . ' LIMIT 1'
            );

            if ($alreadyBound !== null && $alreadyBound !== false) {
                $bound[] = $event;
                continue;
            }

            // Новая привязка / A new binding
            $row = [
                'pluginid'     => $pluginId,
                $eventIdColumn => $eventId,
            ];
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

            $sql = 'INSERT INTO ' . $eventsTable
                . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';

            if ($this->execRaw($sql)) {
                $bound[] = $event;
                continue;
            }

            // Дубль мог появиться между проверкой и вставкой — это не ошибка
            // A duplicate could appear between the check and the insert — not an error
            $errorText = $this->dbError();
            if (stripos($errorText, 'Duplicate entry') !== false) {
                $bound[] = $event;
                continue;
            }

            $this->warn('Событие не привязано / The event was not bound: ' . $event . ' — ' . $errorText);
        }

        return $bound;
    }

    // -----------------------------------------------------------------------
    // Работа с БД через штатный $modx->db / DB access through the native $modx->db
    // -----------------------------------------------------------------------

    /**
     * Полное имя таблицы с префиксом / The full table name with the prefix.
     *
     * @param  string $name Имя таблицы без префикса / The table name without the prefix
     * @return string       Пустая строка, если имя не задано / An empty string when the name is empty
     */
    private function table(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        // Штатный метод ядра: добавляет префикс и, при необходимости, имя базы
        // The native core method: appends the prefix and, when needed, the database name
        $full = $this->modx->getFullTableName($name);
        if (!is_string($full)) {
            return '';
        }

        return trim($full);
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
        // Штатный escape DBAPI Evo / The native Evo DBAPI escape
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

        if (array_key_exists($key, $this->columnsCache)) {
            return $this->columnsCache[$key];
        }

        $table   = $this->table($tableName);
        $columns = [];

        if ($table !== '') {
            $result = @$this->modx->db->query('SHOW COLUMNS FROM ' . $table);
            if (is_array($result) || is_object($result)) {
                while ($row = $this->modx->db->getRow($result)) {
                    if (is_array($row) && isset($row['Field'])) {
                        $columns[] = (string) $row['Field'];
                    }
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

    /**
     * Удалить каталог, если он пуст / Remove a directory when it is empty.
     *
     * Используется после уборки временных файлов: каталог tmp/YYYYMMDD
     * больше не нужен, если в нём ничего не осталось.
     * Used after the temporary files are removed: the tmp/YYYYMMDD directory
     * is not needed any more when nothing is left inside.
     *
     * @param  string $dir Каталог / The directory
     * @return void
     */
    private function removeEmptyDir(string $dir): void
    {
        $dir = rtrim(str_replace('\\', '/', $dir), '/');
        if ($dir === '' || !is_dir($dir) || is_link($dir)) {
            return;
        }

        $items = @scandir($dir);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item !== '.' && $item !== '..') {
                // Каталог не пуст, трогать нельзя / The directory is not empty, leave it alone
                return;
            }
        }

        @rmdir($dir);
    }

    // -----------------------------------------------------------------------
    // Сборщик мусора рабочего хранилища / The work storage garbage collector
    // -----------------------------------------------------------------------

    /**
     * Лёгкий сборщик мусора рабочего хранилища / A light garbage collector for the work storage.
     *
     * Чистит два места:
     *  1) paths['tmp'] — любые подкаталоги и файлы старше 1 суток (следы прерванных установок,
     *     включая каталоги unpack-* и каталоги дат tmp/YYYYMMDD);
     *  2) paths['work'] . '/backup' — подкаталоги резервных копий старше
     *     backup_ttl_days дней (по умолчанию 14), чтобы бэкапы не забивали диск хостинга.
     *
     * It cleans two locations:
     *  1) paths['tmp'] — any subdirectories and files older than 1 day (traces of interrupted
     *     installations, including unpack-* and the tmp/YYYYMMDD date directories);
     *  2) paths['work'] . '/backup' — backup subdirectories older than
     *     backup_ttl_days days (14 by default), so backups do not fill the hosting disk.
     *
     * Метод вызывается в начале installFromZip(), перед распаковкой архива.
     * The method is called at the start of installFromZip(), before the archive extraction.
     *
     * @return void
     */
    private function cleanupWorkStorage(): void
    {
        // Уборка не должна ломать установку / The cleanup must not break the installation
        try {
            $now = time();

            // 1. Временные файлы старше суток / The temporary files older than one day
            $tmpRoot = rtrim(
                str_replace('\\', '/', (string) ($this->config['paths']['tmp'] ?? (MODX_BASE_PATH . 'assets/modules/store/work/tmp/'))),
                '/'
            );

            if ($tmpRoot !== '' && is_dir($tmpRoot)) {
                $items = @scandir($tmpRoot);

                foreach (is_array($items) ? $items : [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }

                    $path  = $tmpRoot . '/' . $item;
                    $mtime = @filemtime($path);

                    // Файл моложе суток или время не прочиталось — не трогаем
                    // The file is younger than one day or the time is unreadable — leave it alone
                    if ($mtime === false || ($now - (int) $mtime) < self::TMP_TTL_SECONDS) {
                        continue;
                    }

                    // Символические ссылки не поддерживаются / Symlinks are not supported
                    if (is_link($path)) {
                        @unlink($path);
                        continue;
                    }

                    if (is_dir($path)) {
                        $this->removeDir($path);
                        continue;
                    }

                    @unlink($path);
                }
            }

            // 2. Резервные копии старше TTL / The backups older than the TTL
            $ttlDays = max(1, (int) ($this->installConfig['backup_ttl_days'] ?? self::BACKUP_TTL_DAYS));

            $workRoot   = rtrim(str_replace('\\', '/', (string) ($this->config['paths']['work'] ?? '')), '/');
            $backupRoot = $workRoot !== '' ? $workRoot . '/backup' : '';

            if ($backupRoot !== '' && is_dir($backupRoot)) {
                $items = @scandir($backupRoot);

                foreach (is_array($items) ? $items : [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }

                    $path = $backupRoot . '/' . $item;

                    // Бэкап — это каталог, отдельные файлы не трогаем
                    // A backup is a directory, standalone files are left alone
                    if (!is_dir($path) || is_link($path)) {
                        continue;
                    }

                    $mtime = @filemtime($path);
                    if ($mtime === false || ($now - (int) $mtime) < ($ttlDays * 86400)) {
                        continue;
                    }

                    $this->removeDir($path);
                }
            }
        } catch (Throwable $error) {
            // Ошибка уборки не должна прерывать установку / A cleanup error must not interrupt the installation
            $this->warn('Ошибка очистки рабочего каталога / The work storage cleanup failed: ' . $error->getMessage());
        }
    }
}