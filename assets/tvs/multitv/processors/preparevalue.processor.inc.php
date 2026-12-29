<?php
/**
 * multiTV — процессор подготовки значения таблицы / Prepare value processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

if (isset($_POST['value']) && (string) $_POST['value'] !== '') {
    $rawValue = (string) $_POST['value'];
    $value    = '{"fieldValue":[' . $rawValue . ']}';

    // Размаскировка тегов MODX / Unmask MODX tags
    $unmasked = ['[', ']', '{', '}'];
    $masked   = ['&#x005B;', '&#x005D;', '&#x007B;', '&#x007D;'];
    if (isset($sanitize_seed) && (string) $sanitize_seed !== '') {
        $value = str_replace((string) $sanitize_seed, '', $value);
    }
    $value = str_replace($masked, $unmasked, $value);

    // Подготовка значения TV / Prepare TV value
    $multiTV->prepareValue($value);
    $answer['error'] = false;
    $answer['msg']   = $multiTV->tvValue;
} else {
    $answer['error'] = true;
    $answer['msg']   = $language['novalue'] ?? 'No value received';
}
