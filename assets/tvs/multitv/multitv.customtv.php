<?php
/**
 * multiTV — контроллер кастомного TV-поля / Custom TV field controller.
 *
 * @category    customtv
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 *
 * @internal    description: <strong>2.0.16</strong> Custom Template Variable containing a sortable multi item list or a datatable.
 * @internal    input option code: @INCLUDE/assets/tvs/multitv/multitv.customtv.php
 */

declare(strict_types=1);

if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<h1>ERROR:</h1><p>Please use the MODx Content Manager instead of accessing this file directly.</p>');
}

// Базовые пути дополнения (с защитой от повторного объявления при нескольких TV на странице)
// Add-on base paths (guarded against re-declaration when multiple TVs are on the same page)
if (!defined('MTV_PATH')) {
    define('MTV_PATH', str_replace(MODX_BASE_PATH, '', str_replace('\\', '/', realpath(__DIR__))) . '/');
}
if (!defined('MTV_BASE_PATH')) {
    define('MTV_BASE_PATH', MODX_BASE_PATH . MTV_PATH);
}

if (!class_exists('multiTV')) {
    require_once MTV_BASE_PATH . 'includes/multitv.class.php';
}

$multiTV = new multiTV($modx, [
    'type'          => 'tv',
    'tvDefinitions' => isset($row) && is_array($row) ? $row : [],
    'tvUrl'         => MTV_PATH,
]);

echo $multiTV->generateScript();
