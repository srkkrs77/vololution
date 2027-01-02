# VOLOLUTION CMS — ЕДИНАЯ БАЗА ЗНАНИЙ (DOCS BUNDLE)

**Сгенерировано автоматически / Auto-generated:** 2027-01-02 23:39:06
**Файлов объединено / Files merged:** 26

## Оглавление / Table of Contents

- [docs/changelog/CHANGELOG-01.md](#docs-changelog-changelog-01-md)
- [docs/changelog/CHANGELOG-02.md](#docs-changelog-changelog-02-md)
- [docs/changelog/CHANGELOG-03.md](#docs-changelog-changelog-03-md)
- [docs/changelog/CHANGELOG-04.md](#docs-changelog-changelog-04-md)
- [docs/changelog/CHANGELOG-05.md](#docs-changelog-changelog-05-md)
- [docs/changelog/CHANGELOG-06.md](#docs-changelog-changelog-06-md)
- [docs/changelog/CHANGELOG-07.md](#docs-changelog-changelog-07-md)
- [docs/changelog/CHANGELOG-08.md](#docs-changelog-changelog-08-md)
- [docs/changelog/CHANGELOG-09.md](#docs-changelog-changelog-09-md)
- [docs/changelog/CHANGELOG-10.md](#docs-changelog-changelog-10-md)
- [docs/changelog/CHANGELOG-11.md](#docs-changelog-changelog-11-md)
- [docs/changelog/CHANGELOG-12.md](#docs-changelog-changelog-12-md)
- [docs/changelog/CHANGELOG-13.md](#docs-changelog-changelog-13-md)
- [docs/changelog/CHANGELOG-14.md](#docs-changelog-changelog-14-md)
- [docs/changelog/CHANGELOG-15.md](#docs-changelog-changelog-15-md)
- [docs/changelog/changelog.md](#docs-changelog-changelog-md)
- [docs/libs/dlsiblings-guide.md](#docs-libs-dlsiblings-guide-md)
- [docs/libs/dlsitemap-guide.md](#docs-libs-dlsitemap-guide-md)
- [docs/libs/evo14-tv-managermanager-guide.md](#docs-libs-evo14-tv-managermanager-guide-md)
- [docs/libs/htaccess.md](#docs-libs-htaccess-md)
- [docs/libs/simplegallery-cheatsheet.md](#docs-libs-simplegallery-cheatsheet-md)
- [docs/patches-manifest.md](#docs-patches-manifest-md)
- [docs/roadmap.md](#docs-roadmap-md)
- [docs/VOLOLUTION_DOCS_01_CORE.md](#docs-vololution_docs_01_core-md)
- [docs/VOLOLUTION_DOCS_02_MODULES.md](#docs-vololution_docs_02_modules-md)
- [docs/VOLOLUTION_DOCS_03_RECIPES.md](#docs-vololution_docs_03_recipes-md)

---

<a id="docs-changelog-changelog-01-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-01.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 1 из 14: Раздел 1 + Раздел 2.1–2.4)

**Сборка:** форк Evolution CMS 1.4.37 (Community Edition)  
**Апстрим:** `https://github.com` (тег `1.4.37`)  
**Наш репо:** `https://github.com`  
**Цель:** форк с постепенной модернизацией под современные стандарты PHP (Composer, PSR, PDO, типизация). Без Laravel, Twig, Blade, SPA, AJAX-first.  
**Среда:** Windows + Laragon, PHP 8.5.10, nginx, MySQL 8.0.30  
**Сайт:** `https://vol.test` | **Прод:** `studio-milstein.de` | **БД:** `vol`, префикс `gyl8_`  
**Дата начала:** 07.10.2026  
**Переход на форк:** 10.10.2026

---

## РАЗДЕЛ 1. ПРОПАТЧЕННЫЕ ФАЙЛЫ ЯДРА

| # | Файл | Что сделано |
| :--- | :--- | :--- |
| 1 | `manager/includes/protect.inc.php` | Убран `E_STRICT` |
| 2 | `manager/includes/extenders/dbapi.mysqli.class.inc.php` | `SET SESSION sql_mode='';` + `escape_string(\$s ?? '')` |
| 3 | `assets/lib/class.modxRTEbridge.php` | `manager_language ?? 'english'` |
| 4 | `manager/includes/preload.functions.inc.php` | CSRF-функции + безопасные cookie сессии |
| 5 | `manager/includes/header.inc.php` | CSRF-мета-тег + JS + базовые `??`-правки |
| 6 | `manager/includes/accesscontrol.inc.php` | CSRF-проверка POST + whitelist |
| 7 | `install/config.inc.tpl` | CSRF-функции + `!empty(\$modx->config['debug'])` |
| 8 | `manager/includes/config.inc.php` | `!empty(\$modx->config['debug'])` |
| 9 | `manager/actions/mutate_content.dynamic.php` | 6 правок `?? 0` / `?? 'none'` |
| 10 | `assets/plugins/codemirror/codemirror.plugin.php` | 2 правки `?? 0` / `?? 'none'` |
| 11 | `assets/plugins/managermanager/mm.inc.php` | `datepicker_offset ?? ''` |
| 12 | `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.class.php` | `\$string{0}` → `\$string` |
| 13 | `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.functions.php` | `\$string{0}` → `\$string` |

`manager/index.php` — **не менялся**.

---

## РАЗДЕЛ 2. ПАТЧИ ЯДРА — ПОСТРОЧНО

### 2.1. `manager/includes/protect.inc.php`

**Строка 6:**
```diff
- error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
+ error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
```

### 2.2. `manager/includes/extenders/dbapi.mysqli.class.inc.php`

**Метод `connect()`, после `query("{$connection_method} {$charset}")`:**
```diff
  \$this->conn->query("{\(connection_method} {\)charset}");
+ \$this->conn->query("SET SESSION sql_mode='';");
  tend = modx->getMicroTime();
```

**Метод `escape()`, строка ~129:**
```diff
  if (!is_array(\$s)) {
-     return \(this->conn->escape_string(\)s);
+     return \(this->conn->escape_string(\)s ?? '');
  }
```

### 2.3. `assets/lib/class.modxRTEbridge.php`

**Метод `initLang()`, строка ~807:**
```diff
- \(lang_name = !empty(\)_SESSION['mgrUsrConfigSet']['manager_language']) ? \(_SESSION['mgrUsrConfigSet']['manager_language'] :\)modx->config['manager_language'];
+ \(lang_name = !empty(\)_SESSION['mgrUsrConfigSet']['manager_language']) ? \(_SESSION['mgrUsrConfigSet']['manager_language'] : (\)modx->config['manager_language'] ?? 'english');
```

### 2.4. `manager/includes/header.inc.php` — базовые `??`-правки

**Строки 6–8:**
```diff
  if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { ... }
- \$mxla = \(modx_lang_attribute ? \)modx_lang_attribute : 'en';
+ \(modx_manager_charset =\)modx_manager_charset ?? 'UTF-8';
+ mxla = modx_lang_attribute ?? 'en';
```

---

**Конец части 1.**

---

<a id="docs-changelog-changelog-02-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-02.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 2 из 14: Раздел 2.5–2.8)

### 2.5. `manager/actions/mutate_content.dynamic.php`

**Строка 601:**
```diff
- if(\$modx->config['use_breadcrumbs']) {
+ if((\$modx->config['use_breadcrumbs'] ?? 0)) {
```

**Строки 909–910:**
```diff
- \(richtexteditorIds[\)modx->config['which_editor']][] = 'ta';
- \(richtexteditorOptions[\)modx->config['which_editor']]['ta'] = '';
+ \(which_editor =\)modx->config['which_editor'] ?? 'none';
+ \(richtexteditorIds[\)which_editor][] = 'ta';
+ \(richtexteditorOptions[\)which_editor]['ta'] = '';
```

**Строка ~918:**
```diff
- (\(modx->config['which_editor'] ==\)editor ? ' selected="selected"' : '')
+ ((\(modx->config['which_editor'] ?? 'none') ==\)editor ? ' selected="selected"' : '')
```

**Строка ~942:**
```diff
- editor = modx->config['which_editor'];
+ editor = modx->config['which_editor'] ?? 'none';
```

**Строка 1375:**
```diff
- if (\(modx->config['group_tvs'] > 2 &&\)templateVariablesOutput) {
+ if ((\(modx->config['group_tvs'] ?? 0) > 2 &&\)templateVariablesOutput) {
```

**Строка 1383:**
```diff
- if(\(use_udperms == 1) { + if((\)use_udperms ?? 0) == 1) {
```

---

### 2.6. `assets/plugins/codemirror/codemirror.plugin.php`

**Строка 45:**
```diff
- } elseif (\(modx->config['manager_theme_mode'] == 3 \vert{}\vert{}\)modx->config['manager_theme_mode'] == 4) {
+ } elseif ((\(modx->config['manager_theme_mode'] ?? 0) == 3 \vert{}\vert{} (\)modx->config['manager_theme_mode'] ?? 0) == 4) {
```

**Строка 52:**
```diff
- \$srte = (\(modx->config['use_editor'] ?\)modx->config['which_editor'] : 'none');
+ \$srte = (\(modx->config['use_editor'] ? (\)modx->config['which_editor'] ?? 'none') : 'none');
```

**Внимание:** это пакет CE (CodeMirror). При обновлении апстрима — заново наложить патч.

---

### 2.7. ManagerManager / phpThumb

**`assets/plugins/managermanager/mm.inc.php`, строка 212:**
```diff
- \$modx->config['datepicker_offset']
+ \$modx->config['datepicker_offset'] ?? ''
```
**Внимание:** это пакет CE (ManagerManager). При обновлении апстрима — заново наложить патч.

**`assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.class.php`:**
```diff
- filename0 → filename[0]
- filename1 → filename[1]
- \(which_convert{0}  →\)which_convert[0]
```
Удалён недостижимый `break;` после `return $gdimg_source;`.

**`assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.functions.php`:**
```diff
- stringi}                          →  \(string[\)i]
- \(strtr_preg_quote[\)escapeables{\(i}]  →\)strtr_preg_quote[\(escapeables[\)i]]
```
**Внимание:** это пакет CE (phpThumb внутри ManagerManager). При обновлении апстрима — заново наложить патч.

---

### 2.8. `manager/includes/header.inc.php` — no-cache для админки

**Дата:** 11.10.2026

**Проблема:** при переходе между документами админка отдавала закэшированную форму редактирования. На кастомных TV (`image_alt_caption`) поля оставались пустыми, пока не сделаешь `Ctrl+Shift+R`.

**Решение:** в `<head>` после `<meta http-equiv="Content-Type">` добавлено:
```html
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
<meta http-equiv="Pragma" content="no-cache"/>
<meta http-equiv="Expires" content="0"/>
```

---

**Конец части 2.**

---

<a id="docs-changelog-changelog-03-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-03.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 3 из 14: Раздел 3.1–3.2)

## РАЗДЕЛ 3. CSRF-ЗАЩИТА

### 3.1. `manager/includes/preload.functions.inc.php`

**Метод `startCMSSession()` — было:**
```php
session_set_cookie_params(\$cookieExpiration, \$cookiePath, \$cookieDomain, \$secure, true);
session_start();
\$key = "modx.mgr.session.cookie.lifetime";
```

**Стало:**
```php
session_set_cookie_params([
    'lifetime' => \$cookieExpiration,
    'path'     => \$cookiePath,
    'domain'   => \$cookieDomain,
    'secure'   => \$secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
if (!isset(\$_SESSION['evo_sid_hash']) \vert{}\vert{} \$_SESSION['evo_sid_hash'] !== md5(session_id())) {
    session_regenerate_id(true);
    \$_SESSION['evo_sid_hash'] = md5(session_id());
}
\$key = "modx.mgr.session.cookie.lifetime";
```

**Что сделано:**
* Замена старого формата `session_set_cookie_params()` (5 аргументов) на массив с `httponly=true` и `samesite=Lax`.
* `session_regenerate_id(true)` при первом входе — защита от session fixation.
* Хэш `md5(session_id())` в сессии — чтобы не регенерировать ID повторно на каждом запросе.

---

**`csrf_token()` и `csrf_field()` — было:**
```php
function csrf_token()
{
    if (isset(\$_SESSION)) {
        if (empty(\$_SESSION['_token'])) {
            \$string = '';
            while ((\$len = strlen(\$string)) < 40) {
                \$size = 40 - \$len;
                \$bytes = random_bytes(\$size);
                \$string .= substr(str_replace(['/', '+', '='], '', base64_encode(\$bytes)), 0, \$size);
            }
            \$_SESSION['_token'] = \$string;
        }
        return \$_SESSION['_token'];
    }
    throw new RuntimeException('Application session store not set.');
}

function csrf_field()
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}
```

**Стало:**
```php
function csrf_token()
{
    if (function_exists('getCurrentCsrfToken')) {
        return getCurrentCsrfToken();
    }
    if (isset(\$_SESSION)) {
        if (empty(\$_SESSION['_token'])) {
            \$_SESSION['_token'] = bin2hex(random_bytes(32));
        }
        return \$_SESSION['_token'];
    }
    throw new RuntimeException('Application session store not set.');
}

function csrf_field()
{
    return '<input type="hidden" name="_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
```

**Что сделано:**
* `csrf_token()` теперь делегирует к `getCurrentCsrfToken()` (если определена). Единая система токенов из `install/config.inc.tpl`.
* `csrf_field()` обёрнут в `htmlspecialchars()` — защита от XSS при выводе токена.

---

### 3.2. `install/config.inc.tpl` — CSRF-функции

Вставить перед `include_once(MODX_MANAGER_PATH . 'includes/preload.functions.inc.php');`:

```php
// === CSRF TOKEN MANAGEMENT ===
if (!function_exists('generateCsrfToken')) {

    define('CSRF_TOKEN_MAX', 10);
    define('CSRF_TOKEN_KEEP', 5);

    function generateCsrfToken()
    {
        \$tokens = \$_SESSION['csrf_tokens'] ?? [];
        if (count(\$tokens) >= CSRF_TOKEN_MAX) {
            \$tokens = array_slice(\$tokens, -CSRF_TOKEN_KEEP, null, true);
        }
        \$token = bin2hex(random_bytes(32));
        \$tokens[\$token] = true;
        \$_SESSION['csrf_tokens'] = \$tokens;
        return \$token;
    }

    function getCurrentCsrfToken()
    {
        \$tokens = \$_SESSION['csrf_tokens'] ?? [];
        if (empty(\$tokens)) {
            return generateCsrfToken();
        }
        \$keys = array_keys(\$tokens);
        return end(\$keys);
    }

    function getRequestCsrfToken()
    {
        return \$_POST['csrf_token'] ?? \$_POST['_token'] ?? \$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }

    function validateCsrfToken(\$token = null)
    {
        if (\$token === null) {
            \$token = getRequestCsrfToken();
        }
        \$tokens = \$_SESSION['csrf_tokens'] ?? [];
        return !empty(\$token) && isset(\$tokens[\$token]);
    }

    function checkCsrfToken(\$token = null)
    {
        if (validateCsrfToken(\$token)) {
            return;
        }

        \$action = \$_REQUEST['a'] ?? 'none';
        \$userId = isset(\$GLOBALS['modx']) && method_exists(\$GLOBALS['modx'], 'getLoginUserID')
            ? \$GLOBALS['modx']->getLoginUserID()
            : 'not logged in';

        \$logMsg = 'CSRF token validation failed'
            . ' | action: ' . \$action
            . ' | method: ' . (\$_SERVER['REQUEST_METHOD'] ?? 'unknown')
            . ' | ip: ' . (\$_SERVER['REMOTE_ADDR'] ?? 'unknown')
            . ' | user_id: ' . \$userId;

        if (isset(\$GLOBALS['modx']) && is_numeric(\$userId)) {
            \$GLOBALS['modx']->logEvent(0, 3, \$logMsg, 'CSRF Token Validation Failed');
        }

        \$errorMsg = 'Invalid CSRF token. Please refresh the page and try again.';
        if (!empty(\$GLOBALS['modx']->config['debug'])) {
            \$errorMsg .= "\n\nDebug: action=" . \$action
                . ' | method=' . (\$_SERVER['REQUEST_METHOD'] ?? 'unknown')
                . ' | valid_tokens=' . count(\$_SESSION['csrf_tokens'] ?? []);
        }

        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/plain; charset=UTF-8');
        exit(\$errorMsg);
    }

    function clearCsrfTokens()
    {
        \$_SESSION['csrf_tokens'] = null;
    }

    function csrfTokenField(\$token = null)
    {
        if (\$token === null) {
            \$token = getCurrentCsrfToken();
        }
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(\$token, ENT_QUOTES, 'UTF-8') . '">';
    }

    function csrfTokenMeta(\$token = null)
    {
        if (\$token === null) {
            \$token = getCurrentCsrfToken();
        }
        return '<meta name="csrf-token" content="'
            . htmlspecialchars(\$token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
```

**Что делает система:**

| Функция | Назначение |
| :--- | :--- |
| `generateCsrfToken()` | Новый токен. Хранит до 10, оставляет 5 последних |
| `getCurrentCsrfToken()` | Последний активный токен (или создаёт новый) |
| `getRequestCsrfToken()` | Токен из POST, `_token`, или HTTP-заголовка |
| `validateCsrfToken()` | Проверка токена против сессии |
| `checkCsrfToken()` | Валидация с логированием и 403 при провале |
| `clearCsrfTokens()` | Обнуление сессии (для logout, задача A) |
| `csrfTokenField()` | HTML `input hidden` |
| `csrfTokenMeta()` | Meta-тег для JS |

---

**Конец части 3.**

---

<a id="docs-changelog-changelog-04-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-04.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 4 из 14: Раздел 3.3–3.8)

### 3.3. `manager/includes/accesscontrol.inc.php`

**Где:** внутри `else { ... }` после `$modx->updateValidatedUserSession();`

**Что вставлено:**
```php
// === CSRF check for POST ===
if (isset(\$_SERVER['REQUEST_METHOD']) && \$_SERVER['REQUEST_METHOD'] === 'POST') {
    \$csrfAction = isset(\$_REQUEST['a']) ? (int)\$_REQUEST['a'] : 0;
    \$csrfExcept = array(8, 67, 112, 118);
    \$isCoreAjax = isset(\$_REQUEST['updateMsgCount']) \(\vert{}\vert{}\) isset(\$_REQUEST['ajaxa']);
    if (!\$isCoreAjax && !in_array(\$csrfAction, \$csrfExcept, true)) {
        checkCsrfToken();
    }
}
// === /CSRF check ===
```

**Whitelist (действия, не требующие токена):**

| `a` | Действие |
| :--- | :--- |
| `8` | `logout` |
| `67` | `remove locks` |
| `112` | `execute module` |
| `118` | `settings ajax` |

**Исключения по параметрам:** `updateMsgCount`, `ajaxa` — core AJAX (не требуют токена).

**Что это даёт:** все POST-запросы в админке (кроме whitelist и core AJAX) проверяются на CSRF-токен. Провал → `checkCsrfToken()` → 403 + запись в Event Log.

---

### 3.4. `manager/includes/header.inc.php` — инъекция токена

**Meta-тег — после `<title>Evolution CMS</title>`:**
```php
<?= csrfTokenMeta() ?>
```

**JS-блок — перед `<script src="media/script/main.js">`.**

> ⚠️ **УСТАРЕЛ 11.10.2026.** Актуальная версия — в разделе 19. Старая содержала сломанный XHR-перехват (`setRequestHeader` в `open` до `origOpen.apply()`), вызывавший `InvalidStateError` в SimpleGallery.

**Что было (для истории):**

<details>
<summary>Старый сломанный JS-блок</summary>

```html
<script>
(function() {
    var token = document.querySelector('meta[name="csrf-token"]');
    if (!token) return;
    var csrfToken = token.getAttribute('content');

    function injectToken(form) {
        if (!form || form.tagName.toLowerCase() !== 'form') return;
        if ((form.method || '').toLowerCase() !== 'post') return;
        if (form.querySelector('input[name="csrf_token"]') || form.querySelector('input[name="_token"]')) return;
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = csrfToken;
        form.appendChild(input);
    }

    document.addEventListener('submit', function(e) {
        injectToken(e.target);
    }, true);

    var origSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function() {
        injectToken(this);
        return origSubmit.apply(this, arguments);
    };

    if (window.MutationObserver) {
        new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                m.addedNodes.forEach(function(node) {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'FORM') injectToken(node);
                    if (node.querySelectorAll) {
                        node.querySelectorAll('form').forEach(injectToken);
                    }
                });
            });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }

    var origFetch = window.fetch;
    window.fetch = function(url, opts) {
        opts = opts || {};
        opts.headers = opts.headers || {};
        if (opts.headers instanceof Headers) {
            opts.headers.set('X-CSRF-TOKEN', csrfToken);
        } else {
            opts.headers['X-CSRF-TOKEN'] = csrfToken;
        }
        return origFetch.call(this, url, opts);
    };

    var origOpen = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function() {
        this.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        return origOpen.apply(this, arguments);
    };
})();
</script>
```

**Проблема:** `setRequestHeader` вызывался внутри перехвата `open` до вызова `origOpen.apply()`. По спецификации XHR — ошибка `InvalidStateError: The object's state must be OPENED`. Ломало все AJAX-запросы сторонних пакетов (SimpleGallery).

</details>

---

### 3.5. `manager/includes/config.inc.php` и `install/config.inc.tpl`

**В `checkCsrfToken()`:**
```diff
- if (isset(\$GLOBALS['modx']) && \$GLOBALS['modx']->config('debug', 0)) {
+ if (!empty(\$GLOBALS['modx']->config['debug'])) {
```

**Причина:** старый вызов `$GLOBALS['modx']->config('debug', 0)` — некорректный. В Evo 1.4 `config` — это свойство-массив, не метод. Правка делает проверку debug-режима корректной.

**Где именно:** в `checkCsrfToken()` — блок, который добавляет отладочную информацию к сообщению об ошибке (когда debug включён).

**Файлов два, правка одинаковая:**
* `manager/includes/config.inc.php` — рабочий файл (в `.gitignore`, не коммитится).
* `install/config.inc.tpl` — шаблон, из которого создаётся `config.inc.php` при установке. Коммитится.

---

### 3.6. Ротация CSRF-токенов и удаление cookie при login/logout (Задача A) — ✅ 14.11.2026

**Файлы:**
* `manager/processors/login.processor.php` — очистка токенов после `$_SESSION['mgrValidated'] = 1;`.
* `manager/processors/logout.processor.php` — очистка токенов и удаление cookie `modx_remember_manager` перед `@session_destroy();`.

**Код:**
```php
if (function_exists('clearCsrfTokens')) {
    clearCsrfTokens();
}
```

**Причина:** при смене статуса пользователя старые токены должны сбрасываться (защита от Session Fixation). Также при выходе удаляется cookie «Запомнить меня», чтобы браузер не хранил логин администратора.

---

### 3.7. Проверка Origin / Referer (Задача B) — ✅ 15.11.2026

**Файлы:**
* `install/config.inc.tpl` — в функцию `checkCsrfToken()` добавлена проверка заголовков `HTTP_ORIGIN` и `HTTP_REFERER`.
* `manager/includes/config.inc.php` (локальный, не коммитится) — аналогичное изменение для тестирования на текущем сайте.

**Логика:**
Если заголовок Origin/Referer присутствует и не начинается с `MODX_SITE_URL` (с учетом `rtrim` для удаления слэша), запрос отклоняется с ошибкой 403 и сообщением `Invalid origin.`.

**Причина:** защита от CSRF-атак, при которых злоумышленник отправляет запрос с чужого домена.

---

### 3.8. Защита коннекторов модулей (Задача C) — ⏸️ ОТЛОЖЕНО (16.11.2026)

**Статус:** Внедрение CSRF-защиты для сторонних модулей (на примере Store) приостановлено и откачено.

**Причина отката:**
Архитектура старого Store (и подобных модулей) построена на jQuery и AJAX-запросах внутри iframe. Жесткая проверка CSRF-токена ломала сессию админки, из-за чего установка пакетов падала с ошибкой `403 Invalid CSRF token`. Текущая защита (проверка `$_SESSION['mgrValidated']` и константы `IN_MANAGER_MODE`) признана достаточной для legacy-модулей.

**Что сделано:**
* В `assets/modules/store/api.php`, `core.php`, `store.js`, `main.html` откачены правки, связанные с передачей `session_id` и проверкой токена.
* В `core.php` оставлен запрет на удаление папки `install/`.
* В `assets/lib/csrf/CsrfGuard.php` оставлен базовый класс для будущих собственных разработок.

**Планы:**
Задача C будет реализована с нуля в новых модулях (например, модуль Бэкапов), где архитектура позволит правильно передавать токены без ущерба для сессий.

---

**Конец части 4.**

---

<a id="docs-changelog-changelog-05-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-05.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 5 из 14: Раздел 4.1 — MultiTV)

## РАЗДЕЛ 4. ПАКЕТЫ С ПРАВКАМИ (6)

### 4.1. MultiTV — 10 правок в 2 файлах

**Автор:** Pathologic  
**CHANGELOG:** 4.1  
**Причина правок:** PHP 8.5-совместимость (`??`, `!empty()`, string offsets).

---

#### Файл 1: `assets/tvs/multitv/includes/multitv.class.php`

**Строка 39 — язык менеджера:**
```diff
- $this->language = $this->loadLanguage($this->modx->config['manager_language']);
+ $this->language = $this->loadLanguage($this->modx->config['manager_language'] ?? 'english');
```

**Строка 53 (BolmerCMS) — директория thumbnails:**
```diff
- $this->cmsinfo['thumbsdir'] = ($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
+ $this->cmsinfo['thumbsdir'] = !empty($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
```

**Строка 60 (Evolution) — аналогично:**
```diff
- $this->cmsinfo['thumbsdir'] = ($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
+ $this->cmsinfo['thumbsdir'] = !empty($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
```

**Строка 106 — конфиг шаблонов:**
```diff
- $this->tvTemplates = 'templates' . $tvDefinitions['tpl_config'];
+ $this->tvTemplates = 'templates' . ($tvDefinitions['tpl_config'] ?? '');
```

**Строка 151 — редактор:**
```diff
- 'editor' => $this->modx->config['which_editor'],
+ 'editor' => $this->modx->config['which_editor'] ?? 'none',
```

**Строка 270 — список шаблонов:**
```diff
- $this->templates = $settings[$this->tvTemplates];
+ $this->templates = $settings[$this->tvTemplates] ?? array();
```

**Строка 443 — rich-редактор:**
```diff
- $this->richeditor = $this->modx->config['which_editor'];
+ $this->richeditor = $this->modx->config['which_editor'] ?? 'none';
```

**Строки 616 и 631 (horizontal, vertical) — ширина поля:**
```diff
- if ($this->fields[$fieldname]['width']) {
+ if (!empty($this->fields[$fieldname]['width'])) {
```

**Строки 1218 и 1219 (метод `compareSort`) — сортировка по дате:**
```diff
- $val_a = strtotime($a[$this->sortkey]);
- $val_b = strtotime($b[$this->sortkey]);
+ $val_a = strtotime((string)($a[$this->sortkey] ?? ''));
+ $val_b = strtotime((string)($b[$this->sortkey] ?? ''));
```

**Строка 1271 (метод `getMultiValue`) — вывод TV:**
```diff
- $tvOutput = $tvOutput[$this->tvName];
+ $tvOutput = $tvOutput[$this->tvName] ?? '';
```

---

#### Файл 2: `assets/tvs/multitv/settings/default.setting.inc.php`

**Строка 11 — флаг jQuery:**
```diff
- if (!$mmActive && !$GLOBALS['mtvjquery']) {
+ if (!$mmActive && empty($GLOBALS['mtvjquery'])) {
```

**Причина:** `!\$GLOBALS['mtvjquery']` даёт warning «Undefined array key `mtvjquery`», если флаг не установлен. `empty()` безопаснее.

---

#### Итого по MultiTV

| Файл | Правок |
| :--- | :--- |
| `multitv.class.php` | 10 |
| `default.setting.inc.php` | 1 |
| **Итого** | **11** |

При установке через Store: ZIP `multiTV.zip`, alias `multiTV`, `name_in_modx`: `"multiTV"`.

---

**Конец части 5.**

---

<a id="docs-changelog-changelog-06-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-06.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 6 из 14: Раздел 4.2–4.3)

### 4.2. FormResults — 4 правки в 2 файлах

**Автор:** Pathologic  
**CHANGELOG:** 4.2  
**Причина правок:** PHP 8.5-совместимость + autoload `vendor/`.

---

#### Файл 1: `assets/modules/formresults/core/src/FormResults.php`

**Строки 8–10 (после `use`-блоков):**
```php
$autoload = MODX_BASE_PATH . 'vendor/autoload.php';
if (is_file($autoload)) { require_once $autoload; }
```

**Что делает:** подключает Composer-автозагрузку, если она есть. Без этого модуль падает на PHP 8.5 при отсутствии своих autoload-механизмов.

---

#### Файл 2: `assets/modules/formresults/core/templates/forms_list.tpl`

**Строка 23 — ссылка на форму:**
```diff
- <td><a href="<?= $moduleUrl ?>&type=<?= $form['alias'] ?>"><?= htmlspecialchars($form['caption']) ?></td>
+ <td><a href="<?= $moduleUrl ?>&type=<?= $form['alias'] ?? '' ?>"><?= htmlspecialchars($form['caption'] ?? '') ?></a></td>
```

**Что сделано:**
* `$form['alias'] ?? ''` — защита от отсутствующего ключа.
* `$form['caption'] ?? ''` — аналогично.
* Закрыт тег `</a>` — в оригинале его не было (была сломанная разметка).

**Строка 25 — количество результатов:**
```diff
- <?= $form['results_total'] ?>
+ <?= $form['results_total'] ?? 0 ?>
```

**Строка 26 — последний результат:**
```diff
- <?= $form['last_result'] ?>
+ <?= $form['last_result'] ?? '' ?>
```

---

#### Инструкция при установке

При установке FormResults: переименовать `config/*.sample.php` → `*.php`.

Например:
* `config/db.sample.php` → `config/db.php`
* `config/main.sample.php` → `config/main.php`

Без этого модуль не работает.

---

#### Итого по FormResults

| Файл | Правок |
| :--- | :--- |
| `core/src/FormResults.php` | 1 (autoload) |
| `core/templates/forms_list.tpl` | 3 |
| **Итого** | **4** |

При установке через Store: ZIP `FormResults.zip`, alias `FormResults`, категория «Модули».

---

### 4.3. SimpleTube — 2 правки в 2 файлах

**Автор:** Pathologic  
**CHANGELOG:** 4.3  
**Причина правок:** PHP 8.5-совместимость (`??`).

---

#### Файл 1: `assets/plugins/simpletube/lib/controller.class.php`

**Строка 43 — параметры плагина:**
```diff
- $params = array(..., 'forceDownload' => $forceDownload, 'lang'=>$lang, 'ytApiKey'=>$ytApiKey, 'vkAccessToken'=>$vkAccessToken);
+ $params = array(..., 'forceDownload' => $forceDownload ?? '', 'lang' => $lang ?? 'ru', 'ytApiKey' => $ytApiKey ?? '', 'vkAccessToken' => $vkAccessToken ?? '');
```

**Что сделано:**
* `forceDownload ?? ''` — принудительное скачивание (по умолчанию выключено).
* `lang ?? 'ru'` — язык по умолчанию — русский.
* `ytApiKey ?? ''` — ключ YouTube API.
* `vkAccessToken ?? ''` — токен VK.

Все четыре параметра получают безопасные дефолты при отсутствии.

---

#### Файл 2: `assets/snippets/simpletube/lib/SimpleTube/simpletube.class.php`

**Строка 25 — ключ YouTube API:**
```diff
- if (empty($cfg['ytApiKey'])) $cfg['ytApiKey'] = $pluginParams['ytApiKey'];
+ if (empty($cfg['ytApiKey'])) $cfg['ytApiKey'] = $pluginParams['ytApiKey'] ?? '';
```

**Что делает:** если в конфиге сниппета нет `ytApiKey`, берёт из параметров плагина. Если и там нет — пустая строка, не warning.

---

#### Итого по SimpleTube

| Файл | Правок |
| :--- | :--- |
| `lib/controller.class.php` | 4 |
| `lib/SimpleTube/simpletube.class.php` | 1 |
| **Итого** | **5** |

При установке через Store: ZIP `SimpleTube.zip`, alias `SimpleTube`, категория «Плагины».

---

**Конец части 6.**

---

<a id="docs-changelog-changelog-07-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-07.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 7.1: Раздел 4.4–4.5)

### 4.4. evoSearch — 5 правок в 1 файле

**Автор:** Pathologic  
**CHANGELOG:** 4.4  
**Причина правок:** PHP 8.5-совместимость (`??`, `!empty()`).

---

#### Файл: `assets/plugins/evoSearch/plugin.class.php`

**Метод `emptyExcluded`:**
```diff
- if (\$excluded = \$this->modx->config['evoSearch_exclude'])
+ if (\$excluded = (\$this->modx->config['evoSearch_exclude'] ?? ''))
```
**Что делает:** проверяет настройку `evoSearch_exclude` (список исключённых слов).

---

**Метод `makeSQLForSelectWords`:**
```diff
- if (isset(\$this->modx->config['evoSearch_table_prefix']))
+ if (!empty(\$this->modx->config['evoSearch_table_prefix']))
```
**Что делает:** определяет префикс таблиц для SQL-запроса. `isset()` возвращал `true` для пустой строки, `!empty()` — правильнее.

---

**Метод `__construct`:**
```diff
- \$this->cfg = \$modx->config['evoSearch']
+ \$this->cfg = \$modx->config['evoSearch'] ?? []
```
**Что делает:** загружает общий конфиг плагина. Дефолт — пустой массив, чтобы не падало на `foreach`.

---

**Метод `getDicts`:**
```diff
- \$dict = \$this->modx->config['evoSearch_dict']
+ \$dict = \$this->modx->config['evoSearch_dict'] ?? ''
```
**Что делает:** словарь исключений для поиска.

---

**Метод `Words2BaseForm`:**
```diff
- \$excluded = \$this->cfg['excludeWords']
+ \$excluded = \$this->cfg['excludeWords'] ?? ''
```
**Что делает:** список исключённых слов при морфологическом разборе.

---

#### Итого по evoSearch

| Файл | Правок |
| :--- | :--- |
| `plugin.class.php` | 5 |
| **Итого** | **5** |

**При установке через Store:** ZIP `evoSearch.zip`, alias `evoSearch`, категория «Плагины».

**Важно:** evoSearch — бэкенд для живого поиска (Этап 1.2 roadmap).

---

### 4.5. editDocs — 5 групп правок в 2 файлах

**Авторы:** Pathologic + Grinyaha  
**CHANGELOG:** 4.5  
**Причина правок:** PHP 8.5-совместимость + роли + `fputcsv` (PHP 8.4+ требует escape-параметр).

---

#### Файл 1: `assets/lib/MODxAPI/modResource.php`

**Метод `save()` — роли с правом редактирования:**
```diff
- in_array(\$_SESSION['mgrRole'], [1])
+ in_array(\$_SESSION['mgrRole'], [1, 4])
```
**Что делает:** роль `1` — администратор. Роль `4` — редактор. Без этого редактор (роль 4) не мог сохранять документы через editDocs.

---

#### Файл 2: `assets/modules/editdocs/editdocs.class.php`

**Группа 1 — `max_rows ?? 0` (3 места):**
```diff
- \$this->table(\$this->clearEmptyRows(\$sheetData), \$this->params['max_rows'])
+ \$this->table(\$this->clearEmptyRows(\$sheetData), \$this->params['max_rows'] ?? 0)

- \$this->table(\$_SESSION['data'], \$this->params['max_rows'])
+ \$this->table(\$_SESSION['data'], \$this->params['max_rows'] ?? 0)
```
**Что делает:** защита от отсутствия `max_rows` при импорте/экспорте.

---

**Группа 2 — `fputcsv` (4 места):**
```diff
- fputcsv(\$file, \$header, \$dm);
+ fputcsv(\$file, \$header, \$dm, '"', '\\');

- fputcsv(\$file_temp, \$header, \$dm);
+ fputcsv(\$file_temp, \$header, \$dm, '"', '\\');

- fputcsv(\$file, \$import, \$dm);
+ fputcsv(\$file, \$import, \$dm, '"', '\\');

- fputcsv(\$file_temp, \$import_tmp, \$dm);
+ fputcsv(\$file_temp, \$import_tmp, \$dm, '"', '\\');
```
**Что делает:** в PHP 8.4+ параметры `$escape` и `$enclosure` для `fputcsv()` стали обязательными (deprecated warning при отсутствии). Явно указываем `'"'` (кавычка) и `'\\'` (бэкслеш).

---

**Группа 3 — `need_xls` (2 места):**
```diff
- \$out = \$_SESSION['export_start'] . '|' . \$_SESSION['export_total']. '|' . \$_POST['need_xls'] ;
+ \$out = \$_SESSION['export_start'] . '|' . \$_SESSION['export_total'] . '|' . (\$_POST['need_xls'] ?? '') ;

- if(\$_POST['need_xls']==1) {
+ if((\$_POST['need_xls'] ?? 0) == 1) {
```
**Что делает:** защита от отсутствия `need_xls` при экспорте в XLS.

---

**Группа 4 — защита `$_POST` / `$_FILES`:**
```diff
# editDoc()
- \$id = \$_POST['id'];          →  \$id = \$_POST['id'] ?? 0;
- \$data = \$_POST['dat'];       →  \$data = \$_POST['dat'] ?? '';
- \$pole = \$_POST['pole'];      →  \$pole = \$_POST['pole'] ?? '';

# getAllList()
- \$_POST['bigparent']          →  \$_POST['bigparent'] ?? ''
- \$_POST['tree']               →  \$_POST['tree'] ?? ''
- \$_POST['orderas']            →  \$_POST['orderas'] ?? ''

# uploadFile()
- \$_FILES["myfile"]["error"]   →  \$_FILES["myfile"]["error"] ?? 0

# massMove()
- \$_POST['parent1']            →  \$_POST['parent1'] ?? ''
- \$_POST['parent2']            →  \$_POST['parent2'] ?? ''
```
**Что делает:** защита от undefined key в частых точках приёма POST-данных.

---

**Группа 5 — вспомогательная защита:**
```diff
# importReady()
- if (\$_POST['tpl'] != 'file')          →  if ((\$_POST['tpl'] ?? 'file') != 'file')
- \$testing = \$_POST['test'];            →  \$testing = \$_POST['test'] ?? false;

# megaPrepare()
- foreach (\$_POST['sravxls'] as ...)    →  if (!empty(\$_POST['sravxls']) && !empty(\$_POST['sravbd'])) { foreach ... }

# smallPrepare()
- \$_POST['replacement']                 →  \$_POST['replacement'] ?? ''
- \$data[\$_POST['replace']]              →  \$data[\$_POST['replace']] ?? ''

# unpublished()
- \$_POST['unpub']                       →  \$_POST['unpub'] ?? 0

# saveConfig()
- \$params['save_config']                →  \$params['save_config'] ?? ''
- \$params['folder']                     →  \$params['folder'] ?? ''

# treeCategories()
- \$_POST['parimp']                      →  \$_POST['parimp'] ?? 0
```
**Что делает:** защита в редких ветках кода — config, mass-операции, tree.

---

#### Итого по editDocs

| Файл | Правок |
| :--- | :--- |
| `assets/lib/MODxAPI/modResource.php` | 1 |
| `assets/modules/editdocs/editdocs.class.php` | 5 групп (≈20 мест) |
| **Итого** | **21** |

**При установке через Store:** ZIP `editDocs.zip`, alias `editDocs`, категория «Модули».

# 📋 CHANGELOG — VoloLution CMS (Часть 7.2: Раздел 4.6–4.7)

### 4.6. MultiCategories — 2 правки в 1 файле

**Автор:** Pathologic  
**CHANGELOG:** 4.6  
**Причина правок:** PHP 8.5-совместимость (глобальный `\Exception`) + область видимости.

---

#### Файл: `assets/plugins/multicategories/lib/model.php`

```diff
- throw new Exception(...)
+ throw new \Exception(...)

- public \$log;
+ protected \$log;
```

**Что сделано:**

**1. `\Exception`** — в namespace-классе `Exception` ищется в текущем namespace. Если его там нет — Fatal. `\Exception` — глобальный класс PHP, всегда работает.

**2. `protected $log;`** — свойство `$log` должно быть защищённым, а не публичным. Это внутренний логгер класса, наружу его отдавать нельзя.

---

#### Итого по MultiCategories

| Файл | Правок |
| :--- | :--- |
| `lib/model.php` | 2 |
| **Итого** | **2** |

**При установке через Store:** ZIP `MultiCategories.zip`, alias `MultiCategories`, категория «Плагины».

---

### 4.7. WebP Converter — 4 правки (в коде плагина)

**Автор:** Pathologic  
**CHANGELOG:** 4.7  
**Дата правки:** 11.10.2026  
**Причина:** PHP 8.5 падал на `DOMDocument::loadHTML()` при пустом контенте + `HTML-ENTITIES` удалена в PHP 8.4+.

**Переведён из «пакетов без правок» в «патченные»** (было 6 → стало 7).

---

#### Проблема на проде

**Сайт:** `studio-milstein.de`  
**Симптом:** при открытии `/en/home.html`:

```text
Fatal error: Uncaught ValueError: DOMDocument::loadHTML():
Argument #1 (\$source) must not be empty
```

**Причина:** плагин `WebP Converter` на событии `OnWebPagePrerender` пытается парсить `$modx->documentOutput` через `DOMDocument::loadHTML()`. Если контент пустой — PHP 8.5 падает.

Плюс: `mb_convert_encoding($o, 'HTML-ENTITIES', 'UTF-8')` — кодировка `HTML-ENTITIES` удалена в PHP 8.4. Это тоже сломается.

---

#### Файлы с правками

**1. Код плагина в админке** (элемент плагина, не файл библиотеки).

**Где:** Админка → Элементы → Плагины → `WebP Converter` → поле «Код плагина».

**Было:**
```php
\(o = &\)modx->documentOutput;
dom = new DOMDocument();internalErrors = libxml_use_internal_errors(true);
\(dom->loadHTML(mb_convert_encoding(\)o, 'HTML-ENTITIES', 'UTF-8'));
```

**Стало:**
```php
\(o = &\)modx->documentOutput;

if (empty(\$o)) {
    break;
}

dom = new DOMDocument();internalErrors = libxml_use_internal_errors(true);
\(html = mb_encode_numericentity(\)o, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');
dom->loadHTML(html);
```

**Что сделано:**
1. `if (empty($o)) break;` — защита от пустого контента.
2. `mb_convert_encoding(..., 'HTML-ENTITIES', ...)` заменён на `mb_encode_numericentity(...)`. Функция доступна во всех версиях PHP 8.x.
3. Добавлено `libxml_clear_errors()` + восстановление `libxml_use_internal_errors` в конце блока.

**Дополнительно:**
```php
// Было:
if ((strpos(\$_SERVER['HTTP_ACCEPT'], 'image/webp') !== false or strpos(\$_SERVER['HTTP_USER_AGENT'], 'Firefox') !== false) and webpconverter\basic_checks(\$modx)) {

// Стало:
\(accept = \$_SERVER['HTTP_ACCEPT'] ?? '';\)ua     = \$_SERVER['HTTP_USER_AGENT'] ?? '';

if ((strpos(\$accept, 'image/webp') !== false \(\vert{}\vert{}\) strpos(\$ua, 'Firefox') !== false)
    && webpconverter\basic_checks(\$modx)) {
```

**Причина:** `$_SERVER['HTTP_ACCEPT']` может быть не установлен. Прямое обращение — warning в PHP 8.5.

**2. Дескриптор плагина `install/assets/plugins/webpconverter.tpl`** — обновлён, версия 1.0.0 → **1.1.0**. Тело плагина соответствует правкам в админке.

**3. Файл `assets/plugins/webpconverter/plugin.webpconverter.php`** — **не менялся**. Это библиотека функций, там всё корректно.

---

#### Полный код плагина после правки

```php
require_once(MODX_BASE_PATH . 'assets/plugins/webpconverter/plugin.webpconverter.php');

\(e = &\)modx->Event;
switch (\$e->name) {
    case "OnWebPagePrerender":
        if (\$modx->documentObject['contentType'] != 'text/html') {
            break;
        }

        \(accept = \$_SERVER['HTTP_ACCEPT'] ?? '';\)ua     = \$_SERVER['HTTP_USER_AGENT'] ?? '';

        if ((strpos(\$accept, 'image/webp') !== false \(\vert{}\vert{}\) strpos(\$ua, 'Firefox') !== false)
            && webpconverter\basic_checks(\$modx)) {

            \(o = &\)modx->documentOutput;

            if (empty(\$o)) {
                break;
            }

            \(dom = new DOMDocument();\)internalErrors = libxml_use_internal_errors(true);

            \(html = mb_encode_numericentity(\)o, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');
            dom->loadHTML(html);

            foreach (dom->getElementsByTagName('img') as node) {
                webpconverter\serve_node(\$node, 'src', modx, debug);
            }
            foreach (dom->getElementsByTagName('video') as node) {
                webpconverter\serve_node(\$node, 'poster', modx, debug);
            }
            foreach (dom->getElementsByTagName('source') as node) {
                webpconverter\serve_node(\$node, 'srcset', modx, debug);
            }

            html = dom->saveHTML();

            if (\$html !== false) {
                \(o = html_entity_decode(\)html);
            }

            libxml_clear_errors();
            libxml_use_internal_errors(\$internalErrors);
        }
        break;
    default :
        return;
        break;
}
```
# 📋 CHANGELOG — VoloLution CMS (Часть 7.3: Раздел 4.7 окончание + 4.8–4.9)

#### Где применено

| Копия | Что |
| :--- | :--- |
| Прод `studio-milstein.de` | Код плагина в админке — заменён |
| Рабочая `C:\laragon\www\vol.test\` | Код плагина в админке — заменить, дескриптор `install/assets/plugins/webpconverter.tpl` — заменить |
| Дистрибутив `D:\VoloLution-CMS-1.4.37\` | Дескриптор `install/assets/plugins/webpconverter.tpl` — заменить |
| Форк (после создания) | Оба файла — коммит |

---

#### Что проверено

* ✅ `/en/home.html` — открывается без Fatal error.
* ✅ `/de/studio.html` — открывается.
* ✅ Изображения на страницах конвертируются в WebP (если браузер поддерживает).
* ✅ PHP `error_log` — без ошибок `DOMDocument::loadHTML()`.

---

#### Итого по WebP Converter

| Файл | Правок |
| :--- | :--- |
| Код плагина (админка) | 4 |
| `install/assets/plugins/webpconverter.tpl` | 1 (версия, тело) |
| **Итого** | **5** |

**При установке через Store:** ZIP `webP.zip`, alias `webP`, категория «Плагины».

**Версия дескриптора:** 1.0.0 → **1.1.0**.

---

### 4.8. Сводная таблица патченных пакетов (обновлено 12.11.2026)

| # | Пакет | Файлов | Правок | CHANGELOG |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **MultiTV** | 2 | 11 | 4.1 |
| 2 | **FormResults** | 2 | 4 | 4.2 |
| 3 | **SimpleTube** | 2 | 5 | 4.3 |
| 4 | **evoSearch** | 1 | 5 | 4.4 |
| 5 | **editDocs** | 2 | 21 | 4.5 |
| 6 | **MultiCategories** | 1 | 2 | 4.6 |
| 7 | **WebP Converter** | 2 | 5 | 4.7 |
| 8 | **FormLister** | 1 | 1 | 4.8 |
| 9 | **SimpleGallery** | 1 | 1 | 4.9 |
| **Всего** | **9 пакетов** | **14 файлов** | **55 правок** | — |

---

### 4.9. SimpleGallery — патч установщика (12.11.2026)

**Автор:** Pathologic  
**CHANGELOG:** 4.9  
**Причина правок:** MySQL 8+ (strict mode). Установщик не создавал таблицу `sg_images` из-за `ENGINE=MyISAM` и `NOT NULL` у `TEXT`/`datetime`. MySQL отклонял запрос, установщик молчал.

**Файл:**
* `assets/plugins/simplegallery/lib/plugin.class.php` — метод `createTable()`:
  * `ENGINE=MyISAM` заменён на `ENGINE=InnoDB DEFAULT CHARSET=utf8`.
  * Убраны `NOT NULL` у полей `sg_image`, `sg_description`, `sg_properties`, `sg_add` (тип `TEXT`) и `sg_createdon` (тип `datetime`).

**ZIP:** `packages/SimpleGallery.zip` обновлён (12.11.2026).  
**При установке через Store:** ZIP `SimpleGallery.zip`, alias `SimpleGallery`, категория «Плагины».

---

**Конец части 7.**

---

<a id="docs-changelog-changelog-08-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-08.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 8 из 14: Раздел 5–7)

## РАЗДЕЛ 5. ПАКЕТЫ БЕЗ ПРАВОК (7)

Эти пакеты установлены и работают **без правок** — ни в ядре, ни в самом пакете.

| # | Пакет | Тип | Назначение |
| :--- | :--- | :--- | :--- |
| 1 | DocLister | сниппет | Универсальный вывод документов |
| 2 | EvoBabel | плагин | Мультиязычность |
| 3 | evoFileManagerDialog | плагин | Диалог файлового менеджера |
| 4 | FirstChildRedirect | сниппет | Редирект родителя на первого потомка |
| 5 | MonthDate | сниппет | Вывод даты по-русски |
| 6 | DLSiblings | сниппет | Вывод соседних документов (prev/next) |
| 7 | phpThumb | библиотека | Обработка изображений |

**Всего:** 7 пакетов. Все — из репозитория `https://github.com`.

**Изменения:**
* **WebP Converter (11.10.2026):** переведён в патченные (PHP 8.5 fix).
* **FormLister (13.10.2026):** переведён в патченные (PHP 8.4+ `idn_to_ascii`).
* **SimpleGallery (12.11.2026):** переведён в патченные (MySQL 8+ strict mode).

### 5.1. Проблема SimpleGallery на проде — 10.10.2026

**Сайт:** `studio-milstein.de`  
**Симптом:** при удалении ресурса в админке:

```sql
Table 'dbs16208630.eh2v_sg_images' doesn't exist
SQL > DELETE FROM dbs16208630.eh2v_sg_images WHERE sg_rid IN (1)
```

**Причина:** при установке SimpleGallery на хостинге не создалась таблица `sg_images`. Установщик пакета не выполнил SQL — точная причина не выяснена (права БД, версия MySQL, синтаксис).

**Временное решение (применено):** таблица создана вручную SQL-запросом.

**Стратегическое решение:** **SchemaGuard** — плагин на `OnManagerPageInit`, проверяет и создаёт отсутствующие таблицы сторонних пакетов. Пакеты сторонних авторов (Pathologic, Grinyaha и т.д.) **не патчим** — сторож работает снаружи. См. `docs/roadmap.md`, этап 0.3.

### 5.2. SimpleGallery и CSRF-JS — 11.10.2026

**Симптом:** при открытии вкладки «Галерея» в форме документа:

```text
Server-Fehler: 0
InvalidStateError: Failed to execute 'setRequestHeader' on 'XMLHttpRequest':
The object's state must be OPENED.
```

**Причина:** сломанный CSRF-JS-блок в `header.inc.php` (см. `CHANGELOG-19`). Два блока перехватывали XHR; второй вызывал `setRequestHeader` в `open` до `origOpen.apply()`.

**Решение:** блоки объединены в один, `setRequestHeader` вызывается в `send`. См. раздел 19.

**Важно:** это не проблема SimpleGallery — это была наша проблема.

---

## РАЗДЕЛ 6. ОКРУЖЕНИЕ

| Параметр | Значение |
| :--- | :--- |
| **ОС** | Windows |
| **Среда** | Laragon |
| **PHP** | 8.5.10 |
| **MySQL** | 8.0.30 (Laragon 6 не поддерживает 8.4) |
| **Веб-сервер** | nginx |
| **Конфиг nginx** | `C:\laragon\etc\nginx\sites-enabled\vol.test.conf` |
| **Локальный сайт** | `https://vol.test` |
| **Локальная БД** | `vol`, префикс `gyl8_` |
| **Прод** | `studio-milstein.de` |
| **Прод БД** | `dbs16208630`, префикс `eh2v_` |

**Про strict mode:** предупреждение в installer не блокирует установку.

---

## РАЗДЕЛ 7. СТРУКТУРА ПРОЕКТА

### 7.1. Вспомогательные папки (локально)
```text
_my_extras/
├── core/
├── optional/
├── custom/
└── legacy/

_my_patches/
├── README.md
└── CHANGELOG.md
```

### 7.2. Репозиторий на GitHub
```text
https://github.com
├── packages/        ← каталог Store (catalog.json + 16 ZIP)
├── extras-module/   ← собственные модули (план)
└── dist/            ← готовые сборки (план)
```

### 7.3. После форка (целевая структура)
```text
vololution/          ← форк evolution/evolution
├── src/             ← НОВОЕ: PSR-4 код, namespace Vololution
├── manager/         ← ядро Evo
├── assets/          ← extras, модули, сниппеты
├── install/         ← установщик
├── docs/            ← документация
│   ├── context/     ← 19 частей CONTEXT + индекс
│   ├── patches-manifest.md
│   ├── roadmap.md
│   ├── CE-community.md
│   └── seoVolo-guide.md
├── packages/        ← каталог Store
├── vendor/          ← composer (в .gitignore)
├── composer.json    ← НОВОЕ
├── .gitignore       ← НОВОЕ / расширенное
├── CHANGELOG.md
├── CONTEXT.md       ← индекс на 19 частей
└── README.md
```

### 7.4. Три копии проекта

| Копия | Путь | Назначение |
| :--- | :--- | :--- |
| **Рабочая** | `C:\laragon\www\vol.test\` | Тестирование, эксперименты |
| **Эталон (дистрибутив)** | `D:\VoloLution-CMS-1.4.37\` | Готовый дистрибутив для развёртывания |
| **Форк на GitHub** | `https://github.com` | Источник истины (план) |

**ВАЖНО:** пользователь правит **в двух локальных местах + форке.** Когда выдаёшь файл — указывай пути в обоих или уточняй.

---

**Конец части 8.**

---

<a id="docs-changelog-changelog-09-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-09.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 9 из 14: Раздел 8–9)

## РАЗДЕЛ 8. ROADMAP

**Краткая сводка.** Актуальный roadmap — в `docs/roadmap.md` (обновлён под форк-модель 10.10.2026).

| Этап | Что |
| :--- | :--- |
| **Этап 0** | Форк и инфраструктура (🟡 в работе) |
| **Этап 1** | SEO + живой поиск |
| **Этап 3** | Социальный слой |
| **Этап 5** | Магазин |
| **Этап 6** | Долгосрочные (мультисайт, мультиязычность) |
| **Этап 7** | Инфраструктура (бэкап, PDO, установщик, CSRF, Store) |

### 8.1. Этап 0 — Форк (новый, добавлен 10.10.2026)

* 0.1 Форк на GitHub — 🟡 началось.
* 0.2 Инфраструктура (`composer.json`, `src/`, `.gitignore`) — ⬜.
* 0.3 SchemaGuard — плагин-сторож для таблиц пакетов — ⬜.

### 8.2. Этап 1 — SEO + живой поиск

* 1.1 SEO-пакет seoVolo — ✅ выполнено 09.10.2026.
* 1.2 Живой поиск (AJAX autocomplete) — ⬜ следующая задача.

### 8.3. Этап 3 — Социальный слой

* 3.1 Комментарии — ⬜.
* 3.2 Авторизация — ⬜.

### 8.4. Этап 5 — Магазин

* Каталог, корзина, оформление, платёжки, доставка — ⬜.
* **Философия:** классические формы, без AJAX-first. Корзина в сессии, оформление POST + redirect.

### 8.5. Этап 6 — Долгосрочные

* 6.1 Мультисайтовость — ⬜.
* 6.2 Мультиязычность (расширение EvoBabel) — ⬜.

### 8.6. Этап 7 — Инфраструктура

* 7.1 Модуль бэкапа — ⬜.
* 7.2 PDO-адаптер — ⬜ (два слоя: старый DBAPI + новый PDO в `src/Database/`).
* 7.3 Свой установщик — ⬜.
* 7.4 CSRF-дыры — 🟡 в работе (задачи A, B, C; D закрыта 11.10.2026).
* 7.5 Свой Extras-Store — ✅ выполнено.
* 7.6 Отвязка от обновлений Evo — ✅ выполнено (частично; в форк-модели — выборочный мерж).
* 7.7 CLI-скрипт для патчей — ❌ отменён (не нужен в форк-модели, есть `git merge`).

---

## РАЗДЕЛ 9. ТЕХДОЛГ

### 9.1. CSRF — 4 задачи

| # | Задача | Статус |
| :--- | :--- | :--- |
| **A** | Ротация токенов на login/logout (4 точки) | ⬜ |
| **B** | Origin / Referer check в `checkCsrfToken()` | ⬜ |
| **C** | Защита connector'ов модулей (Store, MultiTV, evoSearch, editDocs) | ⬜ |
| **D** | Убрать дублирование JS в `header.inc.php` | ✅ **ВЫПОЛНЕНО 11.10.2026** |

#### Задача A — Ротация токенов на login/logout

**Где вызывать `clearCsrfTokens()` (4 точки):**

1. `manager/includes/accesscontrol.inc.php` — при успешном логине менеджера.
2. `manager/processors/logout.processor.php` — при логауте менеджера.
3. `manager/includes/accesscontrol-not-mgr.inc.php` — при логине web-пользователя.
4. Плагин web-логаута — при выходе web-пользователя.

**Что вставить в каждую точку:**
```php
if (function_exists('clearCsrfTokens')) {
    clearCsrfTokens();
}
```

**Критерий готовности:**
* После logout старый токен → 403.
* После login — новый токен в meta-теге.

---

#### Задача B — Origin / Referer check

**Где:** `install/config.inc.tpl`, функция `checkCsrfToken()`, перед `header('HTTP/1.1 403 Forbidden');`.

**Что вставить:**
```php
$origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
if ($origin !== '') {
    $siteUrl = defined('MODX_SITE_URL') ? MODX_SITE_URL : '';
    if ($siteUrl && strpos($origin, $siteUrl) !== 0) {
        if (isset($GLOBALS['modx']) && is_numeric($userId)) {
            $GLOBALS['modx']->logEvent(0, 3, 'CSRF origin mismatch: ' . $origin, 'CSRF Origin Failed');
        }
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Invalid origin.');
    }
}
```

**Критерий готовности:** POST с чужого Origin → 403 + запись в Event Log.

**Тонкость:** если `$origin` пуст (запрос не из браузера, например curl) — проверку пропускаем. Это by design — не блокировать CLI-инструменты.

---

#### Задача C — Защита connector'ов модулей

**Где искать connector'ы:**
* `assets/modules/store/` — `connector.php`, `ajax.php`, `action.php`
* `assets/tvs/multitv/` — `connector.php`, `ajax.php`
* `assets/plugins/evoSearch/` — `ajax.php`, `controller.php`
* `assets/modules/editdocs/` — `ajax.php`, `connector.php`

**Подход (вариант B — общий guard-класс):**

Создать `assets/lib/csrf/CsrfGuard.php`:
```php
<?php
if (!function_exists('csrfGuardCheck')) {
    function csrfGuardCheck() {
        if (!function_exists('validateCsrfToken')) {
            require_once MODX_MANAGER_PATH . 'includes/config.inc.php';
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        if (!validateCsrfToken()) {
            header('HTTP/1.1 403 Forbidden');
            exit('Invalid CSRF token.');
        }
    }
}
```

В каждом connector в начало:
```php
require_once MODX_BASE_PATH . 'assets/lib/csrf/CsrfGuard.php';
csrfGuardCheck();
```

**Прокинуть токен в JS connector'ов:**
* Подключить `csrfTokenMeta()` в HTML-обёртку.
* Скопировать JS-перехват из `header.inc.php` (см. раздел 19).

**Критерий готовности:**
* Установка пакета через Store работает.
* Запрос без токена → 403.

---

#### Задача D — ✅ ВЫПОЛНЕНО 11.10.2026

См. `CHANGELOG-19`.

---

### 9.2. Пакеты

**Остались места без `??`, не падают:**
* `editdocs.class.php` — несколько мест.
* `save_content.processor.php`, строка 614 — `\$use_udperms` без `??`. Warning был один раз.

Не критично. Правим по факту.

---

**Конец части 9.**

---

<a id="docs-changelog-changelog-10-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-10.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 10 из 14: Раздел 10–13)

## РАЗДЕЛ 10. РЕЗУЛЬТАТЫ ТЕСТИРОВАНИЯ

### 10.1. Основной прогон — 07.10.2026

**Сайт:** `vol.test` | **БД:** `vol`, префикс `gyl8_` | **PHP:** 8.5.10

| # | Тест | Результат |
| :--- | :--- | :--- |
| 1 | Сохранение документа | ✅ |
| 2 | Сохранение шаблона | ✅ |
| 3 | Сохранение TV | ✅ |
| 4 | Сохранение конфигурации | ✅ |
| 5 | Logout / login | ✅ |
| 6 | TinyMCE4 | ✅ |
| 7 | CodeMirror | ✅ |
| 8 | Установка всех 14 пакетов | ✅ |
| 9 | CSRF-403 на битом токене | ✅ |
| 10 | Лог ошибок | ✅ чист |

### 10.2. SEO-пакет — 09.10.2026

| # | Тест | Результат |
| :--- | :--- | :--- |
| 1 | Вкладка SEO в форме документа | ✅ |
| 2 | Все 11 TV | ✅ |
| 3 | Title генерируется | ✅ |
| 4 | Description с обрезкой | ✅ |
| 5 | Canonical | ✅ |
| 6 | Open Graph | ✅ |
| 7 | Twitter Cards | ✅ |
| 8 | Schema.org JSON-LD | ✅ |
| 9 | `robots` не выводится при `index, follow` | ✅ |
| 10 | Модуль `seoVolo Settings` работает | ✅ |
| 11 | Настройки `seo_*` создаются автоматически | ✅ |
| 12 | PHP `error_log` — пусто | ✅ |

**Не проверено:**
* ⬜ Индикатор длины description
* ⬜ Hreflang на мультиязычном сайте
* ⬜ Schema.org Article / Product / FAQPage

### 10.3. Store — 07.10.2026

**Проверено:**
* ✅ Подключение модуля через `site_modules`
* ✅ Загрузка каталога через `api.php` с GitHub
* ✅ Категории: Сниппеты 7, Плагины 6, Модули 2
* ✅ Поиск по названию
* ✅ Переключение вида: список / 2 колонки / 3 колонки
* ✅ Установка MonthDate (сниппет)
* ✅ Установка DLSiblings (сниппет)
* ✅ Установка SimpleGallery (плагин)
* ✅ Определение установленных пакетов
* ✅ Кнопка «Переустановить» появляется после установки
* ✅ PHP `error_log` — пусто

**Не проверено:**
* ⬜ Установка остальных 13 пакетов
* ⬜ Мультиязычные описания (переключение языка Evo)
* ⬜ Установка MultiTV
* ⬜ Установка editDocs
* ⬜ Установка из локального ZIP через сайдбар

### 10.4. SimpleGallery на проде — 11.10.2026

| # | Тест | Результат |
| :--- | :--- | :--- |
| 1 | Вкладка «Галерея» открывается | ✅ |
| 2 | Загрузка изображения через SimpleGallery | ✅ |
| 3 | Системная конфигурация — сохраняется | ✅ |
| 4 | Сохранение документа | ✅ |
| 5 | Console браузера — нет `InvalidStateError` | ✅ |

После исправления CSRF-JS в `header.inc.php` (см. раздел 19).

---

## РАЗДЕЛ 11. ФИЛОСОФИЯ ПРОЕКТА

**Обновлено 10.10.2026:** проект переходит на модель **форка**. См. раздел 18.

### 11.1. Что такое VoloLution CMS
```text
Форк Evolution CMS 1.4.37 (CE)
  + 13 пропатченных файлов ядра
  + CSRF-защита и безопасные сессии
  + 6 пропатченных пакетов
  + 10 проверенных пакетов без правок
  + SEO-пакет seoVolo (собственная разработка)
  + Свой Extras-Store
= рабочая CMS под PHP 8.5
```

### 11.2. Принципы

1. **Эволюция, не революция.** Постепенная модернизация, работающая система не ломается.
2. **Глубина там, где нужно.** CSRF и безопасность — правим ядро. Остальное — точечно.
3. **Свои дополнения — сразу на PHP 8.5.** Не тащим legacy.
4. **Документируем каждый патч.** `CHANGELOG.md` + `docs/patches-manifest.md`.
5. **Плагины и сниппеты — где можно, ядро — где нужно.**
6. **Простота Evo для разработчика сохраняется.** Без Laravel, Twig, Blade, SPA, AJAX-first.
7. **Обратная совместимость с extras — критична.**
8. **Классические формы по умолчанию.** AJAX — только там, где без него нельзя.

---

## РАЗДЕЛ 12. CE-ЭКОСИСТЕМА

### 12.1. Ядро (апстрим)

| Параметр | Значение |
| :--- | :--- |
| **Репозиторий** | `https://github.com` |
| **Последний известный релиз** | CE 1.4.37 — 13.11.2025 |
| **Официальная 1.4 (`evo.im`)** | Только security fixes, заморожена |
| **Ветка CE 1.4.x** | Активно развивается сообществом |

### 12.2. Сообщество

| Ресурс | Ссылка | Назначение |
| :--- | :--- | :--- |
| **Telegram** | `@evo_cms` | Оперативная помощь, обсуждения |
| **Форум** | `community.evocms.ru` | Долгие обсуждения, гайды |
| **Русскоязычный ресурс** | `evocms.ru` | Новости, документация |

### 12.3. Разработчики

**Pathologic:**
* Пакеты: DocLister, FormLister, MultiCategories, editDocs (соавтор), SimpleGallery, SimpleTube, evoSearch, DLSiblings, MonthDate, phpThumb, WebP Converter.
* GitHub: `https://github.com`

**Grinyaha:**
* Пакеты: editDocs.
* GitHub: `https://github.com`
* Документация: `editdocs.grishin.net`

### 12.4. Мониторинг безопасности

**Источники:**
* `https://github.com` — официальные патчи.
* Базы CVE: `opencve.io`, `attackerkb.com`.
* Релизы CE: `https://github.com`.

**Частота проверки:** раз в месяц.

### 12.5. План реагирования на уязвимость

1. Проверить релизы CE — возможно, уже выпущено исправление.
2. Проверить коммиты в `evocms-community/evolution` — возможно, фикс без релиза.
3. Спросить в Telegram `@evo_cms`.
4. Мерж патча в форк — отдельная ветка, тест на `vol.test`.
5. Зафиксировать в `CHANGELOG.md`.

---

## РАЗДЕЛ 13. СЛЕДУЮЩИЕ ШАГИ (архив)

Этот раздел — **архивный**. Актуальные шаги — в `docs/roadmap.md` и в разделе 17 (следующие шаги — актуально).

### 13.1. Что было запланировано (07.10.2026) и статус

| # | Задача | Статус |
| :--- | :--- | :--- |
| 1 | Создать `docs/roadmap.md` и `docs/CE-community.md` на GitHub | ✅ |
| 2 | Свой Extras-модуль (отвязка от `extras.evo.im`) | ✅ |
| 3 | Отвязка от обновлений Evo | ✅ (частично, в форк-модели — выборочный мерж) |
| 4 | Закрытие CSRF-дыр (раздел 9.1) | 🟡 в работе (задачи A, B, C; D закрыта) |
| 5 | Этап 1 — SEO, живой поиск | 🟡 SEO ✅, живой поиск ⬜ |

### 13.2. Что добавилось позже

* **09.10.2026:** SEO-пакет `seoVolo` выполнен.
* **09.10.2026:** Патчи корневого `install/` (раздел 16).
* **10.10.2026:** Смена концепции на форк (раздел 18).
* **11.10.2026:** Исправление CSRF-JS в `header.inc.php` (раздел 19).

---

**Конец части 10.**

---

<a id="docs-changelog-changelog-11-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-11.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 11.1: Раздел 14.1–14.3)

## РАЗДЕЛ 14. СВОЙ EXTRAS-STORE — ОТВЯЗКА ОТ EVO.IM

**Статус:** ✅ выполнено (07.10.2026).  
**Авторы оригинала:** Bumkaka & Dmi3yy.  
**Модифицировано:** VoloLution CMS.

### 14.1. Цель и результат

**Заменить источник каталога пакетов:**

| Было | Стало |
| :--- | :--- |
| `extras.evo.im` | `https://github.com` |
| `extras.evocms.ru` | то же |

**Убрать наследие `evo.im`:**
* Fancybox (модальное окно установки)
* Логин
* Self-update
* Чёрный список пакетов
* Декоративные картинки MODX
* Сравнение версий

**Сохранить:**
* UI оригинального Store
* AJAX-установку пакетов

---

### 14.2. Репозиторий пакетов

* **GitHub:** `https://github.com`
* **Папка:** `/packages/`
* **Файл каталога:** `/packages/catalog.json`

**16 ZIP с именами `<alias>.zip`:**

`DLSiblings.zip`, `DocLister.zip`, `FirstChildRedirect.zip`, `FormLister.zip`, `FormResults.zip`, `MonthDate.zip`, `MultiCategories.zip`, `SimpleGallery.zip`, `SimpleTube.zip`, `editDocs.zip`, `evoBabel.zip`, `evoFileManagerDialog.zip`, `evoSearch.zip`, `multiTV.zip`, `phpThumb.zip`, `webP.zip`

Все переименованы из исходных имён вида `DocLister-master.zip`, `FormLister-1.21.2.zip`, `evobabel-0.2-master.zip` в единый lowercase-формат.

**Распределение по категориям:**

| Категория | Пакеты |
| :--- | :--- |
| **Сниппеты** | DocLister, FormLister, DLSiblings, MonthDate, FirstChildRedirect |
| **Плагины** | SimpleGallery, SimpleTube, evoSearch, EvoBabel, evoFileManagerDialog, WebP Converter, MultiCategories |
| **TV** | MultiTV |
| **Модули** | FormResults, editDocs |
| **Библиотеки** | phpThumb |

**Поле `name_in_modx`** — там, где имя в БД отличается от `name`:
* `multiTV` → `"multiTV"`
* `phpthumb` → `"phpthumb"`
* `evoBabel` → `"evoBabel"`

---

### 14.3. Правки `core.php`

**Файл:** `assets/modules/store/core.php`

#### 14.3.1. Версия модуля
```diff
- \$version = "0.1.3";
+ \$version = "1.0.0";
```

#### 14.3.2. Удалён fallback на `extras.evo.im`

**Было (в `case 'install'`):**
```php
\(url = "http://evo.im".id;
```

**Стало:**
```php
\$Store->errors[] = 'URL пакета не передан (file is empty)';
\$Store->quit();
```

#### 14.3.3. Класс `Store` — свойство `errors`

**Было:**
```php
class Store {
    public \$lang;
    public \$language;
}
```

**Стало:**
```php
class Store {
    public \$lang;
    public \$language;
    public \$errors = [];
}
```
**Причина:** динамическое свойство `$Store->errors[]` в PHP 8.2+ вызывает deprecated warning. Объявляем явно.

#### 14.3.4. Метод `downloadFile()` — переписан

**Изменения:**
* `fopen($url, "rb")` → `@fopen(...)` — без warning при ошибке.
* Добавлена проверка `$newf` после `fopen` (было — без проверки).
* Добавлен `curl_close($ch)` — закрытие ресурса.
* `catch (Exception $e)` → `catch (\Exception $e)` — глобальный класс.
* Понятные тексты ошибок.

#### 14.3.5. Обнаружение установленных пакетов

**Было (в `default` case):**
```php
while (\(row = \$modx->db->GetRow(\$result)) {\)PACK[\(value][\)row['name']] = \(Store->get_version(\)row['description']);
}
```

**Стало:**
```php
while (\(row = \$modx->db->GetRow(\$result)) {\)PACK[\(value][\)row['name']] = '1';
}
```
**Причина:** `get_version()` искал `<strong>версию</strong>` в описании, но в большинстве `.tpl`-пакетов тега `<strong>` нет. Store считал такие пакеты «не установленными». Теперь проверка только по факту наличия имени в БД.

#### 14.3.6. Прочие мелкие правки
* `$_POST['res'] ?? ''` в `case 'saveuser'`
* `$_SESSION['mgrEmail'] ?? ''` в `default` case
* `$dir = ''` + проверка «Пустой архив» в блоке `install`
* `catch (\Exception $e)` — глобальный класс везде

#### 14.3.7. Функция `get_version()` — оставлена, но не вызывается
```php
function get_version(\$text) {
    preg_match('/<strong>(.*)<\/strong>/s', \$text, \$match);
    return isset(\$match[1]) ? \$match[1] : '';
}
```
Можно удалить в следующей итерации.

# 📋 CHANGELOG — VoloLution CMS (Часть 11.2: Раздел 14.4–14.5)

### 14.4. Новый файл `api.php`

**Путь:** `assets/modules/store/api.php`  
**Размер:** ~140 строк

**Назначение:** прокси каталога. Читает `catalog.json` с GitHub, отдаёт в формате, ожидаемом `store.js`.

#### 14.4.1. Инициализация MODX
```php
define('MODX_API_MODE', true);
define('IN_MANAGER_MODE', true);
include_once(__DIR__ . '/../../../index.php');
\$modx->db->connect();
if (empty(\$modx->config)) {
    \$modx->getSettings();
}
```
**Критично:** файл вне папки `manager/`, без этого `$modx` и `$_SESSION` недоступны.

#### 14.4.2. Проверки доступа
```php
if (!isset(\$_SESSION['mgrValidated'])) {
    header('HTTP/1.1 403 Forbidden');
    die('No access');
}
if (!\$modx->hasPermission('exec_module')) {
    header('HTTP/1.1 403 Forbidden');
    die('No access');
}
```

#### 14.4.3. Константы URL
```php
\$CATALOG_URL = 'https://githubusercontent.com';
\$BASE_URL    = 'https://github.com';
```

#### 14.4.4. Заглушки для неиспользуемых эндпоинтов
```php
\$stubs = [
    'login'        => ['result' => false],
    'verifyuser'   => ['result' => false],
    'logout'       => ['result' => true],
    'download'     => ['result' => true],
    'saveuser'     => ['result' => true],
    'exituser'     => ['result' => true],
    'get_own_list' => [],
    'get_category' => [],
    'get_list'     => [],
];
```
`store.js` иногда зовёт эти методы. Возвращаем пустые ответы вместо 404.

#### 14.4.5. Маппинг категорий
```php
\$catToType = [
    'snippets' => 'snippet',
    'plugins'  => 'plugin',
    'modules'  => 'module',
    'tvs'      => 'snippet',
    'lib'      => 'snippet',
];
```
UI знает только три типа: `snippet` / `plugin` / `module`. MultiTV (`tvs`) и phpThumb (`lib`) идут в сниппеты.

#### 14.4.6. Определение языка
```php
\$mgrLang = substr(\$modx->config['manager_language'] ?? 'english', 0, 2);
if (\$mgrLang !== 'ru') \$mgrLang = 'en';
```
Описание пакета — объект `{ru, en}`. Выбор по языку менеджера.

#### 14.4.7. Формат пакета для `store.js`
```php
[
    'id'           => alias,
    'cid'          => alias,
    'title'        => name,
    'description'  => строка (по языку),
    'type'         => snippet|plugin|module,
    'name_in_modx' => name_in_modx или name,
    'version'      => version,
    'date'         => updated из каталога,
    'author'       => author,
    'downloads'    => '0',
    'image'        => '',
    'url'          => ['fieldValue' => [[file, version, date]]],
    'cls'          => 'pack_install',
]
```

---

### 14.5. Правки `template/main.html`

**Файл:** `assets/modules/store/template/main.html`

#### 14.5.1. Удалено в `<head>`
* `<meta name="keywords" content="jquery,ui,easy,...">`
* `<meta name="description" content="easyui help you...">`
* Закомментированный `<link>` на `store.css`
* `<link rel="stylesheet" href=".../fancybox/jquery.fancybox.css">`
* `<script src=".../fancybox/jquery.mousewheel-3.0.6.pack.js">`
* `<script src=".../fancybox/jquery.fancybox.pack.js">`

#### 14.5.2. Изменено в `<head>`
```diff
- <title>Evolution CMS Store</title>
+ <title>VoloLution Store</title>
```

#### 14.5.3. Добавлено в `<head>`
```html
<script>window.STORE_API = '[+site_url+]assets/modules/store/api.php';</script>
```
Между `jquery.min.js` и `store.js`.

#### 14.5.4. Удалено в `<body>`
* `<div id="actions">` — блок self-update
* `<div class="box mh" id="login">` — форма логина
* `<div class="box mh logined">` — блок своего репозитория
* `<div class="box">` с Copyright Bumkaka & Dmi3yy
* `<div class="item_header">` — сортировка

#### 14.5.5. Закомментировано в `<body>`
```html
<!-- ========== FAQ (ОТКЛЮЧЕНО) ==========
<div class="box">
    <h4>FAQ:</h4>
    <ul>[+faq+]</ul>
</div>
========== /FAQ ========== -->
```

#### 14.5.6. Удалено в скрытом блоке `.tpl`
* `<textarea name="hash">[+hash+]</textarea>`
* `<div id="tpl_category2">` — для своего репозитория
* `<div id="tpl_cart">` — для репозитория

#### 14.5.7. Переписан `#tpl_list`

**Было:**
```html
<div class="col-sm-4 catalog_item %cls%">
    <div class="item_content">
        <div class="info_block">
            <div id="catalog_img" class="catalog_thumb">
                <span class="typesbadge">%type%</span>
                <img class="img-fluid" src="" alt="">
            </div>
            ...
            <div class="info_extras">
                <button ... onclick="window.parent.modx.popup({...})">
                    <i class="fa fa-info"></i> more
                </button>
            </div>
            <div class="install_extras">
                <a class="item-install">...</a>
                <a class="item-reinstall">...</a>
                <a class="item-update">...</a> [upd]
                <select name="link"></select>
            </div>
        </div>
        <div class="info"> версия и загрузки </div>
        ...
```

**Стало:**
```html
<div class="col-sm-4 catalog_item %cls% type-%type%">
    <div class="item_content">
        <div class="info_block">
            <div id="catalog_img" class="catalog_thumb">
                <span class="typesbadge">%type%</span>
            </div>
            <div class="catalog_info">
                <h3>%title%</h3>
                <span class="descript">%description%</span>
                <div class="extra-meta">
                    <span class="meta-item"><i class="fa fa-tag"></i> %version%</span>
                    <span class="meta-item"><i class="fa fa-user"></i> %author%</span>
                    <span class="meta-item"><i class="fa fa-clock-o"></i> %date%</span>
                </div>
                <div class="install_extras">
                    <a class="item-install">...</a>
                    <a class="item-reinstall">...</a>
                    <select name="link"></select>
                </div>
            </div>
        </div>
        ...
    </div>
</div>
```

**Отличия:**
* ➕ Класс `type-%type%` на корневом `div` (для CSS-иконок).
* ➕ `.extra-meta` с тремя иконками внутри карточки.
* ➖ `<img class="img-fluid">`
* ➖ `.info_extras` с кнопкой «more»
* ➖ Кнопка `item-update`
* ➖ Отдельный блок `.info` внизу карточки

# 📋 CHANGELOG — VoloLution CMS (Часть 11.3: Раздел 14.6–14.7)

### 14.6. Правки `js/store.js`

**Файл:** `assets/modules/store/js/store.js`

#### 14.6.1. Удалено полностью (~150 строк)
* `var blockedPackages = [...]` (~40 строк) — чёрный список.
* `var packageDescriptions = {...}` (~100 строк) — описания.
* `function getLocalizedDescription(title, defaultDescription)` — выбор языка.
* `function filterBlocked(data)` — фильтрация заблокированных.

#### 14.6.2. Удалены методы `store`
* `store.update()` — self-update
* `store.verifyUser()` — логин
* `store.showUserForms()` — логин
* `store.logout()` — логин
* `store.login()` — логин
* `store.get_category()`
* `store.get_list()`
* `store.get_own_list()`
* `store.updateUserPack()`
* `store.updateUserCategory()`

#### 14.6.3. Удалены свойства `store`
* `categories: {}` — не использовалось
* `catalog: null` — не использовалось

#### 14.6.4. Изменён `store.extend()`

**Было:**
```javascript
extend:function(obj1){
    hash = '';
    if ($('[name="hash"]').val() != '') {
        res = eval('('+$('[name="hash"]').val()+')');
        hash = res.hash;
    }
    param = { hash:hash, lang:$('[name="language"]').val() };
    return $.extend(obj1,param);
},
```

**Стало:**
```javascript
extend: function(obj1) {
    param = { lang: $('[name="language"]').val() };
    return $.extend(obj1, param);
},
```
Убран `eval()` и `hash` — наследие авторизации.

#### 14.6.5. Изменён `store.query()`

**Было:**
```javascript
url:'https://evocms.ru' + action,
```

**Стало:**
```javascript
url: window.STORE_API + '?get=' + action,
```

#### 14.6.6. Удалены вызовы `filterBlocked()`

**Было (в `store.init`):**
```javascript
if (data.allcategory) {
    $.each(data.allcategory, function(catId, packages) {
        data.allcategory[catId] = filterBlocked(packages);
    });
}
```
**Стало:** блок удалён.

**Было (в `store.query` success):**
```javascript
data = filterBlocked(data);
callback(data);
```

**Стало:**
```javascript
callback(data);
```

#### 14.6.7. Упрощён `store.install()`
Удалена ветка для «package» (установка через fancybox):
```javascript
if ($(elm).attr('data-method') == "package") {
    $.fancybox.open({href: install_url, type: 'iframe'});
} else { ... AJAX ... }
```
Оставлена только AJAX-установка.

#### 14.6.8. Изменён обработчик кликов

**Было:**
```javascript
$('a.item-reinstall,a.item-update').live('click', function() {...});
```

**Стало:**
```javascript
$('a.item-reinstall').live('click', function() {...});
```
Обработчик `item-update` удалён — кнопки этой больше нет.

#### 14.6.9. Переписан блок в `parse_list_item()`

**Было:**
```javascript
if (store.types[array.type]) {
    if (store.types[array.type][array.name_in_modx]) {
        array.current_version = store.types[array.type][array.name_in_modx];
        if (store.types[array.type][array.name_in_modx] < array.version) {
            array.cls = 'pack_update';
        }
        if (store.types[array.type][array.name_in_modx] == array.version) {
            array.cls = 'pack_reinstall';
        }
    }
}
```

**Стало:**
```javascript
if (array.type) {
    var type = array.type;
    type = type == 'snippet' ? 'snippets' : type;
    type = type == 'module' ? 'modules' : type;
    type = type == 'plugin' ? 'plugins' : type;

    if (store.types[type] && typeof store.types[type][array.name_in_modx] !== 'undefined') {
        array.cls = 'pack_reinstall';
    }
}
```
Полностью убрано сравнение версий. Проверка только по факту наличия имени в БД.

---

### 14.7. Правки `css/style.css`

**Файл:** `assets/modules/store/css/style.css`

#### 14.7.1. Удалены селекторы
`.github`, `.infobadge`, `.types`, `.warning`, `.info`, `.info span`, `.info .version/.autor/.date/.download` и их псевдоэлементы `::before`, `.info_extras`, `.img-fluid`, `.paginate`, `.grid TD`, `.grid TH`, `.text-info`, `.error`, `.loginbut`, `.loginul`, `.cart_list`, `.catalog_item.col-lg-12 .install_extras`.

#### 14.7.2. Добавлен `.catalog_thumb::before`
Иконка Font Awesome по типу, 5 правил:

| Тип | Иконка | Цвет | Фон |
| :--- | :--- | :--- | :--- |
| `.type-snippets` | `\f121` (`fa-code`) | `#3498db` | `#eaf3fb` |
| `.type-plugins` | `\f1e6` (`fa-plug`) | `#27ae60` | `#eaf7ee` |
| `.type-modules` | `\f1b2` (`fa-cube`) | `#8e44ad` | `#f2ebf9` |
| `.type-tvs` | `\f03a` (`fa-list`) | `#e67e22` | `#fdf3e6` |
| `.type-lib` | `\f02d` (`fa-book`) | `#7f8c8d` | `#f0f2f4` |

#### 14.7.3. Добавлены
* `.extra-meta`, `.meta-item` — метаинформация в карточке.
* `.darkness .catalog_info h3`, `.darkness .descript`, `.darkness .extra-meta` — расширенная тёмная тема.

#### 14.7.4. Изменены
* `.item_content`: добавлены `display: flex`, `flex-direction: column`.
* `.install_extras`: `position: absolute` → часть flow.
* `.catalog_info`: `flex: 1`, `display: flex`, `flex-direction: column`.
* `.liststyle`: адаптирован под flex-структуру.
* Шрифт иконок: `'Font Awesome 5 Free'`, `font-weight: 900`.
* `.typesbadge`: переработан (компактнее, правый верхний угол).

---

**Конец части 11.**

---

<a id="docs-changelog-changelog-12-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-12.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 12.1: Раздел 14.8–14.10)

### 14.8. Правки `install/assets/modules/store.tpl`

**Файл:** `install/assets/modules/store.tpl`

#### 14.8.1. Маркер
```diff
- // <?php  (с пробелом после //)
+ //<?php   (без пробела)
```
**Критично:** парсер установщика Evo ищет именно `//<?php`.

#### 14.8.2. Название модуля
```diff
- Extras
+ VoloLution Store
```

#### 14.8.3. Описание

**Было:**
```text
first repository for Evolution CMS
```

**Стало:**
```text
Установка пакетов из репозитория VoloLution CMS
Источник: https://github.com
Основано на оригинальном Store от Bumkaka & Dmi3yy
Модифицировано для VoloLution CMS
```

#### 14.8.4. Атрибуты docblock

**Было:**
```php
@version     0.1.4
@internal    @properties
@internal    @guid store435243542tf542t5t
@internal    @shareparams 1
@internal    @dependencies requires files located at /assets/modules/store/
@internal    @modx_category Manager and Admin
@internal    @installset base, sample
@lastupdate  25/11/2016
```

**Стало:**
```php
@version     1.0.0
@internal    @modx_category Manager and Admin
@internal    @dependencies requires files located at /assets/modules/store/
@internal    @installset base, sample
@lastupdate  07/10/2026
```

**Удалены:**
* `@properties` — не нужен.
* `@guid` — нужен только для апдейтов через `evo.im`.
* `@shareparams` — не нужен.

#### 14.8.5. Тело модуля

**Было:**
```php
//AUTHORS: Bumkaka & Dmi3yy
include_once('../assets/modules/store/core.php');
```

**Стало:**
```php
// ORIGINAL AUTHORS: Bumkaka & Dmi3yy
// MODIFIED BY: VoloLution CMS
include_once(MODX_BASE_PATH . 'assets/modules/store/core.php');
```
Относительный путь заменён на абсолютный через `MODX_BASE_PATH`.

---

### 14.9. Чистка `installer/`

#### 14.9.1. Удалено 8 файлов

| Файл | Назначение |
| :--- | :--- |
| `installer/index.php` | Точка входа UI-установщика |
| `installer/action.install.php` | Экран «Установка завершена» |
| `installer/action.load.php` | Заглушка (закомментирована) |
| `installer/action.options.php` | Экран выбора компонентов |
| `installer/instprocessor.php` | Старая версия, дубликат `-fast` |
| `installer/style.css` | Стили UI |
| `installer/jquery-1.4.4.min.js` | jQuery для UI |

**Причина:** Store ставит пакеты через AJAX, UI-установщик не нужен.

#### 14.9.2. Удалены папки
* `installer/img/` — 9 декоративных картинок.
* `installer/lang/*.inc.php` — 18 языков.

#### 14.9.3. Осталось 6 файлов
* `installer/functions.php`
* `installer/instprocessor-fast.php`
* `installer/setup.info.php`
* `installer/sqlParser.class.php`
* `installer/lang/russian-UTF8.inc.php`
* `installer/lang/english.inc.php`

---

### 14.10. Правки `installer/instprocessor-fast.php`

#### 14.10.1. Выбор языка (было — хардкод)

**Было:**
```php
\$_lang = array();
\$_params = array();
require_once(\$modulePath."/lang/russian-UTF8.inc.php");
```

**Стало:**
```php
\$_lang = array();
\$_params = array();
\$mgrLang = \$modx->config['manager_language'] ?? 'english';
\$langFile = \$modulePath . "/lang/" . \$mgrLang . ".inc.php";
if (!file_exists(\$langFile)) {
    \$langFile = \$modulePath . "/lang/english.inc.php";
}
require_once(\$langFile);
```
**Причина:** старый хардкод требовал `russian-UTF8.inc.php`, что ломало английский интерфейс.

#### 14.10.2. Остальные правки

Техдолг НЕ закрыт (см. раздел 14.14):
* 16 вызовов `mysql_error()` — удалена в PHP 7.
* `$count_new_name`, `$props`, `$dbase` могут быть undefined.
* `getCreateDbCategory($category, $sqlParser)` — лишний аргумент.

Правим по факту ошибки.

# 📋 CHANGELOG — VoloLution CMS (Часть 12.2: Раздел 14.11–14.15)

### 14.11. Чистка корня Store

#### 14.11.1. Удалено
* `js/fancybox/` — вся папка с пакетом fancybox v2.1.4, хелперами (buttons, thumbs, media), `jquery.mousewheel-3.0.6`.
* `img/body.jpg` — фон, не использовался.
* `img/github.png` — логотип, не использовался.
* `lang/italian.php`
* `lang/nederlands.php`
* `lang/nederlands-utf8.php`

#### 14.11.2. Осталось

| Файл | Назначение |
| :--- | :--- |
| `js/jquery.min.js` | jQuery 1.8.3 (для AJAX) |
| `js/store.js` | Основная логика |
| `img/loader.gif` | Используется `.loader` в CSS |
| `img/loading.png` | Используется `#loading` в CSS |
| `lang/russian-UTF8.php` | Подключается `core.php` |
| `lang/english.php` | Fallback |

---

### 14.12. Логика «установлен / не установлен»

Store **НЕ** сравнивает версии пакетов.

**Проверка:**
1. `core.php` читает имена из `site_snippets`, `site_plugins`, `site_modules`.
2. Записывает в JSON как `$PACK[тип][имя] = '1'`.
3. `store.js` смотрит — есть ли имя в этом объекте.

**Результат:**

| Состояние | Класс | Кнопка |
| :--- | :--- | :--- |
| Есть в БД | `pack_reinstall` | «Переустановить» |
| Нет в БД | `pack_install` | «Установить» |

#### Почему убрали сравнение версий
* Версия в описании пакета (из `@version` в `.tpl`) — произвольная, часто без тега `<strong>`.
* Версия в `catalog.json` — наша, отдельная.
* Сравнение разных чисел давало ложные результаты:
  * `'2.1' < '1.0.0'` в строках = `false`
  * `'2.1' == '1.0.0'` = `false`
  * Класс оставался `pack_install`, хотя пакет установлен.

Обновление до новой версии — просто нажатие «Переустановить». Магазин скачает свежий ZIP с GitHub и перезапишет пакет.

Уведомление о новых версиях — задача на будущее (см. 14.14, п.5).

---

### 14.13. Обновление карточки после установки

В `store.install()` после успеха AJAX-запроса:
```javascript
el.closest('.catalog_item')
    .removeClass('item-install')
    .addClass('item-reinstall');
```
Карточка мгновенно меняет кнопку «Установить» на «Переустановить» без перезагрузки страницы.

---

### 14.14. Техдолг (не критично, фиксируем)

#### П.1 — `instprocessor-fast.php`, 16 вызовов `mysql_error()`
Функция удалена в PHP 7. Сработает только при SQL-ошибке и приведёт к Fatal. Пока не всплывало — не патчим.

#### П.2 — `instprocessor-fast.php`, неопределённые переменные
`\$count_new_name`, `\(props`, `\)dbase` могут быть undefined в редких ветках (`overwrite=false`, пустой список plugins, TV с assignments). Warning в логе, не критично.

#### П.3 — `instprocessor-fast.php`, лишний аргумент
`getCreateDbCategory(\(category,\)sqlParser)` вызывается с двумя аргументами, принимает один. PHP игнорирует лишний.

#### П.4 — CSRF
`api.php` и `core.php` не проверяют токен. Раздел 9.1, Задача C. Кросс-доменный POST может дёрнуть эндпоинты от имени админа.

#### П.5 — Нет уведомлений об обновлениях пакетов
Пользователь не знает, что в `catalog.json` появилась новая версия.

**Решение на будущее:** писать установленную версию в `assets/cache/store/installed.json` и сверять при открытии.

#### П.6 — Установка «из архива» (сайдбар) не проверяет содержимое
Если пользователь зальёт ZIP со зловредным PHP — он попадёт на сайт. Ограничение — только админ.

---

### 14.15. Результаты тестирования

* **Дата:** 07.10.2026
* **URL:** `https://vol.test`
* **БД:** `vol`, префикс `gyl8_`
* **PHP:** 8.5.10, Laragon, MySQL 8.0.30

#### Проверено
* ✅ Подключение модуля через `site_modules`
* ✅ Загрузка каталога через `api.php` с GitHub
* ✅ Категории: Сниппеты 7, Плагины 6, Модули 2
* ✅ Поиск по названию
* ✅ Переключение вида: список / 2 колонки / 3 колонки
* ✅ Установка MonthDate (сниппет)
* ✅ Установка DLSiblings (сниппет)
* ✅ Установка SimpleGallery (плагин)
* ✅ Определение установленных пакетов
* ✅ Кнопка «Переустановить» появляется после установки
* ✅ Работа всех трёх категорий UI
* ✅ PHP `error_log` — пусто

#### Не проверено (пакеты в очереди)
* ⬜ Установка остальных 13 пакетов
* ⬜ Мультиязычные описания (переключение языка Evo)
* ⬜ Установка MultiTV (сложный TV-пакет)
* ⬜ Установка editDocs (сложный модуль)
* ⬜ Установка из локального ZIP через сайдбар

---

**Конец части 12.**

---

<a id="docs-changelog-changelog-13-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-13.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 13.1: Раздел 15.1–15.11)

## РАЗДЕЛ 15. SEO-ПАКЕТ seoVolo — СВОЯ РАЗРАБОТКА

**Статус:** ✅ выполнено 09.10.2026.  
**Не зависит от ядра CE.** Не сломается при обновлении апстрима.

### 15.1. Цель и результат

SEO-пакет для генерации мета-тегов из коробки. Устанавливается как часть дистрибутива (через `install/assets/`) и как отдельный пакет через Store.

**Что даёт:**
* `<title>`, `<meta description>`, `<meta robots>`, `<meta keywords>` (опционально)
* Canonical URL — авто или через TV
* Open Graph (7 тегов) + Twitter Cards (4–6 тегов)
* Schema.org JSON-LD: Organization, WebSite, WebPage, Article / NewsArticle / BlogPosting, Product, Service, FAQPage, BreadcrumbList
* Hreflang (включается настройкой, работает с EvoBabel)
* 11 TV на отдельной вкладке «SEO» в форме документа
* Отдельный модуль `seoVolo Settings` для управления настройками организации

### 15.2. Состав пакета

**11 TV (`install/assets/tvs/`):**

| TV | Версия |
| :--- | :--- |
| `seo_title.tpl` | 1.0.0 |
| `seo_description.tpl` | 1.0.0 |
| `seo_keywords.tpl` | 1.0.0 |
| `seo_og_image.tpl` | 1.0.0 |
| `seo_canonical.tpl` | 1.0.0 |
| `seo_noindex.tpl` | 1.0.0 |
| `seo_schema_type.tpl` | 1.0.0 |
| `seo_hreflang.tpl` | 1.0.0 |
| `sitemap_priority.tpl` | **1.0.1** (11.10.2026) |
| `sitemap_changefreq.tpl` | **1.0.1** (11.10.2026) |
| `sitemap_exclude.tpl` | 1.0.0 |

**Сниппет:**
* `install/assets/snippets/seoVolo.tpl`
* `assets/snippets/seoVolo/snippet.seoVolo.php`

**Плагин:**
* `install/assets/plugins/seoVolo.tpl` — события `OnManagerPageInit,OnTempFormSave`
* `assets/plugins/seoVolo/plugin.seoVolo.php`

**Модуль:**
* `install/assets/modules/seoVolo.tpl`
* `assets/modules/seoVolo/core.php`
* `assets/modules/seoVolo/lang/ru.php`, `en.php`, `de.php`

**Чанки (обновлены):**
* `install/assets/chunks/head.tpl` (v2.0.0) — вызов `[!seoVolo!]`
* `install/assets/chunks/mm_rules.tpl` (v2.0.0) — вкладка SEO + 11 TV

### 15.3. Файлы — создано / изменено

**Новые файлы (22):**
* 11 × `install/assets/tvs/*.tpl`
* `install/assets/snippets/seoVolo.tpl`
* `install/assets/plugins/seoVolo.tpl`
* `install/assets/modules/seoVolo.tpl`
* `assets/snippets/seoVolo/snippet.seoVolo.php`
* `assets/plugins/seoVolo/plugin.seoVolo.php`
* `assets/modules/seoVolo/core.php`
* `assets/modules/seoVolo/lang/ru.php`
* `assets/modules/seoVolo/lang/en.php`
* `assets/modules/seoVolo/lang/de.php`

**Изменённые файлы (2):**
* `install/assets/chunks/head.tpl` (v2.0.0)
* `install/assets/chunks/mm_rules.tpl` (v2.0.0)

**Обновлено 11.10.2026:**
* `install/assets/tvs/sitemap_priority.tpl` — v1.0.1 (правка `@input_options`)
* `install/assets/tvs/sitemap_changefreq.tpl` — v1.0.1 (правка `@input_options`)

### 15.4. Где подключается

**Frontend** — в `head.tpl`:
```text
[!seoVolo!]
```

**Backend — форма документа:** вкладка SEO (создаётся ManagerManager через `mm_rules`).

**Backend — настройки:** Модули → `seoVolo Settings`.

### 15.5. Логика fallback

| Поле | Цепочка |
| :--- | :--- |
| **Title** | `seo_title` → `pagetitle — site_name` |
| **Description** | `seo_description` → `description` → `introtext` (160) → `content` (160) |
| **OG Image** | `seo_og_image` → `seo_org_logo` → `og_default_image` → первое изображение из контента |
| **Canonical** | `seo_canonical` → авто |
| **Robots** | выводится только если ≠ `index, follow` |

### 15.6. Системные настройки

Создаются автоматически плагином при первом входе в админку (`OnManagerPageInit`). Не требуют `setup.sql`. Всего 11 настроек:

* `seo_org_name`, `seo_org_logo`, `seo_org_phone`, `seo_org_email`, `seo_org_address`
* `og_default_image`
* `seo_title_separator`, `seo_keywords_enabled`, `seo_hreflang_enabled`
* `seo_twitter_site`, `seo_twitter_creator`

**Редактируются через модуль** Модули → `seoVolo Settings`.  
**Не показываются** в стандартной «Конфигурации» Evo (архитектурное ограничение CE 1.4 — вкладки конфигурации прописаны в PHP-файлах админки, не строятся из БД).

### 15.7. TV на вкладке SEO

Создаётся через `mm_rules.tpl`:
```php
mm_createTab('SEO', 'seo', '', '', '', '');
mm_moveFieldsToTab('seo_title,seo_description,seo_keywords,seo_og_image,seo_canonical,seo_noindex,seo_schema_type,seo_hreflang,sitemap_priority,sitemap_changefreq,sitemap_exclude', 'seo', '', '');
mm_widget_tags('seo_keywords', ',');
```

**Требуется:** включённый **ManagerManager**.

### 15.8. Плагин seoVolo

**События:** `OnManagerPageInit`, `OnTempFormSave`.

**Функции:**
* `seoVolo_ensureSettings()` — создаёт 11 настроек, если их нет.
* `seoVolo_attachTVsToTemplate()` — привязывает 11 TV к шаблону при сохранении.

### 15.9. Модуль seoVolo Settings

**Путь:** `assets/modules/seoVolo/core.php`  
**Дескриптор:** `install/assets/modules/seoVolo.tpl`

**Функции:**
* Форма редактирования 11 настроек.
* Кнопка **Browse** для выбора логотипа и OG-картинки через медиабраузер Evo.
* Чтение значений **напрямую из БД** (не из `$modx->config`) — обход кэша.
* После сохранения — сброс `assets/cache/siteCache.idx.php`.
* Мультиязычность: `ru`, `en`, `de` через `lang/`.

### 15.10. ОТЛОЖЕНО: индикатор длины description

Попытки через плагин (`OnDocFormPrerender`, `OnDocFormRender`, `OnSiteSettingsRender`) — **не сработали**.

**Правильный путь** — виджет TV (Evo `@output_widget`). Отложено.

Файлы `assets/plugins/seoVolo/css/seo.css`, `js/seo.js`, `lang/{ru,en}.php` — готовы, ждут подключения.

### 15.11. Техдолг SEO-пакета

**Обновлено 11.10.2026** (уточнение по sitemap).

1. **Индикатор длины description** — отложен (нужен виджет TV).
2. **`sitemap_priority` и `sitemap_changefreq` — ✅ РАБОТАЮТ** через DLSitemap из коробки.
   * DLSitemap по умолчанию читает параметры:
     * `priority` — `tv.sitemap_priority`
     * `changefreq` — `tv.sitemap_changefreq`
   * Если TV заполнены — перекрывают авто-расчёт по дате.
   * Если пусты — работает авто-расчёт:
     * ≤ 1 дня: `1.0` / `daily`
     * 2–7 дней: `0.75` / `weekly`
     * 8–30 дней: `0.50` / `weekly`
     * \> 30 дней: `0.25` / `monthly`
   * Ничего дополнительно настраивать не нужно.
   * Подробно — `docs/dlsitemap-guide.md`.
3. **`sitemap_exclude` — ❌ НЕ РАБОТАЕТ.**
   * DLSitemap не читает эту TV (её нет в `snippet.DLSitemap.php`).
   * Варианты решения:
     * a. Параметр `&filters=` с JOIN (сложно, замедляет).
     * b. Правка `snippet.DLSitemap.php` (форк пакета).
     * c. Отложить.
   * **Отложено.** TV создана «на будущее».
4. **Schema.org Product** — без `seo_sku`, `seo_price` (TV не создаются).
5. **Hreflang** — требует активного EvoBabel.

# 📋 CHANGELOG — VoloLution CMS (Часть 13.2: Раздел 15.12–15.13 + Раздел 16–19)

### 15.12. Результаты тестирования (09.10.2026)

**Проверено:**
* ✅ Вкладка SEO в форме документа
* ✅ Все 11 TV
* ✅ Сниппет генерирует title / description / canonical / OG / Twitter / Schema.org
* ✅ `robots` не выводится при `index, follow`
* ✅ Модуль `seoVolo Settings` — форма, сохранение, Browse, языки ru/en/de
* ✅ Настройки создаются автоматически плагином
* ✅ PHP `error_log` — пусто (после патчей `install/`)

**Не проверено:**
* ⬜ Индикатор длины description
* ⬜ Hreflang на мультиязычном сайте
* ⬜ Schema.org Article / Product / FAQPage

### 15.13. Исправление TV sitemap (11.10.2026)

#### Проблема
В `sitemap.xml` попадал мусор:
```xml
<changefreq>always (every access)</changefreq>
<priority>1.0 (home)</priority>
<priority>0.5 (regular)</priority>
```

Стандарт `sitemaps.org` допускает только чистые значения:
* `changefreq`: `always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, `never`
* `priority`: числа от `0.0` до `1.0`

Google в Search Console такие записи отметит как ошибки.

#### Причина
В TV `sitemap_changefreq` и `sitemap_priority` был **неправильный порядок** в `@input_options`:

**Было:**
```text
always==always (every access)||hourly==hourly||...
1.0==1.0 (home)||0.5==0.5 (regular)||...
```

В Evo 1.4 формат `@input_options` — **`label==value`** (сначала видно в выпадашке, потом сохраняется в БД). Было наоборот — в БД сохранялся label с описанием в скобках.

#### Решение

**1. Файлы TV переписаны (`install/assets/tvs/`):**

**`sitemap_changefreq.tpl` — было:**
```text
@input_options always==always (every access)||hourly==hourly||daily==daily||weekly==weekly||monthly==monthly (default)||yearly==yearly||never==never
```

**Стало:**
```text
@input_options always||hourly||daily||weekly||monthly||yearly||never
```

**`sitemap_priority.tpl` — было:**
```text
@input_options 1.0==1.0 (home)||0.5==0.5 (regular)||...
```

**Стало:**
```text
@input_options 0.0||0.1||0.2||0.3||0.4||0.5||0.6||0.7||0.8||0.9||1.0
```

**Версия TV: 1.0.0 → 1.0.1.**

**2. В админке живого сайта** — обновлено поле «Элементы» (Elements) у TV.

**3. Почистить старые значения в БД** — SQL:
```sql
UPDATE eh2v_site_tmplvar_contentvalues
SET value = TRIM(SUBSTRING_INDEX(value, ' (', 1))
WHERE tmplvarid IN (
    SELECT id FROM eh2v_site_tmplvars
    WHERE name IN ('sitemap_changefreq', 'sitemap_priority')
);
```

`eh2v_` — префикс прода `studio-milstein.de`. На `vol.test` — `gyl8_`.

**4. Очистить кэш Evo** — Админка → Сайт → Очистить кэш.

#### Итог
`sitemap.xml` генерируется с чистыми значениями:
```xml
<changefreq>monthly</changefreq>
<priority>0.5</priority>
```

#### Урок
**Формат `@input_options` в Evo 1.4 — `label==value`.** Не наоборот. Если хочешь без label — просто значения через `||`. С описанием — `видно==сохраняется`.

---

## РАЗДЕЛ 16. ПАТЧИ КОРНЕВОГО `INSTALL/`

Правки в установщике самой CMS `install/` — отдельный слой от патчей ядра. Обнаружены при установке дистрибутива на чистую БД (09.10.2026).

### 16.1. `install/setup.info.php`

**Строка ~168 (блок модулей):**
```diff
- (int)\$params['shareparams'],
+ (int)(\$params['shareparams'] ?? 0),
```

**Строка ~173 (проверка зависимостей):**
```diff
- if ((int)\$params['shareparams'] \(\vert{}\vert{}\) !empty(\$params['dependencies'])) {
+ if ((int)(\$params['shareparams'] ?? 0) \(\vert{}\vert{}\) !empty(\$params['dependencies'])) {
```

**Причина:** warning «Undefined array key `shareparams`» при установке модулей без параметра `@shareparams`.

### 16.2. `install/instprocessor.php`

**Строка ~471 (блок Install Chunks):**
```diff
- \$name = mysqli_real_escape_string(\$conn, \$moduleChunk[0]);
- \$desc = mysqli_real_escape_string(\$conn, \$moduleChunk[1]);
- \$category = mysqli_real_escape_string(\$conn, \$moduleChunk[3]);
- \$overwrite = mysqli_real_escape_string(\$conn, \$moduleChunk[4]);
+ \$name = mysqli_real_escape_string(\$conn, \$moduleChunk[0] ?? '');
+ \$desc = mysqli_real_escape_string(\$conn, \$moduleChunk[1] ?? '');
+ \$category = mysqli_real_escape_string(\$conn, \$moduleChunk[3] ?? '');
+ \$overwrite = mysqli_real_escape_string(\$conn, \$moduleChunk[4] ?? '');
```

**Причина:** deprecated warning «Passing null to parameter #2 (`\$string`)» в PHP 8.5.

### 16.3. Отличие от патчей Store

| Слой | Папка | Назначение |
| :--- | :--- | :--- |
| **Корневой `install/`** | `install/` | Установка самой CMS |
| **Store installer** | `assets/modules/store/installer/` | Установка пакетов через Store |

Оба инсталлера происходят от одного предка (MODX), отсюда схожие баги. **Патчить надо оба комплекта.**

---

## РАЗДЕЛ 17. СЛЕДУЮЩИЕ ШАГИ — АКТУАЛЬНО

**Обновлено 11.10.2026.**

1. **Форк на GitHub** — установка GitHub Desktop, создание форка `evocms-community/evolution` → `srkkrs77/vololution`, клонирование. См. `CHANGELOG-14`.
2. **Инфраструктура форка** — `composer.json`, `src/`, `.gitignore`. См. `CHANGELOG-14`.
3. **SchemaGuard** — плагин-сторож для таблиц сторонних пакетов. См. `CHANGELOG-14`.
4. **CSRF-техдолг** — раздел 9.1, задачи A, B, C (D закрыта 11.10.2026).
5. **Живой поиск (AJAX autocomplete)** — Этап 1.2 roadmap.
6. **Индикатор длины description** — через виджет TV.
7. **Синхронизация документации** — `docs/seoVolo-guide.md` переписать под модуль.
8. **Проверка пакетов через Store** — MultiTV, editDocs, FormResults.
9. **`sitemap_exclude`** — связать с DLSitemap (или через `&filters=`, или форк DLSitemap).

---

## РАЗДЕЛ 18. ФОРК И НОВАЯ АРХИТЕКТУРА

**Дата решения:** 10.10.2026. См. `CHANGELOG-14`.

---

## РАЗДЕЛ 19. ИСПРАВЛЕНИЕ CSRF-JS В `HEADER.INC.PHP`

**Дата:** 11.10.2026. См. `CHANGELOG-14`.

---

**Конец части 13.**

---

<a id="docs-changelog-changelog-14-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-14.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 14.1: Раздел 18 + Раздел 19.1–19.4)

## РАЗДЕЛ 18. ФОРК И НОВАЯ АРХИТЕКТУРА

**Дата решения:** 10.10.2026

### 18.1. Смена концепции

**Было:** патч-сборка поверх CE 1.4.37. Патчи ядра — отдельный реестр, накат вручную при обновлении CE. CLI-скрипт для автоматизации (этап 7.7).

**Стало:** **форк** `evocms-community/evolution` → `srkkrs77/vololution`. Своя ветка разработки. Патчи ядра — обычные коммиты. Апстрим — источник security-фиксов, мержим выборочно.

**Причина:** косметические патчи поверх чужого проекта — тупик. Цель — постепенная модернизация Evo под современные стандарты. Для этого нужен собственный репозиторий.

### 18.2. Что осталось в силе

* 13 патчей ядра (раздел 1).
* CSRF-защита (раздел 3).
* 6 патченных пакетов (раздел 4).
* 10 пакетов без правок (раздел 5).
* Свой Store (раздел 14).
* SEO-пакет seoVolo (раздел 15).
* Патчи корневого `install/` (раздел 16).

### 18.3. Что меняется

| Область | Было | Стало |
| :--- | :--- | :--- |
| **Репозиторий** | Локальные копии + `https://github.com` для packages | Форк `evocms-community/evolution` |
| **Обновление апстрима** | Ручной накат по манифесту | `git merge upstream/1.4.x` |
| **Патчи ядра** | Отдельный реестр + CLI-скрипт | Обычные коммиты |
| **`patches-manifest.md`** | Инструкция для ручного наката | Реестр отличий (для разрешения конфликтов) |
| **CLI-скрипт для патчей (7.7)** | ⬜ Планировался | ❌ Отменён |
| **`CONTEXT.md`, `roadmap.md`, `patches-manifest.md`** | Описывают патч-модель | Переписаны под форк |

### 18.4. Философия простоты

**Сохраняем простоту Evo для разработчика:**
* Сниппеты `[[snippet? &param=value]]`.
* Чанки `[+placeholder+]`, `[*tv*]`, `[[snippet]]`.
* TV, плагины, модули — как есть.
* Прямой доступ к `$modx` в коде.

**Запрещено окончательно:**
* Laravel, Symfony, CodeIgniter, Yii.
* Twig, Blade, Smarty, Mustache, Latte.
* Doctrine, Eloquent, Propel.
* SPA (Vue, React, Angular, Svelte) для управления.
* Тяжёлые DI-контейнеры.
* AJAX-first архитектура.

**Разрешено:**
* Composer — только для библиотек.
* PSR-4 автозагрузка.
* Типизация PHP 8.4+.
* PDO для нового кода.
* Минимальный AJAX — только автокомплит, предпросмотр, drag&drop.
* PSR-3, PSR-14, PSR-7, PSR-15 — точечно.

### 18.5. Архитектурные принципы

* **Composer** + PSR-4 autoload.
* **PSR-12** + `declare(strict_types=1)` + типизация.
* **PSR-3, PSR-11, PSR-14, PSR-7, PSR-15** — точечно.
* **PDO** для нового слоя БД; старый DBAPI остаётся для extras.
* **`src/`** с namespace `Vololution\...`.
* **Обратная совместимость с extras — критична.**

### 18.6. Политика апстрима

* `upstream` = `evocms-community/evolution`.
* Мержим **не каждый релиз**, а security-фиксы (обязательно), крупные багфиксы (по ситуации), новые фичи (только нужные).
* Мерж — в отдельной ветке `merge/upstream-YYYY-MM`, тест на `vol.test`, потом в `main`.
* После мержа — синхронизация `docs/patches-manifest.md`.

### 18.7. Первые шаги

1. Установка GitHub Desktop.
2. Форк репозитория `evocms-community/evolution`.
3. Клонирование форка локально.
4. Перенос наработок (13 патчей ядра, Store, SEO-пакет).
5. Инфраструктура: `composer.json`, `src/`, `.gitignore`.
6. SchemaGuard — плагин-сторож для таблиц пакетов.

### 18.8. Проблема на проде (SimpleGallery)

**Дата:** 10.10.2026  
**Сайт:** `studio-milstein.de`

При удалении ресурса:
```sql
Table 'dbs16208630.eh2v_sg_images' doesn't exist
SQL > DELETE FROM dbs16208630.eh2v_sg_images WHERE sg_rid IN (1)
```

**Причина:** SimpleGallery не создал таблицу `sg_images` при установке на хостинге.

**Временное решение:** таблица создана вручную SQL-запросом.

**Стратегическое решение:** SchemaGuard (этап 0.3 roadmap) — плагин на `OnManagerPageInit`, проверяет и создаёт отсутствующие таблицы сторонних пакетов.

---

## РАЗДЕЛ 19. ИСПРАВЛЕНИЕ CSRF-JS В HEADER.INC.PHP

**Дата:** 11.10.2026  
**Связано:** раздел 9.1, задача D (техдолг CSRF)  
**Файл:** `manager/includes/header.inc.php`

### 19.1. Проблема

На проде `studio-milstein.de` при открытии вкладки SimpleGallery в форме документа:
```text
Server-Fehler: 0
InvalidStateError: Failed to execute 'setRequestHeader' on 'XMLHttpRequest':
The object's state must be OPENED.
```

Вкладка не открывалась, галерея не отображалась.

### 19.2. Причина

В `header.inc.php` было **два** CSRF-JS-блока:

1. **Первый** (в начале `<head>`) — корректный. Перехватывал `XMLHttpRequest.prototype.open` и `XMLHttpRequest.prototype.send` раздельно, `setRequestHeader` вызывался в `send` — после `open`.
2. **Второй** (после блока с `evo.lang`) — **сломанный**. Перехватывал только `open`, и внутри него сразу вызывал `this.setRequestHeader(...)` **до** вызова оригинального `origOpen.apply()`. По спецификации XHR `setRequestHeader` нельзя вызывать до `open()` — отсюда `InvalidStateError`.

Второй блок дополнительно дублировал логику первого: перехват `submit`, `fetch`, XHR. Это и есть техдолг из раздела 9.1, задача D.

Первым блоком SimpleGallery не ломался (там всё правильно). Ломался именно вторым — он выполнялся позже и перезаписывал `XMLHttpRequest.prototype.open` сломанной версией.

### 19.3. Решение

**Два блока объединены в один.** Итоговый блок:

* `setRequestHeader` вызывается в `send`, а не в `open` — `InvalidStateError` исчезает.
* Из второго блока перенесено полезное:
  * перехват `HTMLFormElement.prototype.submit` (лечит прямые вызовы `form.submit()` — Системная конфигурация),
  * `MutationObserver` для динамически созданных форм.
* Дубли убраны.
* Сохранены проверки `isSameOrigin` (токен не летит на чужие домены) и `isStateChanging` (не добавляется к GET/HEAD/OPTIONS).
* Правка обёрнута в `try/catch` — если `setRequestHeader` по какой-то причине упадёт, это не сломает AJAX-запрос.

**Файл перезаписан целиком.**

### 19.4. Что проверено

* ✅ Вкладка SimpleGallery в форме документа — открывается, галерея видна.
* ✅ Загрузка изображения через SimpleGallery — работает.
* ✅ Системная конфигурация — сохраняется.
* ✅ Сохранение документа — работает.
* ✅ Console браузера (F12) — ошибок `InvalidStateError` нет.

# 📋 CHANGELOG — VoloLution CMS (Часть 14.2: Раздел 19.5–19.7 + Раздел 20)

### 19.5. Новая версия `manager/includes/header.inc.php`

Ключевое изменение — **единственный CSRF-JS-блок** между `OnManagerMainFrameHeaderHTMLBlock` и блоком `evo.lang`:

```javascript
(function() {
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    if (!tokenMeta) return;
    var csrfToken = tokenMeta.getAttribute('content');
    var managerOrigin = window.location.origin;

    function isSameOrigin(url) {
        try {
            return new URL(url, window.location.href).origin === managerOrigin;
        } catch (e) {
            return false;
        }
    }

    function isStateChanging(method) {
        method = String(method || 'GET').toUpperCase();
        return method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS';
    }

    function injectToken(form) {
        if (!form || form.tagName.toLowerCase() !== 'form') return;
        if ((form.method || '').toLowerCase() !== 'post') return;
        if (form.querySelector('input[name="csrf_token"], input[name="_token"]')) return;
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = csrfToken;
        form.appendChild(input);
    }

    // 1. Перехват события submit
    document.addEventListener('submit', function(e) {
        injectToken(e.target);
    }, true);

    // 2. Перехват прямых вызовов form.submit() — Системная конфигурация
    var origFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function() {
        injectToken(this);
        return origFormSubmit.apply(this, arguments);
    };

    // 3. MutationObserver — динамически созданные формы
    if (window.MutationObserver) {
        new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                m.addedNodes.forEach(function(node) {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'FORM') injectToken(node);
                    if (node.querySelectorAll) {
                        node.querySelectorAll('form').forEach(injectToken);
                    }
                });
            });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }

    // 4. Перехват fetch
    var origFetch = window.fetch;
    if (origFetch) {
        window.fetch = function(url, opts) {
            opts = opts || {};
            var method = opts.method || 'GET';
            if (isStateChanging(method) && isSameOrigin(typeof url === 'string' ? url : url.url)) {
                if (opts.headers instanceof Headers) {
                    opts.headers.set('X-CSRF-TOKEN', csrfToken);
                } else {
                    opts.headers = opts.headers || {};
                    opts.headers['X-CSRF-TOKEN'] = csrfToken;
                }
            }
            return origFetch.call(this, url, opts);
        };
    }

    // 5. Перехват XMLHttpRequest — БЕЗ ошибки InvalidStateError
    var origOpen = XMLHttpRequest.prototype.open;
    var origSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function(method, url) {
        this._evoCsrfMethod = method;
        this._evoCsrfUrl = url;
        return origOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function() {
        if (isStateChanging(this._evoCsrfMethod) && isSameOrigin(this._evoCsrfUrl)) {
            try {
                this.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            } catch (e) {}
        }
        return origSend.apply(this, arguments);
    };
})();
```

Удалён второй `<script>`-блок, который начинался сразу после `evo.locale = '...'`.

### 19.6. Где применено

* Прод `studio-milstein.de` — заменён файл.
* Локальная копия `C:\laragon\www\vol.test\manager\includes\header.inc.php` — заменить.
* Дистрибутив `D:\VoloLution-CMS-1.4.37\manager\includes\header.inc.php` — заменить.

### 19.7. Уроки

1. Дублирование кода — источник багов. Два блока делали одно и то же, но по-разному. Один работал, второй ломал.
2. CSRF-перехват XHR должен вызывать `setRequestHeader` в `send`, не в `open`. Это неочевидно и легко ошибиться.
3. Проверки `isSameOrigin` / `isStateChanging` обязательны — без них токен улетит на сторонние домены и на GET-запросы.
4. Тестировать правки ядра на сторонних пакетах (SimpleGallery, MultiTV и т.д.), а не только на стандартных формах админки. Наш CSRF-патч 3.4 обкатывался только на ядре — отсюда пропустили.

---

*Конец CHANGELOG.**

---

<a id="docs-changelog-changelog-15-md"></a>
## ФАЙЛ: `docs/changelog/CHANGELOG-15.md`

# 📋 CHANGELOG — VoloLution CMS (Часть 15 из 15: Раздел 21–24)

## РАЗДЕЛ 21. GDPR / COOKIE CONSENT

**Дата:** 09.11.2026

### 21.1. `index.php` — отложенный старт сессии

* **Проблема:** Evo ставит cookie до согласия (нарушение EU GDPR / TTDSG).
* **Решение:** Сессия стартует только для админки или авторизованных пользователей.
* **Код:** Добавлена проверка `\(isManagerRequest` и `\)hasEvoCookie` перед `startCMSSession()`.

**Исправлено 14.11.2026:** Устранена логическая ошибка. Ранее константа `NO_SESSION` определялась в начале файла для всех запросов вне `/manager/`, что блокировало запуск сессии даже для авторизованных администраторов на фронтенде. Теперь проверка объединена в один блок `if...else` в конце файла: сессия запускается только для менеджера или при наличии Evo-cookie, иначе ставится `NO_SESSION`.

---

## РАЗДЕЛ 22. ФИКСЫ УСТАНОВЩИКА ДЛЯ PHP 8.4

**Дата:** 09.11.2026

**Проблема:** PHP 8.4 вызывает `Fatal TypeError` при установке, если в пакетах нет `@installset`.

**Решение:**
1. `install/actions/action_options.php` (стр. 82) — добавлено `(array)` перед `\(preset[5]`. 2. `install/instprocessor.php` (стр. 410, 464) — добавлено `(array)` перед `\)moduleChunk[5]` и `\(moduleModule[7]`. 3. `install/setup.info.php` (стр. 173) — замена `: false` на `: []`.  ---  ## РАЗДЕЛ 23. ФИКСЫ ПАКЕТА `seoVolo` (Фронтенд)  **Дата:** 09.11.2026  1. **`snippet.seoVolo.php`** — устранение HTML-сущностей (кракозябр `&auml;`): * В Разделы 8, 10, 11 и функцию `seoVolo_truncate()` добавлена очистка через `html_entity_decode()`. 2. **`snippet.seoVolo.php`** — исправлен приоритет OG-картинки: * В Разделе 15 `og_default_image` (картинка по умолчанию) теперь перебивает `seo_org_logo` (логотип). 3. **`mm_rules.tpl`** (v2.1.0) — добавлен JS-индикатор длины `seo_description` с мультиязычной поддержкой.  ---  ## РАЗДЕЛ 24. МОДУЛЬ БЭКАПОВ (СВОЯ РАЗРАБОТКА)  **Дата:** 16.11.2026 **Статус:** ✅ Выполнено  **Описание:** Создан современный автономный модуль резервного копирования, работающий на чистом PHP без внешних зависимостей. Позволяет создавать полный бэкап (БД + файлы) или частичный (только БД / только файлы) в формате ZIP. Умеет скачивать и удалять созданные архивы.  **Ключевые особенности:** * **Автономность:** Модуль не требует Composer и папки `src/`. Все классы лежат внутри папки модуля (`assets/modules/backup/Manager.php`). * **Работа с БД:** Дамп базы данных делается через родной класс Evo (`\)modx->db`), что гарантирует работу на любом хостинге и исключает ошибки с сессиями (в отличие от прямого PDO).
* **Упаковка:** Файлы упаковываются через встроенный `ZipArchive`.
* **Исключения:** Игнорируются папки `.git`, `vendor` и `assets/cache` (чтобы не раздувать архив).
* **Безопасность:** Скачивание файлов происходит через отдельный скрипт `download.php` с проверкой авторизации (обход `.htaccess` кэша).
* **Защита от таймаутов:** Перед упаковкой файлов скрипт принудительно закрывает соединение с БД, чтобы MySQL не отвалился по таймауту `wait_timeout` на слабых хостингах.
* **Мультиязычность:** Интерфейс переведен на RU и EN.

**Файлы:**
* `assets/modules/backup/index.php` (точка входа, интерфейс)
* `assets/modules/backup/Manager.php` (логика бэкапа)
* `assets/modules/backup/download.php` (скрипт скачивания)
* `assets/modules/backup/lang/` (языковые файлы)
* `install/assets/modules/backup.tpl` (дескриптор)
* `packages/voloBackup.zip` (пакет для Store)

**Особенность сборки ZIP (Важно!):**
Для установки на чистую Evolution CMS 1.4 (через ее старый установщик) ZIP-архив должен содержать **одну общую папку** (например, `backup`), внутри которой лежат папки `assets` и `install`. Старый установщик Evo не умеет распаковывать архивы, где `assets` и `install` лежат в корне.

---

<a id="docs-changelog-changelog-md"></a>
## ФАЙЛ: `docs/changelog/changelog.md`

# Навигация по частям CHANGELOG — VoloLution CMS

| Часть | Содержание (разделы CHANGELOG) |
| :--- | :--- |
| **Часть 1** | Раздел 1 (файлы ядра) + Раздел 2.1–2.4 |
| **Часть 2** | Раздел 2.5–2.7 |
| **Часть 3** | Раздел 3.1–3.2 |
| **Часть 4** | Раздел 3.3–3.5 |
| **Часть 5** | Раздел 4.1–4.3 |
| **Часть 6** | Раздел 4.4–4.6 |
| **Часть 7** | Раздел 5–8 |
| **Часть 8** | Раздел 9 (техдолг CSRF) |
| **Часть 9** | Раздел 10–13 |
| **Часть 10** | Раздел 14.1–14.5 |
| **Часть 11** | Раздел 14.6–14.10 |
| **Часть 12** | Раздел 14.11–14.15 |
| **Часть 13** | Раздел 15 (SEO) |
| **Часть 14** | Раздел 16–19 |
| **Часть 15** | Раздел 21–23 (GDPR, CookieConsent, fix PHP 8.4) |

---

<a id="docs-libs-dlsiblings-guide-md"></a>
## ФАЙЛ: `docs/libs/dlsiblings-guide.md`

# 📖 DLSiblings — полный справочник

**Версия:** 2.1 (от Aharito, на основе DLPrevNext от Agel_Nash)  
**Файл сниппета:** `assets/snippets/DLSiblings/snippet.DLSiblings.php`  
**Назначение:** вывод соседних ресурсов с шаблонизацией (множественная кольцевая перелинковка)

---

## 0. Как читать справочник

DLSiblings — обёртка над DocLister. Всё, что принимает DocLister, принимает и DLSiblings. Плюс три своих параметра.

Раздел 1 — минимум для работы.  
Раздел 2 — свои параметры.  
Раздел 3 — параметры DocLister.  
Раздел 4 — плейсхолдеры.  
Раздел 5 — рецепты.  
Раздел 6 — кольцевая перелинковка.  
Раздел 7 — типичные ошибки.

---

## 1. Минимум для работы

**Правило №1:** у DLSiblings **нет** параметров `&prev=` и `&next=`. Есть `&prevQty=` и `&nextQty=` — **количество** соседей в каждую сторону.

**Правило №2:** по умолчанию `&prevQty=2` и `&nextQty=2`. Всегда указывай оба явно, включая `0`.

**Минимальный вызов:**

```
[[DLSiblings?
    &idType=`parents`
    &parents=`[*parent*]`
    &prevQty=`1`
    &nextQty=`1`
    &tpl=`@CODE:<a href="[+url+]">[+title+]</a>`
]]
```

**Что произойдёт:**
- Возьмёт всех потомков родителя текущего документа.
- Найдёт среди них текущий.
- Вернёт по одному соседу в каждую сторону.
- Обернёт каждого в шаблон.

---

## 2. Свои параметры DLSiblings

| Параметр | По умолчанию | Что |
|---|---|---|
| `&renderSnippet` | `DocLister` | Сниппет для вывода (обычно не трогать) |
| `&prevQty` | `2` | Кол-во предшественников |
| `&nextQty` | `2` | Кол-во последователей |

### 2.1. `&prevQty`

Сколько документов **до** текущего вернуть.

```
&prevQty=`1`    ← один предыдущий
&prevQty=`0`    ← не возвращать предыдущих
&prevQty=`3`    ← три предыдущих
```

### 2.2. `&nextQty`

Сколько документов **после** текущего вернуть.

```
&nextQty=`1`    ← один следующий
&nextQty=`0`    ← не возвращать следующих
&nextQty=`3`    ← три следующих
```

### 2.3. `&renderSnippet`

**Обычно не трогать.** Оставь `DocLister`. Менять только если используешь другой рендер.

---

## 3. Параметры DocLister для DLSiblings

Все параметры DocLister работают. Ключевые:

### 3.1. `&idType` — откуда брать группу

| Значение | Что |
|---|---|
| `parents` | Потомки указанного родителя (стандарт) |
| `documents` | Конкретные документы по ID |
| `siblings` | Братья по родителю (то же, что parents) |

**Для портфолио — `parents`.**

```
&idType=`parents`
&parents=`[*parent*]`
```

### 3.2. `&parents` — родитель

ID документа, чьих детей перебираем.

```
&parents=`[*parent*]`
```

**`[*parent*]`** — TV-плейсхолдер ID родителя текущего документа. Работает в шаблоне.

### 3.3. `&orderBy` — порядок

По умолчанию — `menuindex ASC`. Можно изменить.

```
&orderBy=`menuindex DESC`
&orderBy=`pagetitle ASC`
&orderBy=`editedon DESC`
```

### 3.4. `&addWhereList` — SQL-фильтр

Работает с полями `site_content` (алиас `c`).

```
&addWhereList=`c.template = 7`
```
Только документы с шаблоном 7.

```
&addWhereList=`c.published = 1 AND c.deleted = 0`
```
Обычно не нужно — DocLister фильтрует сам.

### 3.5. `&tvList` — какие TV подтянуть

```
&tvList=`image,alt,caption`
```

TV доступны в шаблоне как `[+image+]`, `[+alt+]`, `[+caption+]`.

### 3.6. `&totalRows` — ограничение

Не для соседей, а для другого. Обычно не используется.

---

## 4. Плейсхолдеры в `&tpl`

Доступны в шаблоне соседа:

| Плейсхолдер | Что |
|---|---|
| `[+url+]` | Полный URL документа |
| `[+id+]` | ID документа |
| `[+title+]` | Заголовок (`pagetitle`) |
| `[+pagetitle+]` | То же |
| `[+menutitle+]` | Заголовок для меню |
| `[+longtitle+]` | Расширенный заголовок |
| `[+introtext+]` | Описание |
| `[+content+]` | Контент |
| `[+image+]` | TV `image` (если в `&tvList=`) |
| `[+date+]` | Дата |
| `[+любое_поле+]` | Поля `site_content` |
| `[+любая_tv+]` | TV (если в `&tvList=`) |

---

## 5. Рецепты

### 5.1. Кнопки «Previous / Next» для карточки

```
<nav class="project-nav">
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`1`
        &nextQty=`0`
        &tpl=`@CODE:<a href="[+url+]" class="pn-prev">← Previous Project</a>`
    ]]
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`0`
        &nextQty=`1`
        &tpl=`@CODE:<a href="[+url+]" class="pn-next">Next Project →</a>`
    ]]
</nav>
```

### 5.2. Со ссылкой «All Projects» между кнопками

```
<nav class="project-nav">
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`1`
        &nextQty=`0`
        &tpl=`@CODE:<a href="[+url+]" class="pn-prev">← Previous Project</a>`
    ]]
    <a href="projects.html" class="pn-all">All Projects</a>
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`0`
        &nextQty=`1`
        &tpl=`@CODE:<a href="[+url+]" class="pn-next">Next Project →</a>`
    ]]
</nav>
```

### 5.3. С картинками-превью соседей

```
[[DLSiblings?
    &idType=`parents`
    &parents=`[*parent*]`
    &prevQty=`1`
    &nextQty=`1`
    &tvList=`image,alt`
    &tpl=`@CODE:<a href="[+url+]" class="sibling-card"><img src="[+image+]" alt="[+alt+]"><span>[+title+]</span></a>`
]]
```

### 5.4. Список всех соседей (сортировка по menuindex)

```
[[DLSiblings?
    &idType=`parents`
    &parents=`[*parent*]`
    &prevQty=`5`
    &nextQty=`5`
    &tpl=`@CODE:<li><a href="[+url+]">[+title+]</a></li>`
    &ownerTPL=`@CODE:<ul>[+dl.wrap+]</ul>`
]]
```

`&ownerTPL` — обёртка всего списка.

### 5.5. Только определённые шаблоны

```
[[DLSiblings?
    &idType=`parents`
    &parents=`[*parent*]`
    &prevQty=`1`
    &nextQty=`1`
    &addWhereList=`c.template = 7`
    &tpl=`@CODE:<a href="[+url+]">[+title+]</a>`
]]
```

### 5.6. Сортировка по дате

```
[[DLSiblings?
    &idType=`parents`
    &parents=`[*parent*]`
    &prevQty=`1`
    &nextQty=`1`
    &orderBy=`editedon DESC`
    &tpl=`@CODE:<a href="[+url+]">[+title+]</a>`
]]
```

---

## 6. Кольцевая перелинковка

**Встроена в сниппет.** Работает по кругу:

- **У первого элемента** `prev` = последний элемент.
- **У последнего элемента** `next` = первый элемент.

**Отключить нельзя.** Это by design.

**Для портфолио — плюс.** Клиент листает проекты по кругу, не упирается в тупик.

**Пример:**

Проекты: `A → B → C → D`

- На `A`: prev = `D`, next = `B`.
- На `B`: prev = `A`, next = `C`.
- На `D`: prev = `C`, next = `A`.

---

## 7. Типичные ошибки

### 7.1. Выводит больше соседей, чем нужно

**Причина:** не указан `&prevQty=` или `&nextQty=`. Сработал дефолт `2`.

**Решение:** указывать оба параметра **всегда**.

```
&prevQty=`1`
&nextQty=`0`
```

### 7.2. Ничего не выводит

**Причины:**
1. `&parents=` указывает на несуществующий ID.
2. Родитель имеет только одного потомка (текущий) — соседей нет.
3. `&addWhereList` отфильтровал всё.

**Решение:**
- Проверить `[*parent*]` — вывести его значение в шаблоне.
- Проверить, есть ли у родителя другие потомки.
- Убрать фильтр временно.

### 7.3. Ссылки ведут не туда

**Причина:** соседями становятся документы из другого раздела, если `&parents` указывает не туда.

**Решение:** проверить `&parents`. Обычно должно быть `[*parent*]` — родитель текущего документа.

### 7.4. Пустые ссылки (без title)

**Причина:** у соседа пустой `pagetitle` или `menutitle`.

**Решение:** заполнить заголовки у всех документов раздела.

### 7.5. `<` вместо стрелки в HTML

**Причина:** HTML-энтити в шаблоне не экранированы.

**Решение:** использовать `&larr;` и `&rarr;` вместо `←` и `→`, или вставить UTF-8 символы напрямую.

```
&tpl=`@CODE:<a href="[+url+]">← Previous</a>`
```
Заменить на:
```
&tpl=`@CODE:<a href="[+url+]">&larr; Previous</a>`
```

---

## 8. Отличия от похожих сниппетов

| Сниппет | Что делает |
|---|---|
| **DLSiblings** | Соседи документа (prev/next), с кольцевой перелинковкой |
| **DLPrevNext** | Только prev/next, без шаблонов |
| **DLSitemap** | Sitemap.xml |
| **DLMenu** | Меню из документов |
| **DLLast** | Последние документы |

**DLSiblings — самый гибкий.** Работает с шаблонами, множественные соседи, кольцевая перелинковка.

---

## 9. Полный рабочий пример для портфолио

```
<nav class="project-nav">
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`1`
        &nextQty=`0`
        &tpl=`@CODE:<a href="[+url+]" class="pn-prev">&larr; Previous Project</a>`
    ]]
    <a href="projects.html" class="pn-all">All Projects</a>
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`0`
        &nextQty=`1`
        &tpl=`@CODE:<a href="[+url+]" class="pn-next">Next Project &rarr;</a>`
    ]]
</nav>
```

**Работает:** навигация по проектам в разделе «Projects» (`/de/projects/` или `/en/projects/`).

---

**Конец справочника.**

---

<a id="docs-libs-dlsitemap-guide-md"></a>
## ФАЙЛ: `docs/libs/dlsitemap-guide.md`

# Справочник по DLSitemap (VoloLution CMS)

Этот документ описывает проверенный способ генерации `sitemap.xml` в VoloLution CMS с использованием обновлённого сниппета `DLSitemap`.

## 1. Настройка документа `sitemap.xml` в админке

1. Создайте документ с псевдонимом `sitemap.xml`.
2. Выберите шаблон **(blank)** (пустой шаблон без HTML-обёртки).
3. На вкладке **Настройки** укажите тип содержимого: **`text/xml`**.
4. Снимите галочку **Доступен для поиска** (хотя сниппет и так автоматически исключает сам себя из карты).

---

## 2. Правильный вызов сниппета (Golden Standard)

Сниппет сам формирует заголовок `Content-Type: application/xml`, декларацию `<?xml ...?>`, корневой тег `<urlset>` и автоматически подключает нужные TV-параметры (`sitemap_priority`, `sitemap_changefreq`, `relations`).

**На одноязычном сайте** в содержимое документа `sitemap.xml` вставьте только одну строку:
```php
[!DLSitemap!]
```

**На мультиязычном сайте (`evoBabel`)**, если корневые папки языков (`de`, `en` и т.д.) доступны для поиска:
```php
[!DLSitemap? &addWhereList=`c.alias NOT IN ('de','en')`!]
```
*(Совет: если в настройках корневых папок языков `de` и `en` просто снять галочку «Доступен для поиска», можно использовать короткий вызов `[!DLSitemap!]` без дополнительных параметров).*

---

## 3. Что сниппет делает автоматически

* **Исключает системные страницы:** сам документ `sitemap.xml`, страницу 404 (`error_page`), страницу ошибки доступа (`unauthorized_page`), страницу техработ (`site_unavailable_page`), а также все неопубликованные, удалённые и скрытые из поиска документы (`searchable = 0`).
* **Считает приоритет и частоту обновления:**
  * Страницы новее 1 дня → `priority = 1.0`, `changefreq = daily`
  * От 2 до 7 дней → `priority = 0.75`, `changefreq = weekly`
  * От 8 до 30 дней → `priority = 0.50`, `changefreq = weekly`
  * Старше 30 дней → `priority = 0.25`, `changefreq = monthly`
  * Главная страница сайта (`site_start`) всегда получает `priority = 1.0`.
* **Учитывает ручные TV-параметры:** если у страницы заполнены TV `sitemap_priority` или `sitemap_changefreq`, они перекрывают автоматический расчёт.
* **Генерирует `hreflang` для мультиязычности (`evoBabel`):** если у документа заполнено TV `relations`, сниппет сам проверяет, что переводы опубликованы и открыты для поиска, добавляет `<xhtml:link rel="alternate" hreflang="..." .../>` и автоматически проставляет `x-default` для языка по умолчанию.

---

## 4. Дополнительные параметры (при необходимости)

Стандартный вызов `[!DLSitemap!]` уже содержит оптимальные настройки, но при необходимости их можно переопределить:

| Параметр | По умолчанию | Назначение |
| :--- | :--- | :--- |
| `&parents` | `0` | ID родительского раздела, с которого начинать обход дерева (`0` — весь сайт). |
| `&maxDepth` | `10` | Максимальная глубина вложенности документов. |
| `&dateFormat` | `Y-m-d` | Формат даты в теге `<lastmod>` (по стандарту sitemaps.org). |
| `&addWhereList` | *(пусто)* | Дополнительное SQL-условие фильтрации документов (объединяется через `AND` с базовыми правилами). |
| `&tvList` | `sitemap_priority,sitemap_changefreq,relations` | Список подключаемых TV-параметров (пользовательские добавляются к обязательным). |

---

## 5. Критические правила и частые ошибки

### 5.1. Не оборачивайте вызов в `<urlset>` вручную
* ❌ **Неправильно:** писать в документе `<?xml version="1.0"...><urlset>[!DLSitemap!]</urlset>` — теги продублируются, и карта сайта выдаст ошибку XML.
* ✅ **Правильно:** вызывать только `[!DLSitemap!]`.

### 5.2. Пространство имён (`xmlns`)
Внутри сниппета прописаны строгие идентификаторы схем `http://sitemaps.org` и `http://w3.org`. Менять `http://` на `https://` в них нельзя — стандарт Sitemaps требует именно `http://`.

### 5.3. Настройка TV-параметров (`sitemap_priority` и `sitemap_changefreq`)
В настройках TV (поле «Возможные значения») порядок должен быть либо просто значения через `||`, либо в формате `Подпись==значение`:
* ✅ **Правильно:** `always||hourly||daily||weekly||monthly||yearly||never`
* ✅ **Правильно:** `Ежемесячно==monthly||Еженедельно==weekly`
* ❌ **Неправильно:** `monthly==Ежемесячно` (в базу запишется русское слово, что нарушит стандарт XML).

### 5.4. Кэширование
После любых изменений в настройках документов, TV-параметров или самого вызова сниппета очистите кэш сайта:
*Админка → Сайт → Очистить кэш*.

---

<a id="docs-libs-evo14-tv-managermanager-guide-md"></a>
## ФАЙЛ: `docs/libs/evo14-tv-managermanager-guide.md`

# Шпаргалка по TV-параметрам и ManagerManager в Evolution CMS 1.4 (VoloLution CMS)

Руководство по созданию дополнительных полей (TV), их переносу на нужные вкладки или в конкретные места формы редактирования документа (например, сразу под поле `description`) и выводу в шаблонах.

---

## 1. Где лежат правила ManagerManager и как это устроено

В Evolution CMS 1.4 (и сборке VoloLution CMS) за настройку внешнего вида формы документа отвечает плагин **ManagerManager**.

1. Перейдите в админке: **Элементы → Управление элементами → Плагины → ManagerManager → вкладка «Конфигурация»**.
2. Посмотрите параметр **`Configuration Chunk`**:
   * Если указано имя чанка (например, **`mm_rules`**) — плагин игнорирует файлы на сервере (`mm_rules.inc.php`) и читает правила **только из этого чанка** в админке (**Элементы → Чанки → `mm_rules`**).
   * Чанк `mm_rules` выполняется как PHP-код **без открывающего тега `<?php`** в начале, а вывод пользовательского JS/CSS в него делается через обычный `echo '<script>...</script>';`.

---

## 2. Пошаговая инструкция: создание TV и перенос под поле «Описание» (`description`)

### Шаг 1. Создание TV-параметров
1. Откройте: **Элементы → Управление элементами → Параметры (TV) → Новый параметр**.
2. Заполните:
   * **Имя параметра:** латиницей без пробелов (например, `slider-title-1`, `slider-title-2` и т.д.).
   * **Заголовок:** понятное название для контент-менеджера.
   * **Тип ввода:** `Текст`, `Текстовая область`, `Изображение` и др.
3. В блоке **Доступ шаблонов** отметьте галочкой нужные шаблоны (например, `home`) и нажмите **Сохранить**.

*(По умолчанию после этого поля появятся в самом низу вкладки «Общие» под редактором TinyMCE в разделе «Параметры (TV)»).*

---

### Шаг 2. Перенос TV-параметров строго под «Описание» (`description`)

Штатная функция `mm_moveFieldsToTab` умеет переносить TV только на другую вкладку целиком, но **не умеет** ставить их после конкретного стандартного поля на вкладке «Общие».

Чтобы поставить поля сразу под `description`, откройте чанк **`mm_rules`** (**Элементы → Чанки → `mm_rules`**) и вставьте **в самый конец чанка** следующий код:

```php
// --- Перенос TV под поле description ---
echo '<script>
document.addEventListener("DOMContentLoaded", function() {
    var descInput = document.querySelector("[name='description']");
    if (!descInput) return;
    var target = descInput.closest(".form-row, .row, tr");
    
    // Указываем имена TV в ОБРАТНОМ порядке (снизу вверх),
    // чтобы в админке они выстроились сверху вниз: 1 -> 2 -> 3 -> 4
    ["slider-title-4", "slider-title-3", "slider-title-2", "slider-title-1"].forEach(function(name) {
        var elems = document.querySelectorAll("small, span, label, div");
        for (var i = 0; i < elems.length; i++) {
            if (elems[i].textContent.trim() === "[*" + name + "*]") {
                var row = elems[i].closest(".form-row, .row, tr");
                if (row && target && row !== target) {
                    target.parentNode.insertBefore(row, target.nextSibling);
                }
                break;
            }
        }
    });
});
</script>' . "
";
```

#### Системные имена стандартных полей (если нужно вставить после другого поля):
Замените `description` в строке `querySelector("[name='description']")` на нужное имя:
* `pagetitle` — Заголовок
* `longtitle` — Расширенный заголовок
* `description` — Описание
* `alias` — Псевдоним
* `introtext` — Аннотация
* `menutitle` — Пункт меню

---

## 3. Альтернативные штатные варианты в чанке `mm_rules`

Если не нужно встраивать поля в середину вкладки «Общие», используйте встроенные функции ManagerManager (вставляются в чанк `mm_rules` без тегов `<script>`).

### Вариант А: Вынести поля на отдельную вкладку (как вкладка SEO)
```php
// 1. Создаем новую вкладку: ('Заголовок вкладки', 'id_вкладки', 'роли', 'id_шаблонов')
mm_createTab('Слайдер', 'slider_tab', '', '');

// 2. Переносим в нее нужные TV-параметры через запятую
mm_moveFieldsToTab(
    'slider-title-1,slider-title-2,slider-title-3,slider-title-4',
    'slider_tab',
    '',
    ''
);
```
*Примечание: Если вкладка нужна только для конкретного шаблона (например, с ID `5`), укажите `'5'` четвертым параметром в обеих функциях.*

### Вариант Б: Скрыть ненужные стандартные поля для всех или для конкретной роли
```php
// Скрыть поля longtitle и introtext для роли с ID 3 (например, контент-менеджер)
mm_hideFields('longtitle,introtext', '3');

// Скрыть поле для всех, кроме администраторов (роль !1)
mm_hideFields('link_attributes', '!1');
```

### Вариант В: Переименовать стандартное поле или добавить подсказку
```php
// Переименовать поле introtext в "Краткий анонс"
mm_renameField('introtext', 'Краткий анонс');

// Добавить поясняющий текст под полем description
mm_changeFieldHelp('description', 'Рекомендуемая длина — 140–160 символов');
```

### Вариант Г: Включить превью для TV типа «Изображение» и теги
```php
// Показывать миниатюры картинок у всех TV типа Image
mm_widget_showimagetvs();

// Превратить текстовое поле в удобный ввод тегов через запятую
mm_widget_tags('seo_keywords', ',');
```

---

## 4. Как вывести созданные TV-параметры на сайте

### 1. Прямой вывод на текущей странице (в шаблоне или чанке)
```html
<h1>[*slider-title-1*]</h1>
<p>[*slider-title-2*]</p>
```

### 2. Вывод TV другой страницы (например, с главной ID `1`)
Используйте сниппет `DocInfo` или `getField`:
```html
[[DocInfo? &docid=`1` &field=`slider-title-1`]]
```

### 3. Вывод TV внутри списков `DocLister`
Обязательно укажите имена TV в параметре `&tvList`, а в шаблоне выводите с префиксом `tv.`:
```html
[[DocLister?
    &parents=`2`
    &tvList=`slider-title-1,slider-title-2`
    &tpl=`@CODE: <div>[+tv.slider-title-1+] — [+tv.slider-title-2+]</div>`
]]
```

---

## 5. Частые грабли и как их избежать

1. **Не ставьте `<?php` и `?>` в чанке `mm_rules`:** чанк уже выполняется внутри PHP-парсера плагина.
2. **Не используйте `$modx->Event->output(...)` без тегов `<script>` внутри `mm_rules`:** в сборке VoloLution CMS чанк `mm_rules` выводит код напрямую в HTML-поток (через `echo`), поэтому голый JS без `<script>` сломает верстку и соседние скрипты.
3. **Не забывайте привязывать TV к шаблону:** если у TV не стоит галочка во вкладке «Доступ шаблонов», он не появится на странице редактирования документа, даже если прописан в `mm_rules`.

---

<a id="docs-libs-htaccess-md"></a>
## ФАЙЛ: `docs/libs/htaccess.md`

# Studio Milstein — кэш, URL, языки

**Проект:** studio-milstein.de  
**Дата:** 15.10.2026  
**Проблемы:** UTM-ссылки дают 404, HTML кэшируется браузером (правки не видны), DE/EN-переключатель показывает неверный язык.

---

## 1. Итоговый `.htaccess`

Файл лежит в корне сайта: `/.htaccess`  
Ниже — **полная рабочая версия**, включая стандартные правила Evo и все наши правки.

```apache
# For full documentation and other suggested options, please see
# http://rtfm.modx.com/evolution/1.0/administration/friendly-url-solutions
# including for unexpected logouts in multi-server/cloud environments
# and especially for the first three commented out rules

#php_flag register_globals Off
AddDefaultCharset utf-8
#php_value date.timezone Europe/Moscow

#Options +FollowSymlinks
RewriteEngine On
RewriteBase /

# --- НАЧАЛО: Правила перенаправления (совместимо с Evo) ---

# 1. Принудительный HTTPS для всех доменов
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]

# 2. Убираем www для studio-milstein.de
RewriteCond %{HTTP_HOST} ^www\.studio-milstein\.de$ [NC]
RewriteRule ^(.*)$ https://studio-milstein.de/$1 [R=301,L]

# 3. Перенаправляем studio-milstein.com (и www) на .de
RewriteCond %{HTTP_HOST} ^(www\.)?studio-milstein\.com$ [NC]
RewriteRule ^(.*)$ https://studio-milstein.de/en/ [R=301,L]

# --- КОНЕЦ: Правила перенаправления ---

# Fix Apache internal dummy connections from breaking [(site_url)] cache
RewriteCond %{HTTP_USER_AGENT} ^.*internal\ dummy\ connection.*$ [NC]
RewriteRule .* - [F,L]

#redirect http to https
#RewriteCond %{HTTP:SSL} !=1 [NC]
#RewriteRule ^(.*) https://%{SERVER_NAME}/$1 [L,R=301]

# Rewrite domain.com -> www.domain.com -- used with SEO Strict URLs plugin
#RewriteCond %{HTTP_HOST} !^$
#RewriteCond %{HTTP_HOST} !^www\. [NC]
#RewriteCond %{HTTP_HOST} (.+)$
#RewriteRule ^(.*)$ http://www.%1/$1 [R=permanent,L] . 

# without www
#RewriteCond %{HTTP_HOST} .
#RewriteCond %{HTTP_HOST} !^example\.com [NC]
#RewriteRule (.*) http://example.com/$1 [R=301,L]

# without www all domains
#RewriteCond %{HTTP_HOST} .
#RewriteCond %{HTTP_HOST} ^www.(.*)$ [NC]
#RewriteRule ^(.*)$ http://%1/$1 [R=301,L]

# 301 that removes index.php?q= from all urls
#RewriteCond %{THE_REQUEST} \s/+index\.php\?&q=([^\s&]+) [NC]
#RewriteRule ^ /%1? [R=301,L]
#RewriteCond %{THE_REQUEST} \s/+index\.php\?q=([^\s&]+) [NC]
#RewriteRule ^ /%1? [R=301,L]

# Exclude /assets and /manager directories and images from rewrite rules
RewriteRule ^(manager|assets|js|css|images|img)/.*$ - [L]
RewriteRule \.(jpg|jpeg|png|gif|ico)$ - [L]

# --- Убираем UTM-метки до Evo (иначе 404) ---
RewriteCond %{QUERY_STRING} ^(.+)$ [NC]
RewriteCond %{QUERY_STRING} (^|&)(utm_[^&]*|gclid|fbclid|yclid|_openstat|from|referrer)=[^&]*&?(.*)$ [NC]
RewriteRule ^(.*)$ /$1?%1%3 [L,R=301]

# For Friendly URLs
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?q=$1 [L,QSA]

# Reduce server overhead by enabling output compression if supported.
#php_flag zlib.output_compression On
#php_value zlib.output_compression_level 5

# Управление кэшем браузера для HTML, CSS и JS
<IfModule mod_headers.c>
    # Статика — кэшируем нормально
    SetEnvIf Request_URI "\.(css|js|jpg|jpeg|png|gif|webp|svg|woff|woff2|ttf|otf|eot|ico|pdf)$" IS_STATIC
    # HTML и всё остальное — не кэшируем
    Header set Cache-Control "no-cache, no-store, must-revalidate, max-age=0" env=!IS_STATIC
    Header set Pragma "no-cache" env=!IS_STATIC
    Header set Expires "0" env=!IS_STATIC
</IfModule>
# --- КОНЕЦ: Кэш браузера ---

2. Разбор каждого правила
2.1. HTTPS-редирект
apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
Условие: запрос пришёл по http://.

Действие: редирект 301 на тот же адрес с https://.

%{HTTP_HOST} — берёт текущий домен (не хардкодим studio-milstein.de, работает и на тестовых поддоменах).

[R=301,L] — постоянный редирект, остановить обработку.

2.2. Убираем www
apache
RewriteCond %{HTTP_HOST} ^www\.studio-milstein\.de$ [NC]
RewriteRule ^(.*)$ https://studio-milstein.de/$1 [R=301,L]
Условие: домен www.studio-milstein.de (регистронезависимо).

Действие: редирект на studio-milstein.de без www.

[NC] — case-insensitive (WWW и www — одно и то же).

2.3. Домен .com → .de
apache
RewriteCond %{HTTP_HOST} ^(www\.)?studio-milstein\.com$ [NC]
RewriteRule ^(.*)$ https://studio-milstein.de/$1 [R=301,L]
Условие: домен studio-milstein.com с www или без.

Действие: редирект на studio-milstein.de.

(www\.)? — необязательная группа: ловит и www.studio-milstein.com, и studio-milstein.com.

⚠️ Важно: для этого правила у .com должен быть SSL. Иначе браузер покажет «небезопасное соединение» до редиректа. Оптимально — настроить редирект .com → .de в панели STRATO, а не в .htaccess.

2.4. UTM-метки → 301 на чистый URL
apache
RewriteCond %{QUERY_STRING} ^(.+)$ [NC]
RewriteCond %{QUERY_STRING} (^|&)(utm_[^&]*|gclid|fbclid|yclid|_openstat|from|referrer)=[^&]*&?(.*)$ [NC]
RewriteRule ^(.*)$ /$1?%1%3 [L,R=301]
Зачем: без этого правила Evo получает q=studio.html&utm_source=test и ищет документ с алиасом studio.html&utm_source=test. Такого нет → 404. Все рекламные ссылки (?utm_source=..., ?gclid=..., ?fbclid=...) ломались.

Как работает:

Условие 1: в строке запроса есть хоть что-то (^(.+)$).

Условие 2: regex ловит UTM-параметр в строке запроса:

(^|&) — начало строки или &

(utm_[^&]*|gclid|fbclid|yclid|_openstat|from|referrer) — имя параметра

= — знак равенства

[^&]* — значение (до следующего &)

&?(.*)$ — опциональный & и остаток строки

Действие: редирект 301 на /$1?%1%3

$1 — путь без строки запроса

%1 — первая группа из условия 1 (всё до UTM)

%3 — третья группа (всё после UTM)

Что это даёт:

?utm_source=test → 301 → / (чистый URL)

?foo=1&utm_source=test&bar=2 → 301 → /?foo=1&bar=2 (другие параметры сохраняются)

Метрика: Google Analytics и Яндекс.Метрика ловят UTM из JS (window.location.search) до редиректа. Данные не теряются.

⚠️ Внимание: from и referrer в списке — это распространённые имена. Если на сайте есть свои параметры с такими именами — они тоже будут резаться. Если не нужны — убери их из regex, оставь только utm_*|gclid|fbclid|yclid|_openstat.

2.5. Cache-Control для HTML
apache
<IfModule mod_headers.c>
    SetEnvIf Request_URI "\.(css|js|jpg|jpeg|png|gif|webp|svg|woff|woff2|ttf|otf|eot|ico|pdf)$" IS_STATIC
    Header set Cache-Control "no-cache, no-store, must-revalidate, max-age=0" env=!IS_STATIC
    Header set Pragma "no-cache" env=!IS_STATIC
    Header set Expires "0" env=!IS_STATIC
</IfModule>


Зачем: стандартный <FilesMatch "\.(html|css|js)$"> не работает в Evo. URL страниц вида https://studio-milstein.de/en/studio.html — с .html, но Friendly URLs без расширения тоже существуют (https://studio-milstein.de/ — главная). А браузеры кэшируют HTML надолго, если сервер не даёт Cache-Control.

Как работает:

SetEnvIf Request_URI ... — если URL заканчивается на .css, .js, .jpg и т.д. — ставим переменную окружения IS_STATIC.

Header set Cache-Control ... env=!IS_STATIC — заголовок добавляется для всего, кроме статики (env=!IS_STATIC означает «если НЕ IS_STATIC»).

Header set Pragma / Expires — дополнительные заголовки для старых браузеров, дублируют Cache-Control.

Итого:

HTML-страницы Evo → no-cache, no-store, must-revalidate, max-age=0 → браузер каждый раз проверяет свежесть.

CSS, JS, картинки → кэшируются нормально → быстрее для посетителя.

Проверка:

F12 → Network → клик по HTML-запросу → вкладка Headers → Response Headers.

Должны быть две строки Cache-Control:

private, must-revalidate (от Evo)

no-cache, no-store, must-revalidate, max-age=0 (от .htaccess)

Браузер берёт самую строгую → no-cache.

⚠️ Если mod_headers не подключён — блок молча игнорируется, HTML кэшируется. Проверить можно через phpinfo() → apache2handler → Loaded Modules → должен быть mod_headers.

3. Что делали — хронология фиксов
3.1. UTM-метки дают 404
Симптом: https://studio-milstein.de/en/studio.html?utm_source=test → 404.
Причина: QSA в правиле Friendly URLs приклеивал utm_source=test к q, Evo искал несуществующий алиас.
Решение: правило редиректа, срезающее UTM до Evo.

3.2. HTML кэшируется браузером — правки не видны
Симптом: после правки в админке посетители видят старую версию. Помогает только Ctrl+F5.
Причина: сервер не отдавал Cache-Control: no-cache для HTML-страниц. Стандартный <FilesMatch "\.html$"> в Evo не срабатывает (URL без расширения).
Решение: SetEnvIf + Header с env=!IS_STATIC.

3.3. DE/EN-переключатель показывает неверный язык
Симптом: на /en/studio.html активна DE, а должна быть EN.
Причина: конфликт EvoBabel + серверного кэша Evo (docid_N.pageCache.php). Кэш хранит HTML с языком из сессии того, кто его сгенерировал.
Решение: на языковых корневых документах (/ и /en/) снять галку «Cache aktiv». После этого кэш Cache-Control: no-cache для HTML работает правильно.

4. Проверка после правок
UTM-ссылка:
https://studio-milstein.de/en/studio.html?utm_source=test
→ 301 → https://studio-milstein.de/en/studio.html → 200 OK.

Cache-Control:
F12 → Network → HTML-запрос → Response Headers → есть no-cache, no-store....

Правки видны сразу:
Изменить pagetitle в админке → сохранить → открыть на фронте без Ctrl+F5. Должно быть видно.

Язык:
/ → DE активна. /en/studio.html → EN активна.

Статика кэшируется:
F12 → Network → CSS-запрос → Response Headers → нет no-cache (кэшируется по дефолту STRATO).

iPhone клиентки:
Попросить: Safari → Настройки → Очистить историю и данные сайтов.
После этого открыть сайт заново.

5. Грабли
5.1. FilesMatch "\.html$" не покрывает Evo-страницы
Evo через Friendly URLs отдаёт страницы без расширения: https://studio-milstein.de/, https://studio-milstein.de/en/studio.html (с .html), https://studio-milstein.de/studio/ (без).
FilesMatch работает только с расширениями в имени файла — а сервер отдаёт index.php, не HTML-файл.

Решение: использовать SetEnvIf Request_URI — он работает с URL, а не с именем файла.

5.2. Два Cache-Control — это нормально
Evo добавляет свой Cache-Control: private, must-revalidate. Наш .htaccess добавляет второй. Браузер объединяет и берёт самую строгую директиву. Ничего страшного — работает.

5.3. UTM-редирект — только для HTTP-метода GET
Правило работает с URL. POST-запросы (формы) не задевает. Если понадобится резать UTM и в POST — отдельная задача.

5.4. .com без SSL
Редирект .com → .de в .htaccess не сработает корректно без SSL на .com. Браузер покажет предупреждение до того, как отправит запрос.
Решение: настроить редирект в панели STRATO (Weiterleitung), а не в .htaccess.

5.5. STRATO и mod_headers
STRATO обычно имеет mod_headers включённым. Если блок <IfModule mod_headers.c> не срабатывает — проверить через phpinfo(): раздел apache2handler → Loaded Modules → mod_headers.

Если не включён — обратиться в поддержку STRATO.

6. Связанные документы
FormLister — форма обратной связи: docs/formlister-project-form.md

Кэш Evo — настройки: системные настройки → Сайт → cache_type = 1

Дата создания: 15.10.2026
Автор: по итогам сессии диагностики
Проект: studio-milstein.de

---

<a id="docs-libs-simplegallery-cheatsheet-md"></a>
## ФАЙЛ: `docs/libs/simplegallery-cheatsheet.md`

# Шпаргалка по SimpleGallery и sgLister (Evolution CMS)

## 1. Поля SimpleGallery (Админка → База и плейсхолдеры)

| Поле в админке | Плейсхолдер | Что выводит |
| :--- | :--- | :--- |
| **Название** | `[+sg_title+]` / `[+e.sg_title+]` | Заголовок (`e.` экранирует кавычки для `alt="..."`). |
| **Описание** | `[+sg_description+]` / `[+e.sg_description+]` | Текст описания. |
| **Дополнительно** | `[+sg_add+]` | Дополнительное текстовое поле. |
| **Показывать** | `[+sg_isactive+]` | Статус (`1` — активен, `0` — скрыт; неактивные не выводятся). |
| **Файл** | `[+sg_image+]` | Путь к оригиналу фото (`assets/galleries/3/24.jpg`). |
| **ID** | `[+sg_id+]` | Уникальный ID записи в БД. |
| *(Скрытое)* | `[+sg_index+]` | Внутренний вес сортировки (не использовать как порядковый номер `1, 2, 3`!). |

---

## 2. Главные параметры шаблонов (`sgLister` и `DocLister`)

* **`&ownerTPL`** — общая обертка всего списка (`<div class="...">[+dl.wrap+]</div>`). Если фото нет — обертка не выведется.
* **`&tplFirst`** — шаблон **первого** элемента (удобно для добавления класса `active`).
* **`&tpl`** — шаблон **остальных** элементов.
* **`&tplLast`** — шаблон **последнего** элемента.
* **`&tplOdd` / `&tplEven`** — нечетные / четные элементы.
* **`&noneTPL`** — заглушка, если галерея пуста (работает вместе с `&noneWrapOuter=`0``).
* **`&parents=`15``** — взять галерею с другой страницы (ID `15`).
* **`&display=`5``** — вывести только первые 5 фото.

---

## 3. Системные плейсхолдеры и модификаторы (Особенности сборки)

1. **Счетчик цикла `[+dl.iteration+]` + модификатор `:math`**
   * В **`&tplFirst`** первый элемент уже равен `1`, поэтому используем `[+dl.iteration:math=`?+0`+]`.
   * В **`&tpl`** (для 2-го и следующих элементов) используется `[+dl.iteration:math=`?+1`+]`, чтобы получить `2, 3, 4...`.
2. **`[+dl.total+]`** — общее количество выведенных слайдов.
3. **`[+dl.class+]`** — системные классы (`first`, `last`, `odd`, `even`).
4. **Ограничение `@CODE:`** — HTML-код внутри `&tpl=`@CODE: ...`` работает, а PHP-код внутри `&prepare=`@CODE: ...`` заблокирован безопасностью. Для сложной логики нужен отдельный сниппет.

---

## 4. Проверенный рабочий код слайдера

```html
<!-- 1. Слайды -->
<div class="hero-slides">
    [[sgLister?
        &tplFirst=`@CODE: <div class="hero-slide active"><img src="[+sg_image+]" alt="[+e.sg_title+]"></div>`
        &tpl=`@CODE: <div class="hero-slide"><img src="[+sg_image+]" alt="[+e.sg_title+]"></div>`
    ]]
</div>

<!-- 2. Заголовки слайдов -->
<div class="slider-labels">
    [[sgLister?
        &tplFirst=`@CODE: <span class="active">[+sg_title+]</span>`
        &tpl=`@CODE: <span>[+sg_title+]</span>`
    ]]
</div>

<!-- 3. Нумерация 01, 02, 03 -->
<div class="slider-numbers">
    [[sgLister?
        &tplFirst=`@CODE: <span class="active">0[+dl.iteration:math=`?+0`+]</span><div class="num-line"></div>`
        &tpl=`@CODE: <span>0[+dl.iteration:math=`?+1`+]</span>`
    ]]
</div>

<!-- 4. Точки навигации -->
<div class="slider-dots">
    [[sgLister?
        &tplFirst=`@CODE: <button class="dot active" aria-label="Slide [+dl.iteration:math=`?+0`+]"></button>`
        &tpl=`@CODE: <button class="dot" aria-label="Slide [+dl.iteration:math=`?+1`+]"></button>`
    ]]
</div>

<!-- 5. Стрелки -->
<div class="slider-arrows">
    <button class="arrow prev" aria-label="Zurück">←</button>
    <button class="arrow next" aria-label="Weiter">→</button>
</div>
```

---

## 5. Превьюшки через `phpthumb`

```html
[[sgLister?
    &thumbSnippet=`phpthumb`
    &thumbOptions=`w=400&h=300&zc=1`
    &tpl=`@CODE: <img src="[+thumb.sg_image+]" alt="[+e.sg_title+]">`
]]
```

---

## 6. Расширение полей в окне редактирования SimpleGallery

Чтобы добавить свои поля (например, ссылку или цену) без изменения таблиц БД, их можно сохранять в стандартное JSON-поле `sg_properties`:
1. Скопировать шаблон редактирования из `assets/plugins/simplegallery/tpl/` в свою папку (например, `assets/plugins/simplegallery/custom/tpl/`).
2. Добавить инпуты с именами вида `name="properties[link]"` и значением `value="[+properties.link+]"`.
3. Указать путь к кастомным шаблонам в настройках плагина SimpleGallery и при выводе через `sgLister` использовать `&jsonField=`sg_properties`` для доступа к плейсхолдерам `[+sg_properties.link+]`.

---

<a id="docs-patches-manifest-md"></a>
## ФАЙЛ: `docs/patches-manifest.md`

# 🔧 PATCHES MANIFEST — VoloLution CMS

**Сборка:** форк Evolution CMS 1.4.37 (CE)  
**Апстрим:** `https://github.com` (тег `1.4.37`)  
**Наш репо:** `https://github.com`  
**Окружение:** Windows + Laragon, PHP 8.5.10, MySQL 8.0.30, nginx  
**Сайт:** vol.test | **Прод:** studio-milstein.de | **БД:** vol, префикс gyl8_  
**Последнее обновление манифеста:** 13.10.2026  
**Назначение:** реестр файлов, которые **отличаются от апстрима CE**. Используется при `git merge` security-фиксов и релизов апстрима — чтобы понимать, где будут конфликты.

---

## Как пользоваться (форк-модель)

Патчи ядра теперь — обычные коммиты в форке. Ручной накат не нужен. Этот файл нужен для другого:

1. Вышел релиз или security-фикс апстрима.
2. Смотрим diff: `https://github.com`.
3. **Сверяем список изменённых файлов с этим реестром.**
4. Если апстрим тронул файл из реестра — потенциальный конфликт. Разбираем вручную при `git merge`.
5. Если файла из реестра нет в diff — конфликта нет.

**Git-команды для мержа:**
```bash
git fetch upstream
git checkout -b merge/upstream-YYYY-MM
git merge upstream/1.4.x
# разрешаем конфликты
git checkout main
git merge merge/upstream-YYYY-MM
```

---

## ЯДРО — 16 ФАЙЛОВ (отличия от апстрима CE 1.4.37)

### 1. `manager/includes/protect.inc.php`
* **Правка:** убран `E_STRICT` из `error_reporting()`
* **Строка:** 6
* **CHANGELOG:** 2.1

### 2. `manager/includes/extenders/dbapi.mysqli.class.inc.php`
* **Правка A:** `SET SESSION sql_mode='';` в `connect()` — **MySQL 8.x-фикс**, не PHP.
  * Критичен для MySQL 8.0 и 8.4.
  * Без него Evo падает на первом запросе (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`).
  * Проверено на Beget (MySQL 8.0) и Laragon.
  * На MySQL 5.7 — не обязателен, но не мешает.
* **Правка B:** `escape_string($s ?? '')` в `escape()` — PHP 8.5-фикс.
* **CHANGELOG:** 2.2

### 3. `assets/lib/class.modxRTEbridge.php`
* **Правка:** `($modx->config['manager_language'] ?? 'english')` в `initLang()`
* **Строка:** ~807
* **CHANGELOG:** 2.3

### 4. `manager/includes/preload.functions.inc.php`
* **Правка A:** `session_set_cookie_params([...])` + SameSite=Lax
* **Правка B:** `session_regenerate_id(true)`
* **Правка C:** `csrf_token()` через `getCurrentCsrfToken()`
* **Правка D:** `csrf_field()` с `htmlspecialchars()`
* **CHANGELOG:** 3.1

### 5. `manager/includes/header.inc.php`
* **Правка A:** CSRF meta-тег `<?= csrfTokenMeta() ?>`
* **Правка B:** CSRF JS-блок — **единственный**, объединён 11.10.2026
* **Правка C:** `$modx_manager_charset ?? 'UTF-8'`
* **Правка D:** `$modx_lang_attribute ?? 'en'`
* **Правка E:** no-cache мета-теги для админки (11.10.2026)
* **Задача D техдолга CSRF — ✅ закрыта** (дублирование JS устранено)
* **CHANGELOG:** 2.4, 2.8, 3.4, 19

### 6. `manager/includes/accesscontrol.inc.php`
* **Правка:** CSRF-проверка POST + whitelist `[8, 67, 112, 118]`
* **CHANGELOG:** 3.3

### 7. `install/config.inc.tpl`
* **Правка A:** CSRF-функции (`generateCsrfToken`, `getCurrentCsrfToken`, `getRequestCsrfToken`, `validateCsrfToken`, `checkCsrfToken`, `clearCsrfTokens`, `csrfTokenField`, `csrfTokenMeta`)
* **Правка B:** `!empty($modx->config['debug'])` в `checkCsrfToken()`
* **Правка C:** Проверка Origin / Referer в `checkCsrfToken()` (Задача B, 15.11.2026)
* **CHANGELOG:** 3.2, 3.5, 3.7

### 8. `manager/includes/config.inc.php`
* **Правка:** `!empty($modx->config['debug'])` в `checkCsrfToken()`
* **CHANGELOG:** 3.5
* **ВНИМАНИЕ:** это локальный файл, **не коммитится** (в `.gitignore`). Правка хранится в `install/config.inc.tpl` и `docs/`.

### 9. `manager/actions/mutate_content.dynamic.php`
* **Правка A:** `($modx->config['use_breadcrumbs'] ?? 0)` — строка 601
* **Правка B:** `$which_editor = $modx->config['which_editor'] ?? 'none'` — 909–910
* **Правка C:** `($modx->config['which_editor'] ?? 'none')` — ~918
* **Правка D:** `$editor = $modx->config['which_editor'] ?? 'none'` — ~942
* **Правка E:** `($modx->config['group_tvs'] ?? 0)` — 1375
* **Правка F:** `($use_udperms ?? 0)` — 1383
* **CHANGELOG:** 2.5

### 10. `assets/plugins/codemirror/codemirror.plugin.php`
* **Правка A:** `($modx->config['manager_theme_mode'] ?? 0)` — 45
* **Правка B:** `($modx->config['which_editor'] ?? 'none')` — 52
* **Внимание:** это пакет CE
* **CHANGELOG:** 2.6

### 11. `assets/plugins/managermanager/mm.inc.php`
* **Правка:** `datepicker_offset ?? ''` — 212
* **Внимание:** это пакет CE
* **CHANGELOG:** 2.7

### 12. `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.class.php`
* **Правка:** `$filename{0}` → `$filename[0]`
* **Внимание:** это пакет CE
* **CHANGELOG:** 2.7

### 13. `assets/plugins/managermanager/widgets/ddresizeimage/phpthumb.functions.php`
* **Правка:** `$string{$i}` → `$string[$i]`
* **Внимание:** это пакет CE
* **CHANGELOG:** 2.7

### 14. `manager/processors/login.processor.php`
* **Правка:** Очистка CSRF-токенов (`clearCsrfTokens()`) после `$_SESSION['mgrValidated'] = 1;`
* **Причина:** Ротация токенов при входе (Задача A)
* **CHANGELOG:** 3.6

### 15. `manager/processors/logout.processor.php`
* **Правка:** Очистка CSRF-токенов и удаление cookie `modx_remember_manager` перед `@session_destroy();`
* **Причина:** Ротация токенов при выходе + чистый логаут (Задача A)
* **CHANGELOG:** 3.6

### 16. `index.php` (корень сайта) — GDPR-патч (09.11.2026 / 14.11.2026)
* **Правка:** Отложенный запуск `startCMSSession()`. Сессия стартует только для запросов из `/manager/` (включая Referer) или если уже есть Evo-куки (`evo*`, `PHPSESSID`).
* **Исправление 14.11.2026:** Устранена логическая ошибка с константой `NO_SESSION`. Теперь проверка объединена в один блок `if...else` в конце файла.
* **Причина:** GDPR / TTDSG (запрет установки cookie до согласия), совместимость с `evoBabelLexicon` и корректная работа админ-сессии на фронтенде.
* **CHANGELOG:** 21, 21.1

## ПАКЕТЫ С ПРАВКАМИ — 9 ПАКЕТОВ

### MultiTV
* `assets/tvs/multitv/includes/multitv.class.php` — 10 правок `??`
* `assets/tvs/multitv/settings/default.setting.inc.php` — 1 правка
* **CHANGELOG:** 4.1

### FormResults
* `assets/modules/formresults/core/src/FormResults.php` — autoload
* `assets/modules/formresults/core/templates/forms_list.tpl` — 3 правки
* **CHANGELOG:** 4.2

### SimpleTube
* `assets/plugins/simpletube/lib/controller.class.php` — 4 правки
* `assets/snippets/simpletube/lib/SimpleTube/simpletube.class.php` — 1 правка
* **CHANGELOG:** 4.3

### evoSearch
* `assets/plugins/evoSearch/plugin.class.php` — 5 правок
* **CHANGELOG:** 4.4

### editDocs
* `assets/lib/MODxAPI/modResource.php` — роли `[1, 4]`
* `assets/modules/editdocs/editdocs.class.php` — 5 групп
* **CHANGELOG:** 4.5

### MultiCategories
* `assets/plugins/multicategories/lib/model.php` — `\Exception`, `protected \$log`
* **CHANGELOG:** 4.6

### WebP Converter (11.10.2026)
* **Код плагина в админке:**
  * `if (empty(\(o)) break;` — защита от пустого контента * `mb_convert_encoding(..., 'HTML-ENTITIES', ...)` → `mb_encode_numericentity(...)` * `\)_SERVER['HTTP_ACCEPT'] ?? ''`, `\(_SERVER['HTTP_USER_AGENT'] ?? ''` * `libxml_clear_errors()` + восстановление `libxml_use_internal_errors` * `install/assets/plugins/webpconverter.tpl` — дескриптор v1.1.0 * `assets/plugins/webpconverter/plugin.webpconverter.php` — **не менялся** * **CHANGELOG:** 4.7  ### FormLister (13.10.2026) * `assets/snippets/FormLister/lib/Validator.php` — метод `sanitizeEmail()`: * `!empty(\)email)` — не обрабатывать пустую строку
  * `if (empty(\(_email[1])) return\)email;` — нет домена → вернуть как есть
  * `try/catch (\ValueError)` — защита от невалидного IDN
* **Причина:** PHP 8.4+ бросает `ValueError` при пустой строке в `idn_to_ascii()`
* **CHANGELOG:** 4.8

### SimpleGallery (12.11.2026)
* `assets/plugins/simplegallery/lib/plugin.class.php` — метод `createTable()`:
  * `ENGINE=MyISAM` → `ENGINE=InnoDB DEFAULT CHARSET=utf8`
  * Убраны `NOT NULL` у `TEXT` и `datetime` (совместимость с MySQL 8+ strict mode)
* `packages/SimpleGallery.zip` — обновлён (12.11.2026)
* **CHANGELOG:** 4.9

---

## ПАКЕТЫ БЕЗ ПРАВОК — 7 ПАКЕТОВ

| # | Пакет | Тип | CHANGELOG |
| :--- | :--- | :--- | :--- |
| 1 | DocLister | сниппет | 5 |
| 2 | EvoBabel | плагин | 5 |
| 3 | evoFileManagerDialog | плагин | 5 |
| 4 | FirstChildRedirect | сниппет | 5 |
| 5 | MonthDate | сниппет | 5 |
| 6 | DLSiblings | сниппет | 5 |
| 7 | phpThumb | библиотека | — |

* **FormLister (13.10.2026):** переведён из «без правок» в «с правками» — PHP 8.4+ падал на пустом email.
* **ВАЖНО (10.10.2026):** SimpleGallery на проде `studio-milstein.de` не создал таблицу `sg_images`. Решено вручную (SQL). **Стратегическое решение — SchemaGuard** (см. `docs/roadmap.md`, этап 0.3).
* **WebP Converter (11.10.2026):** переведён из «без правок» в «с правками» — PHP 8.5 падал на `loadHTML()` при пустом контенте.

---

## СВОЙ STORE — отдельный модуль

Правки не затрагивают ядро CE. Не сломается при обновлении.

**Файлы с правками:**
* `assets/modules/store/core.php` — `\$version = "1.0.0"`, удалён fallback на `extras.evo.im`, `\(errors = []`, `copyFolder()` без строки `if (!\)objects->getDepth() && \(object->isFile()) continue;`, `downloadFile()` переписан, `\)PACK[\(value][\)row['name']] = '1'`
* `assets/modules/store/api.php` — новый, прокси каталога
* `assets/modules/store/template/main.html` — без fancybox/логина/self-update, `window.STORE_API`, `.extra-meta` в карточке
* `assets/modules/store/js/store.js` — без `blockedPackages`/`packageDescriptions`, `window.STORE_API` в query, без сравнения версий
* `assets/modules/store/css/style.css` — иконки типов через `::before`, `.extra-meta`
* `assets/modules/store/installer/instprocessor-fast.php` — удалён `\(dbase . '.'` из DELETE (строка ~209), выбор языка через `manager_language` * `assets/modules/store/installer/setup.info.php` — `\)params['input_options'] ?? ''` (строка 66)
* `assets/modules/store/installer/lang/` — оставлены только `russian-UTF8.inc.php` и `english.inc.php`
* `assets/modules/store/lang/` — оставлены только `russian-UTF8.php` и `english.php`
* `install/assets/modules/store.tpl` — переписан (VoloLution Store)

**CHANGELOG:** раздел 14.

## КАСТОМНЫЕ TV — ❌ ОТКАЗАЛИСЬ (21.10.2026)

**Статус:** Разработка отменена. Из проекта удалено (`CHANGELOG`: раздел 20).

### `image_alt_caption` и сниппет `getImage`
* **Что было:** кастомная TV через `Custom Input` + `@INCLUDE/assets/tvs/image_alt_caption/image_alt_caption.php` (три поля + превью в JSON) и сниппет вывода `assets/snippets/getImage/snippet.getImage.php` (`[[getImage? &tv=image_studio]]`).
* **Причина отказа:** в Evo 1.4 при сохранении документа движок жёстко ожидает стандартное поле `tv{ID}`. Скрипт TV генерировал промежуточное поле `tv{ID}_image`, из-за чего новые значения не перезаписывались в БД.
* **Чем заменено:** используем две штатные TV Evo (`Image` + `Text`), например `image_alice` и `image_alice_alt`, с выводом напрямую в шаблоне: `<img src="[*image_alice*]" alt="[*image_alice_alt*]">`.
* **Ограничения (архив):** кэш браузера решался патчем `header.inc.php` (пункт 5, правка E); `evoBabel` не копировал TV без добавления ID в настройки; при копировании документа связь значений могла не подтянуться.

---

## КЭШИРОВАНИЕ EVO — настройки прода

**Проблема:** после правок шаблонов на сайте «застревала» старая вёрстка. При `cache_type = 2` (учёт ID + `$_GET`) Evo создавал отдельный кэш под каждую комбинацию UTM/GET-меток.

**Решение (13.10.2026):**

| Настройка | Значение |
| :--- | :--- |
| `cache_snippets` | `1` |
| `cache_plugins` | `1` |
| `cache_chunks` | `1` |
| `cache_type` | **`1`** (только ID) |

**Что это даёт:**
* Один кэш на страницу, независимо от UTM.
* UTM-метки работают — метрика ловит их через JS.
* Правки видны сразу после сохранения.

**Что НЕ отключать:**
* `cache_snippets`, `cache_plugins`, `cache_chunks` — **всегда `1`.** Их отключение ломает SimpleGallery и другие пакеты.

**Настройка через админку:** Элементы → Системные настройки → Конфигурация → вкладка «Сайт».

**Через SQL (если в интерфейсе нет опции):**
```sql
UPDATE eh2v_system_settings
SET setting_value = '1'
WHERE setting_name = 'cache_type';
```

**CHANGELOG:** раздел 2.9 (обновление).

**Отклонённый плагин AutoCacheClear:** создавали → не сработал (`clearCache('full')` и `clearCache('siteContent')` ломали сохранение). Удалён. Не использовать.

---

## КОРНЕВОЙ `install/` — 3 ФАЙЛА

Отдельный слой от патчей ядра. Правки в установщике самой CMS (фиксы PHP 8.4/8.5).

### 1. `install/setup.info.php`
* **Правка A:** `(int)(\$params['shareparams'] ?? 0)` — строка ~168
* **Правка B:** `(int)(\(params['shareparams'] ?? 0) \vert{}\vert{} !empty(\)params['dependencies'])` — строка ~173
* **Правка C:** замена `: false` на `: []` (строка ~173) — чтобы не ломать установку в PHP 8.4.
* **Причина:** warning «Undefined array key `shareparams`» и `TypeError` в PHP 8.4.
* **CHANGELOG:** 16.1

### 2. `install/instprocessor.php`
* **Правка A:** `\(moduleChunk[0] ?? ''` (и 1, 3, 4) в блоке Install Chunks, строка ~471 (deprecated «Passing null to parameter #2» в PHP 8.5). * **Правка B:** `in_array('sample', (array)\)moduleChunk[5])` и `(array)\(moduleModule[7]` (строки ~410, ~464) — защита от `TypeError` при отсутствии `@installset`. * **CHANGELOG:** 16.2  ### 3. `install/actions/action_options.php` * **Правка:** `in_array('sample', (array)\)preset[5])` (строка ~82) — защита от `TypeError` при отсутствии `@installset`.

**Важно:** патчить **и** `install/`, **и** `assets/modules/store/installer/` — это разные файлы, но с одинаковыми багами.

---

## SEO-ПАКЕТ `seoVolo` — собственная разработка

**Не зависит от ядра CE.** Не сломается при обновлении.

### Дескрипторы (в дистрибутиве)

**11 TV в `install/assets/tvs/`:**

| TV | Версия | Примечание |
| :--- | :--- | :--- |
| `seo_title.tpl` | 1.0.0 | — |
| `seo_description.tpl` | 1.0.0 | — |
| `seo_keywords.tpl` | 1.0.0 | — |
| `seo_og_image.tpl` | 1.0.0 | — |
| `seo_canonical.tpl` | 1.0.0 | — |
| `seo_noindex.tpl` | 1.0.0 | — |
| `seo_schema_type.tpl` | **1.0.7** | 40 типов Schema.org |
| `seo_hreflang.tpl` | 1.0.0 | — |
| `sitemap_priority.tpl` | **1.0.1** | `0.0\|\|0.1\|\|...\|\|1.0` |
| `sitemap_changefreq.tpl` | **1.0.1** | `always\|\|hourly\|\|...\|\|never` |
| `sitemap_exclude.tpl` | 1.0.0 | ❌ не работает с DLSitemap |

* **Сниппет:** `install/assets/snippets/seoVolo.tpl` (v1.0.7)
* **Плагин:** `install/assets/plugins/seoVolo.tpl` — события `OnManagerPageInit,OnTempFormSave`
* **Модуль:** `install/assets/modules/seoVolo.tpl`
* **Чанки:**
  * `install/assets/chunks/head.tpl` — v2.0.0 (вызов `[!seoVolo!]`)
  * `install/assets/chunks/mm_rules.tpl` — v2.1.0 (вкладка SEO + 11 TV + скрипт, передающий ID TV `seo_description` в JS для работы индикатора длины — обход бага Evo, где TV не всегда имеет ID в HTML)

### Код (в `assets/`)
* `assets/snippets/seoVolo/snippet.seoVolo.php` — **v1.0.7 / 1.0.8**
* `assets/plugins/seoVolo/plugin.seoVolo.php`
* `assets/modules/seoVolo/core.php` + `lang/ru.php`, `en.php`, `de.php`

### Версия 1.0.7 — что нового (12.10.2026)
* **Hreflang работает.** Через TV `relation` от evoBabel.
* **Язык страницы — динамически** из alias корневой папки языка.
* **`og:locale` и `inLanguage`** — из alias. Исключения: `en`, `ja`, `zh`, `ar`, `he`, `ko`.
* **Title separator** — с пробелами.
* **Breadcrumbs** — без языковых контейнеров.
* **`og:type`** — 40 маппингов.

### Фиксы 1.0.8 (Фронтенд, 09.11.2026)
* **`assets/snippets/seoVolo/snippet.seoVolo.php`:**
  * Добавлен `html_entity_decode` в Раздел 8, 10, 11 и функцию `seoVolo_truncate` (устранение `&auml;` в мета-тегах).
  * Раздел 15: изменён приоритет OG-картинки (сначала `$ogDefault`, потом `$seoOrgLogo`).

### ТЕХДОЛГ SEO-пакета
1. **Индикатор длины description** — отложен.
2. **`sitemap_exclude`** — не работает с DLSitemap.
3. **Schema.org Product** — без `seo_sku`, `seo_price`.
4. **Хардкод регионов в `seoVolo_getLocale`** — для 6 языков.
5. **`docs/seoVolo-guide.md`** — устарел, переписать.

**CHANGELOG:** раздел 15.

---

## СВОИ РАЗРАБОТКИ (`cookieConsent`, Модуль бэкапов и `src/`)

### GDPR-баннер `cookieConsent` (v2.0.1, 09.11.2026)
* **Сниппет:** `assets/snippets/cookieConsent/snippet.cookieConsent.php` — выводит баннер GDPR/TTDSG. Мультиязычный (RU, EN, DE, FR, ES, IT). Сохраняет выбор в `localStorage`. Архитектура разделена на 4 части: сам сниппет (логика) и 3 чанка (HTML, CSS, JS).
* **Чанки `cookieConsent`:**
  * `cookieConsent.tpl` — HTML-разметка.
  * `cookieConsent.css` — стили.
  * `cookieConsent.js` — скрипт.
* **Дескрипторы установщика:**
  * `install/assets/snippets/cookieConsent.tpl`
  * `install/assets/chunks/cookieConsent.tpl`
  * `install/assets/chunks/cookieConsent.css.tpl`
  * `install/assets/chunks/cookieConsent.js.tpl`

### СВОЙ МОДУЛЬ БЭКАПОВ (VoloLution Backup)
**Не зависит от ядра CE.** Автономный код, работающий на чистом PHP (написан с нуля на современном PHP: PSR-4, `PDO` + `ZipArchive`).

**Файлы модуля (в дистрибутиве и на сайте):**
* `src/Backup/Manager.php` *(также `assets/modules/backup/Manager.php`)* — логика бэкапа (`PDO` + `ZipArchive`, без namespace, автономный)
* `assets/modules/backup/index.php` — точка входа (интерфейс)
* `assets/modules/backup/download.php` — скрипт скачивания (обход `.htaccess`)
* `assets/modules/backup/lang/` — языковые файлы (`ru`, `en`)
* `install/assets/modules/backup.tpl` — дескриптор модуля (версия 1.0.0)
* `packages/voloBackup.zip` — пакет для Store

**Важно для установки на чистую Evo:**
Старый установщик Evo 1.4 не умеет распаковывать архивы, где папки `assets` и `install` лежат в корне. Для чистой Evo ZIP-архив должен содержать **одну общую папку** (например, `backup`), внутри которой лежат `assets` и `install`.

**CHANGELOG:** раздел 24.

---

## DLSitemap и DLSiblings — справочники

**Не патчи.** Собственная документация.

* **`docs/dlsitemap-guide.md`** — v1.0.0 от 11.10.2026.
* **`docs/dlsiblings-guide.md`** — v1.0.0 от 13.10.2026.

---

## ВНЕШНИЕ ИСТОЧНИКИ — что НЕ трогаем

* RSS-лента релизов CE: `https://github.com`
* RSS-лента безопасности: `https://github.com`
* Официальный сайт: `evo.im` — избегаем упоминаний в коде
* `https://github.com` — старая ветка, не используем

## ЧЕК-ЛИСТ ПРИ МЕРЖЕ АПСТРИМА

### ФАЗА 0 — ПОДГОТОВКА (до любых действий)
* [ ] 1. Убедиться, что релиз/фикс действительно нужен (security — да, остальное — по ситуации)
* [ ] 2. Прочитать Release Notes целиком
* [ ] 3. Проверить, требует ли новый релиз другой версии PHP
* [ ] 4. `git status` в рабочей копии — всё закоммичено
* [ ] 5. Сделать snapshot Laragon (*Menu → Snapshot → New*)
* [ ] 6. Дамп БД: `mysqldump -u root vol > vol_backup_YYYYMMDD.sql`
* [ ] 7. Скопировать всю папку `vol.test` в `vol.test.bak`
* [ ] 8. `git fetch upstream`
* [ ] 9. Открыть diff: `https://github.com`
* [ ] 10. Сверить список изменённых файлов с этим манифестом

---

### ФАЗА 1 — МЕРЖ
* [ ] 11. `git checkout -b merge/upstream-YYYY-MM`
* [ ] 12. `git merge upstream/1.4.x` (или другой тег)
* [ ] 13. Для каждого конфликта — сверить с реестром выше, разрешить вручную
* [ ] 14. Если апстрим обновил CodeMirror или ManagerManager — заново наложить наши правки (пункты 10–13)
* [ ] 15. Если апстрим обновил `install/setup.info.php` или `install/instprocessor.php` — заново наложить правки
* [ ] 16. Проверить, что `install/assets/modules/store.tpl` не перезаписан
* [ ] 17. Проверить, что `assets/` не затронут апстримом (там наши пакеты)
* [ ] 17a. **ВАЖНО:** при мёрже ZIP апстрима — **НЕ копировать `assets/` вручную**.
* [ ] 17b. **НЕ копировать `install/` вручную** — там наш `store.tpl`.
* [ ] 17c. **НЕ копировать** `docs/`, `packages/`, `CONTEXT.md`, `CHANGELOG*.md`, `patches-manifest.md`.
* [ ] 17d. Проверить, что SEO-пакет не затронут.

---

### ФАЗА 2 — ТЕСТИРОВАНИЕ

#### Админка — ядро
* [ ] 18. Вход в админку
* [ ] 19. Dashboard без ошибок
* [ ] 20. Сохранение документа
* [ ] 21. Сохранение шаблона
* [ ] 22. Сохранение TV
* [ ] 23. Сохранение чанка
* [ ] 24. Сохранение сниппета
* [ ] 25. Сохранение конфигурации
* [ ] 26. Logout → Login
* [ ] 27. Смена пароля
* [ ] 28. Загрузка изображения
* [ ] 29. Загрузка файла
* [ ] 30. Менеджер файлов

#### CSRF-защита
* [ ] 31. Форма без токена → 403
* [ ] 32. Форма с токеном → 200
* [ ] 33. AJAX с `X-CSRF-TOKEN` → 200
* [ ] 34. CSRF meta-тег присутствует
* [ ] 35. CSRF-JS блок работает
* [ ] 35a. SimpleGallery — вкладка открывается, AJAX работает

#### Наши пакеты (по одному)
* [ ] 36. VoloLution Store → каталог грузится
* [ ] 37. Store → установка пакета (MonthDate)
* [ ] 38. Store → переустановка
* [ ] 39. Store → установка из локального ZIP
* [ ] 40. MultiTV
* [ ] 41. FormResults
* [ ] 42. SimpleTube
* [ ] 43. evoSearch
* [ ] 44. editDocs
* [ ] 45. MultiCategories
* [ ] 46. DocLister
* [ ] 47. FormLister — **проверить отправку формы с пустым email** (13.10.2026)
* [ ] 48. SimpleGallery
* [ ] 49. EvoBabel
* [ ] 50. evoFileManagerDialog
* [ ] 51. FirstChildRedirect
* [ ] 52. WebP Converter
* [ ] 53. phpThumb
* [ ] 54. DLSiblings
* [ ] 55. MonthDate

#### SEO-пакет `seoVolo`
* [ ] 55a. Вкладка SEO в форме документа
* [ ] 55b. Все 11 TV
* [ ] 55c. Title генерируется
* [ ] 55d. Description с обрезкой
* [ ] 55e. Canonical
* [ ] 55f. Open Graph
* [ ] 55g. Twitter Cards
* [ ] 55h. Schema.org JSON-LD
* [ ] 55i. `robots` не выводится при `index, follow`
* [ ] 55j. Модуль `seoVolo Settings` работает
* [ ] 55k. Настройки `seo_*` созданы автоматически
* [ ] 55l. TV `sitemap_priority` и `sitemap_changefreq` — чистые значения
* [ ] 55m. `sitemap.xml` — без самого себя и контейнеров
* [ ] 55n. Hreflang выводится
* [ ] 55o. `og:locale` и `inLanguage` корректны

#### Кэш
* [ ] 55p. `cache_type = 1` (13.10.2026)
* [ ] 55q. `cache_snippets`, `cache_plugins`, `cache_chunks` — все `1`

#### Фронтенд сайта
* [ ] 56. Главная открывается
* [ ] 57. Внутренняя страница открывается
* [ ] 58. Меню работает
* [ ] 59. Формы работают
* [ ] 60. Изображения грузятся
* [ ] 61. Кэш сбрасывается

#### Логи и метрики
* [ ] 62. PHP `error_log` — пусто
* [ ] 63. Event log — нет ошибок
* [ ] 64. MySQL — все таблицы: `SHOW TABLES LIKE 'gyl8_%';`
* [ ] 65. Версия ядра в админке

---

### ФАЗА 3 — ФИКСАЦИЯ
* [ ] 66. Обновить `CHANGELOG.md` (соответствующие части)
* [ ] 67. Обновить `patches-manifest.md`
* [ ] 68. Обновить `CONTEXT-*.md` (соответствующие части)
* [ ] 69. `git checkout main`
* [ ] 70. `git merge merge/upstream-YYYY-MM`
* [ ] 71. `git push`
* [ ] 72. `git tag v1.4.37-vololution-N`
* [ ] 73. `git push --tags`
* [ ] 74. Удалить `vol.test.bak` через неделю
* [ ] 75. Удалить дамп БД через месяц

---

### ФАЗА 4 — ОТКАТ (если что-то сломалось)
1. Остановить работу
2. Посмотреть PHP `error_log`
3. Если ошибка в 1–2 файлах: `git checkout HEAD~1 -- manager/includes/...`
4. Если ошибок много: `git checkout main` + `git branch -D merge/upstream-YYYY-MM`, восстановить БД/файлы из бэкапа
5. Проверить сайт
6. Проверить админку
7. Записать в `CHANGELOG.md`
8. Разобраться с патчем, который конфликтует
9. Повторить попытку

---

### ВРЕМЯ НА МЕРЖ
* Фаза 0: ~30 минут
* Фаза 1: ~1–2 часа
* Фаза 2: ~1 час
* Фаза 3: ~15 минут

**Итого: минимум полдня.**

---

<a id="docs-roadmap-md"></a>
## ФАЙЛ: `docs/roadmap.md`

# ROADMAP.md — План развития и первостепенные задачи VoloLution CMS

**Актуально на:** Январь 2027  
**Стек:** PHP 8.5.10, MySQL 8.0.30, nginx, ядро Evolution CMS 1.4.37  
**Репозиторий:** `https://github.com`  
**Локальная среда:** `laragon/www/vol.test/` (диск `C:` на работе / `D:` дома)  
**Распределение ролей ИИ:** **Claude Opus** — декомпозиция и ТЗ; **Claude Sonnet** — генерация полных файлов с двуязычными комментариями (RU + EN).

---

## Приоритет 1. Критические исправления, безопасность (CSRF) и аудит наследия DeepSeek

### Задача 1.1. Код-аудит и решение по `SimpleGallery`
* **Симптом:** Переделка в DeepSeek привела к нестабильной работе (проблемы со схемой БД в MySQL 8.0 strict mode, неочевидные баги при загрузке/редактировании).
* **План действий:**
  1. Провести точечный аудит `assets/plugins/simplegallery/` (по одному файлу).
  2. Оценить объём технического долга.
  3. **Принять решение:** либо точечно стабилизировать текущую версию, либо написать с нуля нативную **VoloGallery** (сохранив совместимость таблиц `sg_images` и синтаксиса вывода `sgLister`, чтобы не сломать существующие шаблоны).
  4. Обеспечить поддержку WebP, drag-and-drop сортировки, редактирования метаданных (`title`, `description`, `properties`) и автоматического создания таблицы с `ENGINE=InnoDB` и `utf8mb4` при первом запуске.

### Задача 1.2. Код-аудит собственных разработок от DeepSeek
Проверить на скрытые баги, уязвимости, дублирование кода и совместимость с PHP 8.5 / MySQL 8.0:
1. **`seoVolo` (`snippet.seoVolo.php`, `plugin.seoVolo.php`, `modules/seoVolo/core.php`):**
   * Закрыть техдолг: связать TV `sitemap_exclude` с `DLSitemap`.
   * Добавить поддержку `seo_sku` и `seo_price` для Schema.org `Product`.
   * Вынести хардкод регионов (`seoVolo_getLocale`) в гибкую конфигурацию.
   * Обновить `docs/seoVolo-guide.md` под модульную архитектуру.
2. **`Cookie Consent` (`assets/modules/cookieconsent/` + `assets/plugins/cookieconsent/`):**
   * Проверить валидацию `config.json`, атомарность записи, корректность блокировки `<script data-cookie-category="...">` на `OnWebPagePrerender`.
3. **GDPR в корневом `index.php`:**
   * Проверить корректность отложенного старта сессии (`NO_SESSION`) для неавторизованных пользователей, поисковых роботов и авторизованных админов на фронтенде.

### Задача 1.3. CSRF-защита (статус и закрытие техдолга)
* **Что уже выполнено:**
  * **Задача A (Ротация токенов):** ✅ Выполнено (`clearCsrfTokens()` при login/logout, удаление cookie `modx_remember_manager`).
  * **Задача B (Проверка Origin / Referer):** ✅ Выполнено в `install/config.inc.tpl` и `manager/includes/config.inc.php`.
  * **Задача D (Единый CSRF-JS блок):** ✅ Выполнено в `manager/includes/header.inc.php` (устранено дублирование и ошибка `InvalidStateError`).
* **Что осталось сделать:**
  1. **Точечный аудит ядра CSRF:** проверить `install/config.inc.tpl`, `manager/includes/header.inc.php`, `manager/includes/preload.functions.inc.php` и `manager/includes/accesscontrol.inc.php` на отсутствие скрытых дыр и совместимость с PHP 8.5.
  2. **Задача C (CSRF для модулей):** внедрять обязательную проверку токенов (`csrfTokenField()` + `checkCsrfToken()`) во все новые и переписываемые модули на базе `src/` и нативного PHP (`voloBackup`, новый `VoloLution Store v2.0`, конструктор форм, новая галерея). Старые legacy-модули (MultiTV, editDocs) защищены проверкой сессии `$_SESSION['mgrValidated']` и `IN_MANAGER_MODE`.

---

## Приоритет 2. Новые нативные инструменты VoloLution CMS

### Задача 2.1. Встройка сниппетов форматирования строк в базовый дистрибутив
* **Суть:** Встроить проверенные утилиты обработки многострочных полей (`Textarea` / `multiTV`) в ядро сборки.
* **Варианты реализации (на выбор):**
  * **Вариант А:** Единый универсальный сниппет `[[voloLines? &input=`[*tv*]` &mode=`br|span|p`]]` (рекомендуется для чистоты списка элементов).
  * **Вариант Б:** Три отдельных дескриптора в `install/assets/snippets/` (`nl2br.tpl`, `linesToSpans.tpl`, `linesToP.tpl`).
* **Требования:** Экранирование через `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` для безопасных режимов, игнорирование пустых строк, полная совместимость с PHP 8.5.

### Задача 2.2. Визуальный конструктор формы документа (замена `mm_rules` для полей)
* **Суть:** Уйти от ручного написания JS-костылей и громоздких правил `mm_hideFields` / `mm_moveFieldsToTab` в чанке `mm_rules`.
* **Архитектура:**
  1. **Модуль админки (`assets/modules/formbuilder/`):** графический интерфейс с drag-and-drop для каждого шаблона и роли пользователя:
     * Скрытие/показ стандартных полей (`pagetitle`, `longtitle`, `alias`, `description`, `introtext`, `menutitle`, `menuindex`, `hidemenu`, `isfolder`, `searchable`, `cacheable`, `donthit`, `richtext` и др.) и TV-параметров.
     * Изменение порядка полей (возможность перетащить TV сразу под `description` или `pagetitle` без ручного JS).
     * Управление вкладками и переименование заголовков полей.
     * Хранение конфигурации в `assets/modules/formbuilder/config.json` (по аналогии с `Cookie Consent`).
  2. **Плагин (`OnDocFormRender`):** читает `config.json` для текущего шаблона и роли пользователя и применяет настройки к DOM формы редактирования документа.

---

## Приоритет 3. Переход на полную независимость (замена legacy-пакетов)

### Задача 3.1. Поэтапная замена `DocLister` на собственный компонент (`VoloList`)
* **Цель:** Избавиться от тяжелого legacy-комбайна, получив быстрый, типизированный инструмент на PHP 8.5 / MySQL 8.0, полностью контролируемый внутри проекта.
* **Стратегия внедрения (без поломки текущих сайтов):**
  * **Этап 1 (Базовый вывод списков и меню):** Реализовать `VoloList` для вывода документов, пагинации, сортировки и подтягивания TV-параметров (покрывает 80% задач: новости, каталоги, карточки, меню, хлебные крошки, соседние документы).
  * **Этап 2 (Фильтрация и кэширование):** Добавить поддержку фильтрации по TV и полям `site_content`, а также совместимость с кэшем ядра.
  * **Этап 3 (Карта сайта `VoloSitemap`):** Перевести генерацию `sitemap.xml` на собственный движок с нативной поддержкой `sitemap_priority`, `sitemap_changefreq`, `sitemap_exclude` и `hreflang` (`evoBabel`).
  * **Этап 4 (Отказ от `DocLister`):** Перевести шаблоны новых проектов на `VoloList`, оставив старый `DocLister` только в Store как опциональный пакет для обратной совместимости.

### Задача 3.2. Дальнейшее развитие экосистемы (из общего Roadmap)
* **Живой поиск (AJAX autocomplete):** Нативный поиск по `site_content` и TV без тяжелых зависимостей.
* **Современный `VoloLution Store` (v2.0):** Перевод интерфейса магазина с legacy jQuery 1.8.3 на чистый нативный JS (`Fetch API`) с полноценной поддержкой CSRF-токенов (Задача C) и уведомлениями об обновлении версий пакетов.
* **Инфраструктура `src/`:** Постепенный вынос общих сервисов (работа с БД через PDO, логирование PSR-3, валидация) в `src/` с namespace `Vololution\`.

---

## Чек-лист правил при постановке задач в Claude (Opus -> Sonnet)

1. **Один файл за запрос:** При аудите или генерации кода работать строго с одним файлом за сообщение, чтобы исключить обрыв ответа.
2. **Полные файлы:** Sonnet всегда выдает файл целиком (без `// ... остальной код`), с двуязычными комментариями (`RU` + `EN`).
3. **Запрещенный стек:** Никаких Laravel/Illuminate, Symfony, Twig, Blade, Vue, React, Alpine, Eloquent/Doctrine, SPA и тяжелых DI-контейнеров.
4. **Стандарты кодирования:** PHP 8.5 (`declare(strict_types=1);` в новом коде, строгая типизация, операторы `??`), MySQL 8.0 (`InnoDB`, `utf8mb4`, `prepared statements` в новом коде), обязательная защита форм через `csrfTokenField()` и `checkCsrfToken()`.

---

<a id="docs-vololution_docs_01_core-md"></a>
## ФАЙЛ: `docs/VOLOLUTION_DOCS_01_CORE.md`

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

---

<a id="docs-vololution_docs_02_modules-md"></a>
## ФАЙЛ: `docs/VOLOLUTION_DOCS_02_MODULES.md`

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

---

<a id="docs-vololution_docs_03_recipes-md"></a>
## ФАЙЛ: `docs/VOLOLUTION_DOCS_03_RECIPES.md`

# VOLOLUTION_DOCS_03_RECIPES.md — Рабочие рецепты, `.htaccess` и сниппеты VoloLution CMS

**Часть 3 из 3.**  
**Стек:** PHP 8.5.10, MySQL 8.0.30, ядро Evolution CMS 1.4.37  
**Назначение:** проверенные вызовы сниппетов, настройка форм, кэширования, `.htaccess` и правил формы документа.

---

## 1. Настройка `.htaccess` и кэширования браузера

### 1.1. Очистка UTM-меток до обработки EVO (защита от 404)
При `cache_type = 1` или стандартных Friendly URLs рекламные GET-параметры могут приклеиваться к алиасу и вызывать 404. Правило срезает метки 301-редиректом до передачи запроса в `index.php` (аналитика в браузере успевает их считать):

```apache
# --- Убираем UTM-метки до Evo (иначе 404) ---
RewriteCond %{QUERY_STRING} ^(.+)\$ [NC]
RewriteCond %{QUERY_STRING} (^|&)(utm_[^&]*|gclid|fbclid|yclid|_openstat)=[^&]*&?(.*)\$ [NC]
RewriteRule ^(.*)\$ /\$1?%1%3 [L,R=301]
```

### 1.2. Управление кэшем браузера (HTML не кэшируется, статика кэшируется)
Так как EVO отдаёт HTML через `index.php` (часто без расширения `.html`), директива `<FilesMatch "\.html$">` не срабатывает. Используется проверка `Request_URI`:

```apache
<IfModule mod_headers.c>
    # Статика — кэшируем нормально
    SetEnvIf Request_URI "\.(css|js|jpg|jpeg|png|gif|webp|svg|woff|woff2|ttf|otf|eot|ico|pdf)\$" IS_STATIC
    # HTML и всё остальное — не кэшируем в браузере
    Header set Cache-Control "no-cache, no-store, must-revalidate, max-age=0" env=!IS_STATIC
    Header set Pragma "no-cache" env=!IS_STATIC
    Header set Expires "0" env=!IS_STATIC
</IfModule>
```

---

## 2. Навигация и списки (`DLMenu`, `DLCrumbs`, `DLSiblings`)

### 2.1. Меню (`DLMenu`)
```php
[[DLMenu?
    &parents=`0`
    &maxDepth=`2`
    &outerTpl=`@CODE:<ul class="nav">[+wrap+]</ul>`
    &rowTpl=`@CODE:<li><a href="[+url+]">[+pagetitle+]</a></li>`
    &parentRowTpl=`@CODE:<li class="has-sub"><a href="#">[+pagetitle+]</a>[+wrap+]</li>`
]]
```
*(Для родительского пункта без перехода используется `href="#"` в `&parentRowTpl`).*

### 2.2. Хлебные крошки (`DLCrumbs`)
* Обязательно используются **`&ownerTPL`**, **`[+crumbs.wrap+]`** и **`&tplCurrent`**.
* Скрытие языковых папок или контейнеров выполняется строго через **`&addWhereList`**, а не `&exclude`:

```php
[[DLCrumbs?
    &showCurrent=`1`
    &addWhereList=`id NOT IN (5,6,7)`
    &ownerTPL=`@CODE:<nav class="breadcrumbs"><ul>[+crumbs.wrap+]</ul></nav>`
    &tpl=`@CODE:<li><a href="[+url+]">[+pagetitle+]</a></li>`
    &tplCurrent=`@CODE:<li class="active">[+pagetitle+]</li>`
]]
```

### 2.3. Кольцевая перелинковка соседей (`DLSiblings`)
* Всегда явно указывать оба параметра **`&prevQty`** и **`&nextQty`** (даже если один из них равен `0`), иначе сработает дефолт `2`.

```php
<nav class="project-nav">
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`1`
        &nextQty=`0`
        &tpl=`@CODE:<a href="[+url+]" class="pn-prev">&larr; Previous</a>`
    ]]
    [[DLSiblings?
        &idType=`parents`
        &parents=`[*parent*]`
        &prevQty=`0`
        &nextQty=`1`
        &tpl=`@CODE:<a href="[+url+]" class="pn-next">Next &rarr;</a>`
    ]]
</nav>
```

---

## 3. Карта сайта (`DLSitemap`)

1. Создаётся пустой документ с псевдонимом `sitemap.xml`, шаблоном `(blank)` и типом содержимого **`text/xml`**.
2. Сниппет сам формирует заголовок `Content-Type: application/xml`, декларацию `<?xml ...?>`, тег `<urlset>`, исключает системные страницы и подтягивает TV `sitemap_priority`, `sitemap_changefreq` и `relations` (`hreflang` для `evoBabel`).
3. **Не оборачивать вызов в `<urlset>` вручную.**

```php
[!DLSitemap? &addWhereList=`c.alias NOT IN ('de','en')`!]
```

---

## 4. Формы с SMTP, вложениями и AJAX (`FormLister`)

### 4.1. Эталонный вызов со вложениями и `Reply-To`
* **Критично:** в `&fileFields` и `&attachments` имена полей указываются **строго без квадратных скобок** (`images,plan`), хотя в HTML-форме пишется `name="images[]"`.
* Для подстановки адреса клиента в кнопку «Ответить» обязательна связка `&parseMailerParams=`1`` и `&replyTo=`[+email.value+]``.

```php
[!FormLister?
    &formid=`request`
    &rules=`{
        "name": {"required": "Укажите имя"},
        "email": {"required": "Укажите email", "email": "Некорректный email"}
    }`
    &formTpl=`tplForm`
    &reportTpl=`tplReport`
    &successTpl=`tplSuccess`
    &to=`info@example.com`
    &subject=`Новая заявка с сайта`
    &fileFields=`images,plan`
    &attachments=`images,plan`
    &maxFiles=`6`
    &maxFileSize=`5120`
    &allowedExtensions=`jpg,jpeg,png,webp,pdf`
    &deleteFiles=`1`
    &mailerMethod=`smtp`
    &smtpHost=`https://example.com`
    &smtpPort=`465`
    &smtpUser=`info@example.com`
    &smtpPass=`password`
    &smtpSecure=`ssl`
    &from=`info@example.com`
    &parseMailerParams=`1`
    &replyTo=`[+email.value+]`
!]
```

### 4.2. Отправка файлов через AJAX
* Не использовать `$(form).serialize()` — он теряет бинарные данные.
* Отправлять только через `new FormData(form)`. При множественном выборе файлов в `<input type="file">` накапливать их в `WeakMap` и синхронизировать перед `submit` через `new DataTransfer()`.

---

## 5. Галерея (`sgLister` / `SimpleGallery`)

* Базовые плейсхолдеры: `[+sg_title+]`, `[+e.sg_title+]` (экранированный для `alt`), `[+sg_description+]`, `[+sg_add+]`, `[+sg_image+]`, `[+sg_id+]`.
* Счётчик цикла для первого слайда (`&tplFirst`): `[+dl.iteration:math=`?+0`+]`, для остальных (`&tpl`): `[+dl.iteration:math=`?+1`+]`.
* Превью через `phpthumb`:
```php
[[sgLister?
    &thumbSnippet=`phpthumb`
    &thumbOptions=`w=400&h=300&zc=1`
    &tpl=`@CODE:<img src="[+thumb.sg_image+]" alt="[+e.sg_title+]">`
]]
```

---

## 6. Управление полями формы документа (`mm_rules`)

*(Временный стандарт до внедрения визуального конструктора форм из `docs/roadmap.md`, Задача 2.2).*

* Правила хранятся в чанке **`mm_rules`** (без открывающего тега `<?php`).
* **Скрытие полей (например, служебного TV `relation` от `evoBabel` и лишних системных полей):**
  ```php
  mm_hideFields('relation,longtitle,introtext,hidemenu,donthit,target');
  ```
* **Перенос TV на отдельную вкладку:**
  ```php
  mm_createTab('SEO', 'seo', '', '', '', '');
  mm_moveFieldsToTab('seo_title,seo_description', 'seo', '', '');
  ```
* **Перенос TV сразу под стандартное поле (`description` / `pagetitle`) на вкладке «Общие»:**
  Выводится в `mm_rules` через `echo '<script>...</script>';` с перестановкой DOM-строки `.closest('.form-row, .row, tr')` после `document.querySelector("[name='description']")` (имена полей перечисляются в обратном порядке).
