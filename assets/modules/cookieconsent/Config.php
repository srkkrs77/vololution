<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Слой конфигурации модуля: загрузка, слияние с defaults.php, валидация,
 * нормализация и атомарное сохранение config.json.
 * Таблицы в БД не создаются: единственный источник настроек — файл JSON.
 *
 * Module configuration layer: loading, merging with defaults.php, validation,
 * normalisation and atomic saving of config.json.
 * No DB tables are created: the JSON file is the only settings source.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

namespace Vololution\CookieConsent;

use JsonException;
use RuntimeException;
use Throwable;

if (!class_exists(__NAMESPACE__ . '\\Config', false)) {

    /**
     * Класс конфигурации пакета Cookie Consent.
     * Configuration class of the Cookie Consent package.
     *
     * Пути к config.json и defaults.php вычисляются строго от __DIR__ (каталога модуля),
     * поэтому класс одинаково работает из админки, из плагина и из CLI.
     * Paths to config.json and defaults.php are resolved strictly from __DIR__
     * (module directory), so the class works equally from the manager, the plugin and CLI.
     */
    final class Config
    {
        /**
         * Жёсткий контракт ключей текстов (21 ключ) для каждого языка.
         * Hard contract of text keys (21 keys) for every language.
         *
         * @var list<string>
         */
        public const TEXT_KEYS = [
            'title',
            'description',
            'accept_all',
            'reject_all',
            'preferences_btn',
            'show_less_btn',
            'save_btn',
            'close_aria',
            'reopen_text',
            'always_active',
            'cat_functional_title',
            'cat_functional_desc',
            'cat_preferences_title',
            'cat_preferences_desc',
            'cat_statistics_title',
            'cat_statistics_desc',
            'cat_marketing_title',
            'cat_marketing_desc',
            'link_cookie_policy',
            'link_privacy',
            'link_imprint',
        ];

        /**
         * Допустимые расположения баннера / Allowed banner positions.
         *
         * @var list<string>
         */
        public const POSITIONS = [
            'bottom-right',
            'bottom-left',
            'bottom-center',
            'bottom-bar',
            'modal-center',
        ];

        /**
         * Допустимые режимы кнопки повторного открытия / Allowed reopen button modes.
         *
         * @var list<string>
         */
        public const REOPEN_MODES = ['selector', 'auto', 'none'];

        /**
         * Допустимые пресеты оформления / Allowed appearance presets.
         *
         * @var list<string>
         */
        public const PRESETS = ['light', 'dark', 'custom'];

        /**
         * Жёсткий контракт ключей палитры цветов / Hard contract of color palette keys.
         *
         * @var list<string>
         */
        public const COLOR_KEYS = [
            'window_background',
            'heading_text',
            'body_text',
            'primary_background',
            'primary_text',
            'category_background',
        ];

        /**
         * Жёсткий контракт ключей ссылок на документы / Hard contract of document link keys.
         *
         * @var list<string>
         */
        public const LINK_KEYS = ['cookie_policy', 'privacy', 'imprint'];

        /**
         * Жёсткий контракт ключей полей скриптов / Hard contract of script field keys.
         *
         * @var list<string>
         */
        public const SCRIPT_KEYS = ['preferences', 'statistics', 'marketing'];

        /**
         * Флаги кодирования JSON для записи config.json / JSON flags used to write config.json.
         */
        private const JSON_FLAGS = JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR;

        /**
         * Регулярное выражение проверки цвета (#RRGGBB) / Color validation pattern (#RRGGBB).
         */
        private const COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/';

        /**
         * Регулярное выражение проверки кода языка (дветинские буквы).
         * Language code validation pattern (two latin letters).
         */
        private const LANG_PATTERN = '/^[a-z]{2}$/';

        /**
         * Список «истинных» строковых значений для чекбоксов / Truthy string values for checkboxes.
         *
         * @var list<string>
         */
        private const TRUTHY = ['1', 'true', 'on', 'yes', 'ja', 'да'];

        /**
         * Список «ложных» строковых значений для чекбоксов / Falsy string values for checkboxes.
         *
         * @var list<string>
         */
        private const FALSY = ['0', 'false', 'off', 'no', 'nein', 'нет', ''];

        /**
         * Каталог модуля (абсолютный путь) / Module directory (absolute path).
         */
        private string $moduleDir;

        /**
         * Абсолютный путь к config.json / Absolute path to config.json.
         */
        private string $configPath;

        /**
         * Абсолютный путь к defaults.php / Absolute path to defaults.php.
         */
        private string $defaultsPath;

        /**
         * Кэш загруженных значений по умолчанию / Cache of loaded default values.
         *
         * @var array<string, mixed>|null
         */
        private ?array $defaultsCache = null;

        /**
         * Список сообщений об ошибках последней операции / Error messages of the last operation.
         *
         * @var list<string>
         */
        private array $errors = [];

        /**
         * Конструктор.
         * Constructor.
         *
         * @param string|null $moduleDir Каталог модуля; null — используется __DIR__
         *                               Module directory; null means __DIR__
         */
        public function __construct(?string $moduleDir = null)
        {
            $dir = ($moduleDir === null || $moduleDir === '') ? __DIR__ : $moduleDir;

            // Нормализуем разделитель в конце пути / Normalise trailing directory separator
            $this->moduleDir    = rtrim($dir, "/\\");
            $this->configPath   = $this->moduleDir . DIRECTORY_SEPARATOR . 'config.json';
            $this->defaultsPath = $this->moduleDir . DIRECTORY_SEPARATOR . 'defaults.php';
        }

        /**
         * Именованный конструктор для краткой записи / Named constructor for short syntax.
         *
         * @param string|null $moduleDir Каталог модуля / Module directory
         * @return self
         */
        public static function make(?string $moduleDir = null): self
        {
            return new self($moduleDir);
        }

        /**
         * Каталог модуля / Module directory.
         *
         * @return string
         */
        public function getModuleDir(): string
        {
            return $this->moduleDir;
        }

        /**
         * Путь к config.json / Path to config.json.
         *
         * @return string
         */
        public function getConfigPath(): string
        {
            return $this->configPath;
        }

        /**
         * Путь к defaults.php / Path to defaults.php.
         *
         * @return string
         */
        public function getDefaultsPath(): string
        {
            return $this->defaultsPath;
        }

        /**
         * Список ошибок последней операции (человекочитаемые сообщения).
         * Errors of the last operation (human readable messages).
         *
         * @return list<string>
         */
        public function getErrors(): array
        {
            return $this->errors;
        }

        /**
         * Первая (главная) ошибка последней операции / First (main) error of the last operation.
         *
         * @return string|null
         */
        public function getFirstError(): ?string
        {
            return $this->errors[0] ?? null;
        }

        /**
         * Были ли ошибки в последней операции / Whether the last operation produced errors.
         *
         * @return bool
         */
        public function hasErrors(): bool
        {
            return $this->errors !== [];
        }

        /**
         * Список ключей текстов (публичный доступ для вью и плагина).
         * Text keys list (public accessor for the view and the plugin).
         *
         * @return list<string>
         */
        public function textKeys(): array
        {
            return self::TEXT_KEYS;
        }

        /**
         * Проверка корректности цвета формата #RRGGBB / Validate #RRGGBB color format.
         *
         * @param string $value Проверяемое значение / Value to check
         * @return bool
         */
        public static function isValidColor(string $value): bool
        {
            return preg_match(self::COLOR_PATTERN, $value) === 1;
        }

        /**
         * Проверка корректности кода языка (две латинские буквы).
         * Validate language code (two latin letters).
         *
         * @param string $value Проверяемое значение / Value to check
         * @return bool
         */
        public static function isValidLangCode(string $value): bool
        {
            return preg_match(self::LANG_PATTERN, $value) === 1;
        }

        /**
         * Загрузка defaults.php (с кэшированием).
         * Load defaults.php (with caching).
         *
         * @param bool $reload Принудительно перечитать файл / Force re-reading of the file
         * @return array<string, mixed>
         *
         * @throws RuntimeException Если defaults.php отсутствует или не возвращает массив
         *                          If defaults.php is missing or does not return an array
         */
        public function defaults(bool $reload = false): array
        {
            if ($this->defaultsCache !== null && $reload === false) {
                return $this->defaultsCache;
            }

            if (!is_readable($this->defaultsPath)) {
                throw new RuntimeException(sprintf(
                    'Cookie Consent: файл defaults.php не найден или недоступен / defaults.php not found or unreadable: %s',
                    $this->defaultsPath
                ));
            }

            try {
                /** @var mixed $data */
                $data = require $this->defaultsPath;
            } catch (Throwable $e) {
                throw new RuntimeException(sprintf(
                    'Cookie Consent: не удалось прочитать defaults.php / cannot read defaults.php: %s',
                    $e->getMessage()
                ), 0, $e);
            }

            if (!is_array($data) || $data === []) {
                throw new RuntimeException(
                    'Cookie Consent: defaults.php должен возвращать непустой массив / defaults.php must return a non-empty array'
                );
            }

            /** @var array<string, mixed> $data */
            $this->defaultsCache = $data;

            return $data;
        }

        /**
         * Основная загрузка конфигурации.
         * Main configuration loading.
         *
         * Порядок действий / Algorithm:
         *  1. Если config.json отсутствует — создать из defaults.php (атомарно).
         *  2. Если config.json повреждён — НЕ перезаписывать, вернуть ошибку.
         *  3. Дополнить отсутствующие ключи из defaults.php.
         *  4. Нормализовать значения и вернуть массив настроек.
         *
         * 1. If config.json is missing — create it from defaults.php (atomically).
         * 2. If config.json is damaged — do NOT overwrite, report an error.
         * 3. Fill missing keys from defaults.php.
         * 4. Normalise values and return the settings array.
         *
         * @param bool $force Принудительно перечитать defaults.php / Force re-reading of defaults.php
         * @return array<string, mixed> Настройки; пустой массив — фатальная ошибка defaults.php
         *                             Settings; empty array means fatal defaults.php failure
         */
        public function load(bool $force = false): array
        {
            $this->errors = [];

            if ($force === true) {
                $this->defaultsCache = null;
            }

            // 1. Значения по умолчанию обязательны / Default values are mandatory
            try {
                $defaults = $this->defaults($force);
            } catch (Throwable $e) {
                $this->addError($e->getMessage());

                return [];
            }

            // 2. Файла нет — создаём из дефолтов / File missing — create from defaults
            if (!is_file($this->configPath)) {
                $fresh = $this->normalize($defaults);

                // Ошибка записи фиксируется в $this->errors, конфиг остаётся в памяти
                // Write error is recorded in $this->errors, config stays available in memory
                $this->write($fresh);

                return $fresh;
            }

            // 3. Файл есть, но не читается / File exists but is not readable
            if (!is_readable($this->configPath)) {
                $this->addError(sprintf(
                    'Cookie Consent: config.json не читается / config.json is not readable: %s',
                    $this->configPath
                ));

                return $this->normalize($defaults);
            }

            $raw = @file_get_contents($this->configPath);

            if ($raw === false) {
                $this->addError(sprintf(
                    'Cookie Consent: не удалось прочитать config.json / cannot read config.json: %s',
                    $this->configPath
                ));

                return $this->normalize($defaults);
            }

            // 4. Разбор JSON: повреждённый файл НЕ перезаписывается
            // JSON parsing: a damaged file is NOT overwritten
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->addError(sprintf(
                    'Cookie Consent: config.json повреждён / config.json is damaged (%s). '
                    . 'Файл не перезаписан — исправьте JSON вручную / File was not overwritten, please fix the JSON manually.',
                    $e->getMessage()
                ));

                return $this->normalize($defaults);
            }

            if (!is_array($decoded)) {
                $this->addError(
                    'Cookie Consent: config.json должен содержать JSON-объект / config.json must contain a JSON object. '
                    . 'Файл не перезаписан — исправьте JSON вручную / File was not overwritten, please fix the JSON manually.'
                );

                return $this->normalize($defaults);
            }

            /** @var array<string, mixed> $decoded */
            $merged = $this->mergeDefaults($decoded);

            return $this->normalize($merged);
        }

        /**
         * Валидация и нормализация данных конфигурации.
         * Validation and normalisation of the configuration data.
         *
         * Принимает как массив из JSON (типизированные значения), так и «сырой»
         * массив из POST-формы (строки).
         * Accepts both a JSON array (typed values) and a raw POST form array (strings).
         *
         * ВАЖНО для index.php / IMPORTANT for index.php:
         *  снятый чекбокс не передаётся браузером, поэтому перед каждым чекбоксом
         *  нужно выводить скрытое поле со значением «0».
         *  An unchecked checkbox is not sent by the browser, so a hidden field
         *  with value "0" must be printed before every checkbox.
         *
         * @param array<string, mixed> $input Входные данные / Input data
         * @return array<string, mixed> Нормализованная конфигурация / Normalised configuration
         *
         * @throws RuntimeException Если defaults.php недоступен / If defaults.php is unavailable
         */
        public function normalize(array $input): array
        {
            $defaults = $this->defaults();

            /** @var array<string, mixed> $defGeneral */
            $defGeneral = is_array($defaults['general'] ?? null) ? $defaults['general'] : [];
            /** @var array<string, mixed> $defAppearance */
            $defAppearance = is_array($defaults['appearance'] ?? null) ? $defaults['appearance'] : [];
            /** @var array<string, mixed> $defLanguages */
            $defLanguages = is_array($defaults['languages'] ?? null) ? $defaults['languages'] : [];
            /** @var array<string, mixed> $defReopen */
            $defReopen = is_array($defGeneral['reopen'] ?? null) ? $defGeneral['reopen'] : [];
            /** @var array<string, mixed> $defColors */
            $defColors = is_array($defAppearance['colors'] ?? null) ? $defAppearance['colors'] : [];
            /** @var array<string, mixed> $defItems */
            $defItems = is_array($defLanguages['items'] ?? null) ? $defLanguages['items'] : [];

            // ---------------------------------------------------------------
            // GENERAL / ОБЩИЕ НАСТРОЙКИ
            // ---------------------------------------------------------------
            $inGeneral = is_array($input['general'] ?? null) ? $input['general'] : [];
            $inReopen  = is_array($inGeneral['reopen'] ?? null) ? $inGeneral['reopen'] : [];

            $selectorRaw = $inReopen['selector'] ?? null;
            $selector    = is_string($selectorRaw)
                ? $this->sanitizeLine($selectorRaw, 255)
                : $this->sanitizeLine((string)($defReopen['selector'] ?? ''), 255);

            $general = [
                'enabled' => $this->toBool($inGeneral['enabled'] ?? null, (bool)($defGeneral['enabled'] ?? true)),
                'position' => $this->toEnum(
                    $inGeneral['position'] ?? null,
                    self::POSITIONS,
                    (string)($defGeneral['position'] ?? 'bottom-right')
                ),
                'consent_days' => $this->toInt(
                    $inGeneral['consent_days'] ?? null,
                    (int)($defGeneral['consent_days'] ?? 180),
                    1,
                    3650
                ),
                'delay_ms' => $this->toInt(
                    $inGeneral['delay_ms'] ?? null,
                    (int)($defGeneral['delay_ms'] ?? 800),
                    0,
                    60000
                ),
                'reopen' => [
                    'mode' => $this->toEnum(
                        $inReopen['mode'] ?? null,
                        self::REOPEN_MODES,
                        (string)($defReopen['mode'] ?? 'selector')
                    ),
                    'selector' => $selector,
                    'auto_insert' => $this->toBool(
                        $inReopen['auto_insert'] ?? null,
                        (bool)($defReopen['auto_insert'] ?? false)
                    ),
                ],
            ];

            // ---------------------------------------------------------------
            // APPEARANCE / ОФОРМЛЕНИЕ
            // ---------------------------------------------------------------
            $inAppearance = is_array($input['appearance'] ?? null) ? $input['appearance'] : [];
            $inColors     = is_array($inAppearance['colors'] ?? null) ? $inAppearance['colors'] : [];

            $colors = [];

            foreach (self::COLOR_KEYS as $colorKey) {
                $fallback  = (string)($defColors[$colorKey] ?? '#000000');
                $colorRaw  = $inColors[$colorKey] ?? null;
                $candidate = is_string($colorRaw) ? trim($colorRaw) : '';

                $colors[$colorKey] = self::isValidColor($candidate) ? strtolower($candidate) : $fallback;
            }

            $appearance = [
                'preset' => $this->toEnum(
                    $inAppearance['preset'] ?? null,
                    self::PRESETS,
                    (string)($defAppearance['preset'] ?? 'light')
                ),
                'colors' => $colors,
                'radius_px' => $this->toInt(
                    $inAppearance['radius_px'] ?? null,
                    (int)($defAppearance['radius_px'] ?? 12),
                    0,
                    32
                ),
            ];

            // ---------------------------------------------------------------
            // LANGUAGES / ЯЗЫКИ
            // ---------------------------------------------------------------
            $inLanguages = is_array($input['languages'] ?? null) ? $input['languages'] : [];
            $inItems     = is_array($inLanguages['items'] ?? null) ? $inLanguages['items'] : [];

            // Предварительный код языка по умолчанию / Preliminary default language code
            $defaultLangRaw = $inLanguages['default'] ?? null;
            $defaultLang    = is_string($defaultLangRaw) ? strtolower(trim($defaultLangRaw)) : '';

            if (self::isValidLangCode($defaultLang) === false) {
                $defaultLang = (string)($defLanguages['default'] ?? 'de');
            }

            // Резервный словарь текстов / Fallback text dictionary
            $defItemsCopy = $defItems;
            $firstDefItem = reset($defItemsCopy);
            $fallbackTexts = [];

            if (isset($defItems[$defaultLang]['texts']) && is_array($defItems[$defaultLang]['texts'])) {
                $fallbackTexts = $defItems[$defaultLang]['texts'];
            } elseif (is_array($firstDefItem) && is_array($firstDefItem['texts'] ?? null)) {
                $fallbackTexts = $firstDefItem['texts'];
            }

            $items = [];

            foreach ($inItems as $rawCode => $rawItem) {
                if (!is_string($rawCode) || is_array($rawItem) === false) {
                    continue;
                }

                $code = strtolower(trim($rawCode));

                // Код языка: только две латинские буквы / Language code: two latin letters only
                if (self::isValidLangCode($code) === false) {
                    continue;
                }

                // Дубликаты кода игнорируются / Duplicated codes are ignored
                if (isset($items[$code])) {
                    continue;
                }

                $defItem  = (isset($defItems[$code]) && is_array($defItems[$code])) ? $defItems[$code] : null;
                $defTexts = (is_array($defItem) && is_array($defItem['texts'] ?? null)) ? $defItem['texts'] : [];

                // Тексты: строго 21 ключ / Texts: strictly 21 keys
                $inTexts = is_array($rawItem['texts'] ?? null) ? $rawItem['texts'] : [];
                $texts   = [];

                foreach (self::TEXT_KEYS as $textKey) {
                    $fallback = (string)($defTexts[$textKey] ?? $fallbackTexts[$textKey] ?? '');
                    $valueRaw = $inTexts[$textKey] ?? null;
                    $value    = is_string($valueRaw) ? $this->sanitizeText($valueRaw) : '';

                    $texts[$textKey] = ($value !== '') ? $value : $fallback;
                }

                // Название языка / Language label
                $labelRaw = $rawItem['label'] ?? null;
                $label    = is_string($labelRaw) ? $this->sanitizeLine($labelRaw, 64) : '';

                if ($label === '') {
                    $defLabel = (is_array($defItem) && is_string($defItem['label'] ?? null)) ? (string)$defItem['label'] : '';
                    $label    = ($defLabel !== '') ? $defLabel : strtoupper($code);
                }

                // Ссылки на документы / Document links
                $inLinks = is_array($rawItem['links'] ?? null) ? $rawItem['links'] : [];
                $links   = [];

                foreach (self::LINK_KEYS as $linkKey) {
                    $links[$linkKey] = $this->toInt($inLinks[$linkKey] ?? null, 0, 0, PHP_INT_MAX);
                }

                $items[$code] = [
                    'enabled' => $this->toBool(
                        $rawItem['enabled'] ?? null,
                        (bool)(is_array($defItem) ? ($defItem['enabled'] ?? true) : true)
                    ),
                    'label' => $label,
                    'texts' => $texts,
                    'links' => $links,
                ];
            }

            // Должен остаться хотя бы один язык / At least one language must remain
            if ($items === []) {
                /** @var array<string, array<string, mixed>> $defItems */
                $items = $defItems;
            }

            // Язык по умолчанию должен существовать в items / Default language must exist in items
            if (!isset($items[$defaultLang])) {
                $firstKey    = array_key_first($items);
                $defaultLang = is_string($firstKey) ? $firstKey : (string)($defLanguages['default'] ?? 'de');
            }

            $languages = [
                'default' => $defaultLang,
                'auto_detect' => $this->toBool(
                    $inLanguages['auto_detect'] ?? null,
                    (bool)($defLanguages['auto_detect'] ?? true)
                ),
                'items' => $items,
            ];

            // ---------------------------------------------------------------
            // SCRIPTS / СКРИПТЫ ПО СОГЛАСИЮ
            // ---------------------------------------------------------------
            $inScripts = is_array($input['scripts'] ?? null) ? $input['scripts'] : [];
            $scripts   = [];

            foreach (self::SCRIPT_KEYS as $scriptKey) {
                $valueRaw = $inScripts[$scriptKey] ?? null;

                // Код скриптов сохраняется как есть, удаляются только нулевые байты
                // Script code is stored as is, only null bytes are removed
                $scripts[$scriptKey] = is_string($valueRaw) ? $this->sanitizeCode($valueRaw) : '';
            }

            // ---------------------------------------------------------------
            // VERSION / ВЕРСИЯ СХЕМЫ
            // ---------------------------------------------------------------
            $versionRaw = $input['version'] ?? null;
            $version    = is_string($versionRaw) ? $this->sanitizeLine($versionRaw, 16) : '';

            if ($version === '') {
                $version = (string)($defaults['version'] ?? '1.0.0');
            }

            return [
                'version' => $version,
                'general' => $general,
                'appearance' => $appearance,
                'languages' => $languages,
                'scripts' => $scripts,
            ];
        }

        /**
         * Сохранение конфигурации в config.json (нормализация + атомарная запись).
         * Save the configuration to config.json (normalisation + atomic write).
         *
         * @param array<string, mixed> $config Конфигурация / Configuration
         * @return bool true — файл записан / file written
         */
        public function save(array $config): bool
        {
            $this->errors = [];

            try {
                $data = $this->normalize($config);
            } catch (Throwable $e) {
                $this->addError($e->getMessage());

                return false;
            }

            return $this->write($data);
        }

        /**
         * Дополнение сохранённой конфигурации отсутствующими ключами из defaults.php.
         * Fill the stored configuration with missing keys from defaults.php.
         *
         * Неизвестные ключи отбрасываются, удалённые языки не восстанавливаются.
         * Unknown keys are dropped, removed languages are not restored.
         *
         * @param array<string, mixed> $stored Данные из config.json / Data from config.json
         * @return array<string, mixed>
         */
        private function mergeDefaults(array $stored): array
        {
            $defaults = $this->defaults();

            /** @var array<string, mixed> $merged */
            $merged = $this->mergeSection($defaults, $stored);

            // Языки: дополняем только существующие языки, удалённые не возвращаем
            // Languages: fill only existing languages, removed ones are not restored
            $storedItems = $stored['languages']['items'] ?? null;
            /** @var array<string, mixed> $defItems */
            $defItems = is_array($defaults['languages']['items'] ?? null) ? $defaults['languages']['items'] : [];

            if (is_array($storedItems) && $storedItems !== []) {
                $items = [];

                foreach ($storedItems as $code => $item) {
                    if (!is_string($code) || !is_array($item)) {
                        continue;
                    }

                    $defItem = (isset($defItems[$code]) && is_array($defItems[$code])) ? $defItems[$code] : null;

                    /** @var array<string, mixed> $item */
                    $items[$code] = ($defItem !== null)
                        ? $this->mergeSection($defItem, $item)
                        : $item;
                }

                if ($items !== []) {
                    $merged['languages']['items'] = $items;
                } else {
                    $merged['languages']['items'] = $defItems;
                }
            } else {
                $merged['languages']['items'] = $defItems;
            }

            return $merged;
        }

        /**
         * Рекурсивное слияние секции: значения из defaults для отсутствующих ключей.
         * Recursive section merge: defaults are used for missing keys.
         *
         * @param array<string, mixed> $defaults Значения по умолчанию / Default values
         * @param array<string, mixed> $stored   Сохранённые значения / Stored values
         * @return array<string, mixed>
         */
        private function mergeSection(array $defaults, array $stored): array
        {
            $out = [];

            foreach ($defaults as $key => $defValue) {
                if (!array_key_exists($key, $stored)) {
                    $out[$key] = $defValue;
                    continue;
                }

                $value = $stored[$key];

                // Ассоциативные массивы обходим рекурсивно, списки и скаляры берём из файла
                // Associative arrays are merged recursively, lists and scalars come from the file
                if (is_array($defValue) && is_array($value) && array_is_list($defValue) === false) {
                    $out[$key] = $this->mergeSection($defValue, $value);
                    continue;
                }

                $out[$key] = $value;
            }

            return $out;
        }

        /**
         * Атомарная запись config.json через .tmp + rename.
         * Atomic write of config.json via .tmp + rename.
         *
         * @param array<string, mixed> $data Нормализованные данные / Normalised data
         * @return bool true — запись выполнена / write succeeded
         */
        private function write(array $data): bool
        {
            if (!is_dir($this->moduleDir)) {
                $this->addError(sprintf(
                    'Cookie Consent: каталог модуля не найден / module directory not found: %s',
                    $this->moduleDir
                ));

                return false;
            }

            if (!is_writable($this->moduleDir)) {
                $this->addError(sprintf(
                    'Cookie Consent: нет прав на запись в каталог модуля / module directory is not writable: %s',
                    $this->moduleDir
                ));

                return false;
            }

            // Кодирование JSON / JSON encoding
            try {
                $json = json_encode($data, self::JSON_FLAGS);
            } catch (JsonException $e) {
                $this->addError(sprintf(
                    'Cookie Consent: не удалось закодировать config.json / cannot encode config.json: %s',
                    $e->getMessage()
                ));

                return false;
            }

            if (!is_string($json)) {
                $this->addError(
                    'Cookie Consent: не удалось закодировать config.json / cannot encode config.json'
                );

                return false;
            }

            // Завершающий перевод строки для корректного diff / Trailing newline for a clean diff
            $json .= "\n";

            $tmpPath = $this->configPath . '.tmp';

            $bytes = @file_put_contents($tmpPath, $json, LOCK_EX);

            if ($bytes === false) {
                $this->addError(sprintf(
                    'Cookie Consent: не удалось записать временный файл / cannot write temporary file: %s',
                    $tmpPath
                ));

                return false;
            }

            if (@rename($tmpPath, $this->configPath) === false) {
                @unlink($tmpPath);

                $this->addError(sprintf(
                    'Cookie Consent: не удалось переименовать временный файл / cannot rename temporary file: %s',
                    $this->configPath
                ));

                return false;
            }

            // Сбрасываем OPcache для нового содержимого / Invalidate OPcache for the new content
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($this->configPath, true);
            }

            clearstatcache(true, $this->configPath);

            return true;
        }

        /**
         * Преобразование значения в bool (POST-строки, числа, настоящие bool).
         * Convert a value to bool (POST strings, numbers, real booleans).
         *
         * @param mixed $value    Исходное значение / Source value
         * @param bool  $fallback Значение при нераспознанном вводе / Value for unrecognised input
         * @return bool
         */
        private function toBool(mixed $value, bool $fallback): bool
        {
            if (is_bool($value)) {
                return $value;
            }

            if (is_int($value) || is_float($value)) {
                return $value != 0;
            }

            if (is_string($value)) {
                $normalised = strtolower(trim($value));

                if (in_array($normalised, self::TRUTHY, true)) {
                    return true;
                }

                if (in_array($normalised, self::FALSY, true)) {
                    return false;
                }
            }

            return $fallback;
        }

        /**
         * Преобразование значения в int с ограничением диапазона.
         * Convert a value to int with a clamped range.
         *
         * @param mixed $value    Исходное значение / Source value
         * @param int   $fallback Значение по умолчанию / Fallback value
         * @param int   $min      Минимальное значение / Minimum value
         * @param int   $max      Максимальное значение / Maximum value
         * @return int
         */
        private function toInt(mixed $value, int $fallback, int $min, int $max): int
        {
            if (is_int($value)) {
                $number = $value;
            } elseif (is_float($value)) {
                $number = (int)$value;
            } elseif (is_bool($value)) {
                $number = $value ? 1 : 0;
            } elseif (is_string($value) && is_numeric(trim($value))) {
                $number = (int)trim($value);
            } else {
                $number = $fallback;
            }

            if ($number < $min) {
                return $min;
            }

            if ($number > $max) {
                return $max;
            }

            return $number;
        }

        /**
         * Проверка значения по белому списку строк.
         * Validate a value against a string allow-list.
         *
         * @param mixed        $value    Исходное значение / Source value
         * @param list<string> $allowed  Допустимые значения / Allowed values
         * @param string       $fallback Значение по умолчанию / Fallback value
         * @return string
         */
        private function toEnum(mixed $value, array $allowed, string $fallback): string
        {
            if (is_string($value)) {
                $candidate = trim($value);

                if (in_array($candidate, $allowed, true)) {
                    return $candidate;
                }
            }

            if (in_array($fallback, $allowed, true)) {
                return $fallback;
            }

            return (string)($allowed[0] ?? '');
        }

        /**
         * Очистка многострочного текста (удаление нулевых байтов, нормализация EOL).
         * Clean a multi-line text (remove null bytes, normalise EOL).
         *
         * @param string $value Исходный текст / Source text
         * @return string
         */
        private function sanitizeText(string $value): string
        {
            $clean = str_replace("\0", '', $value);
            $clean = str_replace(["\r\n", "\r"], "\n", $clean);

            return trim($clean);
        }

        /**
         * Очистка однострочного значения (label, selector, version).
         * Clean a single-line value (label, selector, version).
         *
         * @param string $value     Исходная строка / Source string
         * @param int    $maxLength Максимальная длина / Maximum length
         * @return string
         */
        private function sanitizeLine(string $value, int $maxLength): string
        {
            $clean = str_replace("\0", '', $value);

            // Переводы строк и табуляция превращаются в пробел / Newlines and tabs become a space
            $clean = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $clean);

            // Управляющие символы удаляются / Control characters are removed
            $clean = (string)preg_replace('/[\x00-\x1F\x7F]/u', '', $clean);

            // Угловые скобки в селекторе и подписи недопустимы / Angle brackets are not allowed
            $clean = str_replace(['<', '>'], '', $clean);

            $clean = trim((string)preg_replace('/\s+/u', ' ', $clean));

            if ($maxLength > 0) {
                $clean = function_exists('mb_substr')
                    ? mb_substr($clean, 0, $maxLength, 'UTF-8')
                    : substr($clean, 0, $maxLength);
            }

            return $clean;
        }

        /**
         * Очистка кода скрипта (удаление нулевых байтов, обрезка внешних пробелов).
         * Clean a script code (remove null bytes, trim outer whitespace).
         *
         * @param string $value Исходный код / Source code
         * @return string
         */
        private function sanitizeCode(string $value): string
        {
            $clean = str_replace("\0", '', $value);

            return trim($clean);
        }

        /**
         * Добавление сообщения об ошибке / Append an error message.
         *
         * @param string $message Текст ошибки / Error text
         * @return void
         */
        private function addError(string $message): void
        {
            $this->errors[] = $message;
        }
    }
}