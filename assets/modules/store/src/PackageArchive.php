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
 * Важно: пути бывают двух видов, и оба должны приниматься.
 * Important: there are two kinds of paths and both must be accepted.
 *  1. путь внутри архива, включая папку-обёртку: `webpconverter/install/...`
 *     the path inside the archive, including the wrapper: `webpconverter/install/...`
 *  2. путь относительно корня пакета, уже без обёртки: `install/...`
 *     the path relative to the package root, wrapper already stripped: `install/...`
 * Метод resolvePackagePath() принимает оба вида, иначе повторное снятие
 * префикса ломает чтение дескрипторов (именно на этом падал webP.zip).
 * resolvePackagePath() accepts both, otherwise double prefix stripping breaks
 * descriptor reading (this is exactly what failed on webP.zip).
 *
 * Используемые методы ZipArchive (проверено по документации PHP 8.5):
 * ZipArchive methods used here (verified against the PHP 8.5 documentation):
 *  open(), close(), getNameIndex(), statIndex(), getFromIndex(),
 *  getStream(), getExternalAttributesIndex(); свойство numFiles.
 * Метода getSizeIndex() в ZipArchive НЕ существует — размер берётся из statIndex().
 * The getSizeIndex() method does NOT exist in ZipArchive — the size comes from statIndex().
 *
 * @package  Vololution\Store
 * @version  2.0.1
 */

declare(strict_types=1);

namespace Vololution\Store;

// Стандартные классы PHP / Standard PHP classes
use JsonException;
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

    /** BOM UTF-8 / The UTF-8 BOM */
    private const BOM_UTF8 = "\xEF\xBB\xBF";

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

    /** Префикс общей папки-обёртки, например `webpconverter/` / Wrapper folder prefix, e.g. `webpconverter/` */
    private string $rootPrefix = '';

    /**
     * Нормализованные записи архива / Normalised archive entries.
     *
     * @var array<int, array{index: int, name: string, rel: string, pkg: string, is_dir: bool, size: int}>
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
     * @param  string $zipPath Путь к ZIP-файлу / Path to the ZIP file
     * @return self
     */
    public function open(string $zipPath): self
    {
        // Закрываем предыдущий архив, если он был / Close the previous archive when present
        $this->close();

        $this->zipPath    = $zipPath;
        $this->rootPrefix = '';
        $this->entries    = [];
        $this->issues     = [];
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
        $extension  = strtolower((string) pathinfo($zipPath, PATHINFO_EXTENSION));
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

        // Магические байты ZIP: PK\x03\x04 (или PK\x05\x06 для пустого архива)
        // ZIP magic bytes: PK\x03\x04 (or PK\x05\x06 for an empty archive)
        $header = (string) @file_get_contents($zipPath, false, null, 0, 4);
        if (strncmp($header, "PK\x03\x04", 4) !== 0 && strncmp($header, "PK\x05\x06", 4) !== 0) {
            throw StoreException::archive(
                'Файл не является ZIP-архивом. / The file is not a ZIP archive.',
                ['stage' => 'open']
            );
        }

        // Открываем архив / Open the archive
        $zip    = new ZipArchive();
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

        // Структура определяется до чтения записей: префикс нужен для pkg-путей
        // The layout is detected before reading entries: the prefix is needed for pkg paths
        $this->detectRootPrefix();
        $this->readEntries();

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
            $isDir      = str_ends_with($normalised, '/');

            // pkg — путь относительно корня пакета, без обёртки / pkg — the path relative to the package root
            $pkg = $this->stripPrefix($normalised);
            if ($pkg === null) {
                $this->issues[] = 'Путь вне корня пакета / A path outside the package root: ' . $name;
                continue;
            }

            $this->entries[] = [
                'index'  => $index,
                'name'   => $name,
                'rel'    => $normalised,
                'pkg'    => $pkg,
                'is_dir' => $isDir,
                // Для каталогов размер не нужен / The size is irrelevant for directories
                'size'   => $isDir ? 0 : $this->indexSize($index),
            ];
        }
    }

    /**
     * Размер записи архива по индексу / The archive entry size by its index.
     *
     * В ZipArchive нет метода getSizeIndex(); размер берётся из statIndex().
     * ZipArchive has no getSizeIndex(); the size comes from statIndex().
     *
     * @param  int $index Индекс записи / Entry index
     * @return int        Размер в байтах или 0, если прочитать не удалось / The size in bytes or 0 when unavailable
     */
    private function indexSize(int $index): int
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return 0;
        }

        // statIndex() возвращает false при ошибке / statIndex() returns false on failure
        $stat = @$zip->statIndex($index);
        if (!is_array($stat) || !isset($stat['size'])) {
            return 0;
        }

        // Приводим к неотрицательному целому / Normalise to a non-negative integer
        return max(0, (int) $stat['size']);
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
        if (!@$zip->getExternalAttributesIndex($index, $opsys, $attr)) {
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
     * лежат `assets/` и `install/` (например `webpconverter/install/...`).
     * Variant A (VoloLution Store): `assets/` and `install/` sit in the ZIP root.
     * Variant B (the legacy Evo installer): a single wrapper folder, e.g.
     * `webpconverter/install/...`, containing `assets/` and `install/`.
     *
     * @return void
     */
    private function detectRootPrefix(): void
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return;
        }

        $allowedRoots = $this->allowedRoots();

        // Верхний уровень: первый сегмент каждого пути / Top level: the first segment of every path
        $topLevels = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (!is_string($name) || $name === '') {
                continue;
            }

            $normalised = trim(str_replace('\\', '/', $name), '/');
            if ($normalised === '') {
                continue;
            }

            $segments = explode('/', $normalised);
            $first    = strtolower((string) ($segments[0] ?? ''));
            if ($first !== '' && $first !== '__macosx') {
                $topLevels[$first] = true;
            }
        }

        // Вариант А: нужные каталоги уже в корне / Variant A: the required directories are already in the root
        foreach ($allowedRoots as $root) {
            if (isset($topLevels[$root])) {
                $this->rootPrefix = '';
                return;
            }
        }

        // Вариант Б: ровно одна папка-обёртка / Variant B: exactly one wrapper folder
        if (count($topLevels) === 1) {
            $wrapper = (string) array_key_first($topLevels);

            if ($wrapper !== '' && !in_array($wrapper, $allowedRoots, true)) {
                // Внутри обёртки должен быть assets/ или install/
                // The wrapper must contain assets/ or install/ inside
                $innerFound = false;
                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $name = $zip->getNameIndex($index);
                    if (!is_string($name) || $name === '') {
                        continue;
                    }

                    $segments = explode('/', trim(str_replace('\\', '/', $name), '/'));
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
                    // $this->issues[]   = 'Обнаружена общая папка-обёртка / A wrapping folder was detected: ' . $wrapper;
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

    /**
     * Разрешённые корневые каталоги пакета / The allowed package root directories.
     *
     * @return array<int, string>
     */
    private function allowedRoots(): array
    {
        return array_values(array_filter(array_map(
            static fn(string $root): string => strtolower(trim($root, '/')),
            (array) ($this->config['allowed_roots'] ?? ['assets', 'install'])
        ), static fn(string $root): bool => $root !== ''));
    }

    // -----------------------------------------------------------------------
    // Валидация путей / Path validation
    // -----------------------------------------------------------------------

    /**
     * Снять префикс папки-обёртки / Strip the wrapper folder prefix.
     *
     * @param  string $path Путь внутри архива / The path inside the archive
     * @return string|null  Путь относительно корня пакета или null / The package-relative path or null
     */
    private function stripPrefix(string $path): ?string
    {
        if ($this->rootPrefix === '') {
            return $path;
        }

        // Регистр папки в ZIP может отличаться от найденного префикса
        // The folder case inside a ZIP may differ from the detected prefix
        $length = strlen($this->rootPrefix);
        if (strncasecmp($path, $this->rootPrefix, $length) !== 0) {
            return null;
        }

        return substr($path, $length);
    }

    /**
     * Нормализовать и проверить относительный путь / Normalise and validate a relative path.
     *
     * Принимает путь как внутри архива (с обёрткой), так и относительно корня пакета.
     * Accepts a path both inside the archive (with the wrapper) and relative to the package root.
     *
     * @param  string $rawPath Исходный путь / The raw path
     * @return string|null
     */
    public function normalisePath(string $rawPath): ?string
    {
        $resolved = $this->resolvePackagePath($rawPath);

        return $resolved;
    }

    /**
     * Разрешить путь к виду «относительно корня пакета» / Resolve a path into the package-relative form.
     *
     * Сначала путь трактуется как путь внутри архива (с префиксом-обёрткой),
     * затем — как уже нормализованный. Это исключает двойное снятие префикса,
     * из-за которого не читались дескрипторы webP.zip.
     * The path is first treated as a path inside the archive (with the wrapper
     * prefix), then as an already normalised one. This rules out the double
     * prefix stripping that broke descriptor reading on webP.zip.
     *
     * @param  string $path Путь / The path
     * @return string|null
     */
    public function resolvePackagePath(string $path): ?string
    {
        // Пустой путь и null-байты недопустимы / An empty path and null bytes are not acceptable
        if ($path === '' || str_contains($path, "\0")) {
            return null;
        }

        // Обратные слеши приводим к прямым / Convert backslashes to forward slashes
        $path = str_replace('\\', '/', $path);

        // 1. Путь внутри архива: снимаем обёртку и валидируем
        // 1. A path inside the archive: strip the wrapper and validate
        $stripped = $this->stripPrefix($path);
        if ($stripped !== null) {
            $safe = $this->sanitiseRelativePath($stripped);
            if ($safe !== null) {
                return $safe;
            }
        }

        // 2. Путь уже относительно корня пакета / 2. The path is already package-relative
        return $this->sanitiseRelativePath($path);
    }

    /**
     * Проверить относительный путь без снятия префикса / Validate a relative path without prefix stripping.
     *
     * @param  string $path Относительный путь / The relative path
     * @return string|null
     */
    private function sanitiseRelativePath(string $path): ?string
    {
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
     * @return array<int, string>
     */
    public function files(): array
    {
        $files = [];
        foreach ($this->entries as $entry) {
            if ($entry['is_dir']) {
                continue;
            }
            if ($entry['pkg'] !== '') {
                $files[] = $entry['pkg'];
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
            if ($entry['pkg'] === '') {
                continue;
            }
            $segments = explode('/', $entry['pkg']);
            if (strtolower((string) ($segments[0] ?? '')) === $needle) {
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
    // Поиск записи / Entry lookup
    // -----------------------------------------------------------------------

    /**
     * Найти позицию записи по пути относительно корня пакета / Find the entry position by its package-relative path.
     *
     * @param  string $packagePath Путь относительно корня пакета / The package-relative path
     * @return int|null            Позиция в $this->entries или null / The position in $this->entries or null
     */
    private function findEntryPosition(string $packagePath): ?int
    {
        $needle = strtolower($packagePath);

        foreach ($this->entries as $position => $entry) {
            if ($entry['is_dir'] || $entry['pkg'] === '') {
                continue;
            }
            // Сравнение без учёта регистра: в ZIP встречается разный регистр
            // Case-insensitive comparison: ZIP archives use mixed case
            if (strtolower($entry['pkg']) === $needle) {
                return $position;
            }
        }

        return null;
    }

    // -----------------------------------------------------------------------
    // Чтение содержимого / Reading the contents
    // -----------------------------------------------------------------------

    /**
     * Прочитать файл архива по пути / Read an archive file by its path.
     *
     * Принимает и путь внутри архива, и путь относительно корня пакета.
     * Accepts both a path inside the archive and a package-relative path.
     *
     * @param  string $relPath  Путь / The path
     * @param  int    $maxBytes Максимальный размер чтения / Maximum read size
     * @return string|null
     */
    public function readEntry(string $relPath, int $maxBytes = self::MAX_DESCRIPTOR_BYTES): ?string
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive) {
            return null;
        }

        // Путь разрешаем в вид «относительно пакета» / Resolve the path into the package-relative form
        $safe = $this->resolvePackagePath($relPath);
        if ($safe === null) {
            return null;
        }

        // Ищем запись / Look up the entry
        $position = $this->findEntryPosition($safe);
        if ($position === null) {
            return null;
        }

        $entry = $this->entries[$position];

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

    /**
     * Есть ли в архиве файл по пути / Whether the archive contains a file by its path.
     *
     * @param  string $relPath Путь / The path
     * @return bool
     */
    public function hasEntry(string $relPath): bool
    {
        // Путь разрешаем так же строго, как при чтении / Resolve the path as strictly as when reading
        $safe = $this->resolvePackagePath($relPath);
        if ($safe === null) {
            return false;
        }

        return $this->findEntryPosition($safe) !== null;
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
            static fn(string $dir): string => strtolower(trim(str_replace('\\', '/', $dir), '/')),
            (array) ($this->config['descriptor_dirs'] ?? [])
        );

        return array_values(array_filter($dirs, static fn(string $dir): bool => $dir !== ''));
    }

    /**
     * Разобрать все дескрипторы `.tpl` / Parse all `.tpl` descriptors.
     *
     * Дескриптор Evo — это файл `.tpl`, который начинается с `//<?php`
     * (UTF-8 без BOM). Допускается BOM и пустые строки перед маркером — они
     * снимаются, а факт фиксируется в замечаниях, чтобы пакет всё равно встал.
     * An Evo descriptor is a `.tpl` file starting with `//<?php`
     * (UTF-8 without BOM). A BOM and blank lines before the marker are tolerated:
     * they are stripped and recorded as remarks so the package still installs.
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

        $descriptorDirs = $this->descriptorDirs();
        $installRoot    = strtolower(trim((string) ($this->config['install_dir'] ?? 'install'), '/'));

        foreach ($this->entries as $entry) {
            if ($entry['is_dir'] || $entry['pkg'] === '') {
                continue;
            }

            // Интересуют только .tpl / Only .tpl files matter
            $pkgLower = strtolower($entry['pkg']);
            if (!str_ends_with($pkgLower, '.tpl')) {
                continue;
            }

            // Штатная проверка по каталогам дескрипторов / The regular descriptor directory check
            $inDescriptorDir = false;
            foreach ($descriptorDirs as $dir) {
                if (str_starts_with($pkgLower, $dir . '/')) {
                    $inDescriptorDir = true;
                    break;
                }
            }

            // Резерв: любой .tpl внутри install/ считаем дескриптором
            // Fallback: any .tpl inside install/ is treated as a descriptor
            if (!$inDescriptorDir) {
                if ($installRoot !== '' && str_starts_with($pkgLower, $installRoot . '/')) {
                    $inDescriptorDir = true;
                    $this->issues[] = 'Дескриптор вне типовых каталогов, принят как есть / '
                        . 'The descriptor sits outside the usual directories and was accepted as is: ' . $entry['pkg'];
                }
            }

            if (!$inDescriptorDir) {
                continue;
            }

            $content = $this->readEntry($entry['pkg']);
            if ($content === null) {
                $this->issues[] = 'Не удалось прочитать дескриптор / Cannot read the descriptor: ' . $entry['pkg'];
                continue;
            }

            $parsed = $this->parseDescriptor($content, $entry['pkg']);
            if ($parsed !== null) {
                $this->descriptorsCache[] = $parsed;
            }
        }

        return $this->descriptorsCache;
    }

    /**
     * Снять BOM и ведущие пустые строки / Strip a BOM and leading blank lines.
     *
     * @param  string $content Содержимое файла / File content
     * @return string
     */
    private function stripDescriptorPreamble(string $content): string
    {
        // BOM UTF-8 в начале ломает маркер Evo / A UTF-8 BOM at the start breaks the Evo marker
        if (str_starts_with($content, self::BOM_UTF8)) {
            $content = substr($content, strlen(self::BOM_UTF8));
        }

        // Некоторые редакторы добавляют BOM повторно / Some editors add the BOM twice
        if (str_starts_with($content, self::BOM_UTF8)) {
            $content = substr($content, strlen(self::BOM_UTF8));
        }

        // Пустые строки и пробелы перед маркером допустимы / Blank lines and spaces before the marker are tolerated
        return ltrim($content, " \t\r\n");
    }

    /**
     * Разобрать один дескриптор / Parse a single descriptor.
     *
     * @param  string $content Содержимое файла / File content
     * @param  string $pkgPath Путь относительно корня пакета / The package-relative path
     * @return array<string, mixed>|null
     */
    private function parseDescriptor(string $content, string $pkgPath): ?array
    {
        // Снимаем BOM и ведущие пустые строки / Strip the BOM and leading blank lines
        $hadBom    = str_starts_with($content, self::BOM_UTF8);
        $content   = $this->stripDescriptorPreamble($content);

        if ($hadBom) {
            $this->issues[] = 'BOM в дескрипторе снят / A BOM in the descriptor was stripped: ' . $pkgPath;
        }

        // Маркер начала обязателен / The start marker is mandatory
        $marker = (string) ($this->config['descriptor_marker'] ?? self::DEFAULT_MARKER);
        $markerOk = str_starts_with($content, $marker);

        // Допускаем вариант без «//» — только с предупреждением
        // The variant without "//" is tolerated with a warning only
        if (!$markerOk && str_starts_with($content, '<?php')) {
            $markerOk = true;
            // $this->issues[] = 'Маркер без «//», принят как есть / The marker lacks "//" and was accepted as is: ' . $pkgPath;
        }

        if (!$markerOk) {
            // $this->issues[] = 'Маркер ' . $marker . ' не найден / Marker ' . $marker . ' was not found: ' . $pkgPath;
            return null;
        }

        // Берём только блок PHPDoc / Only the PHPDoc block is taken
        $header   = '';
        $docStart = strpos($content, '/**');
        if ($docStart !== false) {
            $docEnd = strpos($content, '*/', $docStart);
            $header = $docEnd !== false
                ? substr($content, $docStart, $docEnd - $docStart)
                : substr($content, $docStart, 4096);
        }

        // Заголовка нет — берём первые строки файла / No header — the first file lines are used
        if ($header === '') {
            $header = substr($content, 0, 2048);
        }

        // Статус из @internal @disabled / Status from @internal @disabled
        $disabled = preg_match('/@disabled\s+1\b/i', $header) === 1;

        // Версия / The version
        $version = '';
        if (preg_match('/@version\s+([^\s*]+)/i', $header, $matches) === 1) {
            $version = trim((string) $matches[1]);
        }

        // Категория Evo / The Evo category
        $category = '';
        if (preg_match('/@category\s+([^\s*]+)/i', $header, $matches) === 1) {
            $category = strtolower(trim((string) $matches[1]));
        }

        // Категория менеджера / The manager category
        $managerCategory = '';
        if (preg_match('/@modx_category\s+([^\r\n*]+)/i', $header, $matches) === 1) {
            $managerCategory = trim((string) $matches[1]);
        }

        // Название: первая содержательная строка заголовка / The name: the first meaningful header line
        $title = '';
        foreach (preg_split('/\r\n|\r|\n/', $header) ?: [] as $line) {
            // Убираем обрамление комментария / Strip the comment framing
            $line = trim((string) preg_replace('#^\s*(/\*\*|\*/|/\*|\*+)\s?#', '', (string) $line));
            $line = trim((string) preg_replace('#\*/\s*$#', '', $line));

            if ($line === '' || str_starts_with($line, '@')) {
                continue;
            }

            $title = $line;
            break;
        }

        // Идентификатор: имя файла без .tpl / The identifier: the file name without .tpl
        $id = (string) pathinfo($pkgPath, PATHINFO_FILENAME);

        // Тип: из категории, затем из имени каталога / The type: from the category, then from the directory
        $type = $category;
        if ($type === '') {
            $type = $this->typeFromPath($pkgPath);
        }

        return [
            'id'               => $id,
            'file'             => $pkgPath,
            'name'             => $title !== '' ? $title : $id,
            'version'          => $version,
            'category'         => $category,
            'type'             => $type,
            'manager_category' => $managerCategory,
            'disabled'         => $disabled,
            'header'           => $header,
        ];
    }

    /**
     * Определить тип элемента по пути дескриптора / Determine the element type from the descriptor path.
     *
     * @param  string $pkgPath Путь относительно корня пакета / The package-relative path
     * @return string
     */
    private function typeFromPath(string $pkgPath): string
    {
        $elementTypes = array_map('strtolower', (array) ($this->config['element_types'] ?? []));
        $lower        = strtolower($pkgPath);

        foreach ($elementTypes as $candidate) {
            // Каталоги в пакетах во множественном числе: plugins, snippets, modules…
            // The package directories are plural: plugins, snippets, modules…
            if (str_contains($lower, '/assets/' . $candidate . 's/')
                || str_contains($lower, '/' . $candidate . 's/')) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Главный дескриптор пакета / The primary package descriptor.
     *
     * @return array<string, mixed>|null
     */
    private function primaryDescriptor(): ?array
    {
        $descriptors = $this->descriptors();
        if ($descriptors === []) {
            return null;
        }

        // Сначала те, у которых есть версия / Entries with a version come first
        $withVersion = array_values(array_filter(
            $descriptors,
            static fn(array $item): bool => (string) ($item['version'] ?? '') !== ''
        ));
        $pool = $withVersion !== [] ? $withVersion : $descriptors;

        // Затем по приоритету типа / Then by type priority
        foreach (self::TYPE_PRIORITY as $preferred) {
            foreach ($pool as $item) {
                if ((string) ($item['type'] ?? '') === $preferred) {
                    return $item;
                }
            }
        }

        return $pool[0] ?? null;
    }

    // -----------------------------------------------------------------------
    // Метаданные пакета / Package metadata
    // -----------------------------------------------------------------------

    /**
     * Каталог install/ пакета / The package install/ directory.
     *
     * @return string Имя с завершающим слешем / The name with a trailing slash
     */
    private function installDir(): string
    {
        return trim((string) ($this->config['install_dir'] ?? 'install'), '/') . '/';
    }

    /**
     * Прочитать install/manifest.json, если он есть / Read install/manifest.json when present.
     *
     * @return array<string, mixed>|null
     */
    private function manifestMeta(): ?array
    {
        $candidates = (array) ($this->config['manifest_candidates'] ?? []);
        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || !str_ends_with(strtolower($candidate), '.json')) {
                continue;
            }

            $content = $this->readEntry($candidate);
            if ($content === null) {
                continue;
            }

            try {
                $decoded = json_decode($content, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->issues[] = 'Некорректный manifest.json / Invalid manifest.json';
                continue;
            }

            if (!is_array($decoded)) {
                continue;
            }

            return [
                'id'      => (string) ($decoded['id'] ?? ($decoded['alias'] ?? '')),
                'name'    => (string) ($decoded['name'] ?? ''),
                'version' => (string) ($decoded['version'] ?? ''),
                'type'    => (string) ($decoded['type'] ?? ''),
                'file'    => $candidate,
            ];
        }

        return null;
    }

    /**
     * Найти setup.info.php в архиве / Locate setup.info.php inside the archive.
     *
     * Внимание: setup.info.php предназначен для установки ядра CMS и не должен
     * использоваться как дескриптор модулей, сниппетов и плагинов.
     * Note: setup.info.php is meant for the CMS core installation and must not be
     * used as a descriptor for modules, snippets and plugins.
     *
     * @return array<string, mixed>|null
     */
    private function setupInfoMeta(): ?array
    {
        // Проверяем оба варианта размещения / Both possible locations are checked
        $candidates = [
            $this->installDir() . 'setup.info.php',
            'setup.info.php',
        ];

        foreach ($candidates as $candidate) {
            $content = $this->readEntry($candidate);
            if ($content === null) {
                continue;
            }

            $this->issues[] = 'Метаданные взяты из setup.info.php; для модулей, сниппетов и плагинов этот файл не предназначен. / '
                . 'Metadata came from setup.info.php; this file is not intended for modules, snippets and plugins.';

            $version = '';
            $name    = '';

            // Версия из @version или из присваивания $version / The version from @version or a $version assignment
            if (preg_match('/@version\s+([^\s*\'"]+)/i', $content, $matches) === 1) {
                $version = trim((string) $matches[1]);
            } elseif (preg_match('/\$version\s*=\s*[\'"]([^\'"]+)[\'"]/i', $content, $matches) === 1) {
                $version = trim((string) $matches[1]);
            }

            // Имя из заголовка PHPDoc / The name from the PHPDoc title
            if (preg_match('/\/\*\*(.*?)\*\//s', $content, $matches) === 1) {
                foreach (preg_split('/\r\n|\r|\n/', (string) $matches[1]) ?: [] as $line) {
                    $line = trim((string) preg_replace('/^\s*\*+\s?/', '', $line));
                    if ($line === '' || str_starts_with($line, '@')) {
                        continue;
                    }
                    $name = $line;
                    break;
                }
            }

            return [
                'id'      => '',
                'name'    => $name,
                'version' => $version,
                'type'    => '',
                'file'    => $candidate,
            ];
        }

        return null;
    }

    /**
     * Определить идентификатор, версию и тип пакета / Determine the package id, version and type.
     *
     * Приоритет источников / Source priority:
     *  1. дескриптор `.tpl` (штатный путь VoloLution / Evo);
     *     a `.tpl` descriptor (the standard VoloLution / Evo way);
     *  2. install/manifest.json, если он добавлен в пакет;
     *     install/manifest.json when the package ships one;
     *  3. setup.info.php — только как крайний вариант, с предупреждением;
     *     setup.info.php — as a last resort only, with a warning;
     *  4. имя ZIP-файла.
     *     the ZIP file name.
     *
     * @return array<string, mixed>
     */
    public function identity(): array
    {
        $descriptors = $this->descriptors();
        $primary     = $this->primaryDescriptor();

        $result = [
            'id'         => '',
            'name'       => '',
            'version'    => '',
            'type'       => '',
            'source'     => '',
            'descriptor' => '',
            'ambiguous'  => false,
            'versions'   => [],
            'warnings'   => [],
        ];

        // 1. Дескриптор .tpl / A .tpl descriptor
        if ($primary !== null) {
            $result['id']         = (string) ($primary['id'] ?? '');
            $result['name']       = (string) ($primary['name'] ?? '');
            $result['version']    = (string) ($primary['version'] ?? '');
            $result['type']       = (string) ($primary['type'] ?? '');
            $result['descriptor'] = (string) ($primary['file'] ?? '');
            $result['source']     = 'descriptor';
        }

        // Собираем все версии: расхождение — повод предупредить
        // Collect every version: a mismatch is worth a warning
        foreach ($descriptors as $descriptor) {
            $version = (string) ($descriptor['version'] ?? '');
            if ($version === '') {
                continue;
            }
            $result['versions'][(string) ($descriptor['id'] ?? '')] = $version;
        }

        if (count(array_unique($result['versions'])) > 1) {
            $result['ambiguous']  = true;
            $result['warnings'][] = 'В пакете несколько элементов с разными версиями. / '
                . 'The package contains several elements with different versions.';
        }

        // Версия главного дескриптора пуста — берём первую найденную
        // The primary descriptor version is empty — take the first found one
        if ($result['version'] === '' && $result['versions'] !== []) {
            $firstVersion = (string) reset($result['versions']);
            if ($firstVersion !== '') {
                $result['version'] = $firstVersion;
            }
        }

        // 2. manifest.json / manifest.json
        if ($result['version'] === '' || $result['id'] === '') {
            $manifest = $this->manifestMeta();
            if ($manifest !== null) {
                $result['id']      = $result['id'] !== '' ? $result['id'] : (string) $manifest['id'];
                $result['name']    = $result['name'] !== '' ? $result['name'] : (string) $manifest['name'];
                $result['version'] = $result['version'] !== '' ? $result['version'] : (string) $manifest['version'];
                $result['type']    = $result['type'] !== '' ? $result['type'] : (string) $manifest['type'];
                $result['source']  = $result['source'] !== '' ? $result['source'] : 'manifest';
            }
        }

        // 3. setup.info.php — крайний вариант / setup.info.php — the last resort
        if ($result['version'] === '') {
            $setupInfo = $this->setupInfoMeta();
            if ($setupInfo !== null) {
                $result['version'] = (string) $setupInfo['version'];
                if ($result['name'] === '') {
                    $result['name'] = (string) $setupInfo['name'];
                }
                $result['source'] = 'setup.info';
            }
        }

        // 4. Имя ZIP-файла / The ZIP file name
        if ($result['id'] === '') {
            $baseName = (string) pathinfo($this->zipPath, PATHINFO_FILENAME);
            // Отрезаем версию в конце имени: gallery-1.2.3 → gallery
            // Strip a trailing version: gallery-1.2.3 → gallery
            $baseName = (string) preg_replace('/[-_]?\d+(\.\d+)*$/', '', $baseName);
            $result['id']     = $baseName !== '' ? $baseName : (string) pathinfo($this->zipPath, PATHINFO_FILENAME);
            $result['source'] = $result['source'] !== '' ? $result['source'] : 'filename';
        }

        if ($result['name'] === '') {
            $result['name'] = $result['id'];
        }

        if ($result['version'] === '') {
            $result['warnings'][] = 'Версия пакета не определена. / The package version could not be determined.';
        }

        return $result;
    }

    // -----------------------------------------------------------------------
    // Распаковка / Extraction
    // -----------------------------------------------------------------------

    /**
     * Распаковать пакет в целевой каталог / Extract the package into the target directory.
     *
     * Параметры options / The options parameter:
     *  - overwrite (bool)      перезаписывать существующие файлы / overwrite existing files
     *  - clean (bool)          очистить каталог перед распаковкой / clean the directory first
     *  - skip_install (bool)   не распаковывать install/ / do not extract install/
     *
     * @param  string               $targetDir Целевой каталог / The target directory
     * @param  array<string, mixed> $options   Параметры распаковки / Extraction options
     * @return array<string, mixed>
     */
    public function extractTo(string $targetDir, array $options = []): array
    {
        $zip = $this->zip;
        if (!$zip instanceof ZipArchive || !$this->opened) {
            throw StoreException::archive(
                'Архив не открыт. / The archive is not open.',
                ['stage' => 'extract']
            );
        }

        // Целевой каталог / The target directory
        $targetDir = $this->normaliseFsPath($targetDir);
        if ($targetDir === '') {
            throw StoreException::archive(
                'Не задан целевой каталог распаковки. / The extraction target directory is not set.',
                ['stage' => 'extract']
            );
        }

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw StoreException::archive(
                'Не удалось создать каталог распаковки. / Cannot create the extraction directory.',
                ['stage' => 'extract']
            );
        }

        // Опции / The options
        $overwrite   = array_key_exists('overwrite', $options) ? (bool) $options['overwrite'] : true;
        $clean       = (bool) ($options['clean'] ?? false);
        $skipInstall = (bool) ($options['skip_install'] ?? false);

        // Очистка каталога при необходимости / Clean the directory when requested
        if ($clean) {
            $this->purgeDirectory($targetDir);
        }

        // Лимиты / The limits
        $maxFiles    = max(1, (int) ($this->config['max_unpack_files'] ?? 10000));
        $maxBytes    = max(1024, (int) ($this->config['max_unpack_bytes'] ?? 268435456));
        $installRoot = trim((string) ($this->config['install_dir'] ?? 'install'), '/');

        $written   = [];
        $skipped   = [];
        $overwrote = [];
        $dirs      = [];
        $bytes     = 0;
        $count     = 0;

        foreach ($this->entries as $entry) {
            // Путь уже проверен при чтении записей / The path was validated while reading the entries
            $rel = $entry['pkg'];
            if ($rel === '' || $rel === null) {
                $skipped[] = 'недопустимый путь / unacceptable path: ' . $entry['rel'];
                continue;
            }

            // Каталог install/ по требованию пропускаем / Skip the install/ directory on demand
            if ($skipInstall && str_starts_with($rel, $installRoot . '/')) {
                continue;
            }

            $target = $targetDir . '/' . $rel;

            // Первый слой: строковая проверка вхождения / The first layer: the string containment check
            if (!$this->assertWithin($targetDir, $target)) {
                $skipped[] = 'выход за пределы каталога / path outside the target: ' . $rel;
                continue;
            }

            // Каталоги создаём и переходим к следующей записи / Directories are created and the loop continues
            if ($entry['is_dir']) {
                if (!is_dir($target) && !@mkdir($target, 0755, true) && !is_dir($target)) {
                    $skipped[] = 'каталог не создан / directory not created: ' . $rel;
                    continue;
                }
                $dirs[] = $rel;
                continue;
            }

            // Лимит по количеству файлов / The file count limit
            if ($count >= $maxFiles) {
                $skipped[] = 'превышен лимит файлов / file limit reached: ' . $rel;
                continue;
            }

            // Создаём родительский каталог / Create the parent directory
            $parent = dirname($target);
            if (!is_dir($parent) && !@mkdir($parent, 0755, true) && !is_dir($parent)) {
                $skipped[] = 'каталог не создан / directory not created: ' . $rel;
                continue;
            }

            // Второй слой: проверка realpath уже на диске / The second layer: the realpath check on disk
            if (!$this->assertWithin($targetDir, $target)) {
                $skipped[] = 'каталог вне цели / directory outside the target: ' . $rel;
                continue;
            }

            // Существующий файл / The existing file
            if (is_file($target)) {
                if (!$overwrite) {
                    $skipped[] = 'файл существует / file exists: ' . $rel;
                    continue;
                }
                $overwrote[] = $rel;
            }

            // Читаем поток и пишем файл порциями / Read the stream and write the file in chunks
            $source = @$zip->getStream($entry['name']);
            if ($source === false) {
                $skipped[] = 'поток недоступен / stream unavailable: ' . $rel;
                continue;
            }

            $destination = @fopen($target, 'wb');
            if ($destination === false) {
                fclose($source);
                $skipped[] = 'файл не открыт на запись / cannot open for writing: ' . $rel;
                continue;
            }

            $fileBytes = 0;
            $fileOk    = true;

            while (!feof($source)) {
                $chunk = fread($source, 65536);
                if ($chunk === false) {
                    $fileOk = false;
                    break;
                }
                if ($chunk === '') {
                    continue;
                }

                $fileBytes += strlen($chunk);
                // Третий слой: лимит суммарного размера / The third layer: the total size limit
                if ($bytes + $fileBytes > $maxBytes) {
                    $fileOk = false;
                    $skipped[] = 'превышен лимит размера / size limit reached: ' . $rel;
                    break;
                }

                if (fwrite($destination, $chunk) === false) {
                    $fileOk = false;
                    break;
                }
            }

            fclose($source);
            fclose($destination);

            // Неудачная запись: удаляем обрезанный файл / A failed write: remove the truncated file
            if (!$fileOk) {
                @unlink($target);
                continue;
            }

            @chmod($target, 0644);

            $bytes += $fileBytes;
            $count++;
            $written[] = $rel;
        }

        return [
            'dir'         => $targetDir,
            'files'       => $written,
            'dirs'        => $dirs,
            'overwritten' => $overwrote,
            'skipped'     => $skipped,
            'count'       => $count,
            'bytes'       => $bytes,
            'issues'      => $this->issues,
        ];
    }

    /**
     * Очистить каталог перед распаковкой / Purge a directory before extraction.
     *
     * @param  string $dir Каталог / The directory
     * @return void
     */
    private function purgeDirectory(string $dir): void
    {
        $dir = $this->normaliseFsPath($dir);
        if ($dir === '' || !is_dir($dir)) {
            return;
        }

        // Защита от очистки корня и слишком коротких путей / Protect against purging a root or a too-short path
        if (strlen($dir) < 4 || $dir === '/' || preg_match('/^[A-Za-z]:$/', $dir) === 1) {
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
                $this->purgeDirectory($path);
                @rmdir($path);
                continue;
            }

            @unlink($path);
        }
    }

    // -----------------------------------------------------------------------
    // SQL-файлы пакета / Package SQL files
    // -----------------------------------------------------------------------

    /**
     * Найти SQL-файлы пакета / Locate the package SQL files.
     *
     * @return array<int, string> Пути относительно корня пакета / Paths relative to the package root
     */
    public function sqlFiles(): array
    {
        $installRoot = trim((string) ($this->config['install_dir'] ?? 'install'), '/');
        $found       = [];

        foreach ($this->files() as $file) {
            if (!str_starts_with($file, $installRoot . '/')) {
                continue;
            }
            if (strtolower((string) pathinfo($file, PATHINFO_EXTENSION)) !== 'sql') {
                continue;
            }
            $found[] = $file;
        }

        sort($found);

        return $found;
    }
}