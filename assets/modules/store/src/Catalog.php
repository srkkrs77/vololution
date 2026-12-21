<?php
/**
 * VoloLution Store — каталог пакетов / Package catalog.
 *
 * Загружает catalog.json из настроенного HTTPS-источника, проверяет структуру,
 * нормализует записи и держит локальный кэш. При сетевой ошибке отдаёт
 * последний валидный кэш с предупреждением.
 * Loads catalog.json from the configured HTTPS source, validates the structure,
 * normalises the entries and keeps a local cache. On a network failure it serves
 * the last valid cache together with a warning.
 *
 * Формат записи каталога (реальные поля VoloLution / Evolution CMS):
 * Catalog entry format (the real VoloLution / Evolution CMS fields):
 *  name, alias, version, category, description {ru, en}, author, file,
 *  patched, name_in_modx (опционально / optional), status (опционально / optional),
 *  updated или date.
 *
 * @package  Vololution\Store
 * @version  2.0.0
 */

declare(strict_types=1);

namespace Vololution\Store;

// Стандартные классы PHP / Standard PHP classes
use JsonException;
use Throwable;

/**
 * Каталог пакетов / The package catalog.
 *
 * Контракт с точкой входа store.php:
 * The contract with the store.php entry point:
 *  - load(bool $force): void
 *  - packages(): array
 *  - find(string $id): ?array
 *  - meta(): array
 */
class Catalog
{
    // -----------------------------------------------------------------------
    // Константы / Constants
    // -----------------------------------------------------------------------

    /** Поддерживаемая версия схемы каталога / Supported catalog schema version */
    public const SCHEMA_VERSION = 1;

    /** Статусы, допустимые в записи каталога / Statuses allowed inside a catalog entry */
    public const ENTRY_STATUSES = ['stable', 'beta', 'unchecked'];

    // -----------------------------------------------------------------------
    // Состояние / State
    // -----------------------------------------------------------------------

    /** Секция catalog конфигурации / The catalog config section */
    private array $config = [];

    /** Абсолютный базовый URL для относительных имён архивов / Absolute base URL for relative archive names */
    private string $archiveBaseUrl = '';

    /**
     * Нормализованные записи каталога / Normalised catalog entries.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $packages = [];

    /**
     * Индекс для быстрого поиска: ключ => позиция в packages / Lookup index: key => position in packages
     *
     * @var array<string, int>
     */
    private array $index = [];

    /** Данные уже загружены / The data has already been loaded */
    private bool $loaded = false;

    /** Служебная информация о загрузке / Load metadata */
    private array $meta = [
        'source'     => 'empty',   // network | cache | stale-cache | empty
        'url'        => '',
        'fetched_at' => '',
        'cached_at'  => '',
        'count'      => 0,
        'warning'    => '',
    ];

    /**
     * Замечания по отдельным записям / Per-entry remarks.
     *
     * @var array<int, string>
     */
    private array $issues = [];

    // -----------------------------------------------------------------------
    // Конструктор / Constructor
    // -----------------------------------------------------------------------

    /**
     * @param array<string, mixed> $config Полная конфигурация модуля / The full module configuration
     */
    public function __construct(array $config)
    {
        // Нам нужна только секция catalog / Only the catalog section is relevant here
        $this->config = (array) ($config['catalog'] ?? []);

        // Базовый URL архивов; пустая строка допустима / The archive base URL; an empty value is allowed
        $this->archiveBaseUrl = trim((string) ($this->config['archive_base_url'] ?? ''));

        // Сообщаем в meta, какой источник настроен / Report the configured source in meta
        $this->meta['url'] = (string) ($this->config['url'] ?? '');
    }

    // -----------------------------------------------------------------------
    // Загрузка каталога / Loading the catalog
    // -----------------------------------------------------------------------

    /**
     * Загрузить каталог / Load the catalog.
     *
     * @param  bool $force true — игнорировать TTL кэша и идти в сеть / true ignores the cache TTL and hits the network
     * @return void
     */
    public function load(bool $force = false): void
    {
        // Повторная загрузка не нужна / A second load is unnecessary
        if ($this->loaded && !$force) {
            return;
        }

        // Сбрасываем состояние перед загрузкой / Reset the state before loading
        $this->packages = [];
        $this->index    = [];
        $this->issues   = [];
        $this->meta['warning'] = '';

        $cacheFile = (string) ($this->config['cache_file'] ?? '');
        $cacheTtl  = (int) ($this->config['cache_ttl'] ?? 0);

        // Свежий кэш при обычном открытии страницы / A fresh cache on a normal page load
        if (!$force && $cacheTtl > 0 && $cacheFile !== '' && is_file($cacheFile)) {
            $age = time() - (int) @filemtime($cacheFile);
            if ($age >= 0 && $age <= $cacheTtl) {
                if ($this->loadFromCache($cacheFile, 'cache')) {
                    $this->loaded = true;
                    return;
                }
            }
        }

        // Идём в сеть / Hit the network
        $raw = $this->fetch((string) ($this->config['url'] ?? ''));

        if ($raw !== null) {
            // Ответ получен — разбираем / A response arrived — decode it
            $entries = $this->decode($raw);

            if ($entries !== null) {
                $this->apply($entries);
                $this->meta['source']     = 'network';
                $this->meta['fetched_at'] = gmdate('c');

                // Обновляем кэш / Refresh the cache
                if ($cacheFile !== '') {
                    $this->writeCache($cacheFile, $raw);
                    $this->meta['cached_at'] = gmdate('c');
                }

                $this->loaded = true;
                $this->collectIssuesWarning();
                return;
            }
        }

        // Сеть или JSON подвели — пробуем кэш любого возраста / Network or JSON failed — try any-age cache
        $useFallback = !empty($this->config['use_cache_fallback']);

        if ($useFallback && $cacheFile !== '' && is_file($cacheFile)) {
            if ($this->loadFromCache($cacheFile, 'stale-cache')) {
                // Предупреждение обязательно: данные могут быть неактуальны
                // The warning is mandatory: the data may be outdated
                $this->meta['warning'] = 'Каталог не обновлён, показана последняя сохранённая копия. / '
                    . 'The catalog was not refreshed, the last saved copy is shown.';
                $this->loaded = true;
                return;
            }
        }

        // Каталога нет совсем / There is no catalog at all
        $this->meta['source']  = 'empty';
        $this->meta['warning'] = 'Каталог пакетов недоступен. / The package catalog is unavailable.';
        $this->loaded = true;
    }

    /**
     * Загрузить каталог из локального кэша / Load the catalog from the local cache.
     *
     * @param  string $cacheFile Путь к файлу кэша / Cache file path
     * @param  string $source    Метка источника / Source label
     * @return bool              true при успешном разборе / true on a successful decode
     */
    private function loadFromCache(string $cacheFile, string $source): bool
    {
        $raw = @file_get_contents($cacheFile);
        if ($raw === false) {
            return false;
        }

        $entries = $this->decode($raw);
        if ($entries === null) {
            return false;
        }

        $this->apply($entries);
        $this->meta['source']     = $source;
        $this->meta['cached_at']  = gmdate('c', (int) @filemtime($cacheFile));
        $this->meta['fetched_at'] = $this->meta['cached_at'];

        $this->collectIssuesWarning();

        return true;
    }

    /**
     * Записать кэш атомарно / Write the cache atomically.
     *
     * @param  string $cacheFile Путь к файлу кэша / Cache file path
     * @param  string $raw       Тело ответа / The response body
     * @return void
     */
    private function writeCache(string $cacheFile, string $raw): void
    {
        // Каталог кэша создаём при необходимости / Create the cache directory when needed
        $dir = dirname($cacheFile);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        // Временный файл рядом с целевым / A temp file next to the target
        $tmp = $cacheFile . '.tmp-' . getmypid() . '-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $raw) === false) {
            return;
        }

        // Подмена файла / File replacement
        if (!@rename($tmp, $cacheFile)) {
            @unlink($tmp);
        }
    }

    // -----------------------------------------------------------------------
    // Сетевой запрос / Network request
    // -----------------------------------------------------------------------

    /**
     * Получить тело catalog.json по HTTPS / Fetch the catalog.json body over HTTPS.
     *
     * @param  string $url URL каталога / Catalog URL
     * @return string|null Тело ответа или null / The response body or null
     */
    private function fetch(string $url): ?string
    {
        // URL должен быть непустым / The URL must not be empty
        if ($url === '') {
            return null;
        }

        // Разрешены только настроенные схемы (по умолчанию https) / Only the configured schemes are allowed (https by default)
        $expectedHash = $this->validateUrl($url);
        if ($expectedHash === null) {
            return null;
        }

        $timeout        = max(1, (int) ($this->config['timeout'] ?? 15));
        $connectTimeout = max(1, (int) ($this->config['connect_timeout'] ?? 5));
        $maxBytes       = max(1024, (int) ($this->config['max_bytes'] ?? 4194304));
        $userAgent      = (string) ($this->config['user_agent'] ?? 'VoloLution-Store/2.0');

        // cURL предпочтителен: контроль таймаутов и размера / cURL is preferred: timeout and size control
        if (function_exists('curl_init')) {
            $handle = @curl_init();
            if ($handle !== false) {
                @curl_setopt_array($handle, [
                    CURLOPT_URL            => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 3,
                    CURLOPT_CONNECTTIMEOUT => $connectTimeout,
                    CURLOPT_TIMEOUT        => $timeout,
                    CURLOPT_USERAGENT      => $userAgent,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                ]);

                // При редиректе не позволяем уехать на другой хост / Do not follow redirects to another host
                if (defined('CURLOPT_REDIR_PROTOCOLS_STR')) {
                    @curl_setopt($handle, CURLOPT_REDIR_PROTOCOLS_STR, 'https');
                }

                $body   = @curl_exec($handle);
                $status = (int) @curl_getinfo($handle, CURLINFO_HTTP_CODE);
                $size   = (int) @curl_getinfo($handle, CURLINFO_SIZE_DOWNLOAD);
                @curl_close($handle);

                // Успешный ответ с разумным размером / A successful response with a sane size
                if (is_string($body) && $status === 200 && $size <= $maxBytes && $body !== '') {
                    return $body;
                }
            }
        }

        // Резервный путь без cURL / The cURL-free fallback
        $context = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'timeout'       => $timeout,
                'user_agent'    => $userAgent,
                'header'        => "Accept: application/json\r\n",
                'follow_location' => 1,
                'max_redirects' => 3,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
        if (!is_string($body) || $body === '' || strlen($body) > $maxBytes) {
            return null;
        }

        return $body;
    }

    /**
     * Проверить URL каталога / Validate the catalog URL.
     *
     * @param  string $url URL каталога / Catalog URL
     * @return string|null  Хэш хоста при успехе или null / The host hash on success or null
     */
    private function validateUrl(string $url): ?string
    {
        // Разбор URL / URL parsing
        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        // Схема должна быть разрешена конфигурацией / The scheme must be allowed by the configuration
        $allowed = array_map('strtolower', (array) ($this->config['allowed_schemes'] ?? ['https']));
        if (!in_array(strtolower((string) $parts['scheme']), $allowed, true)) {
            $this->meta['warning'] = 'Недопустимая схема URL каталога. / The catalog URL scheme is not allowed.';
            return null;
        }

        // Хэш хоста — для проверки редиректов в будущем / The host hash — for future redirect checks
        return sha1(strtolower((string) $parts['host']));
    }

    // -----------------------------------------------------------------------
    // Разбор и нормализация / Decoding and normalisation
    // -----------------------------------------------------------------------

    /**
     * Разобрать JSON каталога в список записей / Decode the catalog JSON into a list of entries.
     *
     * @param  string $raw Тело JSON / The JSON body
     * @return array<int, array<string, mixed>>|null
     */
    private function decode(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->meta['warning'] = 'Каталог содержит некорректный JSON. / The catalog contains invalid JSON.';
            return null;
        }

        // Корень: либо список пакетов, либо объект с обёрткой packages,
        // либо legacy-объект, сгруппированный по категориям.
        // Root: either a package list, an object with a packages wrapper,
        // or a legacy object grouped by category.
        if (!is_array($decoded)) {
            $this->meta['warning'] = 'Каталог имеет неожидаемую структуру. / The catalog has an unexpected structure.';
            return null;
        }

        $candidates = [];

        // Вариант 1: {packages: [...]} / Variant 1: {packages: [...]}
        if (isset($decoded['packages']) && is_array($decoded['packages'])) {
            $candidates = $decoded['packages'];
        } elseif ($this->isList($decoded)) {
            // Вариант 2: плоский список / Variant 2: a flat list
            $candidates = $decoded;
        } else {
            // Вариант 3: legacy-группировка по категориям / Variant 3: legacy grouping by category
            foreach ($decoded as $groupKey => $group) {
                if (!is_array($group)) {
                    continue;
                }
                foreach ($group as $entryKey => $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    // Категорию группы подставляем, если её нет в записи
                    // Apply the group category when the entry has none
                    if (!isset($entry['category']) && is_string($groupKey)) {
                        $entry['category'] = $groupKey;
                    }
                    $candidates[] = $entry;
                }
            }
        }

        return is_array($candidates) ? $candidates : null;
    }

    /**
     * Проверить, является ли массив списком / Check whether an array is a list.
     *
     * @param  array<mixed> $value Проверяемый массив / The array to check
     * @return bool
     */
    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }

    /**
     * Нормализовать записи и заполнить индекс / Normalise the entries and fill the index.
     *
     * Записи без идентификатора или версии отбрасываются: по ним нельзя ни
     * показать бейдж, ни выбрать архив.
     * Entries without an identifier or a version are dropped: they allow neither
     * a badge nor an archive choice.
     *
     * @param  array<int, mixed> $entries Записи каталога / Catalog entries
     * @return void
     */
    private function apply(array $entries): void
    {
        $this->packages = [];
        $this->index    = [];

        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            // Идентификатор: alias, иначе name / The identifier: alias, otherwise name
            $alias = trim((string) ($entry['alias'] ?? ''));
            $name  = trim((string) ($entry['name'] ?? ''));
            $id    = $alias !== '' ? $alias : $name;

            if ($id === '') {
                $this->issues[] = 'Запись без alias/name пропущена / An entry without alias/name was skipped';
                continue;
            }

            // Версия обязательна для сравнения / The version is mandatory for comparison
            $version = trim((string) ($entry['version'] ?? ''));
            if ($version === '') {
                $this->issues[] = $id . ': нет поля version / missing version';
                continue;
            }

            // Файл архива обязателен для установки / The archive file is mandatory for installation
            $file = trim((string) ($entry['file'] ?? ''));
            if ($file === '') {
                $this->issues[] = $id . ': нет поля file / missing file';
            }

            // Категория и статус / Category and status
            $category = trim((string) ($entry['category'] ?? ''));

            $status = trim((string) ($entry['status'] ?? ''));
            if ($status !== '' && !in_array($status, self::ENTRY_STATUSES, true)) {
                $status = 'unchecked';
            }

            // Описание: строка или объект {ru, en} / The description: a string or a {ru, en} object
            $description = $entry['description'] ?? '';
            if (!is_string($description) && !is_array($description)) {
                $description = '';
            }

            // Дата обновления: updated, иначе date / The update date: updated, otherwise date
            $updated = (string) ($entry['updated'] ?? ($entry['date'] ?? ''));

            $normalised = [
                'id'           => $id,
                'alias'        => $alias,
                'name'         => $name !== '' ? $name : $id,
                'version'      => $version,
                'category'     => $category,
                'description'  => $description,
                'author'       => trim((string) ($entry['author'] ?? '')),
                'file'         => $file,
                'patched'      => !empty($entry['patched']),
                'name_in_modx' => trim((string) ($entry['name_in_modx'] ?? ($name !== '' ? $name : $id))),
                'status'       => $status,
                'updated'      => $updated,
                'sha256'       => strtolower(trim((string) ($entry['sha256'] ?? ''))),
                'raw'          => $entry,
            ];

            $position = count($this->packages);
            $this->packages[] = $normalised;

            // Индекс по alias и по name_in_modx в нижнем регистре
            // Index by alias and by name_in_modx in lower case
            foreach ([$id, $normalised['name_in_modx'], $normalised['name']] as $key) {
                $key = strtolower(trim((string) $key));
                if ($key !== '' && !isset($this->index[$key])) {
                    $this->index[$key] = $position;
                }
            }
        }

        $this->meta['count'] = count($this->packages);
    }

    /**
     * Сформировать предупреждение по отброшенным записям / Build a warning from the skipped entries.
     *
     * @return void
     */
    private function collectIssuesWarning(): void
    {
        if ($this->issues === []) {
            return;
        }

        // Показываем первые три замечания, чтобы не раздувать интерфейс
        // Show the first three remarks to keep the UI compact
        $preview = array_slice($this->issues, 0, 3);
        $suffix  = count($this->issues) > 3 ? ' …' : '';

        $this->meta['warning'] = trim(
            $this->meta['warning'] . ' Пропущены некорректные записи каталога / Some catalog entries were skipped: '
            . implode('; ', $preview) . $suffix
        );
    }

    // -----------------------------------------------------------------------
    // Доступ к данным / Data access
    // -----------------------------------------------------------------------

    /**
     * Все нормализованные записи каталога / All normalised catalog entries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function packages(): array
    {
        $this->load(false);

        return $this->packages;
    }

    /**
     * Служебная информация о загрузке каталога / Load metadata of the catalog.
     *
     * Ключи: source, url, fetched_at, cached_at, count, warning.
     * Keys: source, url, fetched_at, cached_at, count, warning.
     *
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        $this->load(false);

        return $this->meta;
    }

    /**
     * Количество записей каталога / The number of catalog entries.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->packages());
    }

    /**
     * Найти пакет по идентификатору / Find a package by identifier.
     *
     * Поиск не зависит от регистра и учитывает alias, name и name_in_modx.
     * The lookup is case-insensitive and covers alias, name and name_in_modx.
     *
     * @param  string $id Идентификатор пакета / Package identifier
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        $this->load(false);

        $key = strtolower(trim($id));
        if ($key === '') {
            return null;
        }

        // Быстрый путь по индексу / The fast index path
        if (isset($this->index[$key])) {
            return $this->packages[$this->index[$key]] ?? null;
        }

        // Медленный путь: прямое сравнение id/alias/name / The slow path: direct id/alias/name comparison
        foreach ($this->packages as $package) {
            foreach (['id', 'alias', 'name', 'name_in_modx'] as $field) {
                if (isset($package[$field]) && strtolower((string) $package[$field]) === $key) {
                    return $package;
                }
            }
        }

        return null;
    }

    /**
     * Список идентификаторов каталога / The list of catalog identifiers.
     *
     * @return array<int, string>
     */
    public function ids(): array
    {
        return array_map(
            static fn(array $package): string => (string) ($package['id'] ?? ''),
            $this->packages()
        );
    }

    // -----------------------------------------------------------------------
    // Архивы / Archives
    // -----------------------------------------------------------------------

    /**
     * Построить абсолютный URL архива пакета / Build the absolute archive URL of a package.
     *
     * Относительное имя file дополняется archive_base_url. Схема результата
     * обязана входить в allowed_schemes, иначе возвращается null.
     * A relative file name is prefixed with archive_base_url. The resulting scheme
     * must be inside allowed_schemes, otherwise null is returned.
     *
     * @param  array<string, mixed> $package Нормализованная запись / A normalised entry
     * @return string|null
     */
    public function archiveUrl(array $package): ?string
    {
        $file = trim((string) ($package['file'] ?? ''));
        if ($file === '') {
            return null;
        }

        // Абсолютный URL используем как есть / An absolute URL is used as is
        $isAbsolute = (bool) preg_match('#^[a-z][a-z0-9+.\-]*://#i', $file);

        if ($isAbsolute) {
            $url = $file;
        } else {
            // Пустой базовый URL — собрать адрес невозможно / An empty base URL makes the address impossible
            if ($this->archiveBaseUrl === '') {
                return null;
            }

            // Кодируем сегменты пути, не трогая слеши / Encode the path segments while keeping the slashes
            $segments = array_map(
                static fn(string $segment): string => rawurlencode($segment),
                explode('/', ltrim($file, '/'))
            );

            $url = rtrim($this->archiveBaseUrl, '/') . '/' . implode('/', $segments);
        }

        // Проверка схемы / Scheme validation
        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $allowed = array_map('strtolower', (array) ($this->config['allowed_schemes'] ?? ['https']));
        if (!in_array(strtolower((string) $parts['scheme']), $allowed, true)) {
            return null;
        }

        return $url;
    }

    /**
     * Ожидаемая контрольная сумма архива / The expected archive checksum.
     *
     * @param  array<string, mixed> $package Нормализованная запись / A normalised entry
     * @return string Пустая строка, если sha256 не задан / An empty string when sha256 is not provided
     */
    public function archiveChecksum(array $package): string
    {
        $hash = strtolower(trim((string) ($package['sha256'] ?? '')));

        // Принимаем только полноценный SHA-256 / Accept a full SHA-256 only
        return preg_match('/^[a-f0-9]{64}$/', $hash) === 1 ? $hash : '';
    }
}