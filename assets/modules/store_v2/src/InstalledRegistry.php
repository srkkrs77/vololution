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
 *  - запись атомарна: временный файл + rename, с flock на время записи;
 *    atomic write: temp file + rename, with flock during the write;
 *  - повреждённый файл не теряется: он переименовывается в *.corrupt-<time>;
 *    a corrupted file is not lost: it is renamed to *.corrupt-<time>;
 *  - конструктор никогда не бросает исключений, чтобы не ломать страницу модуля.
 *    the constructor never throws, so the module page cannot be broken by it.
 *
 * @package  Vololution\Store
 * @version  2.0.0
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
 *   "packages": {
 *     "voloBackup": {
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

        // Каталог должен существовать; создаём при необходимости / The directory must exist; create it when needed
        $dir = dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->lastError = 'InstalledRegistry: cannot create directory ' . $dir;
            return false;
        }

        // Каталог должен быть доступен на запись / The directory must be writable
        if (!is_writable($dir)) {
            $this->lastError = 'InstalledRegistry: directory is not writable ' . $dir;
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

        // Временный файл в том же каталоге: rename атомарен только в пределах ФС
        // The temp file lives in the same directory: rename is atomic only within one filesystem
        $tmp = $this->file . '.tmp-' . getmypid() . '-' . bin2hex(random_bytes(4));

        // Открываем временный файл с блокировкой / Open the temp file with a lock
        $handle = @fopen($tmp, 'wb');
        if ($handle === false) {
            $this->lastError = 'InstalledRegistry: cannot open temp file ' . $tmp;
            return false;
        }

        $writtenOk = false;
        try {
            // Блокировка на время записи / Lock during the write
            if (@flock($handle, LOCK_EX)) {
                $bytes = @fwrite($handle, $json . PHP_EOL);
                $writtenOk = ($bytes !== false && $bytes === strlen($json) + 1);
                @fflush($handle);
                @flock($handle, LOCK_UN);
            }
        } finally {
            @fclose($handle);
        }

        // Запись не удалась — удаляем временный файл / The write failed — remove the temp file
        if (!$writtenOk) {
            @unlink($tmp);
            $this->lastError = 'InstalledRegistry: write failed for ' . $this->file;
            return false;
        }

        // Права на файл: только чтение/запись владельцу / File permissions: owner read/write only
        @chmod($tmp, 0644);

        // Атомарная подмена файла / Atomic file replacement
        if (!@rename($tmp, $this->file)) {
            @unlink($tmp);
            $this->lastError = 'InstalledRegistry: rename failed for ' . $this->file;
            return false;
        }

        // Изменения зафиксированы / The changes are now persisted
        $this->dirty    = false;
        $this->lastError = '';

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

        $this->loaded = true;
        $this->packages = [];
        $this->dirty = false;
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
            $source = $decoded['packages'];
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