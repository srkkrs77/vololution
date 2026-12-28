<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Точка входа модуля админки «Модули -> Cookie Consent».
 * Проверяет контекст запуска и права, обрабатывает POST-формы по схеме PRG
 * (303 See Other) с CSRF-защитой и подключает представление настроек.
 *
 * Entry point of the manager module «Modules -> Cookie Consent».
 * It checks the launch context and permissions, handles POST forms with the
 * PRG pattern (303 See Other) plus CSRF protection and includes the settings view.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

use Vololution\CookieConsent\Config;

// ---------------------------------------------------------------------------
// 0. ВСПОМОГАТЕЛЬНОЕ: аварийный вывод и остановка / HELPER: fatal output & stop
// ---------------------------------------------------------------------------

/**
 * Вывод безопасного сообщения об ошибке и немедленное завершение работы.
 * Print a safe error message and terminate immediately.
 *
 * @param string $message Текст сообщения (будет экранирован) / Message text (will be escaped)
 * @param int    $status  HTTP-статус ответа / HTTP response status
 * @return never
 */
$fatal = static function (string $message, int $status = 403): never {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<div class="alert alert-danger" role="alert">'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</div>';

    exit;
};

// ---------------------------------------------------------------------------
// 1. ПРОВЕРКА КОНТЕКСТА ЗАПУСКА И ПРАВ / LAUNCH CONTEXT AND PERMISSIONS
// ---------------------------------------------------------------------------

// Модуль должен запускаться только из менеджера / The module must run from the manager only
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
    }

    exit('Cookie Consent: direct access denied / прямой доступ запрещён.');
}

// Ядро Evo должно быть инициализировано / The Evo core must be initialised
if (!isset($modx) || !is_object($modx) || !($modx instanceof DocumentParser)) {
    $fatal('Cookie Consent: Evolution CMS core is not available / ядро Evolution CMS недоступно.');
}

// Пользователь должен быть авторизован в админке / The user must be logged in to the manager
if (method_exists($modx, 'getLoginUserID')) {
    $loginUserId = $modx->getLoginUserID('mgr');

    if (empty($loginUserId)) {
        $fatal('Cookie Consent: administrator authorisation required / требуется авторизация администратора.');
    }
} else {
    $fatal('Cookie Consent: cannot verify the manager session / невозможно проверить сессию администратора.');
}

// Право на запуск модулей / Permission to execute modules
if (method_exists($modx, 'hasPermission') && !$modx->hasPermission('exec_module')) {
    if (method_exists($modx, 'webAlertAndQuit')) {
        $modx->webAlertAndQuit('Cookie Consent: no permission to run modules / нет прав на запуск модулей.');
    }

    $fatal('Cookie Consent: no permission to run modules / нет прав на запуск модулей.');
}

// ---------------------------------------------------------------------------
// 2. ЯЗЫК ИНТЕРФЕЙСА АДМИНКИ / MANAGER INTERFACE LANGUAGE
// ---------------------------------------------------------------------------

/**
 * Загрузка языкового массива из файла с проверкой результата.
 * Load a language array from a file and verify the result.
 *
 * @param string $path Абсолютный путь к файлу / Absolute file path
 * @return array<string, string>
 */
$loadLangFile = static function (string $path): array {
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    /** @var mixed $data */
    $data = require $path;

    if (!is_array($data)) {
        return [];
    }

    $result = [];

    foreach ($data as $key => $value) {
        if (is_string($key) && is_string($value)) {
            $result[$key] = $value;
        }
    }

    return $result;
};

$managerLanguage = (string)($modx->config['manager_language'] ?? 'english');
$isRussianUi     = str_starts_with($managerLanguage, 'russian');

$langEnglish = $loadLangFile(__DIR__ . '/lang/english.php');

if ($isRussianUi) {
    $langRussian = $loadLangFile(__DIR__ . '/lang/russian-UTF8.php');
    // Русский поверх английского: отсутствующие ключи берутся из английского
    // Russian on top of English: missing keys fall back to English
    $lang = array_merge($langEnglish, $langRussian);
} else {
    $lang = $langEnglish;
}

if ($lang === []) {
    $fatal('Cookie Consent: language files are missing / языковые файлы модуля отсутствуют.', 500);
}

// ---------------------------------------------------------------------------
// 3. КОНФИГУРАЦИЯ МОДУЛЯ / MODULE CONFIGURATION
// ---------------------------------------------------------------------------

$configFile = __DIR__ . '/Config.php';

if (!is_file($configFile) || !is_readable($configFile)) {
    $fatal(
        ($lang['error_defaults_missing'] ?? 'Cookie Consent: Config.php is missing / файл Config.php отсутствует.'),
        500
    );
}

require_once $configFile;

if (!class_exists(Config::class)) {
    $fatal(
        ($lang['error_defaults_missing'] ?? 'Cookie Consent: Config class is not available / класс Config недоступен.'),
        500
    );
}

$configManager = Config::make(__DIR__);

// ---------------------------------------------------------------------------
// 4. АДРЕСА МОДУЛЯ И АССЕТОВ / MODULE AND ASSET URLS
// ---------------------------------------------------------------------------

$moduleId  = (int)($_REQUEST['id'] ?? 0);
$actionUrl = 'index.php?a=112&id=' . $moduleId;

$siteUrl = (string)($modx->config['site_url'] ?? '');

if ($siteUrl === '' && defined('MODX_SITE_URL')) {
    $siteUrl = (string)MODX_SITE_URL;
}

$assetsUrl = rtrim($siteUrl, '/') . '/assets/modules/cookieconsent/assets/';

/**
 * Ссылка с 303 See Other и немедленный выход (PRG).
 * Redirect with 303 See Other and exit immediately (PRG).
 *
 * @param string $url Абсолютный или относительный URL / Absolute or relative URL
 * @return never
 */
$redirect = static function (string $url): never {
    header('Location: ' . $url, true, 303);
    exit;
};

// ---------------------------------------------------------------------------
// 5. CSRF-ЗАЩИТА / CSRF PROTECTION
// ---------------------------------------------------------------------------

$csrfTokenName = 'csrf_token';
$csrfSource    = 'own';     // 'core' | 'own' / Источник токена / Token source
$csrfToken     = '';

if (function_exists('getCurrentCsrfToken') && function_exists('validateCsrfToken')) {
    // Токен ядра VoloLution CMS / VoloLution CMS core token
    $csrfSource = 'core';
    $csrfToken  = (string)getCurrentCsrfToken();
} else {
    // Автономный токен модуля в сессии / Standalone module token stored in the session
    if (!isset($_SESSION) || !is_array($_SESSION)) {
        $fatal('Cookie Consent: session is not available / сессия недоступна.', 500);
    }

    if (!isset($_SESSION['cookieconsent_csrf']) || !is_string($_SESSION['cookieconsent_csrf'])
        || strlen($_SESSION['cookieconsent_csrf']) !== 64) {
        $_SESSION['cookieconsent_csrf'] = bin2hex(random_bytes(32));
    }

    $csrfToken = (string)$_SESSION['cookieconsent_csrf'];
}

// Скрытое поле формы с токеном / Hidden form field with the token
if (function_exists('csrfTokenField') && $csrfSource === 'core') {
    $csrfField = (string)csrfTokenField($csrfToken);
} else {
    $csrfField = '<input type="hidden" name="' . $csrfTokenName . '" value="'
        . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Проверка присланного CSRF-токена.
 * Validate the submitted CSRF token.
 *
 * @param string $source   Источник токена ('core' | 'own') / Token source
 * @param string $name     Имя поля формы / Form field name
 * @param string $expected Ожидаемый токен для автономного режима / Expected token in own mode
 * @return bool
 */
$isCsrfValid = static function (string $source, string $name, string $expected): bool {
    $submitted = $_POST[$name] ?? null;

    if ($submitted === null) {
        $submitted = $_POST['csrf_token'] ?? null;
    }

    if (!is_string($submitted) || $submitted === '') {
        return false;
    }

    if ($source === 'core' && function_exists('validateCsrfToken')) {
        // validateCsrfToken() сам прочитает токен из запроса, если аргумент null
        // validateCsrfToken() reads the token from the request when the argument is null
        return (bool)validateCsrfToken($submitted);
    }

    return $expected !== '' && hash_equals($expected, $submitted);
};

// ---------------------------------------------------------------------------
// 6. ОБРАБОТКА POST-ЗАПРОСОВ (PRG, 303) / POST HANDLING (PRG, 303)
// ---------------------------------------------------------------------------

/**
 * Ключ flash-сообщений в сессии / Flash message key in the session.
 */
$flashKey          = 'cookieconsent_flash';
$requestMethod     = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$flashSuccess      = [];
$flashErrors       = [];

if ($requestMethod === 'POST') {
    $action = (string)($_POST['cc_action'] ?? '');

    // CSRF-токен обязателен для любого действия формы / CSRF token is required for any form action
    if ($isCsrfValid($csrfSource, $csrfTokenName, $csrfToken) === false) {
        $_SESSION[$flashKey] = [
            'success' => [],
            'errors'  => [$lang['error_csrf'] ?? 'CSRF token validation failed / Ошибка CSRF-токена.'],
        ];

        $redirect($actionUrl);
    }

    if ($action === 'save') {
        try {
            $saved = $configManager->save($_POST);
        } catch (Throwable $e) {
            $saved = false;
            $_SESSION[$flashKey] = [
                'success' => [],
                'errors'  => [$e->getMessage()],
            ];

            $redirect($actionUrl);
        }

        if ($saved === true) {
            $_SESSION[$flashKey] = [
                'success' => [$lang['msg_saved'] ?? 'Settings saved.'],
                'errors'  => [],
            ];
        } else {
            $saveErrors = $configManager->getErrors();

            if ($saveErrors === []) {
                $saveErrors = [$lang['error_write'] ?? 'Could not write config.json.'];
            }

            $_SESSION[$flashKey] = [
                'success' => [],
                'errors'  => $saveErrors,
            ];
        }

        $redirect($actionUrl);
    }

    if ($action === 'reset') {
        try {
            $defaultsData = $configManager->defaults(true);
            $saved        = $configManager->save($defaultsData);
        } catch (Throwable $e) {
            $saved = false;
            $_SESSION[$flashKey] = [
                'success' => [],
                'errors'  => [$e->getMessage()],
            ];

            $redirect($actionUrl);
        }

        if ($saved === true) {
            $_SESSION[$flashKey] = [
                'success' => [$lang['msg_reset'] ?? 'Settings were reset.'],
                'errors'  => [],
            ];
        } else {
            $resetErrors = $configManager->getErrors();

            if ($resetErrors === []) {
                $resetErrors = [$lang['error_write'] ?? 'Could not write config.json.'];
            }

            $_SESSION[$flashKey] = [
                'success' => [],
                'errors'  => $resetErrors,
            ];
        }

        $redirect($actionUrl);
    }

    // Неизвестное действие формы / Unknown form action
    $_SESSION[$flashKey] = [
        'success' => [],
        'errors'  => [$lang['error_invalid_data'] ?? 'Invalid form data.'],
    ];

    $redirect($actionUrl);
}

// ---------------------------------------------------------------------------
// 7. ЧТЕНИЕ И СБРОС FLASH-СООБЩЕНИЙ / READ AND CLEAR FLASH MESSAGES
// ---------------------------------------------------------------------------

if (isset($_SESSION[$flashKey]) && is_array($_SESSION[$flashKey])) {
    $flashData = $_SESSION[$flashKey];
    unset($_SESSION[$flashKey]);

    if (isset($flashData['success']) && is_array($flashData['success'])) {
        foreach ($flashData['success'] as $item) {
            if (is_string($item) && $item !== '') {
                $flashSuccess[] = $item;
            }
        }
    }

    if (isset($flashData['errors']) && is_array($flashData['errors'])) {
        foreach ($flashData['errors'] as $item) {
            if (is_string($item) && $item !== '') {
                $flashErrors[] = $item;
            }
        }
    }
}

// ---------------------------------------------------------------------------
// 8. ЗАГРУЗКА КОНФИГУРАЦИИ / LOAD THE CONFIGURATION
// ---------------------------------------------------------------------------

$config      = $configManager->load();
$loadErrors  = $configManager->getErrors();
$errors      = array_values(array_unique(array_merge($flashErrors, $loadErrors)));

if ($config === []) {
    // Фатальная ошибка defaults.php — представление показывать нечем
    // Fatal defaults.php error — there is nothing to render
    $fatal(
        implode(' ', $errors) !== ''
            ? implode(' ', $errors)
            : ($lang['error_defaults_missing'] ?? 'Cookie Consent: defaults.php is missing.'),
        500
    );
}

// Значения по умолчанию для JS формы (подстановка текстов нового языка)
// Defaults for the form JS (filling texts of a newly added language)
$defaultsData = [];
$defaultsItems = [];
$fallbackTexts = [];

try {
    $defaultsData = $configManager->defaults();
} catch (Throwable $e) {
    $defaultsData = [];
}

if (isset($defaultsData['languages']['items']) && is_array($defaultsData['languages']['items'])) {
    $defaultsItems = $defaultsData['languages']['items'];

    $defaultLanguage = (string)($config['languages']['default'] ?? '');

    if ($defaultLanguage !== '' && isset($defaultsItems[$defaultLanguage]['texts'])
        && is_array($defaultsItems[$defaultLanguage]['texts'])) {
        $fallbackTexts = $defaultsItems[$defaultLanguage]['texts'];
    } else {
        $firstDefault = reset($defaultsItems);

        if (is_array($firstDefault) && isset($firstDefault['texts']) && is_array($firstDefault['texts'])) {
            $fallbackTexts = $firstDefault['texts'];
        }
    }
}

// ---------------------------------------------------------------------------
// 9. КОНСТАНТЫ-КОНТРАКТЫ ДЛЯ ПРЕДСТАВЛЕНИЯ / CONTRACT CONSTANTS FOR THE VIEW
// ---------------------------------------------------------------------------

$textKeys    = Config::TEXT_KEYS;
$positions   = Config::POSITIONS;
$reopenModes = Config::REOPEN_MODES;
$presets     = Config::PRESETS;
$colorKeys   = Config::COLOR_KEYS;
$linkKeys    = Config::LINK_KEYS;
$scriptKeys  = Config::SCRIPT_KEYS;
$configPath  = $configManager->getConfigPath();

// ---------------------------------------------------------------------------
// 10. ПОДКЛЮЧЕНИЕ ПРЕДСТАВЛЕНИЯ / INCLUDE THE VIEW
// ---------------------------------------------------------------------------

$settingsView = __DIR__ . '/views/settings.php';

if (!is_file($settingsView) || !is_readable($settingsView)) {
    $fatal(
        'Cookie Consent: views/settings.php is missing / файл представления views/settings.php отсутствует.',
        500
    );
}

require $settingsView;