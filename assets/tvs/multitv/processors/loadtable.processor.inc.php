<?php
/**
 * multiTV — процессор загрузки данных таблицы / Load table processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$cfg         = (array) ($settings['configuration'] ?? []);
$columns     = (array) ($settings['columns'] ?? []);
$tableName   = (string) ($settings['table'] ?? '');
$columnNames = [];

if (empty($cfg['sorting']) && !empty($cfg['sortindex'])) {
    $columnNames[] = 'MTV_RowId';
}
if (!empty($cfg['radioTabs'])) {
    $columnNames[] = 'fieldTab';
}
foreach ($columns as $column) {
    if (!empty($column['fieldname'])) {
        $columnNames[] = (string) $column['fieldname'];
    }
}

$where   = (string) ($settings['where'] ?? '');
$start   = isset($_POST['iDisplayStart']) ? max(0, (int) $_POST['iDisplayStart']) : 0;
$length  = isset($_POST['iDisplayLength']) ? (int) $_POST['iDisplayLength'] : 10;
$search  = isset($_POST['sSearch']) ? $modx->db->escape((string) $_POST['sSearch']) : '';
$sortby  = isset($_POST['iSortCol_0']) ? (int) $_POST['iSortCol_0'] : 1;
$sortdir = (isset($_POST['sSortDir_0']) && strtolower((string) $_POST['sSortDir_0']) === 'asc') ? 'ASC' : 'DESC';

$limit = ($length !== -1) ? $start . ',' . max(1, $length) : '';

$i       = 1;
$orderby = '';
if (!empty($cfg['sorting'])) {
    foreach ($columnNames as $columnName) {
        if ($i === $sortby) {
            $orderby = '`' . $columnName . '` ' . $sortdir;
            break;
        }
        $i++;
    }
} elseif (!empty($cfg['sortindex'])) {
    $orderby = '`' . (string) $cfg['sortindex'] . '` ASC';
}

$fullTable    = $modx->getFullTableName($tableName);
$res          = $modx->db->select('*', $fullTable, $where);
$totalRecords = (int) $modx->db->getRecordCount($res);

if ($search !== '') {
    $resCols     = $modx->db->select('*', $fullTable, '', '', '1');
    $dbColumns   = (array) $modx->db->getColumnNames($resCols);
    $whereSearch = [];
    foreach ($dbColumns as $dbColumn) {
        if ($dbColumn && $dbColumn !== 'id') {
            $whereSearch[] = '`' . $dbColumn . '` LIKE "%' . $search . '%"';
        }
    }
    if ($whereSearch !== []) {
        $where = (($where !== '') ? $where . ' AND ' : '') . '(' . implode(' OR ', $whereSearch) . ')';
    }
}

$res                 = $modx->db->select('*', $fullTable, $where);
$totalDisplayRecords = (int) $modx->db->getRecordCount($res);

$res            = $modx->db->select('*', $fullTable, $where, $orderby, $limit);
$displayRecords = ($totalDisplayRecords > 0) ? (array) $modx->db->makeArray($res) : [];

$aaData = [];
$i      = 0;
foreach ($displayRecords as $record) {
    $aaData[$i]['id'] = $record['id'] ?? '';
    if (empty($cfg['sorting']) && !empty($cfg['sortindex'])) {
        $aaData[$i]['DT_RowId'] = (string) $i;
    }
    if (!empty($cfg['radioTabs'])) {
        $aaData[$i]['fieldTab'] = $record['fieldTab'] ?? 0;
    }
    foreach ($columnNames as $columnName) {
        $aaData[$i][$columnName] = $record[$columnName] ?? '';
    }
    foreach ($columns as $column) {
        $colField = (string) ($column['fieldname'] ?? '');
        if ($colField !== '' && !empty($column['render'])) {
            $parser = new newChunkie($modx);
            $parser->setPlaceholders($record);
            $parser->setTpl((string) $column['render']);
            $parser->prepareTemplate();
            $aaData[$i]['mtvRender' . ucfirst($colField)] = $parser->process();
        }
    }
    $i++;
}

$answer = [
    'sEcho'                => (int) ($_POST['sEcho'] ?? 0),
    'iTotalRecords'        => $totalRecords,
    'iTotalDisplayRecords' => $totalDisplayRecords,
    'aaData'               => $aaData,
];
