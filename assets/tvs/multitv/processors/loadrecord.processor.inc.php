<?php
/**
 * multiTV — процессор загрузки одной записи / Load record processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$rowId     = isset($_POST['rowId']) ? (int) $_POST['rowId'] : 0;
$tableName = (string) ($settings['table'] ?? '');

if ($rowId > 0 && $tableName !== '') {
    $res = $modx->db->select('*', $modx->getFullTableName($tableName), 'id=' . $rowId);
    if ($modx->db->getRecordCount($res)) {
        $row    = (array) $modx->db->getRow($res);
        $fields = (array) ($settings['fields'] ?? []);

        foreach ($fields as $fieldname => $field) {
            $fieldDef = is_array($field) ? $field : [];
            $default  = (string) ($fieldDef['default'] ?? '');
            $current  = (string) ($row[$fieldname] ?? '');

            if ($current === '' && $default !== '') {
                $row[$fieldname] = str_replace(['{i}', '{time}'], [(string) $rowId, (string) time()], $default);
            }

            if (($fieldDef['type'] ?? '') === 'unixtime') {
                $val             = (string) ($row[$fieldname] ?? '');
                $row[$fieldname] = ($val !== '' && $val !== '0') ? $modx->toDateFormat((int) $val) : '';
            }
        }
        $answer = $row;
    } else {
        $answer = false;
    }
} else {
    $answer = false;
}
