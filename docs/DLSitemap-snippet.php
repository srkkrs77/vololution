<?php
include_once MODX_BASE_PATH . 'assets/lib/APIHelpers.class.php';

if (!isset($params['config'])) {
    $params['config'] = 'sitemap:core';
}

// 1. Валидные схемы Sitemaps 0.9 и XHTML с защитой от обрезания при копировании
$schema = !empty($params['schema']) ? $params['schema'] : 'http://' . 'www.sitemaps.org' . '/schemas/sitemap/0.9';
$xhtmlSchema = 'http://' . 'www.w3.org' . '/1999/xhtml';

// 2. Базовые параметры по умолчанию
if (!isset($params['parents'])) {
    $params['parents'] = 0;
}
if (!isset($params['maxDepth'])) {
    $params['maxDepth'] = 10;
}
if (!isset($params['dateFormat'])) {
    $params['dateFormat'] = 'Y-m-d';
}

// Подключаем TV для приоритета, частоты и связей EvoBabel (relations)
$defaultTv = array('sitemap_priority', 'sitemap_changefreq', 'relations');
if (!empty($params['tvList'])) {
    $userTv = array_map('trim', explode(',', $params['tvList']));
    $params['tvList'] = implode(',', array_unique(array_merge($defaultTv, $userTv)));
} else {
    $params['tvList'] = implode(',', $defaultTv);
}

if (!isset($params['tpl'])) {
    $params['tpl'] = '@CODE:<url><loc>[+url+]</loc>[+hreflang+]<lastmod>[+date+]</lastmod><changefreq>[+update+]</changefreq><priority>[+priority+]</priority></url>';
}

// 3. Автоматическое исключение системных страниц, редиректов и скрытых из поиска документов
$excludeIds = array_filter(array(
    (int)$modx->documentIdentifier,
    (int)$modx->config['error_page'],
    (int)$modx->config['unauthorized_page'],
    (int)$modx->config['site_unavailable_page']
));

$defaultWhere = "c.searchable = 1 AND c.type = 'document'";
if (!empty($excludeIds)) {
    $defaultWhere .= " AND c.id NOT IN (" . implode(',', array_unique($excludeIds)) . ")";
}

if (!empty($params['addWhereList'])) {
    $params['addWhereList'] = $defaultWhere . ' AND (' . $params['addWhereList'] . ')';
} else {
    $params['addWhereList'] = $defaultWhere;
}

if (isset($params['ownerTPL'])) {
    $params['ownerTpl'] = $params['ownerTPL'];
    unset($params['ownerTPL']);
}

if (!class_exists("DLSitemap")) {
    class DLSitemap
    {
        public static function prepare(array $data, DocumentParser $modx, $_DocLister)
        {
            $data['date'] = !empty($data['editedon']) ? $data['editedon'] : $data['createdon'];
            $datediff = floor((time() - $data['date']) / 86400);

            if ($datediff <= 1) {
                $data['priority'] = '1.0';
                $data['update'] = 'daily';
            } elseif (($datediff > 1) && ($datediff <= 7)) {
                $data['priority'] = '0.75';
                $data['update'] = 'weekly';
            } elseif (($datediff > 7) && ($datediff <= 30)) {
                $data['priority'] = '0.50';
                $data['update'] = 'weekly';
            } else {
                $data['priority'] = '0.25';
                $data['update'] = 'monthly';
            }

            // Главная страница всегда получает максимальный приоритет 1.0
            if ((int)$data['id'] === (int)$modx->config['site_start']) {
                $data['priority'] = '1.0';
            }

            $dateFormat = $_DocLister->getCFGDef('dateFormat', 'c');
            $data['date'] = date($dateFormat, $data['date']);
            $priorityField = $_DocLister->getCFGDef('priority', 'tv.sitemap_priority');
            $changefreqField = $_DocLister->getCFGDef('changefreq', 'tv.sitemap_changefreq');

            // Ручные значения из TV-параметров имеют высший приоритет
            if (!empty($data[$priorityField])) {
                $data['priority'] = $data[$priorityField];
            }
            if (!empty($data[$changefreqField])) {
                $data['update'] = $data[$changefreqField];
            }

            // 4. Автоматическая генерация hreflang при наличии EvoBabel (TV relations)
            $data['hreflang'] = '';
            $relationsRaw = !empty($data['tv.relations']) ? $data['tv.relations'] : '';
            if (!empty($relationsRaw)) {
                $pairs = explode('||', $relationsRaw);
                $links = array();
                $defaultLang = !empty($modx->config['lang']) ? $modx->config['lang'] : 'de';

                foreach ($pairs as $pair) {
                    if (strpos($pair, ':') === false) {
                        continue;
                    }
                    list($langCode, $relId) = explode(':', $pair, 2);
                    $langCode = trim($langCode);
                    $relId = (int)$relId;

                    if ($relId > 0) {
                        $docInfo = $modx->getDocument($relId, 'id,published,deleted,searchable');
                        if (!empty($docInfo) && $docInfo['published'] == 1 && $docInfo['deleted'] == 0 && $docInfo['searchable'] == 1) {
                            $relUrl = $modx->makeUrl($relId, '', '', 'full');
                            $safeLang = htmlspecialchars($langCode, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                            $safeUrl  = htmlspecialchars($relUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                            $links[] = "\n    <xhtml:link rel=\"alternate\" hreflang=\"{$safeLang}\" href=\"{$safeUrl}\"/>";
                            if ($langCode === $defaultLang) {
                                $links[] = "\n    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"{$safeUrl}\"/>";
                            }
                        }
                    }
                }

                if (count($links) > 1) {
                    $data['hreflang'] = implode('', $links);
                }
            }

            return $data;
        }
    }
}

$params['prepare'] = function ($data, $modx, $_DocLister) {
    if ($BeforePrepare = $_DocLister->getCFGDef('BeforePrepare')) {
        $data = call_user_func($BeforePrepare, $data, $modx, $_DocLister);
    }
    $data = DLSitemap::prepare($data, $modx, $_DocLister);
    if ($AfterPrepare = $_DocLister->getCFGDef('AfterPrepare')) {
        $data = call_user_func($AfterPrepare, $data, $modx, $_DocLister);
    }
    return $data;
};

$out = (string) $modx->runSnippet('DocLister', $params);
if (!headers_sent()) {
    header('Content-Type: application/xml; charset=' . $modx->config['modx_charset']);
}
$out = "<?xml version=\"1.0\" encoding=\"{$modx->config['modx_charset']}\"?>\n<urlset xmlns=\"{$schema}\" xmlns:xhtml=\"{$xhtmlSchema}\">{$out}\n</urlset>";

return $out;