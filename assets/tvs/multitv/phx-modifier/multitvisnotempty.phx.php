<?php
/**
 * PHx-модификатор проверки заполненности multiTV / PHx modifier: check whether multiTV is not empty.
 *
 * Использование / Usage:
 * [+phx:multitvisnotempty=`tvname|docid|mode`:then=`xxx`:else=`yyy`+]
 *
 * @version 2.0.16
 * @author  Jako (adapted for VoloLution CMS & PHP 8.5)
 */

declare(strict_types=1);

$parts  = explode('|', (string) ($options ?? ''));
$tvname = trim((string) ($parts[0] ?? ''));
$docid  = isset($parts[1]) && $parts[1] !== '' ? (int) $parts[1] : (int) ($modx->documentIdentifier ?? 0);
$mode   = isset($parts[2]) && $parts[2] !== '' ? (int) $parts[2] : 1;

$tvRaw = false;

if ($tvname !== '' && $docid > 0) {
    // Получаем опубликованное значение / Get published value
    if ($mode === 1 || $mode === 2) {
        $tvRaw = $modx->getTemplateVarOutput([$tvname], $docid, '1');
    }

    // Получаем неопубликованное значение / Get unpublished value
    if (($tvRaw === false && $mode === 2) || $mode === 0) {
        $tvRaw = $modx->getTemplateVarOutput([$tvname], $docid, '0');
    }
}

$jsonString = is_array($tvRaw) ? (string) ($tvRaw[$tvname] ?? '') : '';
$decoded    = ($jsonString !== '') ? json_decode($jsonString, true) : null;

if (is_array($decoded) && isset($decoded['fieldValue'])) {
    $decoded = $decoded['fieldValue'];
}

$isNotEmpty  = is_array($decoded) && $decoded !== [];
$condition[] = (int) $isNotEmpty;
