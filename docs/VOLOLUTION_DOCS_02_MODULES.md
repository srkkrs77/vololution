# VOLOLUTION_DOCS_02_MODULES.md — Собственные модули и эталоны кода VoloLution CMS

**Часть 2 из 3.**  
**Стек:** PHP 8.5.10, MySQL 8.0.30, ядро Evolution CMS 1.4.37  
**Локальная среда:** `laragon/www/vol.test/`

---

## 1. Собственные модули и компоненты

### 1.1. VoloLution Store (`assets/modules/store/`)
* **Назначение:** автономный менеджер пакетов, отвязанный от `extras.evo.im`.
* **Архитектура:** каталог загружается через прокси `assets/modules/store/api.php` из GitHub (`https://github.com`).
* **Определение статуса:** проверка по наличию имени элемента в БД (`site_snippets`, `site_plugins`, `site_modules`) без сравнения строковых версий.
* **Сборка ZIP-пакетов:** в корне архива лежат строго две папки — `assets/` и `install/`. Файлы `.tpl` сохраняются в **UTF-8 без BOM** и начинаются строго с `//<?php` (без пробела).

### 1.2. SEO-пакет `seoVolo` (`assets/snippets/seoVolo/`, `plugins/seoVolo/`, `modules/seoVolo/`)
* **Вызов на фронтенде:** `[!seoVolo!]` внутри `<head>`.
* **Автоматизация:** плагин на `OnManagerPageInit` создаёт 11 системных настроек в БД, а на `OnTempFormSave` привязывает 11 SEO-TV к шаблонам.
* **Управление:** модуль **Модули -> seoVolo Settings** (читает/пишет настройки напрямую в БД в обход кэша и сбрасывает `assets/cache/siteCache.idx.php`).
* **Функционал:** динамический язык страницы по alias корневой папки (`de`, `en`, `ru`), `hreflang` через TV `relation` (`evoBabel`), 40 типов Schema.org JSON-LD, Open Graph и Twitter Cards.

### 1.3. Cookie Consent (`assets/modules/cookieconsent/` + `assets/plugins/cookieconsent/`)
* **Назначение:** управление согласием GDPR / TTDSG без создания таблиц в БД.
* **Хранение данных:** настройки и словари (DE, EN, RU + произвольные языки) хранятся в `assets/modules/cookieconsent/config.json`. Согласие посетителя хранится в `localStorage` (`vololution_cookie_consent_v1`).
* **Принцип работы:** плагин на `OnWebPagePrerender` внедряет CSS-переменные (`--cc-*`), разметку баннера и блокирует выполнение скриптов с атрибутом `data-cookie-category="preferences|statistics|marketing"` до получения согласия.

### 1.4. VoloLution Backup (`assets/modules/backup/`)
* **Назначение:** автономный модуль резервного копирования в ZIP (БД + файлы / только БД / только файлы), исключающий `.git`, `vendor` и `assets/cache`. *(В очереди на ремонт выбора активной БД — см. `docs/roadmap.md`, Задача 1.1)*.

---

## 2. Эталонные шаблоны кода (Golden Patterns)

### 2.1. Шаблон сниппета (`assets/snippets/<name>/snippet.<name>.php`)
```php
<?php
if (!defined('MODX_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}

\$parentId = (int)(\(params['parent'] ?? \)modx->documentIdentifier);
limit = (int)(params['limit'] ?? 10);
tpl = (string)(params['tpl'] ?? '');

if (\$tpl === '') {
    return '';
}

table = modx->getFullTableName('site_content');
where = "parent = parentId} AND published = 1 AND deleted = 0";
\$res   = modx->db->select('id, pagetitle, introtext', table, where, 'menuindex ASC', limit);

\$output = '';
while (row = modx->db->getRow(\(res)) {\)fields = [
        'id'        => (int)\$row['id'],
        'pagetitle' => htmlspecialchars((string)(\(row['pagetitle'] ?? ''), ENT_QUOTES, 'UTF-8'), 'introtext' => htmlspecialchars((string)(\)row['introtext'] ?? ''), ENT_QUOTES, 'UTF-8'),
        'url'       => modx->makeUrl((int)row['id']),
    ];
    output .= modx->parseChunk(tpl, fields, '[+', '+]');
}

return \$output;
```

### 2.2. Шаблон плагина (`assets/plugins/<name>/plugin.<name>.php`)
```php
<?php
if (!defined('MODX_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}

\(e = &\)modx->Event;

switch (\$e->name) {
    case 'OnDocFormSave':
        docId = (int)(e->params['id'] ?? 0);
        if (\$docId > 0) {
            // Логика при сохранении документа
        }
        break;

    case 'OnManagerPageInit':
        // Логика при открытии админки
        break;

    default:
        return;
}
```

### 2.3. Шаблон модуля админки с CSRF и PRG (`assets/modules/<name>/index.php`)
```php
<?php
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the MODX Content Manager instead of accessing this file directly.');
}

if (!\(modx->hasPermission('exec_module')) {\)modx->webAlertAndQuit('No access');
}

moduleId = (int)(_REQUEST['id'] ?? 0);
\(moduleUrl = 'index.php?a=112&id=' . \)moduleId;

if ((\$_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (function_exists('checkCsrfToken')) {
        checkCsrfToken();
    }
    // Обработка POST-запроса
    header('Location: ' . \$moduleUrl . '&saved=1');
    exit;
}
?>
<form method="post" action="<?= htmlspecialchars(\$moduleUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?= function_exists('csrfTokenField') ? csrfTokenField() : '' ?>
    <input type="hidden" name="action" value="save">
    <button type="submit" class="btn btn-success">Сохранить</button>
</form>
```

### 2.4. Инициализация MODX во внешнем скрипте (`api.php` / `download.php`)
```php
<?php
define('MODX_API_MODE', true);
define('IN_MANAGER_MODE', true);

require_once __DIR__ . '/../../../index.php';

\$modx->db->connect();
if (empty(\(modx->config)) {\)modx->getSettings();
}

if (!isset(\(_SESSION['mgrValidated']) \vert{}\vert{} !\)modx->hasPermission('exec_module')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}
```

### 2.5. Дескриптор `.tpl` для установщика (`UTF-8 без BOM`)
```php
//<?php
/**
 * Название модуля
 *
 * @category    module
 * @version     1.0.0
 * @internal    @modx_category Manager and Admin
 * @internal    @disabled 0
 * @internal    @installset base
 */

include_once(MODX_BASE_PATH . 'assets/modules/имя/index.php');
```
