<?php
/**
 * VoloLution Store — конфигурация модуля / Module configuration.
 *
 * Этап 7.8 roadmap: замена legacy-модуля assets/modules/store/ (core.php + api.php + AJAX)
 * на классическую архитектуру VoloLution CMS: чистый PHP 8.5, POST-формы, CSRF, redirect.
 * Roadmap stage 7.8: replaces the legacy assets/modules/store/ module (core.php + api.php + AJAX)
 * with the classic VoloLution CMS architecture: plain PHP 8.5, POST forms, CSRF, redirect.
 *
 * Файл возвращает массив настроек. Его читает store.php и передаёт классам
 * из assets/modules/store/src/ (namespace Vololution\Store\).
 * The file returns a settings array. It is read by store.php and passed to the classes
 * located in assets/modules/store/src/ (namespace Vololution\Store\).
 *
 * Модуль автономен: не требует Composer и корневого src/.
 * The module is self-contained: it requires neither Composer nor the root src/.
 */

declare(strict_types=1);

// Прямой вызов файла запрещён / Direct file access is forbidden
if (!defined('MODX_BASE_PATH')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Access denied');
}

// Базовый путь сайта и путь модуля / Site base path and module path
$base   = MODX_BASE_PATH;                       // В Evo всегда с завершающим слешем / In Evo it always ends with a slash
$module = $base . 'assets/modules/store/';

// ---------------------------------------------------------------------------
// Источник каталога пакетов / Package catalog source.
// ЗАМЕНИТЕ <owner>/<repo> и ветку на свой репозиторий пакетов.
// REPLACE <owner>/<repo> and the branch with your own package repository.
// Можно переопределить переменной окружения VOLOLUTION_STORE_CATALOG.
// Can be overridden by the VOLOLUTION_STORE_CATALOG environment variable.
// ---------------------------------------------------------------------------
$catalogUrl = getenv('VOLOLUTION_STORE_CATALOG');
if (!is_string($catalogUrl) || $catalogUrl === '') {
    $catalogUrl = 'https://raw.githubusercontent.com/srkkrs77/vololution/main/packages/catalog.json';
}

return [
    // Версия самого модуля (не путать с версиями пакетов) / Module's own version (not a package version)
    'version'        => '2.0.0',
    // Версия схемы конфигурации и JSON-файлов / Schema version of the config and JSON files
    'schema_version' => 1,

    // -----------------------------------------------------------------------
    // Пути. Всё, что создаёт модуль, лежит внутри assets/modules/store/,
    // кроме реестра установленных версий: по утверждённому ТЗ это
    // assets/cache/store/installed.json.
    // Paths. Everything the module creates lives inside assets/modules/store/,
    // except the installed-versions registry: per the approved spec it is
    // assets/cache/store/installed.json.
    // -----------------------------------------------------------------------
    'paths' => [
        // Корень модуля / Module root
        'module'        => $module,
        // Классы модуля (namespace Vololution\Store\) / Module classes (namespace Vololution\Store\)
        'src'           => $module . 'src/',
        // PHP-шаблоны интерфейса / UI PHP templates
        'views'         => $module . 'views/',
        // Языковые файлы / Language files
        'lang'          => $module . 'lang/',
        // Статика модуля: css/js/img / Module static assets: css/js/img
        'ui'            => $module . 'assets/',
        // Рабочая папка модуля / Module working directory
        'work'          => $module . 'work/',
        // Распаковка архивов / Archive extraction directory
        'tmp'           => $module . 'work/tmp/',
        // Резервная копия файлов перед перезаписью / Backup of files before overwrite
        'backup'        => $module . 'work/backup/',
        // Журнал операций / Operation log
        'log'           => $module . 'work/store.log',
        // Локальный кэш каталога / Local catalog cache
        'catalog_cache' => $module . 'work/catalog.json',

        // Реестр установленных версий / Installed-versions registry.
        // Если нужна абсолютная автономность — замените на $module . 'work/installed.json'.
        // For full self-containment replace with $module . 'work/installed.json'.
        'installed'     => $base . 'assets/cache/store/installed.json',
    ],

    // -----------------------------------------------------------------------
    // Каталог пакетов (catalog.json) / Package catalog (catalog.json)
    // -----------------------------------------------------------------------
    'catalog' => [
        // URL каталога / Catalog URL
        'url'             => $catalogUrl,
        // Файл локального кэша каталога / Local catalog cache file
        'cache_file'      => $module . 'work/catalog.json',
        // Время жизни кэша в секундах; 0 — кэш не использовать / Cache TTL in seconds; 0 disables the cache
        'cache_ttl'       => 3600,
        // При ошибке сети показывать последний валидный каталог / On network failure show the last valid catalog
        'use_cache_fallback' => true,
        // Таймаут чтения каталога, секунды / Catalog read timeout, seconds
        'timeout'         => 15,
        // Таймаут соединения, секунды / Connection timeout, seconds
        'connect_timeout' => 5,
        // Максимальный размер ответа, байт / Maximum response size, bytes
        'max_bytes'       => 4 * 1024 * 1024,
        // Разрешённые схемы URL (http запрещён) / Allowed URL schemes (http is forbidden)
        'allowed_schemes' => ['https'],
        // User-Agent при запросе каталога / User-Agent for the catalog request
        'user_agent'      => 'VoloLution-Store/2.0 (+PHP)',

        // Базовый URL для относительных имён архивов из каталога.
        // Пустая строка — архив берётся по абсолютному URL из поля file.
        // Base URL for relative archive names from the catalog.
        // Empty string — the archive is taken from the absolute URL in the "file" field.
        'archive_base_url' => 'https://raw.githubusercontent.com/srkkrs77/vololution/main/packages/',
    ],

    // -----------------------------------------------------------------------
    // Пакеты и архивы / Packages and archives.
    // Реальная структура пакета VoloLution / Evolution CMS:
    //   assets/   — файлы, копируемые в корень сайта
    //   install/  — дескрипторы .tpl, SQL-дампы, setup-скрипты
    // В корне ZIP допускается одна общая папка-обёртка (совместимость с Evo 1.4 CE).
    // The real VoloLution / Evolution CMS package layout:
    //   assets/   — files copied into the site root
    //   install/  — .tpl descriptors, SQL dumps, setup scripts
    // A single wrapping folder in the ZIP root is tolerated (Evo 1.4 CE compatibility).
    // -----------------------------------------------------------------------
    'package' => [
        // Разрешённые расширения архива / Allowed archive extensions
        'allowed_ext'     => ['zip'],
        // Максимальный размер загружаемого ZIP, байт / Maximum uploaded ZIP size, bytes
        'max_zip_bytes'   => 64 * 1024 * 1024,
        // Максимум файлов при распаковке / Maximum number of files during extraction
        'max_unpack_files' => 10000,
        // Максимум суммарного размера распакованных данных, байт / Maximum total extracted size, bytes
        'max_unpack_bytes' => 256 * 1024 * 1024,

        // Разрешённые корневые каталоги внутри архива / Allowed root directories inside the archive
        'allowed_roots'   => ['assets', 'install'],

        // Каталог дескрипторов и файлов установки / Directory with descriptors and install files
        'install_dir'     => 'install/',
        // Каталог файлов, копируемых в корень сайта / Directory with files copied to the site root
        'assets_dir'      => 'assets/',

        // Где искать дескрипторы .tpl (относительно корня архива).
        // Where to look for .tpl descriptors (relative to the archive root).
        'descriptor_dirs' => [
            'install/assets/modules/',
            'install/assets/snippets/',
            'install/assets/plugins/',
            'install/assets/templates/',
            'install/assets/chunks/',
            'install/assets/tvs/',
        ],

        // Маркер начала дескриптора Evo: строго без BOM и без пробела.
        // Evo descriptor start marker: strictly no BOM and no leading space.
        'descriptor_marker' => '//<?php',

        // Типы элементов, которые умеет устанавливать инсталлер / Element types the installer supports
        'element_types'   => ['module', 'snippet', 'plugin', 'template', 'chunk', 'tv'],

        // Файлы метаданных пакета внутри install/ (необязательные).
        // Optional package metadata files inside install/.
        'manifest_candidates' => ['install/manifest.json', 'install/setup.info.php'],
    ],

    // -----------------------------------------------------------------------
    // Установка / Installation
    // -----------------------------------------------------------------------
    'install' => [
        // Обязательное требование: перед SQL пакета гасим строгий режим MySQL 8.x,
        // чтобы старый синтаксис таблиц ставился без ошибок.
        // Mandatory requirement: reset the strict MySQL 8.x mode before the package SQL
        // so that legacy table syntax installs without errors.
        'reset_sql_mode'    => true,
        // Точная SQL-инструкция сброса режима / The exact SQL statement that resets the mode
        'sql_mode_statement' => "SET SESSION sql_mode=''",

        // Восстанавливать исходный sql_mode после установки пакета / Restore the original sql_mode after the package install
        'restore_sql_mode'  => true,

        // Обязательная очистка кэша CMS после успешной установки/обновления,
        // чтобы обновились siteCache.idx.php, сниппеты, плагины и настройки.
        // Mandatory CMS cache purge after a successful install/update so that
        // siteCache.idx.php, snippets, plugins and settings are refreshed.
        'clear_cache'       => true,
        // Тип очистки кэша для $modx->clearCache() / Cache purge type for $modx->clearCache()
        'clear_cache_type'  => 'full',

        // Перезапись существующих файлов при переустановке / Overwrite existing files on reinstall
        'overwrite_files'   => true,
        // Резервировать перезаписываемые файлы / Back up files that are about to be overwritten
        'backup_overwritten' => true,

        // Максимальное время выполнения операции установки, секунды; 0 — не менять
        // Maximum install operation run time, seconds; 0 leaves it untouched
        'time_limit'        => 300,
    ],

    // -----------------------------------------------------------------------
    // Безопасность / Security
    // -----------------------------------------------------------------------
    'security' => [
        // Строго через csrfTokenField() / checkCsrfToken() / Strictly via csrfTokenField() / checkCsrfToken()
        'require_csrf'      => true,
        // Требуемое право менеджера / Required manager permission
        'require_permission' => 'exec_module',
        // Требуется активная сессия менеджера / An active manager session is required
        'require_manager_session' => true,
        // Запрет символических ссылок при распаковке / Forbid symlinks during extraction
        'forbid_extract_symlinks' => true,
        // Запрещённые пути внутри архива / Forbidden paths inside the archive
        'blocked_path_patterns'  => [
            '/(^|\/)\.\.(\/|$)/',             // Выход за пределы каталога / Path traversal outside the target directory
            '/(^|\/)\.(htaccess|htpasswd)$/i',
            '/(^|\/)(php|phtml|phar)\.ini$/i',
            '/(^|\/)\.git(\/|$)/',
            '/(^|\/)\.svn(\/|$)/',
        ],
    ],

    // -----------------------------------------------------------------------
    // Интерфейс списка пакетов / Package list UI
    // -----------------------------------------------------------------------
    'ui' => [
        // Пакетов на страницу / Packages per page
        'per_page' => 50,

        // Маппинг категорий каталога на типы, известные инсталлеру.
        // Mapping of catalog categories to the types known by the installer.
        'category_map' => [
            'snippets' => 'snippet',
            'plugins'  => 'plugin',
            'modules'  => 'module',
            'tvs'      => 'snippet',
            'lib'      => 'snippet',
        ],

        // Подписи бейджей статуса / Status badge labels
        'badges' => [
            'installed' => 'Установлено',
            'update'    => 'Доступно обновление',
            'new'       => 'Не установлено',
        ],

        // Поддерживаемые языки описаний каталога / Supported catalog description languages
        'languages' => ['ru', 'en'],
        // Язык описаний по умолчанию / Default description language
        'default_language' => 'ru',

        // Имена языковых файлов интерфейса / UI language file names
        'lang_files' => [
            'ru' => 'russian-UTF8.php',
            'en' => 'english.php',
        ],
    ],

    // -----------------------------------------------------------------------
    // Журналирование (в файл, не в БД) / Logging (to a file, not to the DB)
    // -----------------------------------------------------------------------
    'log' => [
        // Включить журнал / Enable the log
        'enabled' => true,
        // Файл журнала / Log file
        'file'    => $module . 'work/store.log',
        // Уровень: debug | info | warning | error / Level: debug | info | warning | error
        'level'   => 'info',
        // Ротация при превышении размера, байт / Rotation threshold, bytes
        'max_bytes' => 2 * 1024 * 1024,
    ],
];