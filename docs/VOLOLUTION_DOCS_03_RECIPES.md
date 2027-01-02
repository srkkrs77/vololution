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
