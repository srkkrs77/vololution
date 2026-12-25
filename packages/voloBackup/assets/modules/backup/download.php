<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — безопасная отдача архивов менеджеру.
 * VoloLution Backup 2.0.0 — secure archive delivery for managers.
 *
 * Скрипт отдаёт ZIP только авторизованному менеджеру Evo, проверяя сессию,
 * строгий шаблон имени и реальное расположение файла внутри каталога бэкапов.
 * The script serves a ZIP only to an authenticated Evo manager, verifying the
 * session, a strict name pattern and the real file location inside the
 * backups directory.
 *
 * @package VoloLution\Modules\Backup
 * @version 2.0.0
 */

/*
 * Режим API: Evo не рендерит сайт, но поднимает конфигурацию и объект $modx.
 * API mode: Evo does not render the site, but loads the config and $modx.
 *
 * Предположение / Assumption: корневой index.php Evo 1.4.37 корректно
 * работает при уже определённых MODX_API_MODE и IN_MANAGER_MODE.
 * The Evo 1.4.37 root index.php works with MODX_API_MODE and IN_MANAGER_MODE
 * already defined.
 */
if (!defined('MODX_API_MODE')) {
    define('MODX_API_MODE', true);
}
if (!defined('IN_MANAGER_MODE')) {
    define('IN_MANAGER_MODE', true);
}

/*
 * Путь до корня сайта: assets/modules/backup/ → ../../../ (три уровня вверх).
 * Тот же путь, что и в исходной версии скрипта.
 * Path to the site root: assets/modules/backup/ → ../../../ (three levels up).
 * The same path as in the original script version.
 */
$vololutionRootIndex = __DIR__ . '/../../../index.php';

if (!is_file($vololutionRootIndex)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Bootstrap error');
}

include_once $vololutionRootIndex;

/**
 * Минимальный ответ об ошибке без путей, трассировки и деталей.
 * Minimal error response without paths, traces or details.
 */
$vololutionFail = static function (int $status, string $text): never {
    while (ob_get_level() > 0) {
        if (!@ob_end_clean()) {
            break;
        }
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
    }
    exit($text);
};

/* Ядро должно быть доступно / The core object must be available */
if (!isset($modx) || !is_object($modx)) {
    $vololutionFail(500, 'Bootstrap error');
}

/*
 * Сессия менеджера. В API-режиме она может быть ещё не запущена,
 * поэтому используем штатную функцию Evo, если она доступна.
 * Manager session. In API mode it may not be started yet, so the native Evo
 * function is used when available.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    if (function_exists('startCMSSession')) {
        startCMSSession();
    } elseif (function_exists('session_start')) {
        session_start();
    }
}

if (!isset($_SESSION) || !is_array($_SESSION)) {
    $vololutionFail(403, 'Access denied');
}

/*
 * Авторизация менеджера: ядро Evo пишет 1 (истинное значение) после входа,
 * поэтому проверяем не факт наличия, а истинность значения.
 * Manager authorisation: the Evo core writes 1 (a truthy value) after login,
 * so the value truthiness is checked, not mere presence.
 */
if (empty($_SESSION['mgrValidated'])) {
    $vololutionFail(403, 'Access denied');
}

/* Проверка права на запуск модуля, если ядро её поддерживает.
   Module execution permission check when the core supports it. */
if (method_exists($modx, 'hasPermission') && !$modx->hasPermission('exec_module')) {
    $vololutionFail(403, 'Access denied');
}

/* ============================================================
 * Проверка запрошенного имени
 * Requested name validation
 * ============================================================ */

$vololutionArchivePattern = '/^backup_\d{8}_\d{6}(?:_[a-z]+)?\.zip$/';

$requestedFile = $_GET['file'] ?? '';
if (!is_string($requestedFile) || $requestedFile === '') {
    $vololutionFail(404, 'File not found');
}

if (preg_match($vololutionArchivePattern, $requestedFile) !== 1) {
    $vololutionFail(404, 'File not found');
}

/* Каталог бэкапов должен существовать и быть реальным.
   The backups directory must exist and be resolvable. */
$realBackupDir = realpath(MODX_BASE_PATH . 'assets/backups');
if ($realBackupDir === false || !is_dir($realBackupDir)) {
    $vololutionFail(404, 'File not found');
}

$realFile = realpath($realBackupDir . DIRECTORY_SEPARATOR . $requestedFile);

/*
 * Файл обязан быть обычным читаемым файлом строго внутри каталога бэкапов.
 * Одного basename() недостаточно: проверяем реальный путь и родителя.
 * The file must be a regular readable file strictly inside the backups
 * directory. basename() alone is not enough: real path and parent are checked.
 */
if ($realFile === false
    || !is_file($realFile)
    || !is_readable($realFile)
    || dirname($realFile) !== $realBackupDir
    || basename($realFile) !== $requestedFile) {
    $vololutionFail(404, 'File not found');
}

$fileSize = @filesize($realFile);
if ($fileSize === false) {
    $vololutionFail(404, 'File not found');
}

/* ============================================================
 * Отдача файла
 * File delivery
 * ============================================================ */

/*
 * Удаляем все активные буферы вывода: иначе содержимое менеджера или
 * предупреждения PHP попадут в тело ZIP-ответа и повредят архив.
 * All active output buffers are dropped: otherwise manager markup or PHP
 * warnings would leak into the ZIP response body and corrupt the archive.
 */
while (ob_get_level() > 0) {
    if (!@ob_end_clean()) {
        break;
    }
}

if (!headers_sent()) {
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $requestedFile . '"');
    header('Content-Length: ' . (string)$fileSize);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/* Потоковая отдача через readfile() и завершение выполнения.
   Streamed delivery via readfile(), then terminate. */
@readfile($realFile);
exit;