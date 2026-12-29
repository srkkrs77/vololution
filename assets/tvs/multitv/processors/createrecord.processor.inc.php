<?php
/**
 * multiTV — процессор создания новой записи / Create record processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$row    = [];
$fields = (array) ($settings['fields'] ?? []);

foreach ($fields as $fieldname => $field) {
    $fieldDef = is_array($field) ? $field : [];
    $default  = (string) ($fieldDef['default'] ?? '');

    $row[$fieldname] = ($default !== '')
        ? str_replace(['{time}'], [(string) time()], $default)
        : '';

    if (($fieldDef['type'] ?? '') === 'unixtime') {
        $row[$fieldname] = ($row[$fieldname] !== '0' && $row[$fieldname] !== '')
            ? $modx->toDateFormat((int) $row[$fieldname])
            : '';
    }
}

$answer = $row;
