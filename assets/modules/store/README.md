# VoloLution Store

**Версия / Version:** 2.0.0
**Этап roadmap / Roadmap stage:** 7.8 — новый Store (современный) / the modern Store
**Стек / Stack:** PHP 8.5, MySQL 8.x, Evolution CMS 1.4.37 (форк VoloLution)
**Расположение / Location:** `assets/modules/store/`

Модуль магазина пакетов для VoloLution CMS. Заменяет legacy-модуль
(`core.php` + `api.php` + AJAX + `store.js` + `installer/`) на классическую
архитектуру: один вход, POST-формы, CSRF, POST/Redirect/GET, чистый PHP без
Composer и без корневого `src/`.
The package store module for VoloLution CMS. It replaces the legacy module
(`core.php` + `api.php` + AJAX + `store.js` + `installer/`) with the classic
architecture: a single entry point, POST forms, CSRF, POST/Redirect/GET, plain
PHP without Composer and without the root `src/`.

---

## 1. Что делает модуль / What the module does

* Показывает каталог пакетов из `catalog.json` / Shows the package catalog from `catalog.json`.
* Ставит и переустанавливает пакеты из каталога / Installs and reinstalls packages from the catalog.
* Ставит пакет из локального ZIP / Installs a package from a local ZIP.
* Показывает бейдж **«Доступно обновление»**, если версия в каталоге выше установленной / Shows the **"Update available"** badge when the catalog version is higher than the installed one.
* Хранит установленные версии в `assets/cache/store/installed.json` / Keeps the installed versions in `assets/cache/store/installed.json`.
* Перед SQL пакета сбрасывает строгий режим MySQL 8.x / Resets the strict MySQL 8.x mode before the package SQL.
* После успешной установки очищает кэш CMS / Purges the CMS cache after a successful installation.

### Чего модуль не делает / What the module does not do

* Не использует iframe, Vue, React, jQuery и внешние CSS-фреймворки / No iframe, Vue, React, jQuery or external CSS frameworks.
* Не использует AJAX для установки — только POST-формы / No AJAX for installation — POST forms only.
* Не использует устаревшие `mysql_*` / No legacy `mysql_*` calls.
* Не запускает установку по GET-запросу / Never starts an installation on a GET request.
* Не доверяет данным формы при установке из каталога — URL, версия и имя файла перечитываются из каталога / Never trusts form data for catalog installs — URL, version and file name are re-read from the catalog.

---

## 2. Структура модуля / Module structure

```text
assets/modules/store/
├── store.php                  # Точка входа модуля / Module entry point
├── config.php                 # Настройки модуля / Module configuration
├── README.md                  # Этот файл / This file
├── src/                       # Namespace Vololution\Store\ / The module namespace
│   ├── Catalog.php            # Загрузка и проверка catalog.json / Catalog loading and validation
│   ├── PackageArchive.php     # Проверка ZIP, Zip Slip, извлечение / ZIP validation, Zip Slip, extraction
│   ├── PackageInstaller.php   # Оркестрация установки / Installation orchestration
│   ├── InstalledRegistry.php  # Реестр установленных версий / Installed-versions registry
│   └── StoreException.php     # Исключение модуля / Module exception
├── views/
│   └── list.php               # Шаблон списка, формы, встроенный JS-фильтр / List template, forms, inline JS filter
├── lang/
│   ├── russian-UTF8.php       # Русский язык / Russian
│   └── english.php            # Английский язык (эталон перевода) / English (translation reference)
└── work/                      # Создаётся автоматически / Created automatically
    ├── tmp/                   # Временные архивы и распаковка / Temporary archives and unpacking
    ├── backup/                # Резерв перезаписанных файлов / Backup of overwritten files
    ├── catalog.json           # Локальный кэш каталога / Local catalog cache
    └── store.log              # Журнал (при включении) / Log (when enabled)
```

Вне модуля / Outside the module:

```text
assets/cache/store/installed.json   # Реестр установленных версий / Installed-versions registry
```

### Автозагрузка / Autoloading

`store.php` регистрирует один `spl_autoload_register` для `src/` с префиксом
`Vololution\Store\`. Соответствие: `Vololution\Store\Catalog` → `src/Catalog.php`,
подпапки поддерживаются. Composer и корневой `src/` не используются.
`store.php` registers one `spl_autoload_register` for `src/` under the
`Vololution\Store\` prefix. Mapping: `Vololution\Store\Catalog` → `src/Catalog.php`,
subfolders are supported. Composer and the root `src/` are not used.

### Права на каталоги / Directory permissions

Каталоги `work/`, `work/tmp/`, `work/backup/` и `assets/cache/store/` должны быть
доступны PHP-процессу на запись. Исполнение PHP из них должно быть запрещено.
The directories `work/`, `work/tmp/`, `work/backup/` and `assets/cache/store/`
must be writable by the PHP process. Executing PHP from them must be disabled.

---

## 3. Схема работы / How it works

### 3.1. Загрузка каталога / Catalog loading

```text
GET store.php
  → Catalog::load(false)
      → свежий кэш work/catalog.json (TTL из config.catalog.cache_ttl)? → отдать кэш
      → иначе HTTPS-запрос catalog.url → проверка JSON → нормализация → обновить кэш
      → при ошибке сети: последний валидный кэш + предупреждение (use_cache_fallback)
  → InstalledRegistry::all() из assets/cache/store/installed.json
  → сравнение версий: catalog.version vs installed.version
  → бейдж: installed | update | new
  → views/list.php
```

`meta()['source']` принимает значения `network`, `cache`, `stale-cache`, `empty`.
`meta()['source']` takes the values `network`, `cache`, `stale-cache`, `empty`.

### 3.2. POST-установка / POST installation

```text
POST store.php
  1. voloStoreCheckCsrf()            ← строго первым / strictly first
       csrfTokenField() в форме → checkCsrfToken() в ядре
       при провале: flash error + redirect (POST/Redirect/GET)
  2. $_POST['action']:
       refresh_catalog  → Catalog::load(true)
       install          → Catalog::find(package_id) → PackageInstaller::installFromCatalog()
       reinstall        → то же, с overwrite = true
       upload           → PackageInstaller::installFromUpload($_FILES['package'])
  3. PackageInstaller:
       ZIP → проверка структуры → распаковка в work/tmp/
       → копирование assets/ в корень сайта (резерв в work/backup/)
       → SET SESSION sql_mode='' на том же соединении
       → выполнение install/*.sql
       → restore sql_mode (finally)
       → установка элементов из дескрипторов .tpl
       → привязка событий плагинов
       → $modx->clearCache('full')
  4. InstalledRegistry::set(id, version, source) + save()
  5. flash success/warning + redirect на ?a=112&id=<moduleId>&done=...
```

Повторное обновление страницы после редиректа не повторяет установку.
Refreshing the page after the redirect does not repeat the installation.

### 3.3. CSRF / CSRF

Все действия выполняются только POST-формами. Токен выводится через
`csrfTokenField()`, проверяется через `checkCsrfToken()`. Если функция проверки
недоступна, модуль отказывает (fail closed), а не пропускает запрос.
Every action runs through a POST form only. The token is rendered by
`csrfTokenField()` and verified by `checkCsrfToken()`. When the verification
helper is unavailable the module fails closed instead of letting the request through.

### 3.4. SQL и MySQL 8.x / SQL and MySQL 8.x

Перед первой инструкцией пакета выполняется `SET SESSION sql_mode=''` на том же
соединении, где пойдут запросы пакета. Прежний режим читается через
`SELECT @@SESSION.sql_mode` и восстанавливается в `finally`.
Before the first package statement `SET SESSION sql_mode=''` runs on the same
connection that will execute the package queries. The previous mode is read via
`SELECT @@SESSION.sql_mode` and restored in `finally`.

Отключается в `config.php` / Disabled in `config.php`:

```php
'install' => [
    'reset_sql_mode'     => true,
    'sql_mode_statement' => "SET SESSION sql_mode=''",
    'restore_sql_mode'   => true,
],
```

### 3.5. Кэш CMS / CMS cache

После успешной установки или обновления вызывается `$modx->clearCache('full')` —
обновляются `siteCache.idx.php`, сниппеты, плагины и настройки.
After a successful install or update `$modx->clearCache('full')` is called —
`siteCache.idx.php`, snippets, plugins and settings are refreshed.

```php
'install' => [
    'clear_cache'      => true,
    'clear_cache_type' => 'full',
],
```

Ошибка очистки кэша не отменяет установку — выводится предупреждение.
A cache purge failure does not cancel the installation — a warning is shown.

---

## 4. Формат пакета / Package format

### 4.1. Структура ZIP для VoloLution Store / ZIP layout for VoloLution Store

В корне архива — две папки / Two folders in the archive root:

```text
package.zip
├── assets/          ← копируется в корень сайта / copied into the site root
│   ├── modules/<name>/
│   ├── snippets/<name>/
│   └── plugins/<name>/
└── install/         ← дескрипторы, SQL, служебные файлы / descriptors, SQL, service files
    ├── assets/
    │   ├── modules/<name>.tpl
    │   ├── snippets/<name>.tpl
    │   └── plugins/<name>.tpl
    └── *.sql
```

### 4.2. Структура ZIP для чистой Evolution CMS 1.4 CE

Старый установщик Evo копирует только одну папку, поэтому нужна общая обёртка
/ The legacy Evo installer copies a single folder, so a wrapping folder is required:

```text
package.zip
└── <любое_имя>/
    ├── assets/
    └── install/
```

Модуль распознаёт оба варианта автоматически. Структура с обёрткой
поддерживается и для VoloLution Store, но предпочтителен вариант без обёртки.
The module recognises both layouts automatically. The wrapped layout is also
supported by VoloLution Store, but the unwrapped one is preferred.

### 4.3. Дескриптор `.tpl` / The `.tpl` descriptor

Файл должен начинаться строго с `//<?php` — без BOM, без пробела, в UTF-8.
The file must start strictly with `//<?php` — no BOM, no leading space, UTF-8.

Модуль / A module:

```php
//<?php
/**
 * Название модуля / Module name
 *
 * @category    module
 * @version     1.0.0
 * @internal    @modx_category Manager and Admin
 * @internal    @disabled 0
 * @internal    @installset base
 * @internal    @events OnManagerPageInit
 */

include_once(MODX_BASE_PATH . 'assets/modules/имя/index.php');
```

Сниппет / A snippet:

```php
//<?php
/**
 * Название сниппета / Snippet name
 *
 * @category    snippet
 * @version     1.0.0
 * @internal    @modx_category Content
 * @internal    @installset base
 */

return require MODX_BASE_PATH . 'assets/snippets/имя/snippet.имя.php';
```

Плагин с привязкой событий / A plugin with event binding:

```php
//<?php
/**
 * Название плагина / Plugin name
 *
 * @category    plugin
 * @version     1.0.0
 * @internal    @events OnWebPagePrerender,OnDocFormSave
 * @internal    @modx_category Content
 * @internal    @installset base
 */
```

### 4.4. Что читает установщик / What the installer reads

| Поле / Field | Источник / Source | Назначение / Purpose |
| :--- | :--- | :--- |
| ID | имя файла дескриптора без `.tpl` / descriptor file name without `.tpl` | поиск и обновление по имени / lookup and update by name |
| Название / Name | первая строка PHPDoc / the first PHPDoc title line | описание элемента / element description |
| Версия / Version | `@version` | реестр и бейдж / registry and badge |
| Тип / Type | `@category` | выбор таблицы БД / DB table selection |
| Категория / Category | `@modx_category` | `site_categories` |
| События / Events | `@internal @events` | `site_plugin_events` |
| Свойства / Properties | `@properties` | `properties` |
| GUID | `@guid` | `guid` (модули) |
| Отключён / Disabled | `@internal @disabled 1` | `disabled` |

Поддерживаемые типы и таблицы / Supported types and tables:

| Тип / Type | Таблица / Table | Колонка кода / Code column |
| :--- | :--- | :--- |
| `snippet` | `site_snippets` | `snippet` |
| `plugin` | `site_plugins` | `plugincode` |
| `module` | `site_modules` | `modulecode` |
| `chunk` | `site_htmlsnippets` | `snippet` |

Состав колонок проверяется через `SHOW COLUMNS`, поэтому пакет не падает на
сборках без `guid`, `properties` или `priority`.
The column set is verified via `SHOW COLUMNS`, so a package does not break on
builds without `guid`, `properties` or `priority`.

### 4.5. Про `setup.info.php` / About `setup.info.php`

`install/setup.info.php` **не является** дескриптором модулей, сниппетов и
плагинов. Модуль читает его только как крайний источник метаданных, когда нет
ни одного `.tpl`, и в этом случае добавляет предупреждение. Для установки
элементов он не используется.
`install/setup.info.php` is **not** a descriptor for modules, snippets and
plugins. The module reads it only as a last-resort metadata source when no
`.tpl` exists and adds a warning in that case. It is never used to install elements.

Порядок определения идентичности при загрузке локального ZIP
/ Identity resolution order for a local ZIP upload:

1. дескриптор `.tpl` / a `.tpl` descriptor;
2. `install/manifest.json` (если добавлен в пакет) / `install/manifest.json` (when shipped);
3. `install/setup.info.php` или `setup.info.php` — с предупреждением / with a warning;
4. имя ZIP-файла без суффикса версии / the ZIP file name without the version suffix.

### 4.6. Защита от Zip Slip / Zip Slip protection

Три независимых слоя / Three independent layers:

1. нормализация и валидация пути до распаковки: запрет абсолютных путей, букв
   дисков, `scheme://`, null-байтов, сегментов `..` и шаблонов из
   `security.blocked_path_patterns`;
   path normalisation and validation before extraction: absolute paths, drive
   letters, `scheme://`, null bytes, `..` segments and the patterns from
   `security.blocked_path_patterns` are rejected;
2. проверка вхождения целевого пути в базовый каталог / containment check of the target path inside the base directory;
3. проверка `realpath` каталога-назначения на диске (ловит символические ссылки) / `realpath` verification of the destination directory on disk (catches symlinks).

Символические ссылки внутри ZIP не распаковываются. Лимиты: `max_zip_bytes`,
`max_unpack_files`, `max_unpack_bytes`. Недопустимые записи попадают в `skipped`,
а не прерывают установку целиком.
Symlinks inside a ZIP are never extracted. Limits: `max_zip_bytes`,
`max_unpack_files`, `max_unpack_bytes`. Unacceptable entries land in `skipped`
instead of aborting the whole installation.

---

## 5. Формат `catalog.json` / The `catalog.json` format

Источник задаётся в `config.php` (`catalog.url`), переопределяется переменной
окружения `VOLOLUTION_STORE_CATALOG`. Допускается только HTTPS.
The source is set in `config.php` (`catalog.url`) and can be overridden by the
`VOLOLUTION_STORE_CATALOG` environment variable. HTTPS only.

```json
{
  "schema_version": 1,
  "updated_at": "2026-11-16T12:00:00Z",
  "packages": [
    {
      "name": "SimpleGallery",
      "alias": "SimpleGallery",
      "version": "1.4.2",
      "category": "plugins",
      "description": {
        "ru": "Галерея изображений для Evolution CMS.",
        "en": "An image gallery for Evolution CMS."
      },
      "author": "VoloLution",
      "file": "SimpleGallery.zip",
      "patched": true,
      "name_in_modx": "SimpleGallery",
      "status": "stable",
      "updated": "2026-11-10",
      "sha256": "0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef"
    }
  ]
}
```

### 5.1. Поля записи / Entry fields

| Поле / Field | Обяз. / Req. | Описание / Description |
| :--- | :--- | :--- |
| `alias` | да* / yes* | Идентификатор пакета, используется в формах / The package identifier used in forms |
| `name` | да / yes | Отображаемое название / The display name |
| `version` | да / yes | Версия, сравнивается с установленной / The version compared with the installed one |
| `file` | да** / yes** | Имя или абсолютный URL архива / The archive name or absolute URL |
| `category` | нет / no | `snippets`, `plugins`, `modules`, `tvs`, `lib` |
| `description` | нет / no | Строка или объект `{ru, en}` / A string or a `{ru, en}` object |
| `author` | нет / no | Автор пакета / The package author |
| `patched` | нет / no | Пометка о пропатченной сборке / A patched-build flag |
| `name_in_modx` | нет / no | Имя в БД, если отличается от `name` / The DB name when it differs from `name` |
| `status` | нет / no | `stable`, `beta`, `unchecked` |
| `updated` | нет / no | Дата обновления, синоним `date` / The update date, an alias of `date` |
| `sha256` | нет / no | Контрольная сумма ZIP; при наличии проверяется / The ZIP checksum, verified when present |

\* Если `alias` отсутствует, идентификатором становится `name`.
\** Пустое `file` — запись показывается, но установка из каталога недоступна.

\* When `alias` is missing, `name` becomes the identifier.
\** An empty `file` still shows the entry but disables catalog installation.

### 5.2. Поддерживаемые формы корня / Supported root shapes

Модуль принимает три варианта, чтобы не ломать существующий файл
/ The module accepts three shapes so the existing file keeps working:

1. `{ "packages": [ ... ] }` — актуальный / the current one;
2. `[ ... ]` — плоский список / a flat list;
3. `{ "plugins": [ ... ], "snippets": [ ... ] }` — legacy-группировка по
   категориям; категория группы подставляется в запись
   / legacy grouping by category; the group category is applied to the entry.

### 5.3. Относительные имена архивов / Relative archive names

Если `file` — не абсолютный URL, он дополняется `catalog.archive_base_url`:

```text
file = "SimpleGallery.zip"
archive_base_url = "https://raw.githubusercontent.com/<owner>/<repo>/main/packages/"
→ https://raw.githubusercontent.com/<owner>/<repo>/main/packages/SimpleGallery.zip
```

Схема результата обязана входить в `catalog.allowed_schemes`.
The resulting scheme must be inside `catalog.allowed_schemes`.

### 5.4. Невалидные записи / Invalid entries

Записи без `alias`/`name` или без `version` отбрасываются, а замечания по ним
попадают в `meta()['warning']` (не более трёх) и в журнал.
Entries without `alias`/`name` or without `version` are dropped; the remarks go
to `meta()['warning']` (at most three) and to the log.

---

## 6. Формат `installed.json` / The `installed.json` format

Файл / The file: `assets/cache/store/installed.json`

```json
{
  "schema_version": 1,
  "updated_at": "2026-11-16T12:30:00+00:00",
  "packages": {
    "volobackup": {
      "id": "voloBackup",
      "version": "1.0.0",
      "installed_at": "2026-11-16T12:30:00+00:00",
      "source": "catalog"
    },
    "localpackage": {
      "id": "localPackage",
      "version": "2.0.0",
      "installed_at": "2026-11-16T13:00:00+00:00",
      "source": "local"
    }
  }
}
```

| Поле / Field | Описание / Description |
| :--- | :--- |
| `schema_version` | Версия схемы файла / The file schema version |
| `updated_at` | Время последней записи / The last write time |
| `packages` | Словарь: ключ — `strtolower(id)` / A dictionary keyed by `strtolower(id)` |
| `packages.*.id` | Исходный идентификатор с регистром / The original case-sensitive identifier |
| `packages.*.version` | Установленная версия / The installed version |
| `packages.*.installed_at` | Время успешной установки / The successful install time |
| `packages.*.source` | `catalog` или `local` |

### 6.1. Правила / Rules

* Ключ — нижний регистр идентификатора, потому что в каталоге соседствуют
  `multiTV`, `phpThumb`, `evoBabel`; исходный `id` хранится в записи.
  The key is the lower-case identifier because the catalog mixes `multiTV`,
  `phpThumb` and `evoBabel`; the original `id` is kept in the entry.
* Запись добавляется только после успешной установки, версия берётся из
  результата установщика, а не из формы.
  An entry is added only after a successful installation; the version comes from
  the installer result, never from the form.
* Запись атомарная: временный файл в том же каталоге + `rename` под `flock`.
  The write is atomic: a temp file in the same directory + `rename` under `flock`.
* Повреждённый JSON не теряется: копия сохраняется как
  `installed.json.corrupt-YYYYMMDD-HHMMSS`, реестр стартует пустым.
  A corrupted JSON is not lost: a copy is saved as
  `installed.json.corrupt-YYYYMMDD-HHMMSS` and the registry starts empty.
* Читается и «плоский» legacy-формат, где значение — строка версии.
  The flat legacy format, where the value is a bare version string, is read too.

### 6.2. Сравнение версий / Version comparison

```text
catalog.version >  installed.version  → status = update    → бейдж «Доступно обновление»
catalog.version == installed.version  → status = installed → бейдж «Установлено»
пакет отсутствует в реестре           → status = new       → бейдж «Не установлено»
```

Сравнение выполняется через `version_compare()` и только для версий формата
`1`, `1.2`, `1.2.3`, `1.2.3.4` с необязательным суффиксом. Если формат не
распознан, обновление не объявляется — показывается «Установлено».
The comparison uses `version_compare()` and only for versions shaped `1`, `1.2`,
`1.2.3`, `1.2.3.4` with an optional suffix. When the format is not recognised no
update is advertised — "Installed" is shown.

---

## 7. Настройка `config.php` / Configuring `config.php`

Обязательно заменить перед первым запуском / Must be replaced before the first run:

```php
'catalog' => [
    'url'              => 'https://raw.githubusercontent.com/<owner>/<repo>/main/packages/catalog.json',
    'archive_base_url' => 'https://raw.githubusercontent.com/<owner>/<repo>/main/packages/',
],
```

Ключевые секции / The key sections:

| Секция / Section | Что задаёт / What it sets |
| :--- | :--- |
| `paths` | Все пути модуля и файл реестра / All module paths and the registry file |
| `catalog` | URL, кэш, TTL, таймауты, разрешённые схемы / URL, cache, TTL, timeouts, allowed schemes |
| `package` | Лимиты ZIP, разрешённые корни, каталоги дескрипторов / ZIP limits, allowed roots, descriptor dirs |
| `install` | `sql_mode`, очистка кэша, перезапись, резерв / `sql_mode`, cache purge, overwrite, backup |
| `security` | CSRF, права, запрещённые пути / CSRF, permissions, blocked paths |
| `ui` | Категории, бейджи, языки, размер страницы / Categories, badges, languages, page size |
| `log` | Файл и уровень журнала / The log file and level |

Чтобы держать реестр строго внутри модуля, замените одну строку:
To keep the registry strictly inside the module, replace one line:

```php
'installed' => $base . 'assets/cache/store/installed.json',   // по умолчанию / default
'installed' => $module . 'work/installed.json',               // строго внутри модуля / strictly inside the module
```

---

## 8. Порядок установки в обеих копиях / Installation order in both copies

Файлы модуля идентичны в обеих копиях. Различается только корень.
The module files are identical in both copies. Only the root differs.

| Копия / Copy | Корень / Root |
| :--- | :--- |
| Рабочая / Working | `C:\laragon\www\vol.test\` |
| Эталонная / Reference | `D:\VoloLution-CMS-1.4.37\` |

### 8.1. Список файлов / The file list

Создать в обеих копиях / Create in both copies:

```text
assets\modules\store\store.php
assets\modules\store\config.php
assets\modules\store\README.md
assets\modules\store\src\Catalog.php
assets\modules\store\src\PackageArchive.php
assets\modules\store\src\PackageInstaller.php
assets\modules\store\src\InstalledRegistry.php
assets\modules\store\src\StoreException.php
assets\modules\store\views\list.php
assets\modules\store\lang\russian-UTF8.php
assets\modules\store\lang\english.php
```

То есть для рабочей копии / That is, for the working copy:

```text
C:\laragon\www\vol.test\assets\modules\store\store.php
C:\laragon\www\vol.test\assets\modules\store\config.php
C:\laragon\www\vol.test\assets\modules\store\README.md
C:\laragon\www\vol.test\assets\modules\store\src\Catalog.php
C:\laragon\www\vol.test\assets\modules\store\src\PackageArchive.php
C:\laragon\www\vol.test\assets\modules\store\src\PackageInstaller.php
C:\laragon\www\vol.test\assets\modules\store\src\InstalledRegistry.php
C:\laragon\www\vol.test\assets\modules\store\src\StoreException.php
C:\laragon\www\vol.test\assets\modules\store\views\list.php
C:\laragon\www\vol.test\assets\modules\store\lang\russian-UTF8.php
C:\laragon\www\vol.test\assets\modules\store\lang\english.php
```

И для эталонной копии / And for the reference copy:

```text
D:\VoloLution-CMS-1.4.37\assets\modules\store\store.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\config.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\README.md
D:\VoloLution-CMS-1.4.37\assets\modules\store\src\Catalog.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\src\PackageArchive.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\src\PackageInstaller.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\src\InstalledRegistry.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\src\StoreException.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\views\list.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\lang\russian-UTF8.php
D:\VoloLution-CMS-1.4.37\assets\modules\store\lang\english.php
```

### 8.2. Дескриптор модуля / The module descriptor

Дескриптор в базе не меняется по смыслу, но тело должно указывать на новый
вход. Файл `/ The descriptor does not change conceptually, but its body must point
to the new entry point. The file: `install/assets/modules/store.tpl`

```php
//<?php
/**
 * VoloLution Store
 *
 * @category    module
 * @version     2.0.0
 * @internal    @modx_category Manager and Admin
 * @internal    @disabled 0
 * @internal    @installset base
 * @internal    @dependencies requires files located at /assets/modules/store/
 */

include_once(MODX_BASE_PATH . 'assets/modules/store/store.php');
```

Требования / Requirements:

* файл в UTF-8 **без BOM**, начинается строго с `//<?php` / the file is UTF-8 **without BOM** and starts strictly with `//<?php`;
* путь в `include_once` ведёт на `store.php`, а не на `core.php` / the `include_once` path points to `store.php`, not `core.php`.

Если модуль уже зарегистрирован в таблице `site_modules`, содержимое записи
нужно заменить на этот код через *Elements → Modules*, иначе останется старая
ссылка на `core.php`.
If the module is already registered in `site_modules`, replace the record content
with this code via *Elements → Modules*, otherwise the old `core.php` reference stays.

### 8.3. Каталог для реестра / The registry directory

Создать (или разрешить создание) в обеих копиях:
Create (or allow the module to create) in both copies:

```text
C:\laragon\www\vol.test\assets\cache\store\
D:\VoloLution-CMS-1.4.37\assets\cache\store\
```

Права: запись для PHP-процесса. В `assets\cache\store\` желательно положить
`.htaccess` с запретом исполнения PHP.
Permissions: writable by the PHP process. Placing an `.htaccess` that denies PHP
execution inside `assets\cache\store\` is recommended.

### 8.4. Адаптация `config.php` в каждой копии / Adapting `config.php` in each copy

Отличий между копиями нет: пути строятся от `MODX_BASE_PATH`, а не от жёстко
прописанного диска. Менять нужно только `<owner>/<repo>/main` в двух местах.
There are no per-copy differences: the paths are built from `MODX_BASE_PATH`, not
from a hard-coded drive. Only `<owner>/<repo>/main` must be replaced in two places.

### 8.5. Проверка после установки / Post-install checks

1. Открыть модуль в админке: *Элементы → Модули → VoloLution Store*.
   Open the module in the manager: *Elements → Modules → VoloLution Store*.
2. Убедиться, что каталог загрузился и видны пакеты / Verify the catalog loaded and packages are visible.
3. Убедиться, что у части пакетов есть бейдж «Установлено» / Verify some packages show the "Installed" badge.
4. Нажать «Обновить каталог» — это POST-форма с CSRF, должен произойти редирект
   и появиться сообщение «Каталог обновлён».
   Click "Refresh catalog" — a POST form with CSRF; a redirect and a
   "Catalog refreshed" message must appear.
5. Установить один простой пакет, например `MonthDate` / Install a simple package, e.g. `MonthDate`.
6. Проверить, что в `assets/cache/store/installed.json` появилась запись
   с версией, а в списке — бейдж «Установлено».
   Verify the `assets/cache/store/installed.json` entry with the version and the
   "Installed" badge in the list.
7. Проверить, что `assets/modules/store/work/tmp/` пуст — временные архивы удаляются.
   Verify `assets/modules/store/work/tmp/` is empty — temporary archives are removed.
8. Проверить `error_log` и `work/store.log` на предупреждения / Check `error_log` and `work/store.log` for warnings.
9. Опубликовать в каталоге более высокую версию пакета и убедиться, что появился
   бейдж «Доступно обновление».
   Publish a higher package version in the catalog and verify the
   "Update available" badge appears.
10. Загрузить локальный ZIP с обёрткой и без — оба варианта должны
    распознаваться.
    Upload a local ZIP with and without the wrapping folder — both layouts must
    be recognised.

---

## 9. Ограничения и известные нюансы / Limitations and known nuances

* `DELIMITER` в SQL-файлах не поддерживается — пакеты VoloLution / Evo его не
  используют. Для сложных миграций нужен отдельный файл с одной инструкцией
  на строку.
  `DELIMITER` is not supported in SQL files — VoloLution / Evo packages do not
  use it. Complex migrations need a separate file with one statement per line.
* Установка из каталога требует HTTPS и, при наличии, совпадения `sha256`.
  Catalog installation requires HTTPS and, when present, a matching `sha256`.
* Ошибки SQL не отменяют установку: они попадают в `warnings` и в журнал.
  SQL errors do not cancel the installation: they go to `warnings` and the log.
* Файлы `work/backup/` не удаляются автоматически — это резерв перед
  перезаписью. Периодически чистите вручную.
  `work/backup/` files are not removed automatically — that is the pre-overwrite
  backup. Clean them up manually from time to time.
* Перевод на другие языки делается по эталону `lang/english.php`; набор и
  порядок ключей должны совпадать с `lang/russian-UTF8.php`.
  Other languages are translated from `lang/english.php`; the key set and ordering
  must match `lang/russian-UTF8.php`.
* Отдельного `js/store-filter.js` нет: фильтр списка встроен в `views/list.php`,
  чтобы не дублировать код.
  There is no separate `js/store-filter.js`: the list filter is inline in
  `views/list.php` to avoid duplicated code.

---

## 10. Связанные файлы проекта / Related project files

| Файл / File | Отношение / Relation |
| :--- | :--- |
| `install/assets/modules/store.tpl` | Дескриптор модуля, включает `store.php` / The module descriptor including `store.php` |
| `assets/cache/store/installed.json` | Реестр установленных версий / The installed-versions registry |
| `packages/catalog.json` | Каталог пакетов (внешний репозиторий) / The package catalog (external repository) |
| `docs/roadmap.md` | Этап 7.8 / Stage 7.8 |
| `docs/patches-manifest.md` | История legacy-Store / The legacy Store history |