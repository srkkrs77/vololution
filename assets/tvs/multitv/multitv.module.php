<?php
/**
 * multiTV — контроллер модуля / Module controller.
 *
 * @category    module
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 *
 * @internal    description: <strong>2.0.16</strong> Custom Template Variable containing a sortable multi item list or a datatable and a datatable CRUD module.
 * @internal    module code: include(MODX_BASE_PATH.'assets/tvs/multitv/multitv.module.php');
 */

declare(strict_types=1);

if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<h1>ERROR:</h1><p>Please use the MODx Content Manager instead of accessing this file directly.</p>');
}

global $modx;

// Базовые пути дополнения / Add-on base paths
if (!defined('MTV_PATH')) {
    define('MTV_PATH', str_replace(MODX_BASE_PATH, '', str_replace('\\', '/', realpath(__DIR__))) . '/');
}
if (!defined('MTV_BASE_PATH')) {
    define('MTV_BASE_PATH', MODX_BASE_PATH . MTV_PATH);
}

$classFile = MTV_BASE_PATH . 'includes/multitv.class.php';
if (!is_file($classFile)) {
    $modx->messageQuit(sprintf('Classfile "%s" not found. Did you upload the module files?', $classFile));
}
require_once $classFile;

$configList = isset($configs) && (string) $configs !== ''
    ? array_values(array_filter(array_map('trim', explode(',', (string) $configs))))
    : [];

$options = [
    'moduleId'     => (int) ($_GET['id'] ?? 0),
    'action'       => isset($_GET['action']) ? trim(strip_tags((string) $_GET['action'])) : 'load',
    'managerDir'   => (defined('MGR_DIR') ? MGR_DIR : 'manager') . '/',
    'tvUrl'        => MTV_PATH,
    'managerTheme' => (string) ($modx->config['manager_theme'] ?? 'default'),
    'type'         => 'module',
    'modulename'   => (string) ($_SESSION['itemname'] ?? 'multiTV'),
];

$multiTV = new multiTV($modx, $options);

if ($configList !== []) {
    $output = $multiTV->runModule($configList);
} else {
    $output = '<h3>Please specify at least one configuration in module config</h3>';
}

echo $output;
