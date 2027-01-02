# VOLOLUTION_DOCS_01_CORE.md — Ядро, архитектура и ограничения VoloLution CMS

**Часть 1 из 3.**  
**Сборка:** VoloLution CMS (на базе ядра Evolution CMS 1.4.37 CE)  
**Репозиторий:** `https://github.com`  
**Апстрим (донор security-фиксов):** `evocms-community/evolution` (точка старта — тег `1.4.37`)  
**Стек:** PHP 8.5.10, MySQL 8.0.30, nginx / Apache, Windows (Laragon)  
**Локальная среда разработки:** `laragon/www/vol.test/`  
**Роли ИИ в разработке:** **Claude Opus** — декомпозиция и постановка ТЗ; **Claude Sonnet** — написание полных файлов с двуязычными комментариями (`RU` + `EN`).

---

## 1. Философия и архитектурные правила проекта

### 1.1. Ключевые принципы
* **Эволюция, не революция:** модернизируем систему под PHP 8.5 и MySQL 8.0, но сохраняем простоту классического Evolution CMS для разработчика.
* **Обратная совместимость с extras критична:** существующий API (`$modx->db`, `$modx->invokeEvent()`, сниппеты, чанки, TV) остаётся рабочим. Новый типизированный код строится рядом в `src/` (PSR-4, namespace `Vololution\`).
* **Классические формы по умолчанию:** POST-формы + redirect (PRG) — стандарт для модулей и фронтенда. AJAX используется только там, где без него разрушается UX (живой поиск, drag-and-drop галереи и конструктора полей, предпросмотр).

### 1.2. Запрещённый и разрешённый стек
* **Запрещено окончательно:** фреймворки (`Laravel`, `Symfony`, `Yii`, `CodeIgniter`, `Slim`, компоненты `Illuminate/*`), шаблонизаторы (`Twig`, `Blade`, `Smarty`, `Latte`), ORM (`Eloquent`, `Doctrine`, `RedBeanPHP`), SPA-фреймворки для админки (`Vue`, `React`, `Angular`, `Svelte`, `Livewire`), тяжёлые DI-контейнеры и AJAX-first архитектура.
* **Разрешено:** Composer (только для узких библиотек вроде `monolog/monolog`, `guzzlehttp/guzzle`), PSR-4 в `src/`, строгая типизация PHP 8.5 (`declare(strict_types=1);`), PDO с `prepared statements` в новом коде, точечные PSR-интерфейсы (PSR-3, PSR-7, PSR-14, PSR-15).

### 1.3. Правила работы с кодом и Git
* **Файлы целиком:** при генерации кода всегда выдавать файл целиком, без сокращений и диффов.
* **Секреты вне репозитория:** `manager/includes/config.inc.php`, `vendor/`, `assets/cache/`, `*.bak`, `*.log` — строго в `.gitignore`.
* **Двуязычные коммиты:**
  ```text
  <en-type>: <short description in English>
  <ru-type>: <краткое описание на русском>
  ```
  *(Типы: `feat`/`фича`, `fix`/`фикс`, `docs`/`док`, `refactor`/`рефактор`, `chore`/`служебное`)*.

---

## 2. Критические ограничения ядра Evolution CMS 1.4

1. **Кодировка БД (`utf8mb3`):** базовые таблицы ядра используют 3-байтовый `utf8`. Вставка 4-байтовых эмодзи в поля документов, чанков или TV приводит к обрезке текста или откату сохранения. **Никогда не использовать эмодзи в админке** — только SVG или текст.
2. **Конфигурация админки не строится из БД:** вкладки «Конфигурации» захардкожены в `manager/actions/mutate_settings/tab*.inc.php`. Новые настройки выносятся только в отдельный модуль (как `seoVolo Settings` или `Cookie Consent`).
3. **Кэш `$modx->config`:** системные настройки кэшируются в `assets/cache/siteCache.idx.php`. После записи в `system_settings` через SQL необходимо либо читать данные напрямую из БД, либо сбрасывать `siteCache.idx.php`.
4. **Режим кэширования ядра:**
   * `cache_snippets`, `cache_plugins`, `cache_chunks` — **всегда `1`** (их отключение ломает регистрацию событий плагинов и AJAX-эндпоинты).
   * `cache_type` — **`1`** (кэширование только по ID документа без учёта `$_GET`, чтобы рекламные UTM-метки не плодили дубли кэша).
   * На мультиязычных сайтах (`evoBabel`) у корневых языковых контейнеров (`/de/`, `/en/`) снимается галочка «Кэшируемый» (`cacheable = 0`), чтобы не кэшировался язык сессии.
5. **Два инсталлера:** в системе два независимых установщика — корневой (`install/`) для самой CMS и магазинный (`assets/modules/store/installer/`) для пакетов. При правке логики установки патчить нужно оба комплекта.
6. **Формат `@input_options` в TV:** строго `Видимая подпись==значение_в_бд` (или просто `значение1||значение2`). Обратный порядок записывает подпись в БД и ломает XML/JSON-вывод.
7. **Кастомные TV на `@INCLUDE`:** сложные JS-обёртки, подменяющие имя скрытого поля `tv{ID}`, работают нестабильно при сохранении. Стандарт проекта — использовать связку из 2–3 штатных TV (`Image` + `Text`) либо `MultiTV`.

---

## 3. Реестр изменений ядра (отличия от апстрима CE 1.4.37)

При выборочном мерже security-фиксов из `evocms-community/evolution` (`git merge upstream/1.4.x` в ветке `merge/upstream-YYYY-MM`) сверять конфликты с этим списком:

| # | Файл | Суть изменений (PHP 8.5, MySQL 8.0, CSRF, GDPR) |
| :--- | :--- | :--- |
| 1 | `manager/includes/protect.inc.php` | Убран удалённый в PHP 8.4+ флаг `E_STRICT` из `error_reporting()`. |
| 2 | `manager/includes/extenders/dbapi.mysqli.class.inc.php` | Добавлен `SET SESSION sql_mode='';` в `connect()` (фикс strict mode MySQL 8.0) и `escape_string($s ?? '')` в `escape()`. |
| 3 | `assets/lib/class.modxRTEbridge.php` | Защита `manager_language ?? 'english'` в `initLang()`. |
| 4 | `manager/includes/preload.functions.inc.php` | Настройки cookie сессии (`httponly`, `samesite=Lax`), `session_regenerate_id(true)`, делегирование `csrf_token()` в `getCurrentCsrfToken()`, экранирование `csrf_field()`. |
| 5 | `manager/includes/header.inc.php` | Вывод `<?= csrfTokenMeta() ?>`, единый JS-перехватчик форм/`fetch`/`XHR` (`setRequestHeader` в `send`), мета-теги `no-cache` для админки, дефолты charset/lang. |
| 6 | `manager/includes/accesscontrol.inc.php` | Обязательная проверка `checkCsrfToken()` для POST-запросов админки с whitelist `[8, 67, 112, 118]` и core AJAX (`updateMsgCount`, `ajaxa`). |
| 7 | `install/config.inc.tpl` | Функции управления CSRF (`generateCsrfToken`, `getCurrentCsrfToken`, `validateCsrfToken`, `checkCsrfToken`, `clearCsrfTokens`, `csrfTokenField`, `csrfTokenMeta`), проверка `Origin`/`Referer`, корректный `debug`. |
| 8 | `manager/includes/config.inc.php` | Локальная копия патча из `config.inc.tpl` (в `.gitignore`). |
| 9 | `manager/actions/mutate_content.dynamic.php` | 6 правок `?? 0` / `?? 'none'` (`use_breadcrumbs`, `which_editor`, `group_tvs`, `use_udperms`). |
| 10 | `assets/plugins/codemirror/codemirror.plugin.php` | Защита `manager_theme_mode ?? 0` и `which_editor ?? 'none'`. |
| 11 | `assets/plugins/managermanager/mm.inc.php` | Защита `datepicker_offset ?? ''`. |
| 12 | `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.class.php` | Замена устаревших фигурных скобок `$filename{0}` -> `$filename[0]`. |
| 13 | `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.functions.php` | Замена `$string{$i}` -> `$string[$i]`. |
| 14 | `manager/processors/login.processor.php` | Вызов `clearCsrfTokens()` после успешной авторизации (ротация токенов). |
| 15 | `manager/processors/logout.processor.php` | Очистка CSRF-токенов и удаление cookie `modx_remember_manager` при выходе. |
| 16 | `index.php` (корень сайта) | GDPR-патч: отложенный старт сессии (`startCMSSession()` запускается только для `/manager/` или при наличии Evo-куки; для гостей ставится `NO_SESSION`). |
| 17 | `install/setup.info.php`, `install/instprocessor.php`, `install/actions/action_options.php` | Фиксы PHP 8.4/8.5 в корневом установщике (`shareparams ?? 0`, `$moduleChunk[0] ?? ''`, приведение `(array)` для `@installset`). |

---

## 4. Сторонние пакеты (статус совместимости с PHP 8.5 / MySQL 8.0)

### 4.1. Патченные пакеты (9 шт.)
1. **MultiTV** (`multitv.class.php`, `default.setting.inc.php`) — 11 правок `??` / `!empty()` для PHP 8.5.
2. **FormResults** (`FormResults.php`, `forms_list.tpl`) — подключение `vendor/autoload.php`, 3 правки `??`, закрытие тега `</a>`. *(При установке переименовать `config/*.sample.php` -> `*.php`)*.
3. **SimpleTube** (`controller.class.php`, `simpletube.class.php`) — 5 правок `??` для параметров и API-ключей.
4. **evoSearch** (`plugin.class.php`) — 5 правок `??` / `!empty()`.
5. **editDocs** (`modResource.php`, `editdocs.class.php`) — разрешение для роли `4` (редактор), явные аргументы `fputcsv(..., '"', '\\')` для PHP 8.4+, защита `$_POST`/`$_FILES`.
6. **MultiCategories** (`model.php`) — глобальный `\Exception` и `protected $log`.
7. **WebP Converter** (`install/assets/plugins/webpconverter.tpl` v1.1.0 + код плагина) — проверка `if (empty($o)) break;` перед `DOMDocument::loadHTML()`, замена удалённой `HTML-ENTITIES` на `mb_encode_numericentity()`, защита `$_SERVER['HTTP_ACCEPT'] ?? ''`.
8. **FormLister** (`assets/snippets/FormLister/lib/Validator.php`) — защита `sanitizeEmail()` от пустых строк и невалидных доменов перед `idn_to_ascii()` (фикс `ValueError` в PHP 8.4+).
9. **SimpleGallery** (`assets/plugins/simplegallery/lib/plugin.class.php`) — замена `ENGINE=MyISAM` на `InnoDB` и снятие `NOT NULL` с `TEXT`/`datetime` в `createTable()`. *(Пакет запланирован на код-аудит и возможную замену на нативную VoloGallery)*.

### 4.2. Пакеты, работающие без правок (7 шт.)
`DocLister` *(запланирован на поэтапную замену)*, `EvoBabel`, `evoFileManagerDialog`, `FirstChildRedirect`, `MonthDate`, `DLSiblings`, `phpThumb`.

### 4.3. Пакеты из чёрного списка (не использовать)
`Wayfinder` (падает на PHP 8.x, заменён на `DLMenu`), `bLang` (конфликтует с `EvoBabel`), `ClientSettings` (дублирует `seoVolo`), `Doc Manager`, `evoCollection`, `SimplePolls`, `ElementsInTree`, `templatesEdit3`.
