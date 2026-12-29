<?php
/**
 * multiTV — процессор удаления записи / Delete record processor.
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
    $answer = (bool) $modx->db->delete($modx->getFullTableName($tableName), 'id=' . $rowId);
} else {
    $answer = false;
}
