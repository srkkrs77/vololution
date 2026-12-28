<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Файл значений по умолчанию и встроенных словарей DE / EN / RU.
 * Используется при первом запуске модуля (создание config.json) и для
 * восстановления отсутствующих ключей конфигурации.
 *
 * Default values and built-in DE / EN / RU dictionaries.
 * Used on the first module run (config.json creation) and to restore
 * missing configuration keys.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

/**
 * Полный набор настроек по умолчанию.
 * Complete default settings set.
 *
 * Допустимые значения / Allowed values:
 *  - general.position : bottom-right | bottom-left | bottom-center | bottom-bar | modal-center
 *  - general.reopen.mode : selector | auto | none
 *  - appearance.preset : light | dark | custom
 *  - appearance.radius_px : 0..32
 *  - general.consent_days : 1..3650
 *  - general.delay_ms : 0..60000
 *
 * ВАЖНО / IMPORTANT:
 *  Все тексты — обычный (не HTML) текст и выводятся с экранированием
 *  htmlspecialchars(..., ENT_QUOTES, 'UTF-8').
 *  All texts are plain (non-HTML) text and are printed with escaping
 *  htmlspecialchars(..., ENT_QUOTES, 'UTF-8').
 *
 * @return array<string, mixed>
 */
return [
    // Версия схемы конфигурации / Configuration schema version
    'version' => '1.0.0',

    // -----------------------------------------------------------------
    // 1. ОБЩИЕ НАСТРОЙКИ И РАСПОЛОЖЕНИЕ / GENERAL AND POSITION
    // -----------------------------------------------------------------
    'general' => [
        // Включён ли баннер на сайте / Whether the banner is enabled on the site
        'enabled' => true,

        // Расположение баннера / Banner position
        'position' => 'bottom-right',

        // Срок хранения согласия в днях / Consent lifetime in days
        'consent_days' => 180,

        // Задержка появления баннера, мс / Banner appearance delay, ms
        'delay_ms' => 800,

        // Повторное открытие настроек / Re-opening of the settings
        'reopen' => [
            // Режим: 'selector' — по готовым кнопкам сайта,
            // 'auto' — вставка своей кнопки, 'none' — без кнопки.
            // Mode: 'selector' — bind to existing site buttons,
            // 'auto' — inject own button, 'none' — no button.
            'mode' => 'selector',

            // CSS-селекторы существующих кнопок / CSS selectors of existing buttons
            'selector' => '#cookie-reopen, .footer-cookie-link',

            // Автоматически вставлять свою кнопку в футер / Auto-inject own button into the footer
            'auto_insert' => false,
        ],
    ],

    // -----------------------------------------------------------------
    // 2. ОФОРМЛЕНИЕ И ЦВЕТА / APPEARANCE AND COLORS
    // -----------------------------------------------------------------
    'appearance' => [
        // Пресет оформления: светлый, тёмный или свой / Preset: light, dark or custom
        'preset' => 'light',

        // Палитра цветов / Color palette
        'colors' => [
            // Фон окна баннера / Banner window background
            'window_background' => '#ffffff',

            // Цвет заголовка и заголовков категорий / Headings color
            'heading_text' => '#1e293b',

            // Цвет основного текста / Body text color
            'body_text' => '#475569',

            // Фон основной кнопки (Принять) / Primary button background
            'primary_background' => '#facc15',

            // Цвет текста основной кнопки / Primary button text color
            'primary_text' => '#1e293b',

            // Фон карточек категорий / Category cards background
            'category_background' => '#f8fafc',
        ],

        // Скругление углов, px / Corner radius, px
        'radius_px' => 12,
    ],

    // -----------------------------------------------------------------
    // 3. ЯЗЫКИ И ТЕКСТЫ / LANGUAGES AND TEXTS
    // -----------------------------------------------------------------
    'languages' => [
        // Язык по умолчанию (запасной) / Default (fallback) language
        'default' => 'de',

        // Автоопределение языка на фронтенде / Automatic language detection on the frontend
        'auto_detect' => true,

        // Встроенные словари и ссылки по языкам / Built-in dictionaries and links per language
        'items' => [

            // ============================================================
            // DEUTSCH
            // ============================================================
            'de' => [
                'enabled' => true,
                'label' => 'Deutsch',

                'texts' => [
                    'title' => 'Cookie-Zustimmung verwalten',
                    'description' => 'Wir verwenden Cookies, um Inhalte und Anzeigen zu personalisieren, Funktionen für soziale Medien anzubieten und den Zugriff auf unsere Website zu analysieren. Informationen über Ihre Nutzung unserer Website geben wir auch an unsere Partner für soziale Medien, Werbung und Analysen weiter.',

                    'accept_all' => 'Alle akzeptieren',
                    'reject_all' => 'Alle ablehnen',
                    'preferences_btn' => 'Einstellungen',
                    'show_less_btn' => 'Weniger anzeigen',
                    'save_btn' => 'Einstellungen speichern',
                    'close_aria' => 'Dialog schließen',
                    'reopen_text' => 'Cookie-Einstellungen',
                    'always_active' => 'Immer aktiv',

                    'cat_functional_title' => 'Funktional',
                    'cat_functional_desc' => 'Diese Cookies sind für das Funktionieren der Website erforderlich und können nicht deaktiviert werden.',

                    'cat_preferences_title' => 'Präferenzen',
                    'cat_preferences_desc' => 'Diese Cookies speichern Ihre Einstellungen wie Sprache und Anzeigeoptionen.',

                    'cat_statistics_title' => 'Statistiken',
                    'cat_statistics_desc' => 'Diese Cookies helfen uns, die Nutzung der Website anonymisiert auszuwerten.',

                    'cat_marketing_title' => 'Marketing',
                    'cat_marketing_desc' => 'Diese Cookies werden verwendet, um Werbung für Sie relevanter und interessanter zu gestalten.',

                    'link_cookie_policy' => 'Cookie-Richtlinie',
                    'link_privacy' => 'Datenschutzerklärung',
                    'link_imprint' => 'Impressum',
                ],

                // ID документов для ссылок, 0 — ссылка не выводится
                // Document IDs for links, 0 — the link is not rendered
                'links' => [
                    'cookie_policy' => 0,
                    'privacy' => 0,
                    'imprint' => 0,
                ],
            ],

            // ============================================================
            // ENGLISH
            // ============================================================
            'en' => [
                'enabled' => true,
                'label' => 'English',

                'texts' => [
                    'title' => 'Manage Cookie Consent',
                    'description' => 'We use cookies to personalise content and ads, to provide social media features and to analyse our traffic. Information about your use of our website is also shared with our social media, advertising and analytics partners.',

                    'accept_all' => 'Accept all',
                    'reject_all' => 'Reject all',
                    'preferences_btn' => 'Preferences',
                    'show_less_btn' => 'Show less',
                    'save_btn' => 'Save settings',
                    'close_aria' => 'Close dialog',
                    'reopen_text' => 'Cookie settings',
                    'always_active' => 'Always active',

                    'cat_functional_title' => 'Functional',
                    'cat_functional_desc' => 'These cookies are required for the website to function and cannot be disabled.',

                    'cat_preferences_title' => 'Preferences',
                    'cat_preferences_desc' => 'These cookies store your settings such as language and display options.',

                    'cat_statistics_title' => 'Statistics',
                    'cat_statistics_desc' => 'These cookies help us analyse the use of the website in anonymised form.',

                    'cat_marketing_title' => 'Marketing',
                    'cat_marketing_desc' => 'These cookies are used to show you more relevant and interesting advertising.',

                    'link_cookie_policy' => 'Cookie Policy',
                    'link_privacy' => 'Privacy Policy',
                    'link_imprint' => 'Imprint',
                ],

                // ID документов для ссылок, 0 — ссылка не выводится
                // Document IDs for links, 0 — the link is not rendered
                'links' => [
                    'cookie_policy' => 0,
                    'privacy' => 0,
                    'imprint' => 0,
                ],
            ],

            // ============================================================
            // РУССКИЙ / RUSSIAN
            // ============================================================
            'ru' => [
                'enabled' => true,
                'label' => 'Русский',

                'texts' => [
                    'title' => 'Управление согласием на использование cookie',
                    'description' => 'Мы используем файлы cookie, чтобы персонализировать контент и рекламу, предоставлять функции социальных сетей и анализировать трафик. Сведения об использовании вами нашего сайта мы также передаём партнёрам в области социальных сетей, рекламы и аналитики.',

                    'accept_all' => 'Принять все',
                    'reject_all' => 'Отклонить все',
                    'preferences_btn' => 'Настроить',
                    'show_less_btn' => 'Свернуть',
                    'save_btn' => 'Сохранить настройки',
                    'close_aria' => 'Закрыть окно',
                    'reopen_text' => 'Настройки cookie',
                    'always_active' => 'Всегда активно',

                    'cat_functional_title' => 'Функциональные',
                    'cat_functional_desc' => 'Эти файлы cookie необходимы для работы сайта, их нельзя отключить.',

                    'cat_preferences_title' => 'Предпочтения',
                    'cat_preferences_desc' => 'Эти файлы cookie сохраняют ваши настройки: язык, параметры отображения и другие предпочтения.',

                    'cat_statistics_title' => 'Статистика',
                    'cat_statistics_desc' => 'Эти файлы cookie помогают нам в обезличенном виде анализировать использование сайта.',

                    'cat_marketing_title' => 'Маркетинг',
                    'cat_marketing_desc' => 'Эти файлы cookie используются для показа более релевантной и интересной вам рекламы.',

                    'link_cookie_policy' => 'Политика использования cookie',
                    'link_privacy' => 'Политика конфиденциальности',
                    'link_imprint' => 'Выходные данные (Impressum)',
                ],

                // ID документов для ссылок, 0 — ссылка не выводится
                // Document IDs for links, 0 — the link is not rendered
                'links' => [
                    'cookie_policy' => 0,
                    'privacy' => 0,
                    'imprint' => 0,
                ],
            ],
        ],
    ],

    // -----------------------------------------------------------------
    // 4. СКРИПТЫ ПО СОГЛАСИЮ (GDPR) / CONSENT-BASED SCRIPTS (GDPR)
    // -----------------------------------------------------------------
    // Код из этих полей НЕ выводится как исполняемый <script> до явного
    // согласия пользователя на соответствующую категорию.
    // The code from these fields is NOT printed as an executable <script>
    // until the user explicitly consents to the matching category.
    'scripts' => [
        'preferences' => '',
        'statistics' => '',
        'marketing' => '',
    ],
];