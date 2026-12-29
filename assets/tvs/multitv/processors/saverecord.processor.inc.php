<?php
/**
 * multiTV — процессор сохранения записи / Save record processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$rowId     = isset($_POST['rowId']) ? (int) $_POST['rowId'] : false;
$rawPost   = isset($_POST['value']) ? (string) $_POST['value'] : '';
$value     = ($rawPost !== '') ? json_decode($rawPost, true) : null;
$tableName = (string) ($settings['table'] ?? '');

// Собираем поля формы / Collect form fields
$formfields = [];
$formTabs   = (array) ($settings['form'] ?? []);
$baseFields = (array) ($settings['fields'] ?? []);

foreach ($formTabs as $formtab) {
    $tabContent = (array) ($formtab['content'] ?? []);
    foreach ($tabContent as $fieldname => $field) {
        $baseDef                  = is_array($baseFields[$fieldname] ?? null) ? $baseFields[$fieldname] : [];
        $overrideDef              = is_array($field) ? $field : [];
        $formfields[$fieldname]   = array_merge($baseDef, $overrideDef);
    }
}

// Сохраняем значения / Save form values
if ($rowId !== false && is_array($value) && $tableName !== '') {
    $saveValue = [];

    foreach ($formfields as $fieldname => $field) {
        if (!array_key_exists($fieldname, $value)) {
            continue;
        }

        $rawFieldVal = (string) ($value[$fieldname] ?? '');
        $default     = (string) ($field['default'] ?? '');

        if ($rawFieldVal === '' && $default !== '') {
            $rawFieldVal = str_replace(
                ['{i}', '{time}'],
                [(string) $rowId, (string) $modx->toDateFormat(time())],
                $default
            );
        }

        if (($field['type'] ?? '') === 'unixtime' && $rawFieldVal !== '') {
            $rawFieldVal = (string) $modx->toTimeStamp($rawFieldVal);
        }

        if (($field['saveaction'] ?? '') === 'alias' && $rawFieldVal === '' && !empty($field['aliasof'])) {
            $sourceAlias = (string) ($value[(string) $field['aliasof']] ?? '');
            $rawFieldVal = $multiTV->CleanAlias($sourceAlias);
        }

        $saveValue[$fieldname] = $modx->db->escape($rawFieldVal);
    }

    if ($rowId > 0) {
        $answer = (bool) $modx->db->update($saveValue, $modx->getFullTableName($tableName), 'id=' . $rowId);
    } else {
        $answer = (bool) $modx->db->insert($saveValue, $modx->getFullTableName($tableName));
    }
} else {
    $answer = false;
}
