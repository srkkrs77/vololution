<?php
/**
 * Ditto Extender: multiTvFilter — фильтрация ресурсов Ditto по полям multiTV.
 * Ditto Extender: multiTvFilter — filter Ditto rows by multiTV field values.
 *
 * @category   extender
 * @version    1.1
 * @license    http://gnu.org GNU Public License (GPL)
 * @author     Jako (adapted for VoloLution CMS & PHP 8.5)
 */

declare(strict_types=1);

$safetags = [
    '&_PHX_INTERNAL_091_&' => '[',
    '&_PHX_INTERNAL_093_&' => ']',
];

$rawFilterBy   = isset($multiTvFilterBy) ? trim((string) $multiTvFilterBy) : '';
$rawFilterOpts = isset($multiTvFilterOptions) ? (string) $multiTvFilterOptions : '';

$GLOBALS['multiTvFilterBy']      = ($rawFilterBy !== '') ? array_map('trim', explode(',', $rawFilterBy)) : null;
$decodedOptions                  = ($rawFilterOpts !== '')
    ? json_decode(str_replace(array_keys($safetags), array_values($safetags), $rawFilterOpts))
    : null;
$GLOBALS['multiTvFilterOptions'] = is_object($decodedOptions) ? [$decodedOptions] : (is_array($decodedOptions) ? $decodedOptions : null);
$GLOBALS['multiTvFilterDebug']   = !empty($multiTvFilterDebug);

$filters['custom']['multiTvFilter'] = [$rawFilterBy, 'multiTvFilter'];

if (!function_exists('multiTvFilter')) {
    /**
     * Проверить ресурс на соответствие условиям фильтра multiTV.
     * Check whether a resource matches multiTV filter conditions.
     *
     * @param  array<string, mixed> $resource Данные ресурса Ditto / Ditto resource row
     * @return int|bool
     */
    function multiTvFilter(array $resource)
    {
        if (empty($GLOBALS['multiTvFilterBy']) || empty($GLOBALS['multiTvFilterOptions'])) {
            return 1;
        }

        $filtered = null;

        foreach ($GLOBALS['multiTvFilterBy'] as $key => $filterBy) {
            $rawTv   = (string) ($resource[$filterBy] ?? '');
            $tvvalue = ($rawTv !== '') ? json_decode($rawTv) : null;

            if (!is_object($tvvalue) || !isset($tvvalue->fieldValue) || !is_array($tvvalue->fieldValue)) {
                return 0;
            }

            $options = $GLOBALS['multiTvFilterOptions'][$key] ?? null;
            if (!is_object($options)) {
                continue;
            }

            if (!isset($options->name)) {
                die("Error in &multiTvFilterOptions. 'name' not set!");
            }
            if (!isset($options->type)) {
                die("Error in &multiTvFilterOptions. 'type' not set!");
            }
            if (!isset($options->value)) {
                die("Error in &multiTvFilterOptions. 'value' not set!");
            }
            if (!isset($options->mode)) {
                die("Error in &multiTvFilterOptions. 'mode' not set!");
            }

            $filterName        = (string) $options->name;
            $filterType        = (string) $options->type;
            $filterValue       = $options->value;
            $filterMode        = (string) $options->mode;
            $filterConjunction = isset($options->conjunction) ? (string) $options->conjunction : 'AND';

            $filteredCurrent = null;

            if ($GLOBALS['multiTvFilterDebug']) {
                echo '<p>Start: ';
            }
            foreach ($tvvalue->fieldValue as $value) {
                if (!is_object($value)) {
                    continue;
                }

                switch ($filterType) {
                    case 'date':
                        $currentValue = (int) strtotime((string) ($value->$filterName ?? ''));
                        switch ($filterMode) {
                            case 'before':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && ($currentValue <= $filterValue)) : ($currentValue <= $filterValue);
                                break;
                            case 'beforeall':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || ($currentValue <= $filterValue)) : ($currentValue <= $filterValue);
                                break;
                            case 'equal':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && ($currentValue != $filterValue)) : ($currentValue != $filterValue);
                                break;
                            case 'equalall':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || ($currentValue != $filterValue)) : ($currentValue != $filterValue);
                                break;
                            case 'after':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && ($currentValue >= $filterValue)) : ($currentValue >= $filterValue);
                                break;
                            case 'afterall':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || ($currentValue >= $filterValue)) : ($currentValue >= $filterValue);
                                break;
                            default:
                                break;
                        }
                        if ($GLOBALS['multiTvFilterDebug']) {
                            echo $filteredCurrent ? 'gefiltert, ' : 'ungefiltert, ';
                        }
                        break;

                    case 'text':
                    default:
                        $currentValue = (string) ($value->$filterName ?? '');
                        $targetValue  = (string) $filterValue;
                        switch ($filterMode) {
                            case 'contains':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || (strpos($currentValue, $targetValue) !== false)) : (strpos($currentValue, $targetValue) !== false);
                                break;
                            case 'allcontains':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && (strpos($currentValue, $targetValue) !== false)) : (strpos($currentValue, $targetValue) !== false);
                                break;
                            case 'containsnot':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || (strpos($currentValue, $targetValue) === false)) : (strpos($currentValue, $targetValue) !== false);
                                break;
                            case 'allcontainsnot':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && (strpos($currentValue, $targetValue) === false)) : (strpos($currentValue, $targetValue) === false);
                                break;
                            case 'is':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || ($currentValue === $targetValue)) : ($currentValue === $targetValue);
                                break;
                            case 'allis':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && ($currentValue === $targetValue)) : ($currentValue === $targetValue);
                                break;
                            case 'isnot':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent || ($currentValue !== $targetValue)) : ($currentValue !== $targetValue);
                                break;
                            case 'allisnot':
                                $filteredCurrent = ($filteredCurrent !== null) ? ($filteredCurrent && ($currentValue !== $targetValue)) : ($currentValue !== $targetValue);
                                break;
                            default:
                                break;
                        }
                        if ($GLOBALS['multiTvFilterDebug']) {
                            echo $filteredCurrent ? 'gefiltert, ' : 'ungefiltert, ';
                        }
                        break;
                }
            }

            $currentBool = (bool) $filteredCurrent;

            if ($GLOBALS['multiTvFilterDebug']) {
                echo ' Gesamt: ' . ($currentBool ? 'gefiltert ' : 'ungefiltert ') . '</p>' .
                    '<pre>' . print_r($options, true) . ' ' . print_r($tvvalue->fieldValue, true) . '</pre>';
            }

            switch ($filterConjunction) {
                case 'OR':
                    $filtered = ($filtered !== null) ? ($filtered || $currentBool) : $currentBool;
                    break;
                case 'AND':
                default:
                    $filtered = ($filtered !== null) ? ($filtered && $currentBool) : $currentBool;
                    break;
            }
        }

        return !$filtered;
    }
}
