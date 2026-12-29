<?php
/**
 * multiTV — сниппет вывода значений / Output snippet.
 *
 * @category    snippet
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 *
 * @internal    description: <strong>2.0.16</strong> Custom Template Variable containing a sortable multi item list or a datatable.
 * @internal    snippet code: return require MODX_BASE_PATH . 'assets/tvs/multitv/multitv.snippet.php';
 */

declare(strict_types=1);

// Защита от прямого вызова / Direct-call protection
if (!defined('MODX_BASE_PATH') || MODX_BASE_PATH === '') {
    die('<h1>ERROR:</h1><p>Please do not access this file directly.</p>');
}

global $modx;

// Базовые пути дополнения (с защитой от повторного объявления)
// Add-on base paths (guarded against re-declaration)
if (!defined('MTV_PATH')) {
    define('MTV_PATH', str_replace(MODX_BASE_PATH, '', str_replace('\\', '/', realpath(__DIR__))) . '/');
}
if (!defined('MTV_BASE_PATH')) {
    define('MTV_BASE_PATH', MODX_BASE_PATH . MTV_PATH);
}

// Подключаем основной класс / Include the main class file
if (!class_exists('multiTV')) {
    require_once MTV_BASE_PATH . 'includes/multitv.class.php';
}

// Загружаем настройки TV-параметра / Load template variable settings
$tvName   = isset($tvName) ? (string) $tvName : '';
$fromJson = isset($fromJson) ? (string) $fromJson : '';

if ($fromJson !== '') {
    $tvSettings = [
        'name'  => $tvName,
        'value' => $fromJson,
    ];
} else {
    $escapedTvName = $modx->db->escape($tvName);
    $res           = $modx->db->select('*', $modx->getFullTableName('site_tmplvars'), 'name="' . $escapedTvName . '"');
    $tvSettings    = $modx->db->getRow($res);
}

if (!is_array($tvSettings) || $tvSettings === []) {
    return 'Template variable ' . htmlspecialchars($tvName, ENT_QUOTES, 'UTF-8') . ' does not exist or parameter fromJson is empty.';
}

// Предварительная конфигурация шаблонов / Pre-init template configuration
$tvSettings['tpl_config'] = isset($tplConfig) ? (string) $tplConfig : '';

// Инициализация класса multiTV / Initialize multiTV class
$multiTV = new multiTV($modx, [
    'type'          => 'tv',
    'tvDefinitions' => $tvSettings,
    'tvUrl'         => MTV_PATH,
]);
$templates = $multiTV->templates;

// Параметры сниппета / Snippet parameters
$params = &$modx->event->params;
if (!is_array($params)) {
    $params = [];
}

$defaultDocId     = (int) ($modx->documentObject['id'] ?? ($modx->documentIdentifier ?? 0));
$params['docid']  = isset($docid) ? (int) $docid : $defaultDocId;

$hasPaginate = isset($paginate) && (bool) $paginate;
$defaultOuter = isset($templates['outerTpl'])
    ? '@CODE:' . $templates['outerTpl']
    : '@CODE:<select name="' . $tvName . '">[+wrapper+]' . ($hasPaginate ? '[+pagination+]' : '') . '</select>';

$params['outerTpl']    = isset($outerTpl) ? (string) $outerTpl : $defaultOuter;
$params['emptyOutput'] = !(isset($emptyOutput) && !$emptyOutput);
$params['noResults']   = isset($noResults) ? (string) $noResults : '';
$params['rowTpl']      = isset($rowTpl)
    ? (string) $rowTpl
    : (isset($templates['rowTpl']) ? '@CODE:' . $templates['rowTpl'] : '@CODE:<option value="[+value+]">[+key+]</option>');

$params['display']       = isset($display) ? $display : 5;
$params['offset']        = isset($offset) ? (int) $offset : 0;
$params['rows']          = (isset($rows) && (string) $rows !== 'all' && (string) $rows !== '')
    ? array_map('intval', explode(',', (string) $rows))
    : 'all';
$params['toPlaceholder'] = (isset($toPlaceholder) && (string) $toPlaceholder !== '') ? (string) $toPlaceholder : false;
$params['toJson']        = (isset($toJson) && (string) $toJson !== '') ? (string) $toJson : false;
$params['randomize']     = !empty($randomize);
$params['reverse']       = !empty($reverse);
$params['orderBy']       = isset($orderBy) ? trim((string) $orderBy) : '';

if ($params['orderBy'] !== '') {
    $orderParts        = preg_split('/\s+/', $params['orderBy'], 2) ?: [];
    $params['sortBy']  = (string) ($orderParts[0] ?? '');
    $params['sortDir'] = (string) ($orderParts[1] ?? 'asc');
}

$params['published']       = isset($published) ? (string) $published : '1';
$params['outputSeparator'] = isset($outputSeparator) ? (string) $outputSeparator : '';
$params['firstClass']      = isset($firstClass) ? (string) $firstClass : 'first';
$params['lastClass']       = isset($lastClass) ? (string) $lastClass : 'last';
$params['evenClass']       = isset($evenClass) ? (string) $evenClass : '';
$params['oddClass']        = isset($oddClass) ? (string) $oddClass : '';
$params['paginate']        = $hasPaginate;
$params['offsetKey']       = isset($offsetKey) && (string) $offsetKey !== '' ? (string) $offsetKey : 'page';

if ($params['paginate'] && $params['display'] !== 'all' && isset($_GET[$params['offsetKey']])) {
    $pageNum          = max(1, (int) $_GET[$params['offsetKey']]);
    $params['offset'] = ($pageNum - 1) * max(1, (int) $params['display']);
}

$params['where']          = (isset($where) && (string) $where !== '') ? json_decode((string) $where, true) : false;
$params['iterationStart'] = isset($iterationStart) ? (int) $iterationStart : 1;

// Получение, фильтрация и вывод данных / Fetch, filter and render values
if ($fromJson !== '') {
    $tvOutput = json_decode($fromJson, true);
} else {
    $tvOutput = $multiTV->getMultiValue($params);
}

if (is_array($params['where']) && $params['where'] !== [] && is_array($tvOutput)) {
    $tvOutput = $multiTV->filterMultiValue($tvOutput, $params);
}

return $multiTV->displayMultiValue($tvOutput, $params);