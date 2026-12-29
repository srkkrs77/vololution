<?php
/**
 * multiTV — процессор экспорта таблицы в CSV / CSV export processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

if (!defined('MODX_BASE_PATH') || MODX_BASE_PATH === '') {
    die('<h1>ERROR:</h1><p>Please do not access this file directly.</p>');
}

$tableName = (string) ($settings['table'] ?? '');
$fullTable = $modx->getFullTableName($tableName);
$search    = isset($_POST['search']) ? $modx->db->escape((string) $_POST['search']) : '';
$where     = (string) ($settings['where'] ?? '');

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

$res    = $modx->db->select('*', $fullTable, $where);
$export = [];
$keys   = '';
$i      = 0;

if ($modx->db->getRecordCount($res)) {
    while ($row = $modx->db->getRow($res)) {
        if ($i === 0) {
            $keysRow = [];
            foreach (array_keys($row) as $value) {
                $keysRow[] = '"' . str_replace('"', '""', (string) $value) . '"';
            }
            $keys = implode(';', $keysRow);
        }
        $csvRow = [];
        foreach ($row as $value) {
            $csvRow[] = '"' . str_replace('"', '""', (string) ($value ?? '')) . '"';
        }
        $export[] = implode(';', $csvRow);
        $i++;
    }
}

if ($keys !== '') {
    array_unshift($export, $keys);
}
$output = implode("\n", $export);

header('Set-Cookie: fileDownload=true; path=/');
header('Cache-Control: max-age=60, must-revalidate');
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename=csvexport' . date('Y-m-d') . '.txt');
echo $output;
exit();
