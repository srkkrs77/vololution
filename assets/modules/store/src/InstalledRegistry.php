<?php
/**
 * VoloLution Store — реестр установленных версий / Installed-versions registry.
 *
 * Хранит факт успешной установки пакета и его версию в JSON-файле
 * (по утверждённому ТЗ — assets/cache/store/installed.json).
 * Используется для бейджа «Доступно обновление»: если версия в catalog.json
 * выше установленной, в списке показывается бейдж.
 * Stores the fact of a successful package installation and its version in a JSON file
 * (per the approved spec — assets/cache/store/installed.json).
 * Used for the "Update available" badge: when the catalog.json version is higher
 * than the installed one, the list shows the badge.
 *
 * Свойства класса:
 * Class properties:
 *  - ленивая загрузка: файл читается при первом обращении, а не в конструкторе;
 *    lazy loading: the file is read on first access, not in the constructor;
 *  - родительский каталог создаётся автоматически перед записью;
 *    the parent directory is created automatically before writing;
 *  - запись атомарна: временный файл + rename, с flock на время записи;
 *    atomic write: temp file + rename, with flock during the write;
 *  - при невозможности атомарной записи выполняется прямой fallback-запись;
 *    when an atomic write is impossible, a direct fallback write is attempted;
 *  - длина записанных данных сверяется с фактической длиной буфера,
 *    а не с strlen($json) + 1 — на Windows PHP_EOL занимает 2 байта;
 *    the written length is compared with the actual buffer length,
 *    not with strlen($json) + 1 — on Windows PHP_EOL takes 2 bytes;
 *  - повреждённый файл не теряется: он копируется в *.corrupt-<time>;
 *    a corrupted file is not lost: it is copied to *.corrupt-<time>;
 *  - конструктор никогда не бросает исключений, чтобы не ломать страницу модуля.
 *    the constructor never throws, so the module page cannot be broken by it.
 *
 * @package  Vololution\Store
 * @version  2.0.2
 */

declare(strict_types=1);

namespace Vololution\Store;

// Стандартные классы PHP / Standard PHP classes
use JsonException;

/**
 * Реестр установленных версий пакетов / Registry of installed package versions.
 *
 * Формат файла / File format:
 * {
 *   "schema_version": 1,
 *   "updated_at": "2026-11-16T12:30:00+00:00",
 *   "packages": {
 *     "voloBackup": {
 *       "id": "voloBackup",
 *       "version": "1.0.0",
 *       "installed_at": "2026-11-16T12:30:00+00:00",
 *       "source": "catalog"
 *     }
 *   }
 * }
 *
 * Поддерживается и «плоский» legacy-формат без обёртки packages,
 * он автоматически приводится к актуальному виду при чтении.
 * The flat legacy format without the packages wrapper is supported too
 * and is normalised to the current shape on read.
 */
class InstalledRegistry
{
    // -----------------------------------------------------------------------
    // Константы / Constants
    // -----------------------------------------------------------------------

    /** Текущая версия схемы файла / Current file schema version */
    public const SCHEMA_VERSION = 1;

    /** Разрешённые значения поля source / Allowed source field values */
    public const SOURCES = ['catalog', 'local'];

    /** Права на создаваемые каталоги / Permissions for the created directories */
    private const DIR_MODE = 0755;

    /** Права на файл реестра / Permissions for the registry file */
    private const FILE_MODE = 0644;

    // -----------------------------------------------------------------------
    // Состояние / State
    // -----------------------------------------------------------------------

    /** Путь к JSON-файлу реестра / Path to the registry JSON file */
    private string $file;

    /**
     * Записи реестра: id пакета => данные / Registry entries: package id => data
     *
     * @var array<string, array<string, mixed>>
     */
    private array $packages = [];

    /** Файл уже прочитан с диска / The file has already been read from disk */
    private bool $loaded = false;

    /** Есть несохранённые изменения / There are unsaved changes */
    private bool $dirty = false;

    /** Последняя ошибка чтения или записи / The last read or write error */
    private string $lastError = '';

    // -----------------------------------------------------------------------
    // Конструктор / Constructor
    // -----------------------------------------------------------------------

    /**
     * @param string $file Путь к файлу реестра / Path to the registry file
     */
    public function __construct(string $file)
    {
        // Нормализуем путь: реестр всегда файл, не каталог / Normalise the path: the registry is always a file, never a directory
        $this->file = rtrim($file, '/\\');
    }

    // -----------------------------------------------------------------------
    // Чтение / Reading
    // -----------------------------------------------------------------------

    /**
     * Путь к файлу реестра / Registry file path.
     *
     * @return string
     */
    public function getFile(): string
    {
        return $this->file;
    }

    /**
     * Последняя ошибка чтения или записи / The last read or write error.
     *
     * @return string Пустая строка, если ошибок не было / An empty string when there were no errors
     */
    public function getLastError(): string
    {
        return $this->lastError;
    }

    /**
     * Все записи реестра / All registry entries.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $this->load();

        return $this->packages;
    }

    /**
     * Есть ли пакет в реестре / Whether the package exists in the registry.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return bool
     */
    public function has(string $id): bool
    {
        return $this->get($id) !== null;
    }

    /**
     * Запись пакета или null / The package entry or null.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return array<string, mixed>|null
     */
    public function get(string $id): ?array
    {
        // Пустой идентификатор не ищем / An empty identifier is never looked up
        if ($id === '') {
            return null;
        }

        $this->load();

        // Ключи файла нормализованы в нижний регистр / File keys are normalised to lower case
        $key = $this->key($id);

        return $this->packages[$key] ?? null;
    }

    /**
     * Установленная версия пакета / The installed package version.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return string     Пустая строка, если пакет не установлен / An empty string when the package is not installed
     */
    public function getVersion(string $id): string
    {
        $entry = $this->get($id);

        return is_array($entry) ? (string) ($entry['version'] ?? '') : '';
    }

    /**
     * Количество записей в реестре / The number of registry entries.
     *
     * @return int
     */
    public function count(): int
    {
        $this->load();

        return count($this->packages);
    }

    /**
     * Есть ли несохранённые изменения / Whether there are unsaved changes.
     *
     * @return bool
     */
    public function isDirty(): bool
    {
        return $this->dirty;
    }

    // -----------------------------------------------------------------------
    // Запись / Writing
    // -----------------------------------------------------------------------

    /**
     * Добавить или обновить запись пакета / Add or update a package entry.
     *
     * Вызывается только после успешной установки. Версия берётся из результата
     * установщика, а не из формы.
     * Called only after a successful installation. The version comes from the
     * installer result, never from the form.
     *
     * @param  string               $id   Идентификатор пакета / Package identifier
     * @param  array<string, mixed> $data Данные записи / Entry data
     * @return void
     */
    public function set(string $id, array $data): void
    {
        $this->load();

        // Идентификатор обязателен / The identifier is mandatory
        if ($id === '') {
            $this->lastError = 'InstalledRegistry: empty package id.';
            return;
        }

        // Версия обязательна: без неё бейдж обновления бессмыслен / The version is mandatory: without it the update badge makes no sense
        $version = trim((string) ($data['version'] ?? ''));
        if ($version === '') {
            $this->lastError = 'InstalledRegistry: empty version for "' . $id . '".';
            return;
        }

        // Источник установки: catalog | local / Installation source: catalog | local
        $source = (string) ($data['source'] ?? 'catalog');
        if (!in_array($source, self::SOURCES, true)) {
            $source = 'catalog';
        }

        // Время установки: из результата или текущее UTC / Install time: from the result or the current UTC time
        $installedAt = (string) ($data['installed_at'] ?? '');
        if ($installedAt === '') {
            $installedAt = gmdate('c');
        }

        // Ключ нормализуем, чтобы id не дублировались регистром / Normalise the key so ids cannot differ by case
        $key = $this->key($id);

        $this->packages[$key] = [
            'id'           => $id,
            'version'      => $version,
            'installed_at' => $installedAt,
            'source'       => $source,
        ];

        $this->dirty = true;
    }

    /**
     * Удалить запись пакета / Remove a package entry.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return bool       true, если запись была и удалена / true when the entry existed and was removed
     */
    public function remove(string $id): bool
    {
        $this->load();

        $key = $this->key($id);
        if (!isset($this->packages[$key])) {
            return false;
        }

        unset($this->packages[$key]);
        $this->dirty = true;

        return true;
    }

    /**
     * Полная замена реестра / Replace the whole registry.
     *
     * @param  array<string, array<string, mixed>> $packages Новые записи / New entries
     * @return void
     */
    public function replaceAll(array $packages): void
    {
        $this->load();

        $this->packages = [];
        foreach ($packages as $id => $entry) {
            if (!is_string($id) || !is_array($entry)) {
                continue;
            }
            $this->set($id, $entry);
        }

        $this->dirty = true;
    }

    /**
     * Сохранить реестр на диск / Persist the registry to disk.
     *
     * Возвращает false при любой ошибке и заполняет lastError — вызывающий код
     * показывает предупреждение, но не прерывает уже выполненную установку.
     * Returns false on any error and fills lastError — the caller shows a warning
     * but never aborts an installation that has already happened.
     *
     * @return bool true при успешной записи / true on a successful write
     */
    public function save(): bool
    {
        $this->load();

        // Нет изменений — писать нечего / Nothing changed — nothing to write
        if (!$this->dirty && is_file($this->file)) {
            return true;
        }

        // Пустой путь — ошибка конфигурации / An empty path is a configuration error
        if ($this->file === '') {
            $this->lastError = 'InstalledRegistry: file path is empty.';
            return false;
        }

        // Родительский каталог создаётся автоматически / The parent directory is created automatically
        if (!$this->ensureDirectory()) {
            return false;
        }

        // Формируем структуру файла / Build the file structure
        $payload = [
            'schema_version' => self::SCHEMA_VERSION,
            'updated_at'     => gmdate('c'),
            'packages'       => $this->packages,
        ];

        try {
            // Компактный, но читаемый JSON / Compact yet readable JSON
            $json = json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            $this->lastError = 'InstalledRegistry: JSON encode failed: ' . $e->getMessage();
            return false;
        }

        // Буфер записи: JSON + перевод строки в конце файла
        // The write buffer: JSON plus a trailing newline
        // Внимание: PHP_EOL на Windows — это "\r\n", то есть 2 байта.
        // Note: PHP_EOL on Windows is "\r\n", i.e. 2 bytes.
        $data = $json . PHP_EOL;

        // Основной путь: атомарная запись через временный файл
        // The primary path: an atomic write through a temp file
        if ($this->writeAtomically($data)) {
            $this->dirty     = false;
            $this->lastError = '';

            return true;
        }

        // Резервный путь: прямая запись, если подмена файла недоступна
        // The fallback path: a direct write when the file replacement is unavailable
        if ($this->writeDirectly($data)) {
            $this->dirty     = false;
            $this->lastError = '';

            return true;
        }

        // Обе стратегии не сработали — lastError заполнен подробностями
        // Both strategies failed — lastError holds the details
        return false;
    }

    // -----------------------------------------------------------------------
    // Каталог реестра / The registry directory
    // -----------------------------------------------------------------------

    /**
     * Каталог, в котором лежит файл реестра / The directory holding the registry file.
     *
     * @return string Путь без завершающего слеша или пустая строка / A path without a trailing slash or an empty string
     */
    private function directoryPath(): string
    {
        $dir = str_replace('\\', '/', dirname($this->file));
        $dir = rtrim($dir, '/');

        // dirname('.') возвращает '.', а нам нужен реальный каталог / dirname('.') returns '.', a real directory is required
        if ($dir === '' || $dir === '.') {
            return '';
        }

        return $dir;
    }

    /**
     * Создать родительский каталог реестра при необходимости / Create the registry parent directory when needed.
     *
     * Каталог создаётся пошагово: сначала самый верхний отсутствующий уровень,
     * затем вложенные. Так диагностика точнее, чем у одиночного mkdir(..., true),
     * и видно, на каком именно уровне не хватило прав.
     * The directory is created step by step: the highest missing level first,
     * then the nested ones. This gives better diagnostics than a single
     * mkdir(..., true) and shows the exact level that lacks permissions.
     *
     * @return bool true, если каталог существует и доступен на запись / true when it exists and is writable
     */
    private function ensureDirectory(): bool
    {
        $dir = $this->directoryPath();

        // Пустой путь означает, что каталог определить нельзя / An empty path means the directory cannot be resolved
        if ($dir === '') {
            $this->lastError = 'InstalledRegistry: cannot resolve the directory for ' . $this->file;
            return false;
        }

        // Каталог уже есть — проверяем право записи / The directory exists — verify write access
        if (is_dir($dir)) {
            if (!is_writable($dir)) {
                $this->lastError = 'InstalledRegistry: directory is not writable ' . $dir;
                return false;
            }

            return true;
        }

        // Собираем список отсутствующих уровней снизу вверх
        // Collect the missing levels from the bottom up
        $missing = [];
        $cursor  = $dir;

        while ($cursor !== '' && $cursor !== '.' && $cursor !== '/' && !is_dir($cursor)) {
            $missing[] = $cursor;

            $parent = rtrim(str_replace('\\', '/', dirname($cursor)), '/');

            // Дошли до корня файловой системы / Reached the filesystem root
            if ($parent === $cursor || $parent === '' || $parent === '.') {
                break;
            }

            $cursor = $parent;
        }

        // Создаём от верхнего уровня к нижнему / Create from the top level down
        foreach (array_reverse($missing) as $path) {
            if (is_dir($path)) {
                continue;
            }

            // Одиночный mkdir на каждом уровне: понятная ошибка при отказе
            // A single mkdir per level: a clear error on failure
            $created = @mkdir($path, self::DIR_MODE);

            if (!$created && !is_dir($path)) {
                $this->lastError = 'InstalledRegistry: cannot create directory ' . $path
                    . $this->lastPhpErrorSuffix();
                return false;
            }

            // Права выставляем явно: umask может их урезать / Permissions are set explicitly: umask may reduce them
            @chmod($path, self::DIR_MODE);
        }

        // Итоговая проверка / The final verification
        if (!is_dir($dir)) {
            $this->lastError = 'InstalledRegistry: directory still missing ' . $dir;
            return false;
        }

        if (!is_writable($dir)) {
            $this->lastError = 'InstalledRegistry: directory is not writable ' . $dir;
            return false;
        }

        return true;
    }

    /**
     * Текст последней ошибки PHP как суффикс сообщения / The last PHP error as a message suffix.
     *
     * @return string Пустая строка, если ошибки нет / An empty string when there is no error
     */
    private function lastPhpErrorSuffix(): string
    {
        $error = error_get_last();
        if (!is_array($error) || !isset($error['message'])) {
            return '';
        }

        // Возвращаем только текст, без путей трассировки / Only the text, without trace paths
        return ' (' . (string) $error['message'] . ')';
    }

    // -----------------------------------------------------------------------
    // Стратегии записи / Write strategies
    // -----------------------------------------------------------------------

    /**
     * Атомарная запись через временный файл и rename / An atomic write through a temp file and rename.
     *
     * Длина записи сверяется с длиной самого буфера $data, а не с strlen($json) + 1:
     * на Windows PHP_EOL — два байта, и прежняя проверка всегда давала false.
     * The written length is compared with the length of the $data buffer itself,
     * not with strlen($json) + 1: on Windows PHP_EOL is two bytes, and the
     * previous check always returned false.
     *
     * @param  string $data Готовый буфер записи / The ready write buffer
     * @return bool
     */
    private function writeAtomically(string $data): bool
    {
        // Временный файл в том же каталоге: rename атомарен только в пределах ФС
        // The temp file lives in the same directory: rename is atomic only within one filesystem
        $tmp = $this->file . '.tmp-' . getmypid() . '-' . bin2hex(random_bytes(4));

        // Открываем временный файл с блокировкой / Open the temp file with a lock
        $handle = @fopen($tmp, 'wb');
        if ($handle === false) {
            // Не удалось даже создать временный файл — сразу переходим к резерву
            // Even the temp file could not be created — go to the fallback at once
            $this->lastError = 'InstalledRegistry: cannot open temp file ' . $tmp . $this->lastPhpErrorSuffix();
            return false;
        }

        // Ожидаемая длина — фактическая длина буфера / The expected length is the actual buffer length
        $expected = strlen($data);

        $writtenOk = false;
        try {
            // Блокировка на время записи / Lock during the write
            if (@flock($handle, LOCK_EX)) {
                $bytes     = @fwrite($handle, $data);
                $writtenOk = ($bytes !== false && $bytes === $expected);
                @fflush($handle);
                @flock($handle, LOCK_UN);
            }
        } finally {
            @fclose($handle);
        }

        // Запись не удалась — удаляем временный файл / The write failed — remove the temp file
        if (!$writtenOk) {
            @unlink($tmp);

            // В сообщении — фактические числа, чтобы причина была видна сразу
            // The message carries the actual numbers so the cause is visible at once
            $this->lastError = 'InstalledRegistry: write failed for ' . $this->file
                . ' (expected ' . $expected . ' bytes)';

            return false;
        }

        // Права на файл / File permissions
        @chmod($tmp, self::FILE_MODE);

        // Атомарная подмена файла / Atomic file replacement
        if (!@rename($tmp, $this->file)) {
            @unlink($tmp);
            $this->lastError = 'InstalledRegistry: rename failed for ' . $this->file . $this->lastPhpErrorSuffix();
            return false;
        }

        return true;
    }

    /**
     * Прямая запись без временного файла / A direct write without a temp file.
     *
     * Используется, когда rename запрещён (некоторые хостинги и сетевые ФС),
     * но сам файл открыть на запись можно.
     * Used when rename is forbidden (some hostings and network filesystems)
     * but the file itself can be opened for writing.
     *
     * @param  string $data Готовый буфер записи / The ready write buffer
     * @return bool
     */
    private function writeDirectly(string $data): bool
    {
        $handle = @fopen($this->file, 'cb');
        if ($handle === false) {
            $this->lastError = 'InstalledRegistry: cannot open ' . $this->file . ' for writing' . $this->lastPhpErrorSuffix();
            return false;
        }

        // Ожидаемая длина — фактическая длина буфера / The expected length is the actual buffer length
        $expected = strlen($data);

        $ok = false;
        try {
            if (@flock($handle, LOCK_EX)) {
                // Очищаем файл перед записью / Truncate the file before writing
                if (@ftruncate($handle, 0) && @rewind($handle)) {
                    $bytes = @fwrite($handle, $data);
                    $ok    = ($bytes !== false && $bytes === $expected);
                }
                @fflush($handle);
                @flock($handle, LOCK_UN);
            }
        } finally {
            @fclose($handle);
        }

        if (!$ok) {
            // В сообщении — фактические числа, чтобы причина была видна сразу
            // The message carries the actual numbers so the cause is visible at once
            $this->lastError = 'InstalledRegistry: direct write failed for ' . $this->file
                . ' (expected ' . $expected . ' bytes)';

            return false;
        }

        @chmod($this->file, self::FILE_MODE);

        return true;
    }

    // -----------------------------------------------------------------------
    // Загрузка файла / Loading the file
    // -----------------------------------------------------------------------

    /**
     * Прочитать файл реестра (один раз за запрос) / Read the registry file (once per request).
     *
     * Метод намеренно не бросает исключений: отсутствие файла — нормальная
     * ситуация «ничего не установлено».
     * The method deliberately does not throw: a missing file is the normal
     * "nothing installed yet" situation.
     *
     * @return void
     */
    private function load(): void
    {
        // Повторное чтение не требуется / A second read is unnecessary
        if ($this->loaded) {
            return;
        }

        $this->loaded    = true;
        $this->packages  = [];
        $this->dirty     = false;
        $this->lastError = '';

        // Файла нет — пустой реестр / No file — an empty registry
        if ($this->file === '' || !is_file($this->file)) {
            return;
        }

        // Читаем содержимое / Read the contents
        $raw = @file_get_contents($this->file);
        if ($raw === false) {
            $this->lastError = 'InstalledRegistry: cannot read ' . $this->file;
            return;
        }

        // Пустой файл считаем пустым реестром / An empty file counts as an empty registry
        $raw = trim($raw);
        if ($raw === '') {
            return;
        }

        // Разбор JSON / JSON decoding
        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            // Повреждённый файл отводим в сторону, чтобы не потерять данные
            // Move the corrupted file aside so its data is not lost
            $this->quarantine('JSON decode failed: ' . $e->getMessage());
            return;
        }

        // Ожидается объект / An object is expected
        if (!is_array($decoded)) {
            $this->quarantine('Root value is not an object.');
            return;
        }

        // Новый формат: {schema_version, packages} / The current format: {schema_version, packages}
        $source = $decoded;
        if (isset($decoded['packages']) && is_array($decoded['packages'])) {
            $source        = $decoded['packages'];
            $schemaVersion = (int) ($decoded['schema_version'] ?? 0);

            // Файл новее этого кода — читаем, но предупреждаем / The file is newer than this code — read it, but warn
            if ($schemaVersion > self::SCHEMA_VERSION) {
                $this->lastError = 'InstalledRegistry: file schema is newer (' . $schemaVersion . ') than supported.';
            }
        }

        // Нормализация записей / Entry normalisation
        foreach ($source as $id => $entry) {
            // Служебные поля legacy-формата пропускаем / Skip service fields of the legacy format
            if (!is_string($id) || $id === '' || in_array($id, ['schema_version', 'updated_at'], true)) {
                continue;
            }

            // Простая строка версии — legacy-запись / A bare version string is a legacy entry
            if (is_string($entry)) {
                $entry = ['version' => $entry];
            }

            if (!is_array($entry)) {
                continue;
            }

            $this->set($id, $entry);
        }

        // После чтения изменений нет / Nothing is dirty right after reading
        $this->dirty = false;
    }

    /**
     * Отвести повреждённый файл в сторону / Move a corrupted file aside.
     *
     * @param  string $reason Причина для журнала / Reason for the log
     * @return void
     */
    private function quarantine(string $reason): void
    {
        // Уникальный суффикс, чтобы не перезаписать предыдущий карантин
        // A unique suffix so a previous quarantine file is never overwritten
        $target = $this->file . '.corrupt-' . gmdate('Ymd-His');

        // Копируем вместо перемещения: исходный файл остаётся для ручного разбора
        // Copy instead of move: the original file stays for manual inspection
        if (@copy($this->file, $target)) {
            $this->lastError = 'InstalledRegistry: corrupted file (' . $reason . '), copy saved to ' . basename($target);
        } else {
            $this->lastError = 'InstalledRegistry: corrupted file (' . $reason . '), copy failed';
        }
    }

    /**
     * Нормализовать ключ пакета / Normalise a package key.
     *
     * Идентификаторы в каталоге различаются регистром (`multiTV`, `phpThumb`),
     * поэтому ключом служит нижний регистр, а исходный id хранится в записи.
     * Catalog identifiers differ by case (`multiTV`, `phpThumb`), so the key is
     * the lower-case form while the original id is kept inside the entry.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return string
     */
    private function key(string $id): string
    {
        return strtolower(trim($id));
    }
}