<?php
/**
 * multiTV — AJAX-коннектор для режимов datatable и dbtable / AJAX connector for datatable and dbtable modes.
 *
 * Адаптировано для Evolution CMS / VoloLution CMS и PHP 8.5+.
 * Adapted for Evolution CMS / VoloLution CMS and PHP 8.5+.
 *
 * @category    connector
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

// Вычисляем корень сайта относительно расположения файла / Resolve site root relative to this file
$currentDir = str_replace('\\', '/', (string) realpath(__DIR__)) . '/';
$mtvPost    = isset($_POST['mtvpath']) ? trim((string) $_POST['mtvpath'], '/') . '/' : 'assets/tvs/multitv/';
$basePath   = str_replace($mtvPost, '', $currentDir);

if (!is_file($basePath . 'index.php')) {
    $basePath = dirname(__DIR__, 3) . '/';
}

define('MODX_API_MODE', true);
define('MODX_BASE_PATH', $basePath);
require_once MODX_BASE_PATH . 'index.php';

$modx->db->connect();
if (empty($modx->config)) {
    $modx->getSettings();
}

if (is_file(MODX_BASE_PATH . 'assets/cache/siteManager.php')) {
    require_once MODX_BASE_PATH . 'assets/cache/siteManager.php';
}
if (!defined('MGR_DIR') && is_dir(MODX_BASE_PATH . 'manager')) {
    define('MGR_DIR', 'manager');
}

// Базовые пути дополнения / Add-on base paths
if (!defined('MTV_PATH')) {
    define('MTV_PATH', str_replace(MODX_BASE_PATH, '', $currentDir));
}
if (!defined('MTV_BASE_PATH')) {
    define('MTV_BASE_PATH', MODX_BASE_PATH . MTV_PATH);
}

// Подключаем основной класс и язык / Include main class and language file
if (!class_exists('multiTV')) {
    require_once MTV_BASE_PATH . 'includes/multitv.class.php';
}

$language = [];
$mgrLang  = (string) ($modx->config['manager_language'] ?? 'english');
if (is_file(MTV_BASE_PATH . 'languages/' . $mgrLang . '.language.inc.php')) {
    require MTV_BASE_PATH . 'languages/' . $mgrLang . '.language.inc.php';
} elseif (is_file(MTV_BASE_PATH . 'languages/english.language.inc.php')) {
    require MTV_BASE_PATH . 'languages/english.language.inc.php';
}

header('Content-Type: application/json; charset=UTF-8');

// Обязательная проверка авторизации в менеджере / Mandatory manager authentication check
if (empty($_SESSION['mgrValidated'])) {
    echo (string) json_encode([
        'error' => true,
        'msg'   => $language['connector.rights'] ?? 'Access denied',
    ]);
    exit();
}

// Фильтрация входных параметров / Sanitize input parameters
$mode       = isset($_POST['mode']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['mode']) : '';
$config     = isset($_POST['config']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['config']) : '';
$configtype = isset($_POST['configtype']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['configtype']) : 'tv';
$action     = isset($_POST['action']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['action']) : '';
$docid      = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$tvid       = isset($_POST['tvid']) ? (int) str_replace('tv', '', (string) $_POST['tvid']) : 0;

$type = ($configtype === 'module') ? 'moduleconfig' : 'config';

$answer = [];

switch ($mode) {
    case 'dbtable':
        if ($modx->hasPermission('exec_module')) {
            if ($action !== '' && $config !== '') {
                $multiTV = new multiTV($modx, [
                    'type'  => 'module',
                    'tvUrl' => MTV_PATH,
                ]);
                $settings = $multiTV->loadSettings($config, $type, false);
                if ($settings !== []) {
                    $processors  = (string) ($settings['processors'] ?? '');
                    $includeFile = $multiTV->includeFile($action, 'processor', '.inc.php', $processors);
                    if (!$includeFile) {
                        $includeFile = $multiTV->includeFile($action, 'processor', '.inc.php');
                    }
                    if ($includeFile !== false) {
                        include $includeFile;
                    } else {
                        $answer['error'] = true;
                        $answer['msg']   = $language['connector.noprocessor'] ?? 'Processor not found';
                    }
                } else {
                    $answer['error'] = true;
                    $answer['msg']   = $language['connector.noconfig'] ?? 'Config not found';
                }
            } else {
                $answer['error'] = true;
                $answer['msg']   = $language['connector.illegal'] ?? 'Illegal request';
            }
        } else {
            $answer['error'] = true;
            $answer['msg']   = $language['connector.rights'] ?? 'Insufficient permissions';
        }
        break;

    case 'datatable':
    default:
        if ($action !== '' && $tvid > 0 && $docid > 0) {
            $res = $modx->db->select('*', $modx->getFullTableName('site_content'), 'id=' . $docid);
            if ($modx->db->getRecordCount($res)) {
                $docObj = $modx->getPageInfo($docid, 0, '*');
                if (is_array($docObj) && $docObj !== []) {
                    $tvSettings = $modx->getTemplateVar($tvid, '*', $docid, (int) ($docObj['published'] ?? 0));
                    $elements   = is_array($tvSettings) ? (string) ($tvSettings['elements'] ?? '') : '';

                    // Проверяем, что TV действительно подключён через multiTV / Verify TV uses multiTV
                    if (is_array($tvSettings) && strpos($elements, 'multitv.customtv.php') !== false) {
                        $multiTV = new multiTV($modx, [
                            'type'          => 'tv',
                            'tvDefinitions' => $tvSettings,
                            'tvUrl'         => MTV_PATH,
                        ]);
                        $includeFile = $multiTV->includeFile($action, 'processor');
                        if ($includeFile !== false) {
                            include $includeFile;
                        } else {
                            $answer['error'] = true;
                            $answer['msg']   = $language['connector.noprocessor'] ?? 'Processor not found';
                        }
                    } else {
                        $answer['error'] = true;
                        $answer['msg']   = $language['connector.nomultitv'] ?? 'TV is not multiTV';
                    }
                } else {
                    $answer['error'] = true;
                    $answer['msg']   = $language['connector.rights'] ?? 'Insufficient permissions';
                }
            } else {
                $answer['error'] = true;
                $answer['msg']   = $language['connector.nodoc'] ?? 'Document not found';
            }
        } else {
            $answer['error'] = true;
            $answer['msg']   = $language['connector.illegal'] ?? 'Illegal request';
        }
        break;
}

echo (string) json_encode($answer);
exit();
