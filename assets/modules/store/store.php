<?php
/**
 * VoloLution Store — точка входа модуля / Module entry point.
 *
 * Классическая архитектура: один вход, POST-формы, CSRF, POST/Redirect/GET.
 * Без iframe, без Vue/React, без AJAX-костылей.
 * Classic architecture: single entry point, POST forms, CSRF, POST/Redirect/GET.
 * No iframe, no Vue/React, no AJAX workarounds.
 *
 * Подключается из дескриптора модуля install/assets/modules/store.tpl:
 * Included from the module descriptor install/assets/modules/store.tpl:
 *     include_once(MODX_BASE_PATH . 'assets/modules/store/store.php');
 *
 * Модуль автономен: автозагрузка классов из assets/modules/store/src/
 * (namespace Vololution\Store\), без Composer и без корневого src/.
 * The module is self-contained: classes are autoloaded from assets/modules/store/src/
 * (namespace Vololution\Store\), with no Composer and no root src/.
 *
 * Автоопределение ранее установленных дополнений:
 * Auto-detection of previously installed extras:
 *  если пакет из каталога отсутствует в реестре, модуль ищет его элемент
 *  в site_snippets, site_plugins, site_modules и, найдя, записывает версию
 *  в реестр с source = detected. Так сайт, где дополнения стояли до появления
 *  нового Store, сразу получает корректные бейджи.
 *  when a catalog package is absent from the registry, the module looks for its
 *  element in site_snippets, site_plugins, site_modules and, once found, records
 *  the version with source = detected. A site where the extras were installed
 *  before the new Store therefore gets correct badges at once.
 *
 * @package  Vololution\Store
 * @version  2.0.3
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Защита от прямого вызова / Direct-call protection
// ---------------------------------------------------------------------------
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    // Модуль запускается только из менеджера / The module runs from the manager only
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the MODX Content Manager instead of accessing this file directly.');
}

if (!defined('MODX_BASE_PATH')) {
    // Без базового пути работа невозможна / Without the base path nothing works
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />MODX_BASE_PATH is not defined.');
}

// ---------------------------------------------------------------------------
// Автозагрузка классов модуля / Module class autoloading
// ---------------------------------------------------------------------------
// Регистрируем один простой загрузчик для src/: Composer не используется.
// Register a single simple loader for src/: Composer is not used.
if (!function_exists('voloStoreAutoload')) {
    /**
     * Автозагрузчик классов Vololution\Store\* / Autoloader for Vololution\Store\* classes.
     *
     * Vololution\Store\Catalog       → src/Catalog.php
     * Vololution\Store\Installer\Foo → src/Installer/Foo.php (подпапки допускаются / subfolders allowed)
     *
     * @param  string $class Полное имя класса / Fully qualified class name
     * @return void
     */
    function voloStoreAutoload(string $class): void
    {
        // Префикс пространства имён модуля / The module namespace prefix
        $prefix = 'Vololution\\Store\\';

        // Чужие классы игнорируем / Ignore classes of other namespaces
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }

        // Относительное имя класса внутри namespace / Relative class name inside the namespace
        $relative = substr($class, strlen($prefix));

        // Разрешены только буквы, цифры, подчёркивания и разделители подпапок
        // Only letters, digits, underscores and subfolder separators are allowed
        if ($relative === '' || preg_match('/^[A-Za-z0-9_\\\\]+$/', $relative) !== 1) {
            return;
        }

        // Проверка на выход за пределы каталога / Path traversal check
        if (strpos($relative, '..') !== false) {
            return;
        }

        // Полный путь к файлу класса / Full path to the class file
        $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';

        // Подключаем файл, если он существует / Include the file when it exists
        if (is_file($file)) {
            require_once $file;
        }
    }
}

spl_autoload_register('voloStoreAutoload');

// ---------------------------------------------------------------------------
// Конфигурация модуля / Module configuration
// ---------------------------------------------------------------------------
$storeConfigFile = __DIR__ . '/config.php';

if (!is_file($storeConfigFile)) {
    // Конфигурация обязательна / The configuration is mandatory
    die('<b>VoloLution Store:</b> config.php not found.');
}

/** @var array<string, mixed> $storeConfig */
$storeConfig = require $storeConfigFile;

if (!is_array($storeConfig) || $storeConfig === []) {
    // Конфигурация должна быть непустым массивом / The configuration must be a non-empty array
    die('<b>VoloLution Store:</b> config.php must return a non-empty array.');
}

// Короткие ссылки на часто используемые секции / Short references to frequently used sections
$storePaths = (array) ($storeConfig['paths'] ?? []);
$storeUi    = (array) ($storeConfig['ui'] ?? []);
$storeSec   = (array) ($storeConfig['security'] ?? []);
$storeInst  = (array) ($storeConfig['install'] ?? []);

// ---------------------------------------------------------------------------
// Проверка прав / Permission check
// ---------------------------------------------------------------------------
if (!isset($modx) || !is_object($modx)) {
    // Контекст MODX обязателен / The MODX context is mandatory
    die('<b>VoloLution Store:</b> $modx is not available.');
}

if (!empty($storeSec['require_manager_session']) && empty($_SESSION['mgrValidated'])) {
    // Требуется авторизованная сессия менеджера / An authenticated manager session is required
    $modx->webAlertAndQuit('No access');
}

$storePermission = (string) ($storeSec['require_permission'] ?? 'exec_module');
if ($storePermission !== '' && !$modx->hasPermission($storePermission)) {
    // Недостаточно прав / Insufficient permissions
    $modx->webAlertAndQuit('No access');
}

// ---------------------------------------------------------------------------
// Служебные функции модуля / Module helper functions
// ---------------------------------------------------------------------------
// Все функции с префиксом voloStore*, чтобы не пересечься с ядром CMS.
// All functions are prefixed with voloStore*, to avoid collisions with the CMS core.
if (!function_exists('voloStoreEnsureDir')) {
    /**
     * Создать каталог при отсутствии / Create the directory when it is missing.
     *
     * Каталог создаётся пошагово, чтобы точно знать, на каком уровне не хватило прав.
     * The directory is created step by step to know exactly which level lacks permissions.
     *
     * @param  string $dir Путь к каталогу / Directory path
     * @return bool        true, если каталог существует и доступен на запись / true when it exists and is writable
     */
    function voloStoreEnsureDir(string $dir): bool
    {
        if ($dir === '') {
            return false;
        }

        // Нормализуем разделители и завершающий слеш / Normalise the separators and the trailing slash
        $dir = rtrim(str_replace('\\', '/', $dir), '/');

        if ($dir === '' || $dir === '.') {
            return false;
        }

        // Каталог уже есть — проверяем право записи / The directory exists — verify write access
        if (is_dir($dir)) {
            return is_writable($dir);
        }

        // Собираем отсутствующие уровни снизу вверх / Collect the missing levels from the bottom up
        $missing = [];
        $cursor  = $dir;

        while ($cursor !== '' && $cursor !== '.' && $cursor !== '/' && !is_dir($cursor)) {
            $missing[] = $cursor;

            $parent = rtrim(str_replace('\\', '/', dirname($cursor)), '/');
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

            if (!@mkdir($path, 0755) && !is_dir($path)) {
                return false;
            }

            // Явные права: umask может их урезать / Explicit permissions: umask may reduce them
            @chmod($path, 0755);
        }

        return is_dir($dir) && is_writable($dir);
    }
}

if (!function_exists('voloStoreUrl')) {
    /**
     * Построить URL страницы модуля / Build the module page URL.
     *
     * @param  int                  $moduleId Идентификатор модуля / Module identifier
     * @param  array<string, mixed> $params   Дополнительные GET-параметры / Additional GET parameters
     * @return string
     */
    function voloStoreUrl(int $moduleId, array $params = []): string
    {
        // Базовая страница модуля в менеджере / Base module page in the manager
        $url = 'index.php?a=112&id=' . $moduleId;

        // Дополнительные параметры / Additional parameters
        if ($params !== []) {
            $url .= '&' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }
}

if (!function_exists('voloStoreRedirect')) {
    /**
     * Редирект и завершение работы / Redirect and terminate.
     *
     * @param  string $url Целевой URL / Target URL
     * @return never
     */
    function voloStoreRedirect(string $url): void
    {
        // Никакого вывода до заголовков / No output before the headers
        if (!headers_sent()) {
            header('Location: ' . $url, true, 302);
        }
        exit;
    }
}

if (!function_exists('voloStoreFlashAdd')) {
    /**
     * Добавить flash-сообщение / Add a flash message.
     *
     * @param  string $type Тип: success | error | warning | info / Type
     * @param  string $text Текст сообщения / Message text
     * @return void
     */
    function voloStoreFlashAdd(string $type, string $text): void
    {
        // Сообщения живут в сессии до следующего GET / Messages live in the session until the next GET
        $_SESSION['volo_store_flash']   = is_array($_SESSION['volo_store_flash'] ?? null) ? $_SESSION['volo_store_flash'] : [];
        $_SESSION['volo_store_flash'][] = ['type' => $type, 'text' => $text];
    }
}

if (!function_exists('voloStoreFlashPull')) {
    /**
     * Забрать и очистить flash-сообщения / Take and clear the flash messages.
     *
     * @return array<int, array{type: string, text: string}>
     */
    function voloStoreFlashPull(): array
    {
        // Читаем и сразу очищаем / Read and clear immediately
        $messages = is_array($_SESSION['volo_store_flash'] ?? null) ? $_SESSION['volo_store_flash'] : [];
        unset($_SESSION['volo_store_flash']);

        // Оставляем только корректные элементы / Keep only well-formed entries
        $result = [];
        foreach ($messages as $message) {
            if (!is_array($message) || !isset($message['text'])) {
                continue;
            }
            $result[] = [
                'type' => (string) ($message['type'] ?? 'info'),
                'text' => (string) $message['text'],
            ];
        }

        return $result;
    }
}

if (!function_exists('voloStoreCheckCsrf')) {
    /**
     * Обязательная проверка CSRF-токена / Mandatory CSRF token check.
     *
     * Выполняется ДО любой установки, распаковки и SQL.
     * Runs BEFORE any installation, extraction or SQL.
     *
     * @param  array<string, mixed> $security Секция security конфигурации / The security config section
     * @return string                          Сообщение об ошибке или пустая строка / Error message or an empty string
     */
    function voloStoreCheckCsrf(array $security): string
    {
        // Проверка отключена в конфигурации / The check is disabled in the configuration
        if (empty($security['require_csrf'])) {
            return '';
        }

        // Ядро CMS должно предоставлять checkCsrfToken(); иначе — отказ
        // The CMS core must provide checkCsrfToken(); otherwise fail closed
        if (!function_exists('checkCsrfToken')) {
            return 'CSRF helper checkCsrfToken() is not available.';
        }

        // Токен отсутствует в запросе / The token is missing in the request
        if (empty($_POST['csrf_token']) && empty($_POST['csrftoken'])) {
            return 'CSRF token is missing.';
        }

        // Штатная проверка ядра (при провале завершает запрос) / Core check (terminates on failure)
        checkCsrfToken();

        return '';
    }
}

if (!function_exists('voloStoreCompareVersions')) {
    /**
     * Сравнить две версии / Compare two versions.
     *
     * @param  string $candidate Версия из каталога / Catalog version
     * @param  string $installed Установленная версия / Installed version
     * @return int|null         1 | 0 | -1 либо null, если сравнить нельзя / or null when not comparable
     */
    function voloStoreCompareVersions(string $candidate, string $installed): ?int
    {
        // Пустые значения не сравниваем / Empty values are not compared
        if ($candidate === '' || $installed === '') {
            return null;
        }

        // Допустимый формат: 1, 1.2, 1.2.3, 1.2.3.4 с суффиксом / Accepted format
        $pattern = '/^\d+(\.\d+){0,3}(-[0-9A-Za-z.\-]+)?$/';
        if (preg_match($pattern, $candidate) !== 1 || preg_match($pattern, $installed) !== 1) {
            return null;
        }

        // Штатное сравнение / Standard comparison
        return version_compare($candidate, $installed);
    }
}

if (!function_exists('voloStoreLocalize')) {
    /**
     * Выбрать строку описания по языку менеджера / Pick the description by manager language.
     *
     * @param  mixed  $value    Строка или объект {ru, en} / A string or a {ru, en} object
     * @param  string $language Текущий язык / Current language
     * @param  string $fallback Язык по умолчанию / Default language
     * @return string
     */
    function voloStoreLocalize($value, string $language, string $fallback = 'en'): string
    {
        // Простая строка возвращается как есть / A plain string is returned as is
        if (is_string($value)) {
            return $value;
        }

        // Не массив — описания нет / Not an array — no description
        if (!is_array($value)) {
            return '';
        }

        // Приоритет: текущий язык → язык по умолчанию → первый непустой
        // Priority: current language → default language → first non-empty value
        foreach ([$language, $fallback] as $key) {
            if (isset($value[$key]) && is_string($value[$key]) && $value[$key] !== '') {
                return $value[$key];
            }
        }

        foreach ($value as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }
}

// ---------------------------------------------------------------------------
// Автоопределение установленных дополнений / Auto-detecting installed extras
// ---------------------------------------------------------------------------
if (!function_exists('voloStoreExtractVersion')) {
    /**
     * Извлечь версию из описания элемента / Extract a version from an element description.
     *
     * Поддерживаются форматы:
     * The supported formats:
     *   <strong>1.4.0</strong>
     *   @version 1.4.0
     *   1.4.0 (в первых 200 символах, если других подсказок нет)
     *   1.4.0 (inside the first 200 characters when there is no other hint)
     *
     * @param  string $text Описание или заголовок / The description or header
     * @return string       Версия или пустая строка / The version or an empty string
     */
    function voloStoreExtractVersion(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        // Основной формат дескрипторов Evo: <strong>1.4.0</strong>
        // The main Evo descriptor format: <strong>1.4.0</strong>
        if (preg_match('#<strong>\s*v?([0-9][0-9A-Za-z.\-]*)\s*</strong>#i', $text, $matches) === 1) {
            return trim((string) $matches[1], " \t.");
        }

        // Формат аннотации: @version 1.4.0 / The annotation format: @version 1.4.0
        if (preg_match('/@version\s+v?([0-9][0-9A-Za-z.\-]*)/i', $text, $matches) === 1) {
            return trim((string) $matches[1], " \t.");
        }

        // Резерв: первое число вида 1.4 или 1.4.0 в начале описания
        // Fallback: the first number like 1.4 or 1.4.0 at the start of the description
        $head = substr($text, 0, 200);
        if (preg_match('/(?:^|[\s(\[])(\d+\.\d+(?:\.\d+){0,2})(?=[\s)\],;]|$)/', $head, $matches) === 1) {
            return trim((string) $matches[1], " \t.");
        }

        return '';
    }
}

if (!function_exists('voloStoreFindElement')) {
    /**
     * Найти элемент в таблицах ядра по возможным именам / Find an element in the core tables by possible names.
     *
     * Проверяются site_snippets, site_plugins, site_modules — в них лежат
     * сниппеты, плагины и модули Evolution CMS.
     * The tables site_snippets, site_plugins and site_modules are checked; they
     * hold the Evolution CMS snippets, plugins and modules.
     *
     * @param  object             $modx       Контекст MODX / The MODX context
     * @param  array<int, string> $names      Возможные имена элемента / The possible element names
     * @param  array<int, string> $tables     Таблицы для проверки / The tables to check
     * @return array<string, mixed>|null      Данные найденного элемента или null / The found element data or null
     */
    function voloStoreFindElement(object $modx, array $names, array $tables): ?array
    {
        // Имена без пустых значений и дублей / Names without empty values and duplicates
        $candidates = [];
        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $candidates[strtolower($name)] = $name;
            }
        }

        if ($candidates === [] || $tables === []) {
            return null;
        }

        $db = $modx->db ?? null;
        if (!is_object($db)) {
            return null;
        }

        // Список для SQL IN / The list for the SQL IN clause
        $quoted = [];
        foreach ($candidates as $name) {
            $escaped  = method_exists($db, 'escape') ? (string) $db->escape($name) : $name;
            $escaped  = trim($escaped, "'");
            $quoted[] = "'" . $escaped . "'";
        }

        $quotedList = implode(', ', $quoted);

        foreach ($tables as $tableName) {
            $table = (string) $modx->getFullTableName($tableName);
            if ($table === '') {
                continue;
            }

            // Ищем по имени; колонки description у модулей и сниппетов есть всегда
            // The lookup is by name; the description column always exists for modules and snippets
            $sql = 'SELECT name, description FROM ' . $table
                . ' WHERE name IN (' . $quotedList . ') LIMIT 1';

            try {
                $result = $db->query($sql);
            } catch (\Throwable $error) {
                // Таблицы может не быть в нестандартной сборке / The table may be missing in a non-standard build
                continue;
            }

            if ($result === false || $result === null) {
                continue;
            }

            $row = $db->getRow($result);
            if (!is_array($row) || $row === []) {
                continue;
            }

            return [
                'table'       => $tableName,
                'name'        => (string) ($row['name'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
            ];
        }

        return null;
    }
}

if (!function_exists('voloStoreSyncInstalled')) {
    /**
     * Синхронизировать реестр с фактически установленными элементами / Sync the registry with the elements really present.
     *
     * Двусторонняя синхронизация:
     *  1) если пакет из каталога отсутствует в реестре, но найден в БД — добавляется с source = detected;
     *  2) если пакет есть в реестре, но его элемент удалён из БД — запись удаляется из реестра.
     * Bidirectional synchronisation:
     *  1) when a catalog package is absent from the registry but exists in the DB — it is added with source = detected;
     *  2) when a package is in the registry but its element was removed from the DB — the entry is purged from the registry.
     *
     * @param  object                           $modx     Контекст MODX / The MODX context
     * @param  object                           $registry Vololution\Store\InstalledRegistry
     * @param  array<int, array<string, mixed>> $packages Пакеты каталога / Catalog packages
     * @param  array<string, mixed>             $detect   Настройки определения / Detection settings
     * @return array<string, mixed>                       Счётчики и найденные записи / Counters and detected entries
     */
    function voloStoreSyncInstalled(object $modx, object $registry, array $packages, array $detect): array
    {
        $stats = ['detected' => 0, 'removed' => 0, 'checked' => 0, 'items' => [], 'saved' => false];

        // Проверка включена? / Is the detection enabled?
        if (empty($detect['enabled'])) {
            return $stats;
        }

        // Таблицы элементов Evolution CMS для проверки / Evolution CMS element tables to check
        $defaultTables = [
            'site_snippets',
            'site_plugins',
            'site_modules',
            'site_htmlsnippets',
            'site_templates',
            'site_tmplvars',
        ];
        $tables = (array) ($detect['tables'] ?? $defaultTables);
        $tables = array_values(array_unique(array_merge(
            array_filter(array_map('strval', $tables)),
            $defaultTables
        )));

        // Источник, который пишется в реестр / The source stored in the registry
        $source = (string) ($detect['source'] ?? 'detected');

        foreach ($packages as $package) {
            if (!is_array($package)) {
                continue;
            }

            // Идентификатор пакета / The package identifier
            $id = (string) ($package['id'] ?? ($package['alias'] ?? ''));
            if ($id === '') {
                continue;
            }

            $stats['checked']++;

            // Возможные имена элемента / The possible element names
            $names = [
                (string) ($package['name_in_modx'] ?? ''),
                (string) ($package['name'] ?? ''),
                (string) ($package['alias'] ?? ''),
                $id,
            ];

            $found = voloStoreFindElement($modx, $names, $tables);

            // Пакет уже числится в реестре / The package is already listed in the registry
            if ($registry->has($id)) {
                // Если элемента в БД больше нет — убираем устаревшую запись из реестра
                // When the element no longer exists in the DB — remove the stale registry entry
                if ($found === null && $registry->remove($id)) {
                    $stats['removed']++;
                }
                continue;
            }

            // Пакет не в реестре и не найден в БД / Not in the registry and not found in the DB
            if ($found === null) {
                continue;
            }

            // Версия из описания элемента / The version from the element description
            $detectedVersion = voloStoreExtractVersion($found['description']);

            // Версия не найдена — берём из каталога / No version found — take the catalog one
            $catalogVersion = (string) ($package['version'] ?? '');
            $version        = $detectedVersion !== '' ? $detectedVersion : $catalogVersion;

            if ($version === '') {
                continue;
            }

            // Запись в реестр / The registry entry
            $registry->set($id, [
                'version'      => $version,
                'installed_at' => gmdate('c'),
                'source'       => $source,
            ]);

            $stats['detected']++;
            $stats['items'][] = [
                'id'      => $id,
                'name'    => $found['name'],
                'table'   => $found['table'],
                'version' => $version,
                'source'  => $detectedVersion !== '' ? 'description' : 'catalog',
            ];
        }

        // Сохраняем один раз, только если реестр изменился / Save once, only when the registry changed
        if ($stats['detected'] > 0 || $stats['removed'] > 0) {
            $stats['saved'] = $registry->save();
        }

        return $stats;
    }
}

if (!function_exists('voloStoreBuildRows')) {
    /**
     * Слить каталог с реестром установленных версий / Merge the catalog with the installed registry.
     *
     * @param  array<int, array<string, mixed>> $packages Пакеты каталога / Catalog packages
     * @param  object                           $registry Vololution\Store\InstalledRegistry
     * @param  array<string, mixed>             $ui       Секция ui конфигурации / The ui config section
     * @param  string                           $language Язык описаний / Description language
     * @return array<int, array<string, mixed>>
     */
    function voloStoreBuildRows(array $packages, object $registry, array $ui, string $language): array
    {
        // Маппинг категорий на типы / Category-to-type mapping
        $categoryMap = (array) ($ui['category_map'] ?? []);
        // Подписи бейджей / Badge labels
        $badges = (array) ($ui['badges'] ?? []);
        // Язык по умолчанию / Default language
        $fallbackLanguage = (string) ($ui['default_language'] ?? 'en');

        $rows = [];

        foreach ($packages as $package) {
            if (!is_array($package)) {
                continue;
            }

            // Идентификатор пакета: alias, иначе name / Package id: alias, otherwise name
            $id = (string) ($package['alias'] ?? $package['name'] ?? '');
            if ($id === '') {
                continue;
            }

            // Версия из каталога / Version from the catalog
            $catalogVersion = (string) ($package['version'] ?? '');

            // Категория и тип / Category and type
            $category = (string) ($package['category'] ?? '');
            $type     = (string) ($categoryMap[$category] ?? $category);

            // Запись реестра / Registry entry
            $installed        = $registry->get($id);
            $installedVersion = is_array($installed) ? (string) ($installed['version'] ?? '') : '';

            // Определение статуса / Status detection
            if ($installedVersion === '') {
                // В реестре нет — новый пакет / Absent from the registry — new package
                $status = 'new';
            } else {
                $comparison = voloStoreCompareVersions($catalogVersion, $installedVersion);
                if ($comparison === null) {
                    // Версии несравнимы — не объявляем обновление / Incomparable versions — do not advertise an update
                    $status = 'installed';
                } elseif ($comparison > 0) {
                    // Каталог новее установленного / The catalog is newer than the installed version
                    $status = 'update';
                } else {
                    $status = 'installed';
                }
            }

            $rows[] = [
                'id'                => $id,
                'title'             => (string) ($package['name'] ?? $id),
                'version'           => $catalogVersion,
                'description'       => voloStoreLocalize($package['description'] ?? '', $language, $fallbackLanguage),
                'type'              => $type,
                'category'          => $category,
                'author'            => (string) ($package['author'] ?? ''),
                'date'              => (string) ($package['updated'] ?? ($package['date'] ?? '')),
                'file'              => (string) ($package['file'] ?? ''),
                'name_in_modx'      => (string) ($package['name_in_modx'] ?? ($package['name'] ?? $id)),
                'catalog_status'    => (string) ($package['status'] ?? ''),
                'patched'           => !empty($package['patched']),
                'installed_version' => $installedVersion,
                'installed_at'      => is_array($installed) ? (string) ($installed['installed_at'] ?? '') : '',
                'installed_source'  => is_array($installed) ? (string) ($installed['source'] ?? '') : '',
                'status'            => $status,
                'badge'             => (string) ($badges[$status] ?? $status),
            ];
        }

        return $rows;
    }
}

// ---------------------------------------------------------------------------
// Подготовка каталогов модуля / Prepare the module directories
// ---------------------------------------------------------------------------
// Рабочие каталоги модуля создаются при первом запуске.
// The module working directories are created on the first run.
$storeDirErrors = [];
foreach (['work', 'tmp', 'backup'] as $storeDirKey) {
    $storeDir = (string) ($storePaths[$storeDirKey] ?? '');
    if ($storeDir !== '' && !voloStoreEnsureDir($storeDir)) {
        $storeDirErrors[] = $storeDir;
    }
}

// ---------------------------------------------------------------------------
// Каталог реестра установленных версий / The installed registry directory
// ---------------------------------------------------------------------------
// Реестр лежит в assets/cache/store/installed.json; каталог создаётся сразу,
// чтобы save() не зависел от прав на создание файла в несуществующей папке.
// The registry lives in assets/cache/store/installed.json; the directory is
// created right away so that save() does not depend on creating a file inside
// a missing folder.
$storeRegistryFile = (string) ($storePaths['installed'] ?? '');
$storeRegistryDir  = $storeRegistryFile !== ''
    ? rtrim(str_replace('\\', '/', dirname($storeRegistryFile)), '/')
    : '';

$storeRegistryDirReady = false;
if ($storeRegistryDir !== '' && $storeRegistryDir !== '.') {
    $storeRegistryDirReady = voloStoreEnsureDir($storeRegistryDir);

    if (!$storeRegistryDirReady) {
        // Каталог реестра недоступен: показываем предупреждение один раз
        // The registry directory is unavailable: warn once
        $storeDirErrors[] = $storeRegistryDir;
    }
}

// ---------------------------------------------------------------------------
// Язык интерфейса / UI language
// ---------------------------------------------------------------------------
// Язык менеджера, только ru или en / Manager language, ru or en only
$storeLanguage = substr((string) ($modx->config['manager_language'] ?? 'english'), 0, 2);
if (!in_array($storeLanguage, (array) ($storeUi['languages'] ?? ['ru', 'en']), true)) {
    $storeLanguage = (string) ($storeUi['default_language'] ?? 'ru');
}

// Файл языка интерфейса / The UI language file
$storeLangFiles = (array) ($storeUi['lang_files'] ?? []);
$storeLangFile  = (string) ($storeLangFiles[$storeLanguage] ?? '');
$storeLang      = [];

if ($storeLangFile !== '') {
    $storeLangPath = rtrim((string) ($storePaths['lang'] ?? ''), '/') . '/' . $storeLangFile;
    if (is_file($storeLangPath)) {
        $loadedLang = require $storeLangPath;
        if (is_array($loadedLang)) {
            $storeLang = $loadedLang;
        }
    }
}

// Минимальный запасной набор строк, если языковой файл ещё не создан
// Minimal fallback strings for the case when the language file is not created yet
$storeLang += [
    'error_unknown_action' => 'Неизвестное действие / Unknown action',
    'error_csrf'           => 'Проверка CSRF-токена не пройдена / CSRF token check failed',
    'error_package_id'     => 'Пакет не найден в каталоге / Package not found in the catalog',
    'error_install'        => 'Ошибка установки / Installation error',
    'flash_installed'      => 'Пакет установлен / Package installed',
    'flash_refresh'        => 'Каталог обновлён / Catalog refreshed',
    'flash_detected'       => 'Найдены ранее установленные дополнения / Previously installed extras were detected',
    'warning_registry'     => 'Не удалось сохранить реестр установленных версий / Failed to save the installed registry',
    'warning_registry_dir' => 'Каталог реестра недоступен на запись / The registry directory is not writable',
    'warning_cache'        => 'Ошибка очистки кэша CMS / CMS cache purge error',
];

// ---------------------------------------------------------------------------
// Идентификатор модуля и базовый URL / Module identifier and base URL
// ---------------------------------------------------------------------------
$storeModuleId  = (int) ($_REQUEST['id'] ?? 0);
$storeModuleUrl = voloStoreUrl($storeModuleId);

// ---------------------------------------------------------------------------
// Объекты модуля / Module objects
// ---------------------------------------------------------------------------
// Реестр установленных версий / The installed-versions registry
$storeRegistry = new \Vololution\Store\InstalledRegistry($storeRegistryFile);

// Каталог пакетов / The package catalog
$storeCatalog = new \Vololution\Store\Catalog($storeConfig);

// Сообщения, отображаемые на странице / Messages rendered on the page
$storeFlashes = [];

// Настройки автоопределения установленных дополнений
// The auto-detection settings for previously installed extras
$storeDetect = (array) ($storeConfig['detect'] ?? []);
$storeDetect += [
    'enabled'      => true,
    'tables'       => ['site_snippets', 'site_plugins', 'site_modules'],
    'source'       => 'detected',
    'scan_ttl'     => 3600,
];

// ---------------------------------------------------------------------------
// Обработка POST / POST handling
// ---------------------------------------------------------------------------
if ((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // 1. CSRF — строго до любых операций / CSRF — strictly before any operations
    $storeCsrfError = voloStoreCheckCsrf($storeSec);
    if ($storeCsrfError !== '') {
        voloStoreFlashAdd('error', (string) ($storeLang['error_csrf'] ?? 'CSRF') . ' ' . $storeCsrfError);

        // POST/Redirect/GET: повторное обновление страницы не повторит запрос
        // POST/Redirect/GET: refreshing the page will not repeat the request
        voloStoreRedirect($storeModuleUrl);
    }

    // 2. Действие из формы / The action submitted by the form
    $storeAction = (string) ($_POST['action'] ?? '');

    // 3. Увеличенный лимит времени для тяжёлых операций / Extended time limit for heavy operations
    $storeTimeLimit = (int) ($storeInst['time_limit'] ?? 0);
    if ($storeTimeLimit > 0) {
        @set_time_limit($storeTimeLimit);
    }

    $storeRedirectParams = [];

    try {
        switch ($storeAction) {
            // -----------------------------------------------------------------
            // Обновление каталога / Catalog refresh
            // -----------------------------------------------------------------
            case 'refresh_catalog':
                $storeCatalog->load(true);

                $storeCatalogMeta = $storeCatalog->meta();
                $storeCatalogWarn = (string) ($storeCatalogMeta['warning'] ?? '');

                if ($storeCatalogWarn !== '') {
                    // Каталог отдан из кэша — предупреждаем / Served from the cache — warn the user
                    voloStoreFlashAdd('warning', $storeCatalogWarn);
                    $storeRedirectParams['warn'] = 1;
                } else {
                    voloStoreFlashAdd('success', (string) ($storeLang['flash_refresh'] ?? 'Catalog refreshed'));
                    $storeRedirectParams['done'] = 'refresh';
                }

                // После обновления каталога разрешаем повторное автоопределение
                // A catalog refresh re-enables the auto-detection
                unset($_SESSION['volo_store_scan_at']);
                break;

            // -----------------------------------------------------------------
            // Установка и переустановка из каталога / Install and reinstall from the catalog
            // -----------------------------------------------------------------
            case 'install':
            case 'reinstall':
                // Пакет определяется только идентификатором / The package is identified by id only
                $storePackageId = trim((string) ($_POST['package_id'] ?? ''));
                if ($storePackageId === '') {
                    throw new \Vololution\Store\StoreException((string) ($storeLang['error_package_id'] ?? 'Package not found'));
                }

                // Данные пакета берём из каталога, а не из формы:
                // URL, версия и имя файла из POST не принимаются.
                // Package data come from the catalog, not from the form:
                // URL, version and file name from POST are never trusted.
                $storeCatalog->load(false);
                $storeEntry = $storeCatalog->find($storePackageId);
                if ($storeEntry === null) {
                    throw new \Vololution\Store\StoreException((string) ($storeLang['error_package_id'] ?? 'Package not found'));
                }

                // Установщик пакета / The package installer
                $storeInstaller = new \Vololution\Store\PackageInstaller($modx, $storeConfig);

                // Переустановка принудительно перезаписывает файлы / Reinstall forces file overwrite
                $storeResult = $storeInstaller->installFromCatalog($storeEntry, [
                    'overwrite' => ($storeAction === 'reinstall') || !empty($storeInst['overwrite_files']),
                    'reinstall' => ($storeAction === 'reinstall'),
                ]);
                break;

            // -----------------------------------------------------------------
            // Установка из локального ZIP / Install from a local ZIP
            // -----------------------------------------------------------------
            case 'upload':
                // Файл обязан прийти через multipart/form-data / The file must arrive via multipart/form-data
                $storeUpload = $_FILES['package'] ?? null;
                if (!is_array($storeUpload)) {
                    throw new \Vololution\Store\StoreException((string) ($storeLang['error_install'] ?? 'Installation error') . ': no file uploaded');
                }

                // Установщик сам проверяет размер, тип, структуру и пути архива
                // The installer validates the size, type, archive layout and paths itself
                $storeInstaller = new \Vololution\Store\PackageInstaller($modx, $storeConfig);

                $storeResult = $storeInstaller->installFromUpload($storeUpload, [
                    'overwrite' => !empty($storeInst['overwrite_files']),
                    'source'    => 'local',
                ]);
                break;

            // -----------------------------------------------------------------
            // Сброс записи из реестра установленных / Forget installed entry
            // -----------------------------------------------------------------
            case 'forget':
                $storePackageId = trim((string) ($_POST['package_id'] ?? ''));
                if ($storePackageId === '') {
                    throw new \Vololution\Store\StoreException((string) ($storeLang['error_package_id'] ?? 'Package not found'));
                }

                if ($storeRegistry->remove($storePackageId) && !$storeRegistry->save()) {
                    $storeRegistryReason = trim((string) $storeRegistry->getLastError());
                    $storeRegistryMessage = (string) ($storeLang['warning_registry'] ?? 'Registry save failed');
                    if ($storeRegistryReason !== '') {
                        $storeRegistryMessage .= ': ' . $storeRegistryReason;
                    }
                    voloStoreFlashAdd('warning', $storeRegistryMessage);
                } else {
                    voloStoreFlashAdd(
                        'info',
                        (string) ($storeLang['flash_forgotten'] ?? 'Статус установки сброшен / Installation status cleared')
                            . ': ' . $storePackageId
                    );
                }

                $storeRedirectParams['done'] = 'forget';
                break;
				
            // -----------------------------------------------------------------
            // Неизвестное действие / Unknown action
            // -----------------------------------------------------------------
            default:
                throw new \Vololution\Store\StoreException((string) ($storeLang['error_unknown_action'] ?? 'Unknown action'));
        }

        // ---------------------------------------------------------------------
        // Успешное выполнение / Successful execution
        // ---------------------------------------------------------------------
        if (isset($storeResult) && is_array($storeResult)) {
            // Идентификатор и версия обязательны для реестра / Id and version are required for the registry
            $storeResultId      = (string) ($storeResult['id'] ?? '');
            $storeResultVersion = (string) ($storeResult['version'] ?? '');

            if ($storeResultId !== '' && $storeResultVersion !== '') {
                // Запись установленной версии / Record the installed version
                $storeRegistry->set($storeResultId, [
                    'version'      => $storeResultVersion,
                    'installed_at' => gmdate('c'),
                    'source'       => (string) ($storeResult['source'] ?? 'catalog'),
                ]);

                // Сохранение реестра на диск / Persist the registry to disk
                if (!$storeRegistry->save()) {
                    // Точная причина из класса реестра, если она известна
                    // The exact reason from the registry class when it is known
                    $storeRegistryReason = trim((string) $storeRegistry->getLastError());

                    $storeRegistryMessage = (string) ($storeLang['warning_registry'] ?? 'Registry save failed');
                    if ($storeRegistryReason !== '') {
                        $storeRegistryMessage .= ': ' . $storeRegistryReason;
                    }

                    voloStoreFlashAdd('warning', $storeRegistryMessage);
                }
            } else {
                // Реестр без идентификатора или версии бессмыслен / A registry entry without id or version is meaningless
                voloStoreFlashAdd(
                    'warning',
                    'Реестр не обновлён: нет id или версии пакета / '
                    . 'The registry was not updated: the package id or version is missing'
                );
            }

            // Предупреждения установщика / Installer warnings
            foreach ((array) ($storeResult['warnings'] ?? []) as $storeWarning) {
                if (is_string($storeWarning) && $storeWarning !== '') {
                    voloStoreFlashAdd('warning', $storeWarning);
                }
            }

            // -----------------------------------------------------------------
            // Обязательная очистка кэша CMS / Mandatory CMS cache purge
            // -----------------------------------------------------------------
            // Обновляет siteCache.idx.php, сниппеты, плагины и настройки.
            // Refreshes siteCache.idx.php, snippets, plugins and settings.
            if (!empty($storeInst['clear_cache'])) {
                $storeCacheType = (string) ($storeInst['clear_cache_type'] ?? 'full');

                try {
                    $modx->clearCache($storeCacheType);
                } catch (\Throwable $storeCacheError) {
                    // Кэш не очистился — установка всё равно успешна / Cache purge failed, the install still succeeded
                    voloStoreFlashAdd(
                        'warning',
                        (string) ($storeLang['warning_cache'] ?? 'Cache purge error') . ': ' . $storeCacheError->getMessage()
                    );
                }
            }

            // Итоговое сообщение / The final message
            $storeResultLabel  = (string) ($storeResult['title'] ?? (string) ($storeResult['id'] ?? ''));
            $storeResultLabel .= $storeResultVersion !== '' ? ' ' . $storeResultVersion : '';

            voloStoreFlashAdd(
                'success',
                (string) ($storeLang['flash_installed'] ?? 'Package installed') . ': ' . $storeResultLabel
            );

            $storeRedirectParams['done'] = (string) ($storeResult['action'] ?? $storeAction);
        }
    } catch (\Vololution\Store\StoreException $storeException) {
        // Ожидаемая ошибка модуля — текст безопасен для показа
        // Expected module error — the text is safe to display
        voloStoreFlashAdd('error', $storeException->getMessage());
        $storeRedirectParams['fail'] = 1;
    } catch (\Throwable $storeThrowable) {
        // Непредвиденная ошибка — детали только в журнал
        // Unexpected error — details go to the log only
        if (!empty($storeConfig['log']['enabled'])) {
            error_log('[VoloLution Store] ' . $storeThrowable->getMessage() . ' in ' . $storeThrowable->getFile() . ':' . $storeThrowable->getLine());
        }

        voloStoreFlashAdd(
            'error',
            (string) ($storeLang['error_install'] ?? 'Installation error') . ': ' . $storeThrowable->getMessage()
        );
        $storeRedirectParams['fail'] = 1;
    }

    // -----------------------------------------------------------------------
    // POST/Redirect/GET / POST/Redirect/GET
    // -----------------------------------------------------------------------
    voloStoreRedirect(voloStoreUrl($storeModuleId, $storeRedirectParams));
}

// ---------------------------------------------------------------------------
// GET: загрузка каталога и подготовка данных для шаблона
// GET: load the catalog and prepare the data for the template
// ---------------------------------------------------------------------------
// Принудительное обновление допускается только через POST / Force refresh is available via POST only
$storeCatalog->load(false);

$storeCatalogMeta = $storeCatalog->meta();
$storeCatalogList = $storeCatalog->packages();

// Предупреждение о работе из кэша / A warning when served from the cache
$storeCatalogWarning = (string) ($storeCatalogMeta['warning'] ?? '');

// ---------------------------------------------------------------------------
// Автоопределение ранее установленных дополнений / Auto-detection of the extras installed earlier
// ---------------------------------------------------------------------------
// Сканирование выполняется не чаще, чем раз в scan_ttl секунд, и только
// если в каталоге есть пакеты, отсутствующие в реестре.
// The scan runs no more often than once per scan_ttl seconds and only when
// the catalog holds packages that are missing from the registry.
$storeDetectStats = ['detected' => 0, 'checked' => 0, 'items' => [], 'saved' => false];

$storeScanAt = (int) ($_SESSION['volo_store_scan_at'] ?? 0);
$storeScanTtl = max(0, (int) ($storeDetect['scan_ttl'] ?? 3600));
$storeScanDue = !empty($storeDetect['enabled'])
    && $storeCatalogList !== []
    && ($storeScanTtl === 0 || (time() - $storeScanAt) >= $storeScanTtl);

if ($storeScanDue) {
    try {
        $storeDetectStats = voloStoreSyncInstalled($modx, $storeRegistry, $storeCatalogList, $storeDetect);

        // Метка времени: следующее сканирование не раньше TTL
        // The timestamp: the next scan is not earlier than the TTL
        $_SESSION['volo_store_scan_at'] = time();
    } catch (\Throwable $storeDetectError) {
        // Сбой автоопределения не должен ломать страницу / A detection failure must not break the page
        if (!empty($storeConfig['log']['enabled'])) {
            error_log('[VoloLution Store] detection failed: ' . $storeDetectError->getMessage());
        }
    }

    // Реестр не сохранился — показываем причину / The registry was not saved — show the reason
    if ($storeDetectStats['detected'] > 0 && empty($storeDetectStats['saved'])) {
        $storeDetectReason = trim((string) $storeRegistry->getLastError());

        $storeDetectMessage = (string) ($storeLang['warning_registry'] ?? 'Registry save failed');
        if ($storeDetectReason !== '') {
            $storeDetectMessage .= ': ' . $storeDetectReason;
        }

        voloStoreFlashAdd('warning', $storeDetectMessage);
    }
}

// ---------------------------------------------------------------------------
// Строки списка / List rows
// ---------------------------------------------------------------------------
// Сборка выполняется ПОСЛЕ автоопределения, иначе найденные пакеты
// остались бы со статусом «Не установлено».
// The rows are built AFTER the auto-detection, otherwise the detected
// packages would keep the "Not installed" status.
$storeRows = voloStoreBuildRows($storeCatalogList, $storeRegistry, $storeUi, $storeLanguage);

// Счётчики для интерфейса / Counters for the UI
$storeCounters = ['total' => count($storeRows), 'installed' => 0, 'update' => 0, 'new' => 0];
foreach ($storeRows as $storeRow) {
    $storeStatus = (string) ($storeRow['status'] ?? 'new');
    if (isset($storeCounters[$storeStatus])) {
        $storeCounters[$storeStatus]++;
    }
}

// Flash-сообщения текущего запроса / Flash messages of the current request
$storeFlashes = voloStoreFlashPull();

// Сообщение об успешном автоопределении / A message about a successful auto-detection
if ($storeDetectStats['detected'] > 0) {
    $storeFlashes[] = [
        'type' => 'info',
        'text' => (string) ($storeLang['flash_detected'] ?? 'Previously installed extras were detected')
            . ': ' . (int) $storeDetectStats['detected'],
    ];
}

// Ошибки подготовки каталогов / Directory preparation errors
if ($storeDirErrors !== []) {
    $storeFlashes[] = [
        'type' => 'error',
        'text' => 'Нет доступа на запись / Directory is not writable: '
            . implode(', ', array_unique($storeDirErrors)),
    ];
}

// Ошибка реестра, если она возникла при чтении / A registry error raised while reading
$storeRegistryReadError = trim((string) $storeRegistry->getLastError());
if ($storeRegistryReadError !== '') {
    $storeFlashes[] = [
        'type' => 'warning',
        'text' => (string) ($storeLang['warning_registry'] ?? 'Registry error') . ': ' . $storeRegistryReadError,
    ];
}

// Реестр установленных версий для шаблона / The installed registry for the template
$storeInstalledAll = $storeRegistry->all();

// ---------------------------------------------------------------------------
// Вывод шаблона / Template output
// ---------------------------------------------------------------------------
// Переменные, доступные в шаблоне: $modx, $storeConfig, $storeLang, $storeRows,
// $storeCounters, $storeFlashes, $storeCatalogMeta, $storeCatalogWarning,
// $storeModuleUrl, $storeModuleId, $storeInstalledAll, $storeUi,
// $storeRegistryFile, $storeRegistryDirReady, $storeDetectStats.
// Variables available inside the template: the same list in English.
$storeViewFile = rtrim((string) ($storePaths['views'] ?? ''), '/') . '/list.php';

if (!is_file($storeViewFile)) {
    // Шаблон отсутствует — сообщаем без фатальной ошибки / Template is missing — report without a fatal error
    echo '<div class="alert alert-error">VoloLution Store: views/list.php not found.</div>';
    return;
}

require $storeViewFile;