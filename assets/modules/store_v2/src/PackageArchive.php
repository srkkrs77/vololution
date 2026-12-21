<?php
/**
 * VoloLution Store — разбор и распаковка ZIP-пакета / ZIP package inspection and extraction.
 *
 * Отвечает за всё, что связано с архивом пакета: проверку файла, определение
 * реальной структуры VoloLution / Evolution CMS (`assets/` + `install/`,
 * допускается одна общая папка-обёртка), жёсткую защиту от Zip Slip,
 * извлечение файлов и чтение метаданных пакета из дескрипторов `.tpl`.
 * Handles everything archive-related: file validation, detection of the real
 * VoloLution / Evolution CMS layout (`assets/` + `install/`, a single wrapping
 * folder is tolerated), hard Zip Slip protection, file extraction and reading
 * the package metadata from `.tpl` descriptors.
 *
 * Структура пакета, которую поддерживает класс:
 * The package layout supported by the class:
 *   archive.zip
 *   ├── assets/     ← копируется в корень сайта / copied into the site root
 *   └── install/    ← дескрипторы .tpl, SQL, служебные файлы / descriptors, SQL, service files
 *
 * Допустимый вариант с обёрткой (совместимость со старым установщиком Evo 1.4):
 * The tolerated wrapped variant (compatibility with the legacy Evo 1.4 installer):
 *   archive.zip
 *   └── <любое_имя>/
 *       ├── assets/
 *       └── install/
 *
 * Защита от Zip Slip реализована в три слоя:
 * Zip Slip protection is implemented in three layers:
 *  1. нормализация и валидация каждого пути до распаковки;
 *     normalisation and validation of every path before extraction;
 *  2. запрет абсолютных путей, дисков, `..`, null-байтов и запрещённых шаблонов;
 *     rejection of absolute paths, drive letters, `..`, null bytes and blocked patterns;
 *  3. проверка realpath каталога-назначения уже на диске.
 *     realpath verification of the destination directory on disk.
 *
 * @package  Vololution\Store
 * @version  2.0.0
 */

declare(strict_types=1);

namespace Vololution\Store;

// Стандартные классы PHP / Standard PHP classes
use JsonException;
use Throwable;
use ZipArchive;

/**
 * Проверка и распаковка ZIP-пакета / ZIP package validation and extraction.
 *
 * Типовой сценарий установщика / Typical installer scenario:
 *   $archive = new PackageArchive($config);
 *   $archive->open($zipPath);
 *   $identity = $archive->identity();          // id, version, type, source
 *   $archive->extractTo($tmpDir, ['overwrite' => true]);
 */
class PackageArchive
{
    // -----------------------------------------------------------------------
    // Константы / Constants
    // -----------------------------------------------------------------------

    /** Маркер начала дескриптора Evo, если конфигурация его не задала / The Evo descriptor marker used as a fallback */
    private const DEFAULT_MARKER = '//<?php';

    /** Максимальный размер читаемого дескриптора, байт / Maximum size of a descriptor read, bytes */
    private const MAX_DESCRIPTOR_BYTES = 262144;

    /** Unix-код типа файла для символической ссылки / Unix file type code for a symbolic link */
    private const S_IFLNK = 0xA000;

    /** Код ОС Unix в ZipArchive / The Unix OS code inside ZipArchive */
    private const OPSYS_UNIX = 3;

    /** Порядок предпочтения типов при выборе главного дескриптора / Type preference order for the primary descriptor */
    private const TYPE_PRIORITY = ['module', 'plugin', 'snippet', 'template', 'chunk', 'tv'];

    // -----------------------------------------------------------------------
    // Состояние / State
    // -----------------------------------------------------------------------

    /** Секция package конфигурации / The package config section */
    private array $config = [];

    /** Секция security конфигурации / The security config section */
    private array $security = [];

    /** Путь к ZIP-файлу / The ZIP file path */
    private string $zipPath = '';

    /** Открытый архив / The opened archive */
    private ?ZipArchive $zip = null;

    /** Префикс общей папки-обёртки, например `backup/` / Wrapper folder prefix, e.g. `backup/` */
    private string $rootPrefix = '';

    /**
     * Нормализованные записи архива / Normalised archive entries.
     *
     * @var array<int, array{index: int, name: string, rel: string, is_dir: bool, size: int}>
     */
    private array $entries = [];

    /**
     * Замечания по архиву / Archive remarks.
     *
     * @var array<int, string>
     */
    private array $issues = [];

    /** Файл уже открыт и проверен / The file has already been opened and validated */
    private bool $opened = false;

    /**
     * Кэш разобранных дескрипторов / Cache of parsed descriptors.
     *
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $descriptorsCache = null;

    // -----------------------------------------------------------------------
    // Конструктор и деструктор / Constructor and destructor
    // -----------------------------------------------------------------------

    /**
     * @param array<string, mixed> $config Полная конфигурация модуля / The full module configuration
     */
    public function __construct(array $config)
    {
        // Нужны секции package и security / The package and security sections are relevant
        $this->config   = (array) ($config['package'] ?? []);
        $this->security = (array) ($config['security'] ?? []);
    }

    /**
     * Закрыть архив при уничтожении объекта / Close the archive when the object is destroyed.
     *
     * @return void
     */
    public function __destruct()
    {
        $this->close();
    }

    // -----------------------------------------------------------------------
    // Открытие и проверка / Opening and validation
    // -----------------------------------------------------------------------

    /**
     * Открыть и проверить ZIP-архив / Open and validate the ZIP archive.
     *
     * Проверяет существование файла, расширение, размер, магические байты,
     * количество записей и структуру пакета. При любой проблеме бросает
     * StoreException с безопасным текстом.
     * Validates the file existence, extension, size, magic bytes, entry count
     * and the package layout. Throws StoreException with a safe message on any
     * problem.
     *
     * @param  string $zipPath Путь к ZIP-файлу / Path to the ZIP file
     * @return self
     */
    public function open(string $zipPath): self
    {
        // Закрываем предыдущий архив, если он был / Close the previous archive when present
        $this->close();

        $this->zipPath   = $zipPath;
        $this->rootPrefix = '';
        $this->entries   = [];
        $this->issues    = [];
        $this->descriptorsCache = null;

        // Расширение ZipArchive обязательно / The ZipArchive extension is mandatory
        if (!class_exists(ZipArchive::class)) {
            throw StoreException::archive(
                'Расширение ZIP не установлено. / The ZIP extension is not installed.',
                ['stage' => 'open']
            );
        }

        // Файл должен существовать и быть читаемым / The file must exist and be readable
        if ($zipPath === '' || !is_file($zipPath) || !is_readable($zipPath)) {
            throw StoreException::archive(
                'Файл архива не найден или недоступен для чтения. / The archive file is missing or unreadable.',
                ['stage' => 'open', 'file' => basename($zipPath)]
            );
        }

        // Расширение: только из разрешённого списка / Extension: only from the allowed list
        $extension = strtolower((string) pathinfo($zipPath, PATHINFO_EXTENSION));
        $allowedExt = array_map('strtolower', (array) ($this->config['allowed_ext'] ?? ['zip']));
        if (!in_array($extension, $allowedExt, true)) {
            throw StoreException::archive(
                'Недопустимое расширение архива. / The archive extension is not allowed: ' . $extension,
                ['stage' => 'open', 'expected' => $allowedExt]
            );
        }

        // Ограничение размера / Size limit
        $maxBytes = max(1024, (int) ($this->config['max_zip_bytes'] ?? 67108864));
        $fileSize = (int) @filesize($zipPath);
        if ($fileSize <= 0) {
            throw StoreException::archive(
                'Архив пуст. / The archive is empty.',
                ['stage' => 'open']
            );
        }
        if ($fileSize > $maxBytes) {
            throw StoreException::archive(
                'Архив превышает допустимый размер. / The archive exceeds the allowed size.',
                ['stage' => 'open', 'size' => $fileSize, 'limit' => $maxBytes]
            );
        }

        // Магические байты ZIP: PK\x03\x04 (или PK\x05\x06 для пустого каталога)
        // ZIP magic bytes: PK\x03\x04 (or PK\x05\x06 for an empty catalogue)
        $header = (string) @file_get_contents($zipPath, false, null, 0, 4);
        if (strncmp($header, "PK\x03\x04", 4) !== 0 && strncmp($header, "PK\x05\x06", 4) !== 0) {
            throw StoreException::archive(
                'Файл не является ZIP-архивом. / The file is not a ZIP archive.',
                ['stage' => 'open']
            );
        }

        // Открываем архив / Open the archive
        $zip = new ZipArchive();
        $result = $zip->open($zipPath, ZipArchive::RDONLY);
        if ($result !== true) {
            throw StoreException::archive(
                'Не удалось открыть ZIP-архив (код ' . (int) $result . '). / Cannot open the ZIP archive (code ' . (int) $result . ').',
                ['stage' => 'open']
            );
        }
        $this->zip = $zip;

        // Ограничение количества записей / Entry count limit
        $maxFiles = max(1, (int) ($this->config['max_unpack_files'] ?? 10000));
        if ($zip->numFiles <= 0) {
            $this->close();
            throw StoreException::archive(
                'Архив не содержит файлов. / The archive contains no files.',
                ['stage' => 'open']
            );
        }
        if ($zip->numFiles > $maxFiles) {
            $this->close();
            throw StoreException::archive(
                'Слишком много файлов в архиве. / Too many files inside the archive.',
                ['stage' => 'open', 'files' => $zip->numFiles, 'limit' => $maxFiles]
            );
        }

        // Нормализация записей и определение структуры / Entry normalisation and layout detection
        $this->readEntries();
        $this->detectRootPrefix();

        $this->opened = true;

        return $this;
    }

    /**
     * Закрыть архив / Close the archive.
     *
     * @return void
     */
    public function close(): void
    {
        if ($this->zip instanceof ZipArchive) {
            @$this->zip->close();
        }

        $this->zip    = null;
        $this->opened = false;
    }

    // -----------------------------------------------------------------------
    // Чтение записей / Reading the entries
    // -----------------------------------------------------------------------

    /**
     * Прочитать и нормализовать записи архива / Read and normalise the archive entries.
     *
     * @return void
     */
    private function readEntries(): void
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return;
        }

        $this->entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (!is_string($name) || $name === '') {
                continue;
            }

            // Символические ссылки не поддерживаются никогда / Symbolic links are never supported
            if ($this->isSymlink($index)) {
                $this->issues[] = 'Символическая ссылка пропущена / A symbolic link was skipped: ' . $name;
                continue;
            }

            // Служебный мусор macOS / macOS service junk
            if (str_starts_with($name, '__MACOSX/') || basename($name) === '.DS_Store') {
                continue;
            }

            // Приводим разделители к прямому слешу / Normalise the separators to a forward slash
            $normalised = str_replace('\\', '/', $name);
            $isDir = str_ends_with($normalised, '/');

            $this->entries[] = [
                'index'  => $index,
                'name'   => $name,
                'rel'    => $normalised,
                'is_dir' => $isDir,
                'size'   => $isDir ? 0 : (int) $zip->getSizeIndex($index),
            ];
        }
    }

    /**
     * Является ли запись символической ссылкой / Whether the entry is a symbolic link.
     *
     * @param  int  $index Индекс записи / Entry index
     * @return bool
     */
    private function isSymlink(int $index): bool
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return false;
        }

        $opsys = 0;
        $attr  = 0;

        // Атрибуты доступны не для всех архивов / The attributes are not available for every archive
        if (!$zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }

        // Проверяем только Unix-атрибуты / Only Unix attributes are checked
        if ($opsys !== self::OPSYS_UNIX) {
            return false;
        }

        // Старшие биты содержат тип файла / The high bits contain the file type
        return (($attr >> 16) & 0xF000) === self::S_IFLNK;
    }

    /**
     * Определить префикс общей папки-обёртки / Detect the wrapper folder prefix.
     *
     * Вариант А (VoloLution Store): `assets/` и `install/` лежат в корне ZIP.
     * Вариант Б (старый установщик Evo): единственная папка-обёртка, внутри неё
     * лежат `assets/` и `install/`.
     * Variant A (VoloLution Store): `assets/` and `install/` sit in the ZIP root.
     * Variant B (the legacy Evo installer): a single wrapper folder containing
     * `assets/` and `install/`.
     *
     * @return void
     */
    private function detectRootPrefix(): void
    {
        $allowedRoots = array_map(
            static fn(string $root): string => strtolower(trim($root, '/')),
            (array) ($this->config['allowed_roots'] ?? ['assets', 'install'])
        );

        // Верхний уровень: первый сегмент каждого пути / Top level: the first segment of every path
        $topLevels = [];
        foreach ($this->entries as $entry) {
            $segments = explode('/', trim($entry['rel'], '/'));
            $first = strtolower((string) ($segments[0] ?? ''));
            if ($first !== '') {
                $topLevels[$first] = true;
            }
        }

        // Есть ли нужные каталоги прямо в корне / Whether the required directories sit in the root
        $hasRootDir = false;
        foreach ($allowedRoots as $root) {
            if (isset($topLevels[$root])) {
                $hasRootDir = true;
                break;
            }
        }

        // Вариант А: корень уже правильный / Variant A: the root is already correct
        if ($hasRootDir) {
            $this->rootPrefix = '';
            return;
        }

        // Вариант Б: ровно одна обёртка / Variant B: exactly one wrapper
        if (count($topLevels) === 1) {
            $wrapper = (string) array_key_first($topLevels);

            // Обёртка не должна совпадать с корневым каталогом / The wrapper must not be one of the root directories
            if ($wrapper !== '' && !in_array($wrapper, $allowedRoots, true)) {
                // Проверяем, что внутри обёртки есть assets или install
                // Verify that the wrapper contains assets or install inside
                $innerFound = false;
                foreach ($this->entries as $entry) {
                    $segments = explode('/', trim($entry['rel'], '/'));
                    if (strtolower((string) ($segments[0] ?? '')) !== $wrapper) {
                        continue;
                    }
                    $second = strtolower((string) ($segments[1] ?? ''));
                    if (in_array($second, $allowedRoots, true)) {
                        $innerFound = true;
                        break;
                    }
                }

                if ($innerFound) {
                    $this->rootPrefix = $wrapper . '/';
                    $this->issues[] = 'Обнаружена общая папка-обёртка / A wrapping folder was detected: ' . $wrapper;
                    return;
                }
            }
        }

        // Структура не распознана / The layout is not recognised
        throw StoreException::archive(
            'Структура архива не соответствует формату пакета: ожидаются каталоги assets/ и install/. / '
            . 'The archive layout does not match the package format: assets/ and install/ are expected.',
            ['stage' => 'structure', 'top_level' => array_keys($topLevels)]
        );
    }

    // -----------------------------------------------------------------------
    // Валидация путей / Path validation
    // -----------------------------------------------------------------------

    /**
     * Нормализовать и проверить относительный путь / Normalise and validate a relative path.
     *
     * Возвращает безопасный относительный путь без префикса-обёртки либо null,
     * если путь недопустим.
     * Returns a safe relative path without the wrapper prefix, or null when the
     * path is not acceptable.
     *
     * @param  string $rawPath Исходный путь из архива / The raw path from the archive
     * @return string|null
     */
    public function normalisePath(string $rawPath): ?string
    {
        // Пустой путь и null-байты недопустимы / An empty path and null bytes are not acceptable
        if ($rawPath === '' || str_contains($rawPath, "\0")) {
            return null;
        }

        // Обратные слеши приводим к прямым / Convert backslashes to forward slashes
        $path = str_replace('\\', '/', $rawPath);

        // Снимаем префикс-обёртку / Strip the wrapper prefix
        if ($this->rootPrefix !== '') {
            if (!str_starts_with($path, $this->rootPrefix)) {
                return null;
            }
            $path = substr($path, strlen($this->rootPrefix));
        }

        // Абсолютный путь запрещён / An absolute path is forbidden
        if (str_starts_with($path, '/')) {
            return null;
        }

        // Буква диска Windows запрещена / A Windows drive letter is forbidden
        if (preg_match('/^[A-Za-z]:/', $path) === 1) {
            return null;
        }

        // Путь с протоколом запрещён / A scheme-like path is forbidden
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path) === 1) {
            return null;
        }

        // Разбираем на сегменты / Split into segments
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            // Пустые сегменты и «текущий каталог» отбрасываем / Drop empty segments and the current directory
            if ($segment === '' || $segment === '.') {
                continue;
            }

            // Выход вверх запрещён — это и есть Zip Slip / Going up is forbidden — this is exactly Zip Slip
            if ($segment === '..') {
                return null;
            }

            $segments[] = $segment;
        }

        if ($segments === []) {
            return null;
        }

        $safePath = implode('/', $segments);

        // Запрещённые шаблоны из конфигурации / The blocked patterns from the configuration
        $blocked = (array) ($this->security['blocked_path_patterns'] ?? []);
        foreach ($blocked as $pattern) {
            if (!is_string($pattern) || $pattern === '') {
                continue;
            }
            if (@preg_match($pattern, $safePath) === 1) {
                return null;
            }
        }

        return $safePath;
    }

    /**
     * Проверить, что целевой путь находится внутри базового каталога / Verify the target path stays inside the base directory.
     *
     * Третий слой защиты от Zip Slip: проверка уже по файловой системе,
     * включая символические ссылки на диске.
     * The third Zip Slip layer: verification against the file system,
     * including symlinks that exist on disk.
     *
     * @param  string $baseDir Базовый каталог / The base directory
     * @param  string $target  Целевой путь / The target path
     * @return bool
     */
    public function assertWithin(string $baseDir, string $target): bool
    {
        // Нормализация разделителей / Separator normalisation
        $baseNorm   = $this->normaliseFsPath($baseDir);
        $targetNorm = $this->normaliseFsPath($target);

        if ($baseNorm === '' || $targetNorm === '') {
            return false;
        }

        // Простая строковая проверка префикса / A simple string prefix check
        if ($targetNorm !== $baseNorm && !str_starts_with($targetNorm, $baseNorm . '/')) {
            return false;
        }

        // Каталог-назначение уже существует — сверяем realpath
        // The destination directory already exists — compare the realpath
        $targetDir = dirname($target);
        if (is_dir($targetDir)) {
            $realBase   = @realpath($baseDir);
            $realTarget = @realpath($targetDir);

            if ($realBase === false || $realTarget === false) {
                return false;
            }

            $realBase   = $this->normaliseFsPath($realBase);
            $realTarget = $this->normaliseFsPath($realTarget);

            if ($realTarget !== $realBase && !str_starts_with($realTarget, $realBase . '/')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Нормализовать путь файловой системы / Normalise a file system path.
     *
     * @param  string $path Исходный путь / The raw path
     * @return string
     */
    private function normaliseFsPath(string $path): string
    {
        // Прямые слеши и без завершающего слеша / Forward slashes without a trailing slash
        $path = str_replace('\\', '/', $path);

        // Схлопываем повторные слеши, не трогая протокол / Collapse duplicate slashes without touching a scheme
        $path = (string) preg_replace('#(?<!:)//+#', '/', $path);

        return rtrim($path, '/');
    }

    // -----------------------------------------------------------------------
    // Информация об архиве / Archive information
    // -----------------------------------------------------------------------

    /**
     * Префикс папки-обёртки / The wrapper folder prefix.
     *
     * @return string Пустая строка, если обёртки нет / An empty string when there is no wrapper
     */
    public function rootPrefix(): string
    {
        return $this->rootPrefix;
    }

    /**
     * Замечания по архиву / Archive remarks.
     *
     * @return array<int, string>
     */
    public function issues(): array
    {
        return $this->issues;
    }

    /**
     * Список файлов пакета относительно корня / The list of package files relative to the root.
     *
     * Служебный каталог install/ включается: установщику нужны дескрипторы.
     * The service install/ directory is included: the installer needs the descriptors.
     *
     * @return array<int, string>
     */
    public function files(): array
    {
        $files = [];
        foreach ($this->entries as $entry) {
            if ($entry['is_dir']) {
                continue;
            }
            $rel = $this->normalisePath($entry['rel']);
            if ($rel !== null) {
                $files[] = $rel;
            }
        }

        return $files;
    }

    /**
     * Есть ли в пакете каталог верхнего уровня / Whether the package contains a top-level directory.
     *
     * @param  string $dir Имя каталога, например assets / The directory name, e.g. assets
     * @return bool
     */
    public function hasRootDir(string $dir): bool
    {
        $needle = strtolower(trim($dir, '/'));

        foreach ($this->entries as $entry) {
            $rel = $this->normalisePath($entry['rel']);
            if ($rel === null) {
                continue;
            }
            if (strtolower((string) explode('/', $rel)[0]) === $needle) {
                return true;
            }
        }

        return false;
    }

    /**
     * Сводка по структуре пакета / Summary of the package layout.
     *
     * @return array<string, mixed>
     */
    public function structure(): array
    {
        $files = $this->files();
        $bytes = 0;
        foreach ($this->entries as $entry) {
            $bytes += (int) $entry['size'];
        }

        return [
            'root_prefix' => $this->rootPrefix,
            'has_assets'  => $this->hasRootDir((string) ($this->config['assets_dir'] ?? 'assets')),
            'has_install' => $this->hasRootDir(rtrim((string) ($this->config['install_dir'] ?? 'install'), '/')),
            'file_count'  => count($files),
            'total_bytes' => $bytes,
            'issues'      => $this->issues,
        ];
    }

    // -----------------------------------------------------------------------
    // Чтение содержимого / Reading the contents
    // -----------------------------------------------------------------------

    /**
     * Прочитать файл архива по относительному пути / Read an archive file by its relative path.
     *
     * @param  string $relPath Путь без префикса-обёртки / A path without the wrapper prefix
     * @param  int    $maxBytes Максимальный размер чтения / Maximum read size
     * @return string|null
     */
    public function readEntry(string $relPath, int $maxBytes = self::MAX_DESCRIPTOR_BYTES): ?string
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return null;
        }

        // Путь проверяем так же строго, как при распаковке / Validate the path as strictly as during extraction
        $safe = $this->normalisePath($relPath);
        if ($safe === null) {
            return null;
        }

        // Ищем исходное имя записи / Find the original entry name
        foreach ($this->entries as $entry) {
            if ($entry['is_dir']) {
                continue;
            }
            if ($this->normalisePath($entry['rel']) !== $safe) {
                continue;
            }

            // Ограничение размера до чтения / Size limit before reading
            if ($maxBytes > 0 && $entry['size'] > $maxBytes) {
                return null;
            }

            $content = $zip->getFromIndex($entry['index']);
            if (!is_string($content)) {
                return null;
            }

            // На всякий случай повторно ограничиваем размер / Enforce the limit once again
            if ($maxBytes > 0 && strlen($content) > $maxBytes) {
                return null;
            }

            return $content;
        }

        return null;
    }

    /**
     * Найти файл по относительному пути / Find a file by its relative path.
     *
     * @param  string $relPath Путь без префикса-обёртки / A path without the wrapper prefix
     * @return bool
     */
    public function hasEntry(string $relPath): bool
    {
        return $this->readEntry($relPath, 1) !== null;
    }

    // -----------------------------------------------------------------------
    // Дескрипторы пакета / Package descriptors
    // -----------------------------------------------------------------------

    /**
     * Каталоги дескрипторов из конфигурации / The descriptor directories from the configuration.
     *
     * @return array<int, string>
     */
    private function descriptorDirs(): array
    {
        $dirs = array_map(
            static fn(string $dir): string => trim(str_replace('\\', '/', $dir), '/'),
            (array) ($this->config['descriptor_dirs'] ?? [])
        );

        return array_values(array_filter($dirs, static fn(string $dir): bool => $dir !== ''));
    }

    /**
     * Разобрать все дескрипторы `.tpl` / Parse all `.tpl` descriptors.
     *
     * Дескриптор Evo — это PHP-файл расширения `.tpl`, который начинается строго
     * с `//<?php` (UTF-8 без BOM). Имя элемента берётся из заголовка PHPDoc,
     * версия — из `@version`, тип — из `@category`.
     * An Evo descriptor is a `.tpl` file starting strictly with `//<?php`
     * (UTF-8 without BOM). The element name comes from the PHPDoc title, the
     * version from `@version` and the type from `@category`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function descriptors(): array
    {
        // Повторный разбор не нужен / A second parse is unnecessary
        if ($this->descriptorsCache !== null) {
            return $this->descriptorsCache;
        }

        $this->descriptorsCache = [];

        foreach ($this->entries as $entry) {
            if ($entry['is_dir']) {
                continue;
            }

            $rel = $this->normalisePath($entry['rel']);
            if ($rel === null || !str_ends_with(strtolower($rel), '.tpl')) {
                continue;
            }

            // Дескрипторы ищем только в разрешённых каталогах install/
            // Descriptors are looked up inside the allowed install/ directories only
            $inDescriptorDir = false;
            foreach ($this->descriptorDirs() as $dir) {
                if (str_starts_with($rel, $dir . '/')) {
                    $inDescriptorDir = true;
                    break;
                }
            }

            if (!$inDescriptorDir) {
                continue;
            }

            $content = $this->readEntry($rel);
            if ($content === null) {
                $this->issues[] = 'Не удалось прочитать дескриптор / Cannot read the descriptor: ' . $rel;
                continue;
            }

            $parsed = $this->parseDescriptor($content, $rel);
            if ($parsed !== null) {
                $this->descriptorsCache[] = $parsed;
            }
        }

        return $this->descriptorsCache;
    }

    /**
     * Разобрать один дескриптор `/ Parse a single descriptor.
     *
     * @param  string $content Содержимое файла / File content
     * @param  string $relPath Относительный путь / Relative path
     * @return array<string, mixed>|null
     */
    private function parseDescriptor(string $content, string $relPath): ?array
    {
        // BOM в начале файла ломает маркер Evo / A BOM at the start breaks the Evo marker
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
            $this->issues[] = 'BOM в дескрипторе / BOM found in the descriptor: ' . $relPath;
        }

        // Маркер начала обязателен и без ведущих пробелов / The start marker is mandatory, without leading spaces
        $marker = (string) ($this->config['descriptor_marker'] ?? self::DEFAULT_MARKER);
        if (!str_starts_with($content, $marker)) {
            $this->issues[] = 'Маркер ' . $marker . ' не найден / Marker ' . $marker . ' was not found: ' . $relPath;
            return null;
        }

        // Берём только блок PHPDoc / Only the PHPDoc block is taken
        $header = '';
        $docStart = strpos($content, '/**');
        if ($docStart !== false) {
            $docEnd = strpos($content, '*/', $docStart);
            $header = $docEnd !== false
                ? substr($content, $docStart, $docEnd - $docStart)
                : substr($content, $docStart, 4096);
        }

        // Статус из @internal @disabled / Status from @internal @disabled
        $disabled = preg_match('/@disabled\s+1\b/i', $header) === 1;

        // Версия / The version
        $version = '';
        if (preg_match('/@version\s+([^\s*]+)/i', $header, $matches) === 1) {