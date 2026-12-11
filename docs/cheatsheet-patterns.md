# Эталонные шаблоны кода — VoloLution CMS (`cheatsheet-patterns.md`)

**Стек:** PHP 8.4 - 8.5.10, MySQL 8.0.30, ядро Evolution CMS 1.4.37.  
**Назначение:** готовые «золотые» заготовки, по которым пишутся все новые элементы в VoloLution CMS.

---

## 1. Шаблон нового сниппета (`assets/snippets/<name>/snippet.<name>.php`)

* В сниппетах сохраняем простоту Evo: прямой доступ к `\$modx`, без тяжёлых классов и шаблонизаторов.
* Обязательно приводим типы входных `\$params` через `??` и экранируем вывод через `htmlspecialchars()`.

```php
<?php
if (!defined('MODX_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}

\$parentId = (int)(\$params['parent'] ?? \$modx->documentIdentifier);
\$limit    = (int)(\$params['limit'] ?? 10);
\$tpl      = (string)(\$params['tpl'] ?? '');

if (\$tpl === '') {
    return '';
}

\$table = \$modx->getFullTableName('site_content');
\$where = "parent = {\$parentId} AND published = 1 AND deleted = 0";
\$res   = \$modx->db->select('id, pagetitle, introtext', \$table, \$where, 'menuindex ASC', \$limit);

\$output = '';
while (\$row = \$modx->db->getRow(\$res)) {
    \$fields = [
        'id'        => (int)\$row['id'],
        'pagetitle' => htmlspecialchars((string)(\$row['pagetitle'] ?? ''), ENT_QUOTES, 'UTF-8'),
        'introtext' => htmlspecialchars((string)(\$row['introtext'] ?? ''), ENT_QUOTES, 'UTF-8'),
        'url'       => \$modx->makeUrl((int)\$row['id']),
    ];
    \$output .= \$modx->parseChunk(\$tpl, \$fields, '[+', '+]');
}

return \$output;
```

---

## 2. Шаблон нового плагина (`assets/plugins/<name>/plugin.<name>.php`)

```php
<?php
if (!defined('MODX_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}

\$e = &\$modx->Event;

switch (\$e->name) {
    case 'OnDocFormSave':
        \$docId = (int)(\$e->params['id'] ?? 0);
        if (\$docId > 0) {
            // Логика при сохранении документа
        }
        break;

    case 'OnManagerPageInit':
        // Логика при открытии страницы в админке
        break;

    default:
        return;
}
```

---

## 3. Шаблон нового модуля админки с CSRF-защитой (`assets/modules/<name>/index.php`)

* Все новые модули используют **классические POST-формы + redirect** и обязательную проверку `checkCsrfToken()`.
* Внутри формы обязательно выводим `<?= csrfTokenField() ?>`.

```php
<?php
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the MODX Content Manager instead of accessing this file directly.');
}

if (!\$modx->hasPermission('exec_module')) {
    \$modx->webAlertAndQuit('No access');
}

\$moduleId  = (int)(\$_REQUEST['id'] ?? 0);
\$moduleUrl = 'index.php?a=112&id=' . \$moduleId;
\$message   = '';

// Обработка POST-запроса с проверкой CSRF
if ((\$_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (function_exists('checkCsrfToken')) {
        checkCsrfToken();
    }

    \$action = (string)(\$_POST['action'] ?? '');
    if (\$action === 'save') {
        // Выполнение действия
        header('Location: ' . \$moduleUrl . '&saved=1');
        exit;
    }
}

if (isset(\$_GET['saved'])) {
    \$message = '<div class="alert alert-success">Сохранено!</div>';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Новый модуль VoloLution</title>
    <link rel="stylesheet" href="media/style/default/css/styles.min.css">
</head>
<body>
<div class="sectionBody">
    <h1>Название модуля</h1>
    <?= \$message ?>
    <form method="post" action="<?= htmlspecialchars(\$moduleUrl, ENT_QUOTES, 'UTF-8') ?>">
        <?= function_exists('csrfTokenField') ? csrfTokenField() : '' ?>
        <input type="hidden" name="action" value="save">
        <button type="submit" class="btn btn-success">Выполнить</button>
    </form>
</div>
</body>
</html>
```

---

## 4. Инициализация MODX во внешнем скрипте (`api.php` / `download.php`)

Используется, когда файл лежит в `assets/...` и вызывается напрямую (например, скачивание бэкапа или прокси-запрос):

```php
<?php
define('MODX_API_MODE', true);
define('IN_MANAGER_MODE', true);

require_once __DIR__ . '/../../../index.php';

\$modx->db->connect();
if (empty(\$modx->config)) {
    \$modx->getSettings();
}

if (!isset(\$_SESSION['mgrValidated']) || !\$modx->hasPermission('exec_module')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}
```

---

## 5. Эталонные вызовы `DLMenu`, `DLCrumbs` и `DLSitemap`

### Меню (`DLMenu`)
```php
[[DLMenu?
    &parents=`0`
    &maxDepth=`2`
    &outerTpl=`@CODE:<ul class="nav">[+wrap+]</ul>`
    &rowTpl=`@CODE:<li><a href="[+url+]">[+pagetitle+]</a></li>`
    &parentRowTpl=`@CODE:<li class="has-sub"><a href="#">[+pagetitle+]</a>[+wrap+]</li>`
]]
```

### Хлебные крошки (`DLCrumbs`)
* Обязательно **`&ownerTPL`**, **`[+crumbs.wrap+]`** и **`&tplCurrent`**.
* Скрытие папок-контейнеров — через **`&addWhereList`**, а не `&exclude`.

```php
[[DLCrumbs?
    &showCurrent=`1`
    &addWhereList=`id NOT IN (5,6,7)`
    &ownerTPL=`@CODE:<nav class="breadcrumbs"><ul>[+crumbs.wrap+]</ul></nav>`
    &tpl=`@CODE:<li><a href="[+url+]">[+pagetitle+]</a></li>`
    &tplCurrent=`@CODE:<li class="active">[+pagetitle+]</li>`
]]
```

### Карта сайта (`DLSitemap`)
* Пространство имён строго `http://`, плейсхолдер частоты обновления строго **`[+update+]`**.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://sitemaps.org">
[!DLSitemap?
    &parents=`0`
    &maxDepth=`10`
    &addWhereList=`c.alias NOT IN ('sitemap.xml','de','en','404','404.html')`
    &tvList=`sitemap_priority,sitemap_changefreq`
    &dateFormat=`Y-m-d`
    &tpl=`@CODE:<url><loc>[+url+]</loc><lastmod>[+date+]</lastmod><changefreq>[+update+]</changefreq><priority>[+priority+]</priority></url>`
!]
</urlset>
```
