<?php
/**
 * multiTV — процессор сортировки строк таблицы / Sort table processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$id           = isset($_POST['id']) ? (int) $_POST['id'] : false;
$fromPosition = isset($_POST['fromPosition']) ? (int) $_POST['fromPosition'] : false;
$toPosition   = isset($_POST['toPosition']) ? (int) $_POST['toPosition'] : false;
$direction    = isset($_POST['direction']) ? (string) $_POST['direction'] : false;
$tableName    = (string) ($settings['table'] ?? '');
$sortIndex    = (string) ($settings['configuration']['sortindex'] ?? '');

if ($id !== false && $fromPosition !== false && $toPosition !== false && $direction !== false && $tableName !== '' && $sortIndex !== '') {
    $fullTable = $modx->getFullTableName($tableName);
    $res       = $modx->db->select('id, `' . $sortIndex . '`', $fullTable, '', '`' . $sortIndex . '`', max(0, $fromPosition - 1) . ',1');
    $row       = $modx->db->getRow($res);

    if (is_array($row)) {
        $startindex = (int) ($row[$sortIndex] ?? 0);
        $startid    = (int) ($row['id'] ?? 0);
        $resEnd     = $modx->db->select('`' . $sortIndex . '`', $fullTable, '', '`' . $sortIndex . '`', max(0, $toPosition - 1) . ',1');
        $endindex   = (int) $modx->db->getValue($resEnd);

        if ($direction === 'forward') {
            for ($i = $startindex; $i < $endindex; $i++) {
                $modx->db->update([$sortIndex => $i], $fullTable, '`' . $sortIndex . '`=' . ($i + 1));
            }
            $modx->db->update([$sortIndex => $endindex], $fullTable, 'id=' . $startid);
        } else {
            for ($i = $startindex; $i > $endindex; $i--) {
                $modx->db->update([$sortIndex => $i], $fullTable, '`' . $sortIndex . '`=' . ($i - 1));
            }
            $modx->db->update([$sortIndex => $endindex], $fullTable, 'id=' . $startid);
        }
    }
}

$answer = [
    'sorted' => true,
];
