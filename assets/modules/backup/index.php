<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — контроллер модуля админки.
 * VoloLution Backup 2.0.0 — manager module controller.
 *
 * Тонкий контроллер: проверка прав, CSRF, обработка POST, redirect-after-POST,
 * подготовка данных для представления. HTML здесь не собирается.
 * Thin controller: permissions, CSRF, POST handling, redirect-after-POST and
 * data preparation for the view. No HTML is built here.
 *
 * @package VoloLution\Modules\Backup
 * @version 2.0.0
 */

/* Защита от прямого подключения / Direct include protection */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b>');
}

/* Ядро Evo должно быть доступно / The Evo core object must be available */
if (!isset($modx) || !is_object($modx)) {
    die('<b>INCLUDE_ORDERING_ERROR</b>');
}

/* Сервис резервного копирования, точный регистр имени файла.
   Backup service, exact file name case (Linux is case-sensitive). */
$backupManagerFile = __DIR__ . '/BackupManager.php';
if (!is_file($backupManagerFile)) {
    die('<b>BACKUP_MODULE_ERROR:</b> BackupManager.php not found');
}
require_once $backupManagerFile;

if (!class_exists('BackupManager')) {
    die('<b>BACKUP_MODULE_ERROR:</b> BackupManager class not found');
}

/* Сессия админки: в режиме менеджера она уже запущена, но подстрахуемся.
   Manager session: already started in manager mode, guarded for safety. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    if (function_exists('startCMSSession')) {
        startCMSSession();
    } elseif (function_exists('session_start')) {
        session_start();
    }
}

/* Отказ в доступе: только для авторизованных менеджеров.
   Access denial: authenticated managers only. */
$denyAccess = static function (string $message): never {
    if (isset($GLOBALS['modx']) && is_object($GLOBALS['modx'])
        && method_exists($GLOBALS['modx'], 'webAlertAndQuit')) {
        $GLOBALS['modx']->webAlertAndQuit($message);
        exit;
    }
    http_response_code(403);
    exit($message);
};

if (empty($_SESSION['mgrValidated'])) {
    $denyAccess('Access denied');
}

if (method_exists($modx, 'hasPermission') && !$modx->hasPermission('exec_module')) {
    $denyAccess('No access');
}

/* ============================================================
 * Язык менеджера с безопасным ограничением каталогом lang/
 * Manager language, safely restricted to the lang/ directory
 * ============================================================ */

$backupLangDir = realpath(__DIR__ . '/lang');
$backupLangFile = null;

if ($backupLangDir !== false) {
    $requestedLang = preg_replace(
        '/[^A-Za-z0-9_-]/',
        '',
        (string)($modx->config['manager_language'] ?? 'english')
    );

    if (is_string($requestedLang) && $requestedLang !== '') {
        $candidate = realpath($backupLangDir . DIRECTORY_SEPARATOR . $requestedLang . '.php');
        if ($candidate !== false
            && is_file($candidate)
            && str_starts_with($candidate, $backupLangDir . DIRECTORY_SEPARATOR)) {
            $backupLangFile = $candidate;
        }
    }

    if ($backupLangFile === null) {
        $fallback = realpath($backupLangDir . DIRECTORY_SEPARATOR . 'english.php');
        if ($fallback !== false
            && is_file($fallback)
            && str_starts_with($fallback, $backupLangDir . DIRECTORY_SEPARATOR)) {
            $backupLangFile = $fallback;
        }
    }
}

/* Языковой файл дополняет $_lang, не перезаписывая его целиком.
   The language file extends $_lang instead of replacing it. */
if (!isset($_lang) || !is_array($_lang)) {
    $_lang = [];
}
if ($backupLangFile !== null) {
    include $backupLangFile;
}
/* Массив переводов для представления / Translation array for the view */
$lang = $_lang;

/* ============================================================
 * CSRF-токен модуля в сессии
 * Module CSRF token stored in the session
 * ============================================================ */

$backupCsrfKey = 'backup_csrf_token';
$backupCsrfFieldName = 'backup_csrf_token';

if (empty($_SESSION[$backupCsrfKey]) || !is_string($_SESSION[$backupCsrfKey])) {
    $_SESSION[$backupCsrfKey] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION[$backupCsrfKey];

/**
 * Проверка CSRF-токена из POST по токену из сессии.
 * Verifies the POSTed CSRF token against the session token.
 */
$isCsrfTokenValid = static function (string $fieldName, string $sessionKey): bool {
    $posted = $_POST[$fieldName] ?? '';
    $stored = $_SESSION[$sessionKey] ?? '';

    if (!is_string($posted) || $posted === '') {
        return false;
    }
    if (!is_string($stored) || $stored === '') {
        return false;
    }

    return hash_equals($stored, $posted);
};

/* ============================================================
 * Контекст запроса: параметры страницы модуля
 * Request context: module page parameters
 * ============================================================ */

/* 112 — штатное действие «модуль» в Evo; берём из запроса.
   112 is the standard Evo "module" action; taken from the request. */
$moduleAction = isset($_REQUEST['a']) ? (int)$_REQUEST['a'] : 112;
$moduleId = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;

/* Безопасный внутренний URL модуля (только целые числа).
   Safe internal module URL (integers only). */
$moduleUrl = 'index.php?a=' . $moduleAction . '&id=' . $moduleId;

/**
 * Redirect-after-POST (303 See Other) и завершение выполнения.
 * Redirect-after-POST (303 See Other) and terminate the request.
 */
$redirectToModule = static function (string $url): never {
    header('Location: ' . $url, true, 303);
    exit;
};

/* Каталог архивов и допустимый шаблон имени.
   Backups directory and allowed archive name pattern. */
$backupDirPath = MODX_BASE_PATH . 'assets/backups/';
$archivePattern = '/^backup_\d{8}_\d{6}(?:_[a-z]+)?\.zip$/';

/**
 * Запись подробностей ошибки в журнал событий Evo.
 * Writes error details into the Evo Event Log.
 *
 * Сообщение никогда не показывается пользователю и не содержит трассировки.
 * The message is never shown to the user and contains no stack trace.
 */
$logBackupError = static function (Throwable $error, string $context): void {
    $message = $context . ': ' . $error->getMessage();
    $message = preg_replace('/\s+/', ' ', $message) ?? $context;
    $message = function_exists('mb_substr')
        ? mb_substr($message, 0, 500)
        : substr($message, 0, 500);

    if (isset($GLOBALS['modx']) && is_object($GLOBALS['modx'])
        && method_exists($GLOBALS['modx'], 'logEvent')) {
        try {
            $GLOBALS['modx']->logEvent(0, 3, $message, 'VoloLution Backup');
        } catch (Throwable $logFailure) {
            /* Сбой журналирования не должен ломать модуль.
               A logging failure must not break the module. */
        }
    }
};

/* ============================================================
 * Обработка POST: создание и удаление (только POST + CSRF)
 * POST handling: create and delete (POST + CSRF only)
 * ============================================================ */

$requestMethod = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($requestMethod === 'POST') {
    $postedAction = (string)($_POST['action'] ?? '');

    /* 1. CSRF-токен обязателен для любого изменяющего действия.
          CSRF token is mandatory for every state-changing action. */
    if (!$isCsrfTokenValid($backupCsrfFieldName, $backupCsrfKey)) {
        $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_error_csrf'];
        $redirectToModule($moduleUrl);
    }

    /* 2. Создание архива / Archive creation */
    if ($postedAction === 'create') {
        $includeDb = isset($_POST['include_db']) && (string)$_POST['include_db'] === '1';
        $includeFiles = isset($_POST['include_files']) && (string)$_POST['include_files'] === '1';

        /* Серверная проверка: должен быть выбран хотя бы один источник.
           Server-side check: at least one source must be selected. */
        if (!$includeDb && !$includeFiles) {
            $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_no_options'];
            $redirectToModule($moduleUrl);
        }

        if (!class_exists('ZipArchive')) {
            $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_zip_unavailable'];
            $redirectToModule($moduleUrl);
        }

        /* Длинная операция: не ограничиваем время выполнения скрипта.
           Long operation: do not limit the script execution time. */
        @set_time_limit(0);

        try {
            $manager = new BackupManager($modx);
            $createdFile = $manager->createBackup($includeDb, $includeFiles);

            $_SESSION['backup_flash'] = [
                'type' => 'success',
                'key'  => 'backup_success',
                'file' => $createdFile,
            ];
        } catch (Throwable $error) {
            $logBackupError($error, 'Backup creation failed');
            $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_error_generic'];
        }

        $redirectToModule($moduleUrl);
    }

    /* 3. Удаление архива / Archive deletion */
    if ($postedAction === 'delete') {
        $requestedFile = (string)($_POST['file'] ?? '');
        $deleted = false;
        $found = false;

        if (preg_match($archivePattern, $requestedFile) === 1) {
            $realBackupDir = realpath(MODX_BASE_PATH . 'assets/backups');

            if ($realBackupDir !== false && is_dir($realBackupDir)) {
                $realFile = realpath($realBackupDir . DIRECTORY_SEPARATOR . $requestedFile);

                /* Файл должен существовать, быть обычным файлом и лежать
                   строго внутри каталога бэкапов. Одного basename() мало.
                   The file must exist, be a regular file and live strictly
                   inside the backups directory. basename() alone is not enough. */
                if ($realFile !== false
                    && is_file($realFile)
                    && dirname($realFile) === $realBackupDir
                    && basename($realFile) === $requestedFile) {
                    $found = true;
                    $deleted = @unlink($realFile);
                }
            }
        }

        if ($deleted) {
            $_SESSION['backup_flash'] = ['type' => 'success', 'key' => 'backup_delete_success'];
        } elseif (!$found) {
            $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_delete_error'];
        } else {
            $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_delete_error'];
        }

        $redirectToModule($moduleUrl);
    }

    /* 4. Неизвестное действие / Unknown action */
    $_SESSION['backup_flash'] = ['type' => 'error', 'key' => 'backup_error_generic'];
    $redirectToModule($moduleUrl);
}

/* ============================================================
 * Flash-сообщение из сессии (только ключи переводов, не HTML)
 * Session flash message (translation keys only, no HTML)
 * ============================================================ */

$flash = null;

if (isset($_SESSION['backup_flash']) && is_array($_SESSION['backup_flash'])) {
    $rawFlash = $_SESSION['backup_flash'];
    unset($_SESSION['backup_flash']);

    $flashType = (string)($rawFlash['type'] ?? 'error');
    if (!in_array($flashType, ['success', 'error'], true)) {
        $flashType = 'error';
    }

    $flashKey = (string)($rawFlash['key'] ?? 'backup_error_generic');
    if (!isset($lang[$flashKey])) {
        $flashKey = 'backup_error_generic';
    }

    /* Имя файла показываем только если оно безопасное.
       The file name is shown only when it is safe. */
    $flashFile = '';
    if (isset($rawFlash['file']) && is_string($rawFlash['file'])
        && preg_match($archivePattern, $rawFlash['file']) === 1) {
        $flashFile = $rawFlash['file'];
    }

    $flash = [
        'type' => $flashType,
        'key'  => $flashKey,
        'file' => $flashFile,
        'text' => (string)($lang[$flashKey] ?? ''),
    ];
}

/* ============================================================
 * Список готовых архивов для представления
 * List of finished archives for the view
 * ============================================================ */

/* Базовый URL скрипта скачивания / Base URL of the download script */
if (defined('MODX_SITE_URL') && MODX_SITE_URL !== '') {
    $downloadBaseUrl = rtrim((string)MODX_SITE_URL, '/') . '/assets/modules/backup/download.php';
} else {
    /* Страница модуля открывается из /manager/ / The module page lives under /manager/ */
    $downloadBaseUrl = '../assets/modules/backup/download.php';
}

/**
 * Человекочитаемый размер файла / Human readable file size.
 */
$formatSize = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, '.', ' ') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2, '.', ' ') . ' KB';
    }

    return $bytes . ' B';
};

$archives = [];
$realBackupDir = realpath(MODX_BASE_PATH . 'assets/backups');

if ($realBackupDir !== false && is_dir($realBackupDir)) {
    $dirEntries = @scandir($realBackupDir);

    if (is_array($dirEntries)) {
        foreach ($dirEntries as $entry) {
            if (!is_string($entry) || preg_match($archivePattern, $entry) !== 1) {
                continue;
            }

            $realFile = realpath($realBackupDir . DIRECTORY_SEPARATOR . $entry);
            if ($realFile === false
                || !is_file($realFile)
                || !is_readable($realFile)
                || dirname($realFile) !== $realBackupDir) {
                continue;
            }

            $sizeBytes = (int)@filesize($realFile);
            $modifiedAt = (int)@filemtime($realFile);

            $archives[] = [
                'name'         => $entry,
                'size_bytes'   => $sizeBytes,
                'size_human'   => $formatSize($sizeBytes),
                'timestamp'    => $modifiedAt,
                'date'         => date('Y-m-d H:i:s', $modifiedAt),
                'download_url' => $downloadBaseUrl . '?file=' . rawurlencode($entry),
            ];
        }
    }
}

/* Новые архивы первыми; при равном времени — по имени по убыванию.
   Newest archives first; on equal time — by name descending. */
usort(
    $archives,
    static function (array $a, array $b): int {
        if ($a['timestamp'] !== $b['timestamp']) {
            return $b['timestamp'] <=> $a['timestamp'];
        }

        return strcmp($b['name'], $a['name']);
    }
);

/* ============================================================
 * Данные формы и рендер представления
 * Form state and view rendering
 * ============================================================ */

/* По умолчанию включены оба источника / Both sources are enabled by default */
$formState = [
    'include_db'    => true,
    'include_files' => true,
];

/* Переменные, доступные представлению / Variables available to the view:
   $lang, $csrfToken, $csrfFieldName, $archives, $formState, $flash,
   $moduleUrl, $archivePattern. */

$csrfFieldName = $backupCsrfFieldName;
$viewFile = __DIR__ . '/views/main.php';

if (!is_file($viewFile)) {
    http_response_code(500);
    exit('Backup module view not found');
}

include $viewFile;