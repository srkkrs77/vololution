# Cookie Consent для VoloLution CMS

**Версия пакета:** 1.0.0  
**Ядро:** VoloLution CMS (Evolution CMS 1.4.37), PHP 8.5.10, MySQL 8.0.30  
**Пакет Store:** модуль админки + плагин `OnWebPagePrerender`

---

# РУССКАЯ ЧАСТЬ

## 1. Назначение

Пакет «Cookie Consent» — автономное решение для управления согласием посетителей на использование файлов cookie, состоящее из двух компонентов:

1. **Модуль админки** «Модули → Cookie Consent» — визуальная настройка cookie-баннера, категорий согласия, текстов, цветов и скриптов без правки кода.
2. **Плагин** на событии `OnWebPagePrerender` — автоматически вставляет на страницы фронтенда стили, CSS-переменные из настроек, разметку баннера, JSON-конфигурацию и JS-контроллер, а также блокирует выполнение помеченных скриптов до получения согласия.

Пакет рассчитан на требования GDPR / TTDSG: сторонние счётчики и рекламные пиксели не выполняются до явного согласия посетителя.

## 2. Архитектура и хранение данных

**Таблицы в базе данных не создаются.**

| Что хранится | Где хранится | Примечание |
| :--- | :--- | :--- |
| Настройки модуля | `assets/modules/cookieconsent/config.json` | при первом запуске создаётся из `defaults.php` |
| Значения по умолчанию и словари DE/EN/RU | `assets/modules/cookieconsent/defaults.php` | обычный PHP-массив |
| Согласие посетителя | `localStorage` браузера, ключ `vololution_cookie_consent_v1` | `{version, essential, preferences, statistics, marketing, timestamp}` |

Согласие посетителя хранится только в его браузере. Серверной записи о факте согласия пакет не ведёт. Если для проекта нужен журнал доказательств согласия — это отдельная задача и отдельное хранилище.

### Состав файлов

```text
assets/modules/cookieconsent/
├── index.php              точка входа модуля (PRG, CSRF, POST-формы)
├── Config.php             загрузка/валидация/атомарная запись config.json
├── defaults.php           значения по умолчанию и словари DE / EN / RU
├── config.json            настройки модуля (создаётся автоматически)
├── lang/
│   ├── english.php        язык интерфейса админки (EN)
│   └── russian-UTF8.php   язык интерфейса админки (RU)
├── views/
│   └── settings.php       разметка четырёх вкладок настроек
├── assets/
│   ├── admin.css          стили интерфейса модуля
│   ├── admin.js           вкладки, пресеты, добавление/удаление языков
│   ├── cookie-consent.css стили баннера на фронтенде
│   └── cookie-consent.js  контроллер баннера на фронтенде
└── README.md              этот файл

assets/plugins/cookieconsent/
└── plugin.cookieconsent.php   логика плагина OnWebPagePrerender

install/assets/modules/cookieconsent.tpl    дескриптор модуля
install/assets/plugins/cookieconsent.tpl    дескриптор плагина
```
## 3. Установка

### 3.1. Через VoloLution Store

1. Откройте менеджер → «Модули» → «VoloLution Store».
2. Найдите пакет «Cookie Consent» или загрузите ZIP-архив.
3. Нажмите «Установить» и подтвердите установку.
4. Очистите кэш сайта: «Система» → «Очистить кэш» → «Очистить весь кэш».

### 3.2. Что проверить после установки

- **«Модули» → «Cookie Consent»** — модуль отображается в списке и открывается без ошибок.
- **«Элементы» → «Плагины»** — плагин «Cookie Consent» создан, на вкладке «Системные события» отмечено `OnWebPagePrerender`, на вкладке «Конфигурация» плагин включён.
- **`assets/modules/cookieconsent/config.json`** — файл автоматически создаётся при первом открытии модуля.

### 3.3. Права доступа

Каталог `assets/modules/cookieconsent/` должен быть доступен веб-серверу на запись (`755` для каталога, `644` для `config.json`) — модуль атомарно перезаписывает `config.json` при сохранении настроек.

## 4. Вкладка «Общие и расположение»

| Поле | Назначение |
| :--- | :--- |
| Показывать cookie-баннер на сайте | Включает или отключает вывод баннера и скриптов на фронтенде |
| Расположение баннера | Одна из пяти позиций на экране (см. ниже) |
| Срок хранения согласия, дней | От `1` до `3650`; по умолчанию `180` |
| Задержка появления, мс | От `0` до `60000`; по умолчанию `800` |
| Режим кнопки повторного открытия | `selector`, `auto` или `none` |
| CSS-селектор кнопок повторного открытия | Используется в режиме `selector` |

### Варианты расположения баннера

| Значение | Описание |
| :--- | :--- |
| `bottom-right` | Снизу справа (по умолчанию) |
| `bottom-left` | Снизу слева |
| `bottom-center` | Снизу по центру |
| `bottom-bar` | Полоса снизу во всю ширину экрана с горизонтальной раскладкой на десктопе |
| `modal-center` | Модальное окно по центру экрана с затемнением фона |

### Режимы повторного открытия настроек

| Режим | Поведение |
| :--- | :--- |
| `selector` | Плагин не добавляет свою кнопку. Клик по любому элементу сайта, подходящему под селектор, повторно открывает баннер. По умолчанию: `#cookie-reopen, .footer-cookie-link` |
| `auto` | Плагин сам вставляет кнопку в футер (перед `</footer>`, а если футера нет — перед `</body>`) с текстом из поля «Текст кнопки повторного открытия» |
| `none` | Кнопка повторного открытия не используется. Баннер можно открыть только вручную из JS или через свой обработчик |

## 5. Вкладка «Оформление и цвета»

- **Пресет:** «Светлый», «Тёмный» или «Свой». Пресеты «Светлый» и «Тёмный» подставляют готовую палитру в поля цветов; ручное изменение любого цвета переключает пресет на «Свой».
- **6 полей цветов** (`input type="color"`): фон окна, цвет заголовков, цвет основного текста, фон кнопки «Принять», текст кнопки «Принять», фон карточек категорий.
- **Скругление углов:** от `0` до `32` px.

Плагин передаёт эти значения на фронтенд как CSS-переменные с префиксом `--cc-`: `--cc-win-bg`, `--cc-heading`, `--cc-body`, `--cc-primary-bg`, `--cc-primary-text`, `--cc-cat-bg`, `--cc-radius`. Стили баннера изолированы, конфликтов с CSS сайта не будет.

## 6. Вкладка «Языки и тексты»

### Встроенные языки

Из коробки доступны три полных словаря: **DE**, **EN**, **RU**. У каждого языка 21 строка текстов (заголовок, описание, кнопки, названия и описания четырёх категорий, подписи ссылок) и 3 поля ID документов для ссылок.

### Добавление нового языка

1. В поле «Двухбуквенный код языка» введите код (ровно две латинские буквы, например `fr`).
2. Нажмите **«Добавить язык»**.
3. У нового блока заполните название языка и тексты. Тексты по умолчанию подставляются из языка, выбранного как «Язык по умолчанию».
4. Нажмите **«Сохранить настройки»**.

Удалить последний оставшийся язык нельзя — модуль покажет сообщение об ошибке.

### Ссылки на документы

Для каждого языка отдельно указываются ID документов (ресурсов) для трёх ссылок:

- Политика cookie (`cookie_policy`);
- Политика конфиденциальности (`privacy`);
- Impressum (`imprint`).

Значение `0` скрывает ссылку. Если документ не найден или URL не строится, ссылка также не выводится.

### Автоопределение языка на фронтенде

Когда «Автоопределять язык страницы» включено, плагин определяет язык по цепочке:

1. Плейсхолдеры мультиязычных плагинов (`lang`, `bLang`, `index_lang`, `cultureKey`);
2. системная настройка `$modx->config['lang']` (например `german` → `de`, `english` → `en`, `russian-UTF8` → `ru`);
3. префикс пути URL (`/de/`, `/en/`, `/ru/`);
4. язык по умолчанию из настроек, а если он отключён — первый включённый язык.

Если автоопределение выключено, всегда используется язык по умолчанию.

## 7. Вкладка «Скрипты по согласию (GDPR)»

Есть три поля для кода: **«Предпочтения»**, **«Статистика»**, **«Маркетинг»**. Категория «Функциональные» всегда активна и поля не имеет — скрипты, без которых сайт не работает, подключайте в шаблонах напрямую.

> ⚠️ Код из этих полей исполняется на фронтенде сайта после согласия посетителя. Вводите только проверенный код от доверенных поставщиков.

### Способ 1. Код в полях модуля

Вставьте код счётчика в соответствующее поле. Плагин передаёт его на фронтенд как строку внутри JSON-блока `#cookie-consent-config`, а контроллер `cookie-consent.js` выполняет его только после согласия на эту категорию.

Контроллер корректно пересоздаёт теги `<script>`: работают и внешние файлы (`src`), и встроенные inline-скрипты. Служебные теги вроде `<noscript>` и `<iframe>` переносятся в `<body>` как есть.

### Способ 2. Пометка скриптов в шаблонах

Если счётчик размещён напрямую в шаблоне, добавьте ему атрибут категории (`preferences`, `statistics` или `marketing`):

```html
<script type="text/plain" data-cookie-category="statistics">
  // код счётчика
</script>

<script src="https://example.com" data-cookie-category="marketing"></script>
```

Плагин на `OnWebPagePrerender` принудительно ставит таким тегам `type="text/plain"`, поэтому браузер их не выполняет. Контроллер активирует их (пересоздаёт как исполняемые `<script>`) в момент получения согласия на соответствующую категорию.

**Важно:** скрипты без атрибута `data-cookie-category` плагин не блокирует и не может заблокировать. Это осознанное ограничение: плагин не угадывает, к какой категории относится неизвестный сторонний код. Все сторонние счётчики нужно либо вставлять через поля модуля, либо помечать атрибутом.

### Что происходит при изменении согласия

- **Категория включена впервые** (например, нажали «Принять все») — скрипты категории запускаются сразу, без перезагрузки страницы.
- **Ранее включённая категория выключена (отзыв согласия)** — страница перезагружается, потому что уже загруженный сторонний скрипт нельзя выгрузить из документа.
- **Закрытие окна крестиком, клавишей Escape или кликом по затемнению** не записывает и не затирает сохранённый выбор посетителя.

## 8. Частые вопросы

**Баннер не появился на сайте.**  
Проверьте: плагин включён и привязан к `OnWebPagePrerender`; в модуле стоит «Показывать cookie-баннер на сайте»; кэш сайта очищен; в браузере не сохранено согласие (`vololution_cookie_consent_v1` в `localStorage`) — при тестировании очистите хранилище сайта в DevTools.

**Скрипт счётчика не запускается после согласия.**  
Проверьте, что код вставлен в поле нужной категории вкладки «Скрипты по согласию» или что тег в шаблоне имеет атрибут `data-cookie-category`. Скрипты без маркера пакет не блокирует и не запускает.

**После сохранения настроек в админке — ошибка про `config.json`.**  
Проверьте права на запись в каталог `assets/modules/cookieconsent/`. Если `config.json` повреждён (невалидный JSON), модуль не перезаписывает его молча — исправьте JSON вручную или удалите файл: он будет создан заново из `defaults.php`.

**Изменил цвета, а на сайте ничего не поменялось.**  
Очистите кэш сайта и обновите страницу с `Ctrl+F5` (CSS-переменные вставляются плагином в HTML, но подключённый CSS-файл может быть закэширован браузером).

---

# ENGLISH PART

## 1. Purpose

The "Cookie Consent" package is a standalone consent management solution for VoloLution CMS consisting of two components:

1. **Manager module** "Modules → Cookie Consent" — visual configuration of the cookie banner, consent categories, texts, colors and scripts without editing code.
2. **Plugin** for the `OnWebPagePrerender` event — automatically injects the frontend styles, CSS variables from the settings, banner markup, JSON configuration and the JS controller, and blocks marked scripts until consent is granted.

The package targets GDPR / TTDSG requirements: third-party analytics and advertising pixels do not run before the visitor explicitly grants consent.

## 2. Architecture and data storage

**No database tables are created.**

| What | Where | Notes |
| :--- | :--- | :--- |
| Module settings | `assets/modules/cookieconsent/config.json` | created from `defaults.php` on the first run |
| Defaults and DE/EN/RU dictionaries | `assets/modules/cookieconsent/defaults.php` | plain PHP array |
| Visitor consent | browser `localStorage`, key `vololution_cookie_consent_v1` | `{version, essential, preferences, statistics, marketing, timestamp}` |

Visitor consent stays in the visitor's browser only. The package keeps no server-side record of consent. If your project needs a consent evidence log, that is a separate task and a separate storage.

### File structure

```text
assets/modules/cookieconsent/
├── index.php              module entry point (PRG, CSRF, POST forms)
├── Config.php             loading/validation/atomic writing of config.json
├── defaults.php           default values and DE / EN / RU dictionaries
├── config.json            module settings (created automatically)
├── lang/
│   ├── english.php        manager interface language (EN)
│   └── russian-UTF8.php   manager interface language (RU)
├── views/
│   └── settings.php       markup of the four settings tabs
├── assets/
│   ├── admin.css          manager interface styles
│   ├── admin.js           tabs, presets, adding/removing languages
│   ├── cookie-consent.css frontend banner styles
│   └── cookie-consent.js  frontend banner controller
└── README.md              this file

assets/plugins/cookieconsent/
└── plugin.cookieconsent.php   OnWebPagePrerender plugin logic

install/assets/modules/cookieconsent.tpl    module descriptor
install/assets/plugins/cookieconsent.tpl    plugin descriptor
```

## 3. Installation

### 3.1. Via VoloLution Store

1. Open the manager → "Modules" → "VoloLution Store".
2. Find the "Cookie Consent" package or upload the ZIP archive.
3. Click "Install" and confirm.
4. Clear the site cache afterwards: "System" → "Clear cache" → "Clear all cache".

### 3.2. What to check after installation

- **"Modules" → "Cookie Consent"** — the module is listed and opens without errors.
- **"Elements" → "Plugins"** — the "Cookie Consent" plugin exists, the "System events" tab has `OnWebPagePrerender` checked and the "Configuration" tab is enabled.
- **`assets/modules/cookieconsent/config.json`** — the file is created automatically when the module is opened for the first time.

### 3.3. File permissions

The `assets/modules/cookieconsent/` directory must be writable by the web server (`755` for the directory, `644` for `config.json`) — the module atomically rewrites `config.json` when the settings are saved.

## 4. Tab "General & Position"

| Field | Purpose |
| :--- | :--- |
| Show the cookie banner on the website | Turns the package on/off on the frontend |
| Banner position | One of the five screen positions (see below) |
| Consent lifetime, days | `1` to `3650`; default `180` |
| Show delay, ms | `0` to `60000`; default `800` |
| Re-open mode | `selector`, `auto` or `none` |
| CSS selector of the re-open buttons | Used in the `selector` mode only |

### Banner positions

| Value | Description |
| :--- | :--- |
| `bottom-right` | Bottom right (default) |
| `bottom-left` | Bottom left |
| `bottom-center` | Bottom center |
| `bottom-bar` | Full-width bottom bar with a horizontal layout on desktop |
| `modal-center` | Centered modal window with a backdrop |

### Re-open modes

| Mode | Behaviour |
| :--- | :--- |
| `selector` | The plugin adds no button. A click on any site button matching the selector re-opens the banner. Default: `#cookie-reopen, .footer-cookie-link` |
| `auto` | The plugin injects its own button into the footer (before `</footer>`, or before `</body>` when there is no footer) using the "Re-open button text" |
| `none` | No re-open button is used. The banner can only be opened from JS or your own handler |

## 5. Tab "Appearance & Colors"

- **Preset:** "Light", "Dark" or "Custom". The Light and Dark presets fill the color fields with a ready palette; a manual color change switches the preset to Custom.
- **6 color fields** (`input type="color"`): window background, headings color, body text color, primary button background, primary button text, category cards background.
- **Corner radius:** `0` to `32` px.

The plugin passes these values to the frontend as CSS variables prefixed with `--cc-`: `--cc-win-bg`, `--cc-heading`, `--cc-body`, `--cc-primary-bg`, `--cc-primary-text`, `--cc-cat-bg`, `--cc-radius`. The banner styles are isolated and do not conflict with the site CSS.

## 6. Tab "Languages & Texts"

### Built-in languages

Three complete dictionaries are available out of the box: **DE**, **EN**, **RU**. Each language has 21 text strings (title, description, buttons, titles and descriptions of the four categories, link labels) and 3 document ID fields for links.

### Adding a new language

1. Enter a code into "Two-letter language code" (exactly two Latin letters, e.g. `fr`).
2. Click **"Add language"**.
3. Fill in the language name and texts of the new block. Default texts are taken from the "Default (fallback) language".
4. Click **"Save settings"**.

The last remaining language cannot be removed — the module shows an error message.

### Document links

For each language, three document (resource) IDs are set separately:

- Cookie Policy (`cookie_policy`);
- Privacy Policy (`privacy`);
- Imprint (`imprint`).

The value `0` hides the link. If the document is missing or its URL cannot be built, the link is not rendered either.

### Frontend language auto-detection

When "Detect the page language automatically" is on, the plugin resolves the language in this order:

1. Placeholders of multilingual plugins (`lang`, `bLang`, `index_lang`, `cultureKey`);
2. the `$modx->config['lang']` system setting (e.g. `german` → `de`, `english` → `en`, `russian-UTF8` → `ru`);
3. the URL path prefix (`/de/`, `/en/`, `/ru/`);
4. the default language from the settings, or the first enabled language when the default one is disabled.

When auto-detection is off, the default language is always used.

## 7. Tab "Consent Scripts (GDPR)"

There are three code fields: **Preferences**, **Statistics** and **Marketing**. The "Functional" category is always active and has no field — connect scripts the site cannot work without directly in the templates.

> ⚠️ The code from these fields runs on the site frontend after the visitor grants consent. Enter only verified code from trusted providers.

### Option 1. Code in the module fields

Paste the counter code into the matching field. The plugin passes it to the frontend as a string inside the `#cookie-consent-config` JSON block, and the `cookie-consent.js` controller runs it only after consent to that category is granted.

The controller recreates `<script>` tags properly: both external files (`src`) and inline scripts work. Service tags such as `<noscript>` and `<iframe>` are moved into `<body>` as is.

### Option 2. Marking scripts in templates

If a counter is placed directly in a template, add the category attribute (`preferences`, `statistics` or `marketing`) to it:

```html
<script type="text/plain" data-cookie-category="statistics">
  // counter code
</script>

<script src="https://example.com" data-cookie-category="marketing"></script>
```

The plugin forces `type="text/plain"` on such tags at `OnWebPagePrerender`, so the browser does not execute them. The controller activates them (recreates them as executable `<script>` tags) when consent to the matching category is granted.

**Important:** scripts without the `data-cookie-category` attribute are not blocked by the plugin and cannot be blocked by it. This is a deliberate limitation: the plugin does not guess the category of unknown third-party code. Every third-party counter must be either pasted through the module fields or marked with the attribute.

### What happens when consent changes

- **A category is enabled for the first time** (e.g. "Accept all" was clicked) — the category scripts run immediately, without a page reload.
- **A previously enabled category is disabled (consent revoked)** — the page reloads, because an already loaded third-party script cannot be unloaded from the document.
- **Closing the window with the cross, Escape or a backdrop click** does not write and does not erase the visitor's stored choice.

## 8. FAQ

**The banner does not appear on the site.**  
Check: the plugin is enabled and bound to `OnWebPagePrerender`; "Show the cookie banner on the website" is on in the module; the site cache is cleared; the browser has no stored consent (`vololution_cookie_consent_v1` in `localStorage`) — clear the site storage in DevTools when testing.

**A counter script does not run after consent.**  
Make sure the code is pasted into the matching category field on the "Consent Scripts" tab, or that the template tag has the `data-cookie-category` attribute. Scripts without the marker are neither blocked nor run by the package.

**After saving settings in the module I get a `config.json` error.**  
Check the write permissions of the `assets/modules/cookieconsent/` directory. If `config.json` is damaged (invalid JSON), the module does not overwrite it silently — fix the JSON manually or delete the file: it will be recreated from `defaults.php`.

**I changed the colors, but nothing changed on the site.**  
Clear the site cache and reload the page with `Ctrl+F5` (CSS variables are injected into the HTML by the plugin, but the linked CSS file may be cached by the browser).
