# CONTEXT-08.md — SEO-пакет seoVolo + кастомные TV (Часть 8.1: Разделы 8.1–8.6)

**Часть 8 из 19.** Читать после `CONTEXT.md`, `CONTEXT-01.md` — `CONTEXT-07.md`.

**Обновлено:** 12.10.2026 (seoVolo 1.0.7, hreflang, языки, og:type).

---

## 8. ЧТО СДЕЛАНО: SEO-ПАКЕТ seoVolo

**Статус:** ✅ выполнено 09.10.2026, обновлено 12.10.2026.  
**CHANGELOG:** раздел 15.  
**patches-manifest.md:** раздел «SEO-ПАКЕТ seoVolo».  
**Не зависит от ядра CE.** Не сломается при обновлении апстрима.

### 8.1. Что даёт

SEO-пакет для генерации мета-тегов из коробки.

* `<title>` с fallback
* `<meta description>` с fallback и обрезкой до 160
* `<link rel="canonical">` — авто или через TV
* Open Graph — 7+ тегов
* Twitter Cards — 4–6 тегов
* Schema.org JSON-LD: Organization, WebSite, WebPage, Article / NewsArticle / BlogPosting, Product, Service, FAQPage, BreadcrumbList
* Hreflang (через EvoBabel, отключаемый)
* `<meta name="robots">` — при `noindex`
* 11 TV на отдельной вкладке «SEO» в форме документа
* Отдельный модуль `seoVolo Settings` для управления настройками организации

### 8.2. Состав пакета

**11 TV (`install/assets/tvs/`):**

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
| `sitemap_priority.tpl` | **1.0.1** | порядок label/value |
| `sitemap_changefreq.tpl` | **1.0.1** | порядок label/value |
| `sitemap_exclude.tpl` | 1.0.0 | ❌ не работает с DLSitemap |

**Сниппет:**
* `install/assets/snippets/seoVolo.tpl` (v1.0.7)
* `assets/snippets/seoVolo/snippet.seoVolo.php` (v1.0.7)

**Плагин:**
* `install/assets/plugins/seoVolo.tpl` — события `OnManagerPageInit,OnTempFormSave`
* `assets/plugins/seoVolo/plugin.seoVolo.php`

**Модуль:**
* `install/assets/modules/seoVolo.tpl`
* `assets/modules/seoVolo/core.php`
* `assets/modules/seoVolo/lang/ru.php`, `en.php`, `de.php`

**Чанки:**
* `install/assets/chunks/head.tpl` (v2.0.0) — вызов `[!seoVolo!]`
* `install/assets/chunks/mm_rules.tpl` (v2.0.0) — вкладка SEO + 11 TV

### 8.3. Где подключается

* **Frontend:** `[!seoVolo!]` в `head.tpl` (некэшируемый вызов).
* **Backend (форма документа):** вкладка SEO через `mm_rules.tpl`. Требуется **активный ManagerManager**.
* **Backend (настройки):** Модули → `seoVolo Settings`.

### 8.4. Логика fallback

| Поле | Цепочка |
| :--- | :--- |
| **Title** | `seo_title` → `pagetitle — site_name` |
| **Description** | `seo_description` → `description` → `introtext` (160) → `content` (160) |
| **OG Image** | `seo_og_image` → `seo_org_logo` → `og_default_image` → первое изображение из контента |
| **Canonical** | `seo_canonical` → авто |
| **Robots** | не выводится при `index, follow` |

### 8.5. Системные настройки (11)

Создаются **автоматически плагином** при первом входе в админку (`OnManagerPageInit`). `setup.sql` не нужен.

* `seo_org_name`, `seo_org_logo`, `seo_org_phone`, `seo_org_email`, `seo_org_address`
* `og_default_image`
* `seo_title_separator`, `seo_keywords_enabled`, `seo_hreflang_enabled`
* `seo_twitter_site`, `seo_twitter_creator`

**Редактируются через модуль** Модули → `seoVolo Settings`. Не показываются в стандартной «Конфигурации» Evo (архитектурное ограничение CE 1.4).

### 8.6. TV на вкладке SEO (`mm_rules.tpl`)

```php
mm_createTab('SEO', 'seo', '', '', '', '');
mm_moveFieldsToTab('seo_title,seo_description,seo_keywords,seo_og_image,seo_canonical,seo_noindex,seo_schema_type,seo_hreflang,sitemap_priority,sitemap_changefreq,sitemap_exclude', 'seo', '', '');
mm_widget_tags('seo_keywords', ',');
```
# CONTEXT-08.md — SEO-пакет seoVolo + кастомные TV (Часть 8.2: Разделы 8.7–8.12)

### 8.7. Плагин `seoVolo`

**События:** `OnManagerPageInit`, `OnTempFormSave`.

**Функции:**
* `seoVolo_ensureSettings()` — создаёт 11 настроек, если их нет.
* `seoVolo_attachTVsToTemplate()` — привязывает 11 TV к новым шаблонам при сохранении.

### 8.8. Модуль `seoVolo Settings`

**Путь:** `assets/modules/seoVolo/core.php`  
**Дескриптор:** `install/assets/modules/seoVolo.tpl`

**Функции:**
* Форма редактирования 11 настроек.
* Кнопка **Browse** для выбора логотипа и OG-картинки через медиабраузер Evo.
* Чтение значений **напрямую из БД** (не из `\$modx->config`) — обход кэша.
* После сохранения — сброс `assets/cache/siteCache.idx.php`.
* Мультиязычность: `ru`, `en`, `de` через `lang/`.

### 8.9. Выполнено (09.11.2026)

* **Индикатор длины description:** Реализован. JS-скрипт подключается через чанк `mm_rules.tpl` (v2.1.0). Автоматически определяет ID TV из базы и передает его в JS. Мультиязычный (RU, EN, DE).
* **Open Graph (OG Image):** Исправлен приоритет в сниппете. Теперь `og_default_image` (картинка по умолчанию) имеет приоритет над `seo_org_logo` (логотип).
* **HTML-сущности в мета-тегах:** Устранены кракозябры (например, `&auml;`). В Разделы 8, 10, 11 сниппета и функцию `seoVolo_truncate` добавлена очистка через `html_entity_decode()`.

### 8.10. Техдолг SEO-пакета (обновлено 12.10.2026)

1. Индикатор длины description — отложен (нужен виджет TV).
2. `sitemap_priority` и `sitemap_changefreq` — ✅ РАБОТАЮТ через DLSitemap из коробки. Ничего настраивать не нужно. См. `docs/dlsitemap-guide.md`.
3. `sitemap_exclude` — ❌ НЕ РАБОТАЕТ. DLSitemap не читает эту TV из коробки. Отложено (нужна правка DLSitemap или параметр `&filters`).
4. Schema.org Product — без `seo_sku`, `seo_price` (TV не создаются).
5. Хардкод регионов в `seoVolo_getLocale` — для `en`, `ja`, `zh`, `ar`, `he`, `ko`. Для остальных языков locale строится автоматически.

### 8.11. Результаты тестирования (09.10.2026 + 12.10.2026)

**Проверено:**
* ✅ Вкладка SEO в форме документа
* ✅ Все 11 TV
* ✅ Сниппет генерирует title / description / canonical / OG / Twitter / Schema.org
* ✅ `robots` не выводится при `index, follow`
* ✅ Модуль `seoVolo Settings` — форма, сохранение, Browse, ru/en/de
* ✅ Настройки создаются автоматически плагином
* ✅ PHP `error_log` — пусто
* ✅ Hreflang работает на мультиязычном сайте (12.10.2026)
* ✅ `og:locale` и `inLanguage` — корректны для каждого языка (12.10.2026)
* ✅ Breadcrumbs — без языковых контейнеров (12.10.2026)

**Не проверено:**
* ⬜ Индикатор длины description
* ⬜ Schema.org Article / Product / FAQPage (с реальными данными)
* ⬜ Description с реальным контентом (сайт пустой)

### 8.12. Документация

`docs/seoVolo-guide.md` — устарел. Написан под старую концепцию «вкладка в Конфигурации». Нужно переписать под модуль. Задача в roadmap.

# CONTEXT-08.md — SEO-пакет seoVolo + кастомные TV (Часть 8.3: Разделы 8.13–8.17)

### 8.13. Исправление TV sitemap (11.10.2026)

**Проблема:** в `sitemap.xml` попадал мусор:
```xml
<changefreq>always (every access)</changefreq>
<priority>1.0 (home)</priority>
```

**Причина:** в TV `sitemap_changefreq` и `sitemap_priority` был неправильный порядок в `@input_options`.
* **Было:** `always==always (every access)`.
* **Стало:** `always (every access)==always` или просто `always`.
* В Evo 1.4 формат `@input_options` — `label==value` (сначала видно, потом сохраняется).

**Решение:**
* Файлы TV переписаны (`v1.0.0` → `v1.0.1`). Формат — без подписей: `always||hourly||....`.
* В админке обновлено поле «Элементы» (Elements).
* Обрезка старых значений в БД через SQL.
* Очистка кэша.

**Итог:** `sitemap.xml` генерируется с чистыми значениями.

### 8.14. Обновление сниппета до 1.0.7 (12.10.2026)

**Что изменилось:**
* **Hreflang работает.** Через TV `relation` от evoBabel. Раньше вызывалась несуществующая `evoBabel_getTranslations` — hreflang никогда не выводился.
* **Язык страницы** — динамически из alias корневой папки языка (`de`, `en`, `ru`). Не из языка админки. Раньше `og:locale` на английской странице был `ru_RU`.
* **`og:locale` и `inLanguage`** — строятся из alias по формуле `lang_REGION`. Исключения для `en` (→ `en_US`), `ja` (→ `ja_JP`), `zh`, `ar`, `he`, `ko`.
* **Title separator** — принудительно с пробелами. Было `home—Studio Milstein`, стало `home — Studio Milstein`.
* **Breadcrumbs** — не включают языковые контейнеры `de`, `en`, `ru`.
* **`seoVolo_ogType`** — 40 маппингов Schema.org → Open Graph. Было 7.
* **TV `seo_schema_type`** — 40 значений вместо 8.

**Функции, добавленные в 1.0.7:**
* `seoVolo_getPageLang(\$modx, \(docId)` — определяет язык по alias корня. * `seoVolo_getLocale(\)langAlias)` — строит `og:locale` и `inLanguage`.

### 8.15. Логика hreflang (12.10.2026)

**Как работает:**
1. Читает TV `relation` от evoBabel у текущего документа.
2. Формат значения: `de:5||en:12` (alias языка : ID документа).
3. Парсит, получает URL каждого документа, выводит `<link rel="alternate" hreflang="...">`.
4. Плюс `x-default` — на канонический URL текущей страницы.
5. **Fallback:** если у документа нет своей TV `relation` — пробует родителя.
6. **Включается:** настройкой `seo_hreflang_enabled` в модуле `seoVolo Settings`.
7. **Отключается на документе:** TV `seo_hreflang = exclude`.

### 8.16. Логика языка страницы (12.10.2026)

**Алгоритм:**
1. Идём вверх по дереву документа до корня.
2. Читаем alias корневой папки (`de`, `en`, `ru`).
3. Строим `og:locale` и `inLanguage`.
4. **Fallback:** если alias пуст — язык менеджера, потом `en`.
5. **Динамика:** при добавлении нового языка (например, `fr`) — работает автоматически. Правок в коде не нужно.
6. **Исключение:** регион для некоторых языков. Список `\$specialRegions` в функции `seoVolo_getLocale`. Сейчас: `en` → `US`, `ja` → `JP`, `zh` → `CN`, `ar` → `SA`, `he` → `IL`, `ko` → `KR`.

### 8.17. Кастомная TV `image_alt_caption` и сниппет `getImage` — ❌ ОТКАЗАЛИСЬ (21.10.2026)

**Статус:** Разработка отменена. В проекте не используется.

**Что было:**  
Собственная TV на базе `@INCLUDE` (файл `image_alt_caption.php`) с тремя полями (картинка, alt, подпись). Значение хранилось как JSON. Для вывода был написан сниппет `getImage`, который парсил этот JSON.

**Почему отказались:**
1. **Баг сохранения:** Скрипт TV генерировал скрытое поле с именем `tv{ID}_image`, тогда как Evo ожидает строго `tv{ID}`. Из-за этого новые значения не сохранялись в БД (при перезагрузке возвращалась первая выбранная картинка).
2. **Нецелесообразность поддержки:** Переписывание логики рендера под капризы сохранения Evo 1.4 требует времени и создает риск багов при обновлениях.

**Чем заменили:**
Используются две штатные TV Evo:
* `image_alice` (Тип: **Image**) — для выбора картинки.
* `image_alice_alt` (Тип: **Text**) — для Alt-текста.
* Вывод на сайте осуществляется стандартным тегом `<img src="[*image_alice*]" alt="[*image_alice_alt*]">`.

**Урок:** В Evo 1.4 сложные кастомные TV на `@INCLUDE`, которые подменяют логику сохранения, работают нестабильно. Лучше использовать 2–3 стандартные TV, чем один кастомный велосипед.

**ЧТО УДАЛИТЬ ИЗ ПРОЕКТА:**
* Сниппет `getImage` — удалить из админки (Элементы → Сниппеты).
* Файл `assets/tvs/image_alt_caption/image_alt_caption.php` — удалить.
* Файл `assets/snippets/getImage/snippet.getImage.php` — удалить.

**CHANGELOG:** раздел 20.

---

**Конец части 8.**
