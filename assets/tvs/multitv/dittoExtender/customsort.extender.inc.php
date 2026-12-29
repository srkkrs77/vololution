<?php
/**
 * Ditto Extender: customsort — пользовательская сортировка по списку ID.
 * Ditto Extender: customsort — custom sorting by document ID list.
 *
 * @category   extender
 * @version    1.1
 * @author     Jako (adapted for VoloLution CMS & PHP 8.5)
 */

declare(strict_types=1);

if (!function_exists('customsort')) {
    /**
     * Сравнить позиции двух документов в глобальном списке $GLOBALS['documents'].
     * Compare positions of two documents in the global $GLOBALS['documents'] list.
     *
     * @param  array<string, mixed> $a Первый документ / First document
     * @param  array<string, mixed> $b Второй документ / Second document
     * @return int
     */
    function customsort(array $a, array $b): int
    {
        $docs  = is_array($GLOBALS['documents'] ?? null) ? $GLOBALS['documents'] : [];
        $pos_a = array_search((string) ($a['id'] ?? ''), $docs, true);
        $pos_b = array_search((string) ($b['id'] ?? ''), $docs, true);

        if ($pos_a === $pos_b) {
            return 0;
        }

        return ($pos_a < $pos_b) ? -1 : 1;
    }
}

$rawDocs              = isset($documents) ? (string) $documents : '';
$GLOBALS['documents'] = ($rawDocs !== '') ? array_map('trim', explode(',', $rawDocs)) : [];
$orderBy['custom'][]  = ['id', 'customsort'];

if (isset($ditto) && is_object($ditto)) {
    $ditto->advSort = true;
}
