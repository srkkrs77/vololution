<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Плагин события OnWebPagePrerender: внедряет в HTML фронтенда стили,
 * CSS-переменные из настроек модуля, разметку баннера, JSON-конфигурацию
 * и контроллер cookie-consent.js. Также переводит помеченные скрипты
 * (<script data-cookie-category="...">) в неисполняемый вид text/plain.
 *
 * Plugin for the OnWebPagePrerender event: injects into the frontend HTML the
 * styles, CSS variables from the module settings, banner markup, JSON
 * configuration and the cookie-consent.js controller. It also converts marked
 * scripts (<script data-cookie-category="...">) into the non-executable
 * text/plain form.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

use Vololution\CookieConsent\Config;

// Вся логика в замыкании: локальные helper-функции не попадут в глобальную область
// All logic lives in a closure: local helper functions never leak into the global scope
(static function (object $modx): void {

    // -----------------------------------------------------------------------
    // 1. КОНТЕКСТ ЗАПУСКА / LAUNCH CONTEXT
    // -----------------------------------------------------------------------

    // Только фронтенд, не админка / Frontend only, not the manager
    if (defined('IN_MANAGER_MODE') && IN_MANAGER_MODE === true) {
        return;
    }

    if (defined('MODX_MANAGER_PROCESS') && MODX_MANAGER_PROCESS === true) {
        return;
    }

    // Плагин должен работать в режиме парсера / The plugin must run in parser mode
    if (!defined('IN_PARSER_MODE') || IN_PARSER_MODE !== true) {
        return;
    }

    if (!class_exists('DocumentParser') || !($modx instanceof DocumentParser)) {
        return;
    }

    if (!isset($modx->documentOutput) || !is_string($modx->documentOutput)
        || $modx->documentOutput === '') {
        return;
    }

    $output = $modx->documentOutput;

    // Защита от двойной вставки / Protection against double injection
    if (str_contains($output, 'id="cookie-banner"')) {
        return;
    }

    // -----------------------------------------------------------------------
    // 2. КОНФИГУРАЦИЯ МОДУЛЯ / MODULE CONFIGURATION
    // -----------------------------------------------------------------------

    $configFile = dirname(__DIR__, 2) . '/modules/cookieconsent/Config.php';

    if (!is_file($configFile) || !is_readable($configFile)) {
        return;
    }

    require_once $configFile;

    if (!class_exists(Config::class)) {
        return;
    }

    try {
        $configManager = Config::make(dirname(__DIR__, 2) . '/modules/cookieconsent');
        $config = $configManager->load();
    } catch (Throwable $e) {
        return;
    }

    if ($config === [] || !is_array($config)) {
        return;
    }

    $general = (isset($config['general']) && is_array($config['general'])) ? $config['general'] : [];

    if (($general['enabled'] ?? false) !== true) {
        return;
    }

    // -----------------------------------------------------------------------
    // 3. ВСПОМОГАТЕЛЬНЫЕ ЗАМЫКАНИЯ / HELPER CLOSURES
    // -----------------------------------------------------------------------

    /**
     * Экранирование строки для HTML.
     * Escape a string for HTML output.
     *
     * @param mixed $value Значение / Value
     * @return string
     */
    $e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

    /**
     * Вставка фрагмента перед последним вхождением подстроки.
     * Insert a fragment before the last occurrence of a needle.
     *
     * @param string $html    Исходный HTML / Source HTML
     * @param string $needle  Искомая подстрока / Needle
     * @param string $payload Вставляемый фрагмент / Fragment to insert
     * @return string|null null — подстрока не найдена / needle not found
     */
    $insertBeforeLast = static function (string $html, string $needle, string $payload): ?string {
        $length = strlen($needle);

        if ($length === 0 || $payload === '') {
            return $html;
        }

        $pos = strripos($html, $needle);

        if ($pos === false) {
            return null;
        }

        return substr($html, 0, $pos) . $payload . substr($html, $pos);
    };

    /**
     * Базовый URL сайта без завершающего слэша.
     * Site base URL without a trailing slash.
     *
     * @return string
     */
    $baseUrl = static function () use ($modx): string {
        $candidates = [];

        if (defined('MODX_BASE_URL')) {
            $candidates[] = (string)MODX_BASE_URL;
        }

        if (isset($modx->config['base_url']) && is_string($modx->config['base_url'])) {
            $candidates[] = $modx->config['base_url'];
        }

        if (isset($modx->config['site_url']) && is_string($modx->config['site_url'])) {
            $candidates[] = $modx->config['site_url'];
        }

        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);

            if ($candidate !== '') {
                return rtrim($candidate, '/');
            }
        }

        return '';
    };

    // -----------------------------------------------------------------------
    // 4. ОПРЕДЕЛЕНИЕ ЯЗЫКА СТРАНИЦЫ / PAGE LANGUAGE DETECTION
    // -----------------------------------------------------------------------

    $languages = (isset($config['languages']) && is_array($config['languages'])) ? $config['languages'] : [];
    $languageItems = (isset($languages['items']) && is_array($languages['items'])) ? $languages['items'] : [];
    $autoDetect = ($languages['auto_detect'] ?? true) === true;
    $defaultLanguage = strtolower((string)($languages['default'] ?? 'de'));

    // Только включённые языки / Enabled languages only
    $enabledLanguages = [];

    foreach ($languageItems as $code => $item) {
        if (!is_string($code) || !is_array($item)) {
            continue;
        }

        $code = strtolower($code);

        if (preg_match('/^[a-z]{2}$/', $code) !== 1) {
            continue;
        }

        if (($item['enabled'] ?? false) === true) {
            $enabledLanguages[$code] = $item;
        }
    }

    if ($enabledLanguages === []) {
        return;
    }

    /**
     * Нормализация имени системного языка в двухбуквенный код.
     * Normalise a system language name into a two-letter code.
     *
     * @param string $value Системное имя языка / System language name
     * @return string Код языка или пустая строка / Language code or an empty string
     */
    $normaliseLanguageName = static function (string $value): string {
        $value = strtolower(trim($value));

        if ($value === '') {
            return '';
        }

        if (preg_match('/^[a-z]{2}$/', $value) === 1) {
            return $value;
        }

        // Частые имена языков Evo / Common Evo language names
        $map = [
            'german' => 'de',
            'deutsch' => 'de',
            'english' => 'en',
            'russian' => 'ru',
            'russian-utf8' => 'ru',
            'french' => 'fr',
            'francais' => 'fr',
            'spanish' => 'es',
            'italian' => 'it',
            'italiano' => 'it',
            'polish' => 'pl',
            'polski' => 'pl',
            'dutch' => 'nl',
            'nederlands' => 'nl',
            'czech' => 'cs',
            'ukrainian' => 'uk',
            'turkish' => 'tr',
            'portuguese' => 'pt',
            'swedish' => 'sv',
            'danish' => 'da',
            'finnish' => 'fi',
            'norwegian' => 'no',
            'hungarian' => 'hu',
            'greek' => 'el',
        ];

        if (isset($map[$value])) {
            return $map[$value];
        }

        // Отсечение локали: russian-UTF8, en-US и т.п.
        // Locale truncation: russian-UTF8, en-US, etc.
        $head = strtolower((string)strtok($value, '-_'));

        if (isset($map[$head])) {
            return $map[$head];
        }

        return (preg_match('/^[a-z]{2}$/', $head) === 1) ? $head : '';
    };

    /**
     * Определение языка страницы по приоритетам.
     * Detect the page language following the priorities.
     *
     * @return string Двухбуквенный код / Two-letter code
     */
    $detectLanguage = static function () use (
        $modx,
        $autoDetect,
        $enabledLanguages,
        $defaultLanguage,
        $normaliseLanguageName
    ): string {
        $fallback = isset($enabledLanguages[$defaultLanguage])
            ? $defaultLanguage
            : (string)array_key_first($enabledLanguages);

        if ($autoDetect === false) {
            return $fallback;
        }

        $candidates = [];

        // 1. Плейсхолдеры мультиязычных плагинов / Multilingual plugin placeholders
        if (method_exists($modx, 'getPlaceholder')) {
            foreach (['lang', 'bLang', 'index_lang', 'cultureKey'] as $placeholderName) {
                try {
                    $placeholderValue = $modx->getPlaceholder($placeholderName);
                } catch (Throwable $e) {
                    $placeholderValue = '';
                }

                if (is_string($placeholderValue) && $placeholderValue !== '') {
                    $candidates[] = $placeholderValue;
                }
            }
        }

        // 2. Системная настройка языка / System language setting
        if (isset($modx->config['lang']) && is_string($modx->config['lang'])) {
            $candidates[] = $modx->config['lang'];
        }

        // Также уважаем manager_language только как подсказку / manager_language as a hint only
        if (isset($modx->config['cultureKey']) && is_string($modx->config['cultureKey'])) {
            $candidates[] = $modx->config['cultureKey'];
        }

        foreach ($candidates as $candidate) {
            $code = $normaliseLanguageName($candidate);

            if ($code !== '' && isset($enabledLanguages[$code])) {
                return $code;
            }
        }

        // 3. Префикс URL, например /de/, /en/, /ru/ / URL prefix such as /de/, /en/, /ru/
        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');

        if ($requestUri !== '' && preg_match('#^/+([a-zA-Z]{2})(?:/|$)#', $requestUri, $matches) === 1) {
            $code = strtolower($matches[1]);

            if (isset($enabledLanguages[$code])) {
                return $code;
            }
        }

        // 4. Язык по умолчанию или первый включённый / Default language or the first enabled one
        return $fallback;
    };

    $pageLanguage = $detectLanguage();

    /** @var array<string, mixed> $languageItem */
    $languageItem = $enabledLanguages[$pageLanguage];
    $texts = (isset($languageItem['texts']) && is_array($languageItem['texts']))
        ? $languageItem['texts']
        : [];

    /**
     * Текст текущего языка с запасным значением.
     * Text of the current language with a fallback value.
     *
     * @param string $key      Ключ текста / Text key
     * @param string $fallback Запасной текст / Fallback text
     * @return string
     */
    $text = static function (string $key, string $fallback = '') use ($texts): string {
        $value = $texts[$key] ?? null;

        return (is_string($value) && $value !== '') ? $value : $fallback;
    };

    // -----------------------------------------------------------------------
    // 5. ССЫЛКИ НА ДОКУМЕНТЫ / DOCUMENT LINKS
    // -----------------------------------------------------------------------

    $linksConfig = (isset($languageItem['links']) && is_array($languageItem['links']))
        ? $languageItem['links']
        : [];

    /**
     * URL документа по ID с поддержкой makeUrl().
     * Document URL by ID using makeUrl().
     *
     * @param int $docId ID документа / Document ID
     * @return string Пустая строка, если URL получить не удалось / Empty string on failure
     */
    $documentUrl = static function (int $docId) use ($modx): string {
        if ($docId <= 0 || !method_exists($modx, 'makeUrl')) {
            return '';
        }

        try {
            $url = $modx->makeUrl($docId, '', '', 'full');
        } catch (Throwable $e) {
            $url = '';
        }

        if (!is_string($url) || $url === '') {
            try {
                $url = $modx->makeUrl($docId);
            } catch (Throwable $e) {
                $url = '';
            }
        }

        return is_string($url) ? trim($url) : '';
    };

    $linksMap = [
        'cookie_policy' => 'link_cookie_policy',
        'privacy' => 'link_privacy',
        'imprint' => 'link_imprint',
    ];

    $renderedLinks = [];

    foreach ($linksMap as $linkKey => $textKey) {
        $docId = (int)($linksConfig[$linkKey] ?? 0);
        $url = $documentUrl($docId);

        if ($url === '') {
            continue;
        }

        $label = $text($textKey, '');

        if ($label === '') {
            continue;
        }

        $renderedLinks[] = '<a href="' . $e($url) . '">' . $e($label) . '</a>';
    }

    // -----------------------------------------------------------------------
    // 6. ВНЕШНИЕ РЕСУРСЫ / EXTERNAL ASSETS
    // -----------------------------------------------------------------------

    $assetsBase = $baseUrl() . '/assets/modules/cookieconsent/assets';

    $cssHref = $assetsBase . '/cookie-consent.css?v=1.0.0';
    $jsSrc = $assetsBase . '/cookie-consent.js?v=1.0.0';

    // -----------------------------------------------------------------------
    // 7. CSS-ПЕРЕМЕННЫЕ ИЗ НАСТРОЕК / CSS VARIABLES FROM SETTINGS
    // -----------------------------------------------------------------------

    $appearance = (isset($config['appearance']) && is_array($config['appearance'])) ? $config['appearance'] : [];
    $colors = (isset($appearance['colors']) && is_array($appearance['colors'])) ? $appearance['colors'] : [];
    $radiusPx = (int)($appearance['radius_px'] ?? 12);

    if ($radiusPx < 0) {
        $radiusPx = 0;
    }

    if ($radiusPx > 32) {
        $radiusPx = 32;
    }

    /**
     * Безопасное значение цвета (#RRGGBB) с запасным вариантом.
     * Safe color value (#RRGGBB) with a fallback.
     *
     * @param string $key      Ключ палитры / Palette key
     * @param string $fallback Запасной цвет / Fallback color
     * @return string
     */
    $color = static function (string $key, string $fallback) use ($colors): string {
        $value = $colors[$key] ?? null;

        if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) {
            return strtolower($value);
        }

        return $fallback;
    };

    $cssVars = [
        '--cc-win-bg' => $color('window_background', '#ffffff'),
        '--cc-heading' => $color('heading_text', '#1e293b'),
        '--cc-body' => $color('body_text', '#475569'),
        '--cc-primary-bg' => $color('primary_background', '#facc15'),
        '--cc-primary-text' => $color('primary_text', '#1e293b'),
        '--cc-cat-bg' => $color('category_background', '#f8fafc'),
        '--cc-radius' => $radiusPx . 'px',
    ];

    $varsCss = '';

    foreach ($cssVars as $name => $value) {
        $varsCss .= $name . ':' . $value . ';';
    }

    $headSnippet = '<link rel="stylesheet" href="' . $e($cssHref) . '">' . "\n"
        . '<style id="cookie-consent-vars">'
        . '#cookie-banner,.cookie-backdrop,.cookie-reopen-link{' . $varsCss . '}'
        . '</style>' . "\n";

    // -----------------------------------------------------------------------
    // 8. ПРЕОБРАЗОВАНИЕ ПОМЕЧЕННЫХ СКРИПТОВ В text/plain
    //    CONVERTING MARKED SCRIPTS TO text/plain
    // -----------------------------------------------------------------------

    /**
     * Замена type у тегов <script data-cookie-category="..."> на text/plain.
     * Replace type of the <script data-cookie-category="..."> tags with text/plain.
     *
     * @param string $html Исходный HTML / Source HTML
     * @return string
     */
    $disableMarkedScripts = static function (string $html): string {
        $result = preg_replace_callback(
            '/<script\b([^>]*)>/i',
            static function (array $matches): string {
                $attributes = $matches[1];

                if (stripos($attributes, 'data-cookie-category') === false) {
                    return $matches[0];
                }

                if (preg_match('/\stype\s*=\s*(["\'])(.*?)\1/i', $attributes) === 1) {
                    $attributes = (string)preg_replace(
                        '/\stype\s*=\s*(["\'])(.*?)\1/i',
                        ' type="text/plain"',
                        $attributes,
                        1
                    );
                } else {
                    $attributes .= ' type="text/plain"';
                }

                return '<script' . $attributes . '>';
            },
            $html
        );

        return is_string($result) ? $result : $html;
    };

    $output = $disableMarkedScripts($output);

    // -----------------------------------------------------------------------
    // 9. РАЗМЕТКА БАННЕРА / BANNER MARKUP
    // -----------------------------------------------------------------------

    $position = (string)($general['position'] ?? 'bottom-right');

    if (!in_array($position, Config::POSITIONS, true)) {
        $position = 'bottom-right';
    }

    $reopen = (isset($general['reopen']) && is_array($general['reopen'])) ? $general['reopen'] : [];
    $reopenMode = (string)($reopen['mode'] ?? 'selector');
    $reopenSelector = (string)($reopen['selector'] ?? '#cookie-reopen, .footer-cookie-link');

    if (!in_array($reopenMode, Config::REOPEN_MODES, true)) {
        $reopenMode = 'selector';
    }

    $consentDays = (int)($general['consent_days'] ?? 180);
    $delayMs = (int)($general['delay_ms'] ?? 800);

    $bannerHtml = '';

    // Затемнение фона только для модального окна / Backdrop for the modal position only
    if ($position === 'modal-center') {
        $bannerHtml .= '<div class="cookie-backdrop" aria-hidden="true"></div>' . "\n";
    }

    $bannerHtml .= '<div class="cookie-banner cookie-banner--' . $e($position) . '"'
        . ' id="cookie-banner"'
        . ' data-cc-position="' . $e($position) . '"'
        . ' role="dialog" aria-modal="true" aria-labelledby="cookie-title" aria-hidden="true">' . "\n";

    // Шапка / Header
    $bannerHtml .= '    <div class="cookie-header">' . "\n";
    $bannerHtml .= '        <h2 id="cookie-title" class="cookie-title">'
        . $e($text('title', 'Cookie Consent')) . '</h2>' . "\n";
    $bannerHtml .= '        <button type="button" class="cookie-close" aria-label="'
        . $e($text('close_aria', 'Close')) . '">' . "\n";
    $bannerHtml .= '            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">'
        . '<path d="M18.3 5.71a1 1 0 00-1.41 0L12 10.59 7.11 5.7A1 1 0 105.7 7.11L10.59 12 5.7 16.89a1 1 0 101.41 1.41L12 13.41l4.89 4.89a1 1 0 001.41-1.41L13.41 12l4.89-4.89a1 1 0 000-1.41z"/>'
        . '</svg>' . "\n";
    $bannerHtml .= '        </button>' . "\n";
    $bannerHtml .= '    </div>' . "\n";

    // Тело / Body
    $bannerHtml .= '    <div class="cookie-body">' . "\n";
    $bannerHtml .= '        <p class="cookie-text">' . $e($text('description', '')) . '</p>' . "\n";
    $bannerHtml .= '        <div class="cookie-categories" id="cookie-categories" hidden>' . "\n";

    // Функциональные (всегда активно) / Functional (always active)
    $bannerHtml .= '            <div class="cookie-category">' . "\n";
    $bannerHtml .= '                <label class="cookie-cat-head">' . "\n";
    $bannerHtml .= '                    <input type="checkbox" checked disabled>' . "\n";
    $bannerHtml .= '                    <span class="cookie-cat-name">'
        . $e($text('cat_functional_title', 'Functional')) . '</span>' . "\n";
    $bannerHtml .= '                    <span class="cookie-cat-badge">'
        . $e($text('always_active', 'Always active')) . '</span>' . "\n";
    $bannerHtml .= '                </label>' . "\n";
    $bannerHtml .= '                <p class="cookie-cat-desc">'
        . $e($text('cat_functional_desc', '')) . '</p>' . "\n";
    $bannerHtml .= '            </div>' . "\n";

    // Три необязательные категории / Three optional categories
    $optionalCategories = [
        'preferences' => 'cookie-preferences',
        'statistics' => 'cookie-statistics',
        'marketing' => 'cookie-marketing',
    ];

    foreach ($optionalCategories as $categoryName => $inputName) {
        $bannerHtml .= '            <div class="cookie-category">' . "\n";
        $bannerHtml .= '                <label class="cookie-cat-head">' . "\n";
        $bannerHtml .= '                    <input type="checkbox" name="' . $e($inputName) . '">' . "\n";
        $bannerHtml .= '                    <span class="cookie-cat-name">'
            . $e($text('cat_' . $categoryName . '_title', $categoryName)) . '</span>' . "\n";
        $bannerHtml .= '                </label>' . "\n";
        $bannerHtml .= '                <p class="cookie-cat-desc">'
            . $e($text('cat_' . $categoryName . '_desc', '')) . '</p>' . "\n";
        $bannerHtml .= '            </div>' . "\n";
    }

    $bannerHtml .= '        </div>' . "\n";
    $bannerHtml .= '    </div>' . "\n";

    // Кнопки / Buttons
    $bannerHtml .= '    <div class="cookie-actions">' . "\n";
    $bannerHtml .= '        <button type="button" class="cookie-btn cookie-btn--outline" data-cookie="essential">'
        . $e($text('reject_all', 'Reject all')) . '</button>' . "\n";
    $bannerHtml .= '        <button type="button" class="cookie-btn cookie-btn--primary" data-cookie="all">'
        . $e($text('accept_all', 'Accept all')) . '</button>' . "\n";
    $bannerHtml .= '        <button type="button" class="cookie-btn cookie-btn--link" id="cookie-toggle"'
        . ' aria-controls="cookie-categories" aria-expanded="false">'
        . $e($text('preferences_btn', 'Preferences')) . '</button>' . "\n";
    $bannerHtml .= '        <button type="button" class="cookie-btn cookie-btn--primary" id="cookie-save" hidden>'
        . $e($text('save_btn', 'Save settings')) . '</button>' . "\n";
    $bannerHtml .= '    </div>' . "\n";

    // Ссылки на документы (только заполненные) / Document links (filled ones only)
    if ($renderedLinks !== []) {
        $bannerHtml .= '    <div class="cookie-links">' . "\n";
        $bannerHtml .= '        ' . implode("\n        ", $renderedLinks) . "\n";
        $bannerHtml .= '    </div>' . "\n";
    }

    $bannerHtml .= '</div>' . "\n";

    // -----------------------------------------------------------------------
    // 10. КНОПКА ПОВТОРНОГО ОТКРЫТИЯ (режим auto)
    //     RE-OPEN BUTTON (auto mode)
    // -----------------------------------------------------------------------

    $reopenButtonHtml = '';

    if ($reopenMode === 'auto') {
        $reopenButtonHtml = '<button type="button" class="cookie-reopen-link cookie-reopen-link--auto"'
            . ' data-cc-reopen>' . $e($text('reopen_text', 'Cookie settings')) . '</button>' . "\n";
    }

    // -----------------------------------------------------------------------
    // 11. JSON-КОНФИГУРАЦИЯ ДЛЯ cookie-consent.js / JSON CONFIG FOR THE JS
    // -----------------------------------------------------------------------

    $scripts = (isset($config['scripts']) && is_array($config['scripts'])) ? $config['scripts'] : [];

    $jsConfig = [
        'consentDays' => max(1, min(3650, $consentDays)),
        'delayMs' => max(0, min(60000, $delayMs)),
        'reopenMode' => $reopenMode,
        'reopenSelector' => $reopenSelector,
        'texts' => [
            'preferences_btn' => $text('preferences_btn', 'Preferences'),
            'show_less_btn' => $text('show_less_btn', 'Show less'),
        ],
        'scripts' => [
            'preferences' => is_string($scripts['preferences'] ?? null) ? $scripts['preferences'] : '',
            'statistics' => is_string($scripts['statistics'] ?? null) ? $scripts['statistics'] : '',
            'marketing' => is_string($scripts['marketing'] ?? null) ? $scripts['marketing'] : '',
        ],
    ];

    $jsonEncoded = json_encode(
        $jsConfig,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );

    if ($jsonEncoded === false) {
        $jsonEncoded = '{}';
    }

    // -----------------------------------------------------------------------
    // 12. СБОРКА БЛОКОВ ВСТАВКИ / BUILDING THE INJECTION BLOCKS
    // -----------------------------------------------------------------------

    $bodySnippet = $bannerHtml
        . '<script type="application/json" id="cookie-consent-config">' . $jsonEncoded . '</script>' . "\n"
        . '<script src="' . $e($jsSrc) . '"></script>' . "\n";

    // 1. Кнопка «auto» перед </footer>, иначе в начало блочного фрагмента
    // "auto" button before </footer>, otherwise prepended to the body fragment
    if ($reopenButtonHtml !== '') {
        $withFooter = $insertBeforeLast($output, '</footer>', $reopenButtonHtml);

        if ($withFooter !== null) {
            $output = $withFooter;
        } else {
            $bodySnippet = $reopenButtonHtml . $bodySnippet;
        }
    }

    // 2. Стили и CSS-переменные перед </head>, иначе перед </body>
    // Styles and CSS variables before </head>, otherwise before </body>
    $withHead = $insertBeforeLast($output, '</head>', $headSnippet);

    if ($withHead !== null) {
        $output = $withHead;
    } else {
        $withBodyForHead = $insertBeforeLast($output, '</body>', $headSnippet);

        if ($withBodyForHead !== null) {
            $output = $withBodyForHead;
        }
    }

    // 3. Разметка баннера, JSON-конфиг и JS перед </body>, иначе в конец документа
    // Banner markup, JSON config and JS before </body>, otherwise appended to the document
    $withBody = $insertBeforeLast($output, '</body>', $bodySnippet);

    if ($withBody !== null) {
        $output = $withBody;
    } else {
        $output .= $bodySnippet;
    }

    // -----------------------------------------------------------------------
    // 13. ЗАПИСЬ РЕЗУЛЬТАТА / WRITING THE RESULT
    // -----------------------------------------------------------------------

    $modx->documentOutput = $output;

})($modx);