/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Фронтенд-контроллер баннера согласия: чтение настроек плагина, показ и
 * скрытие баннера, хранение согласия в localStorage, перезагрузка страницы
 * при отзыве согласия и запуск скриптов категорий только после согласия.
 * Чистый нативный JS (ES6+), без jQuery и сторонних библиотек.
 *
 * Frontend consent controller: reads plugin settings, shows and hides the
 * banner, stores consent in localStorage, reloads the page when consent is
 * revoked and runs category scripts only after consent.
 * Pure native JS (ES6+), no jQuery and no third-party libraries.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 */
(() => {
    'use strict';

    // -----------------------------------------------------------------------
    // 0. ЗАЩИТА ОТ ПОВТОРНОЙ ИНИЦИАЛИЗАЦИИ / GUARD AGAINST DOUBLE INIT
    // -----------------------------------------------------------------------
    if (window.__vololutionCookieConsentInit === true) {
        return;
    }
    window.__vololutionCookieConsentInit = true;

    // -----------------------------------------------------------------------
    // 1. КОНСТАНТЫ / CONSTANTS
    // -----------------------------------------------------------------------

    /** Ключ хранения согласия в localStorage / localStorage consent key */
    const STORAGE_KEY = 'vololution_cookie_consent_v1';

    /** Версия формата записи согласия / Consent record format version */
    const STORAGE_VERSION = 1;

    /** Необязательные категории / Optional categories */
    const CATEGORIES = ['preferences', 'statistics', 'marketing'];

    /** Селекторы чекбоксов категорий / Category checkbox selectors */
    const CHECKBOX_SELECTORS = {
        preferences: '[name="cookie-preferences"]',
        statistics: '[name="cookie-statistics"]',
        marketing: '[name="cookie-marketing"]'
    };

    /** Селектор фокусируемых элементов внутри баннера / Focusable selector inside the banner */
    const FOCUSABLE_SELECTOR = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])'
    ].join(',');

    // -----------------------------------------------------------------------
    // 2. СОСТОЯНИЕ / STATE
    // -----------------------------------------------------------------------

    /** Настройки от плагина / Settings provided by the plugin */
    const config = readConfig();

    /** Баннер / Banner element */
    const banner = document.getElementById('cookie-banner');

    /** Затемнение фона (может отсутствовать) / Backdrop (may be absent) */
    const backdrop = document.querySelector('.cookie-backdrop');

    /** Элементы управления баннером / Banner controls */
    const categories = document.getElementById('cookie-categories');
    const toggleBtn = document.getElementById('cookie-toggle');
    const saveBtn = document.getElementById('cookie-save');
    const closeBtn = banner ? banner.querySelector('.cookie-close') : null;

    /** Флаг видимости баннера / Banner visibility flag */
    let isOpen = false;

    /** Элемент, с которого был открыт баннер (для возврата фокуса) */
    /** Element the banner was opened from (for focus restoration) */
    let lastFocused = null;

    /** Уже запущенные категории скриптов / Categories whose scripts were already executed */
    const executedCategories = new Set();

    // -----------------------------------------------------------------------
    // 3. ЧТЕНИЕ КОНФИГУРАЦИИ / CONFIGURATION READING
    // -----------------------------------------------------------------------

    /**
     * Чтение и нормализация настроек из JSON-блока плагина.
     * Read and normalise settings from the plugin JSON block.
     *
     * @returns {Object}
     */
    function readConfig() {
        const fallback = {
            consentDays: 180,
            delayMs: 800,
            reopenMode: 'selector',
            reopenSelector: '#cookie-reopen, .footer-cookie-link',
            texts: {},
            scripts: {}
        };

        const node = document.getElementById('cookie-consent-config');

        if (!node) {
            return fallback;
        }

        let parsed = null;

        try {
            parsed = JSON.parse(node.textContent || '{}');
        } catch (error) {
            // Повреждённый JSON: работаем на значениях по умолчанию
            // Broken JSON: fall back to the default values
            return fallback;
        }

        if (!parsed || typeof parsed !== 'object') {
            return fallback;
        }

        const days = Number(parsed.consentDays);
        const delay = Number(parsed.delayMs);

        return {
            consentDays: (Number.isFinite(days) && days > 0) ? days : fallback.consentDays,
            delayMs: (Number.isFinite(delay) && delay >= 0) ? delay : fallback.delayMs,
            reopenMode: (typeof parsed.reopenMode === 'string' && parsed.reopenMode !== '')
                ? parsed.reopenMode
                : fallback.reopenMode,
            reopenSelector: (typeof parsed.reopenSelector === 'string' && parsed.reopenSelector !== '')
                ? parsed.reopenSelector
                : fallback.reopenSelector,
            texts: (parsed.texts && typeof parsed.texts === 'object') ? parsed.texts : {},
            scripts: (parsed.scripts && typeof parsed.scripts === 'object') ? parsed.scripts : {}
        };
    }

    /**
     * Текст из настроек с запасным значением.
     * Text from settings with a fallback value.
     *
     * @param {string} key Ключ текста / Text key
     * @param {string} fallback Запасной текст / Fallback text
     * @returns {string}
     */
    function text(key, fallback) {
        const value = config.texts ? config.texts[key] : null;

        return (typeof value === 'string' && value !== '') ? value : fallback;
    }

    // -----------------------------------------------------------------------
    // 4. ХРАНЕНИЕ СОГЛАСИЯ / CONSENT STORAGE
    // -----------------------------------------------------------------------

    /**
     * Срок годности согласия в миллисекундах.
     * Consent lifetime in milliseconds.
     *
     * @returns {number}
     */
    function ttlMs() {
        return config.consentDays * 24 * 60 * 60 * 1000;
    }

    /**
     * Чтение сохранённого согласия с проверкой версии и срока годности.
     * Read the stored consent, validating version and lifetime.
     *
     * @returns {Object|null}
     */
    function readConsent() {
        let raw = null;

        try {
            raw = window.localStorage.getItem(STORAGE_KEY);
        } catch (error) {
            return null;
        }

        if (!raw) {
            return null;
        }

        let data = null;

        try {
            data = JSON.parse(raw);
        } catch (error) {
            removeConsent();
            return null;
        }

        if (!data || typeof data !== 'object') {
            removeConsent();
            return null;
        }

        const timestamp = Number(data.timestamp);

        if (data.version !== STORAGE_VERSION || !Number.isFinite(timestamp)
            || (Date.now() - timestamp) > ttlMs()) {
            removeConsent();
            return null;
        }

        return {
            version: STORAGE_VERSION,
            essential: true,
            preferences: data.preferences === true,
            statistics: data.statistics === true,
            marketing: data.marketing === true,
            timestamp: timestamp
        };
    }

    /**
     * Удаление записи согласия / Remove the consent record.
     */
    function removeConsent() {
        try {
            window.localStorage.removeItem(STORAGE_KEY);
        } catch (error) {
            // localStorage недоступен — игнорируем / localStorage unavailable — ignore
        }
    }

    /**
     * Запись согласия и запуск/перезагрузка по его изменению.
     * Write consent and run scripts or reload according to the change.
     *
     * @param {Object} choice Выбор категорий / Category choice
     */
    function saveConsent(choice) {
        const previous = readConsent();

        const next = {
            version: STORAGE_VERSION,
            essential: true,
            preferences: choice.preferences === true,
            statistics: choice.statistics === true,
            marketing: choice.marketing === true,
            timestamp: Date.now()
        };

        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
        } catch (error) {
            // Личный режим или переполненное хранилище / Private mode or full storage
        }

        closeBanner();

        // Отзыв ранее данного согласия требует перезагрузки: уже загруженный
        // сторонний скрипт нельзя выгрузить из текущего документа.
        // Revoking a previously granted consent requires a reload: an already
        // loaded third-party script cannot be unloaded from the current document.
        let revoked = false;

        CATEGORIES.forEach((category) => {
            if (previous && previous[category] === true && next[category] === false) {
                revoked = true;
            }
        });

        if (revoked === true) {
            window.location.reload();
            return;
        }

        // Впервые включённые категории запускаем сразу, без перезагрузки
        // Newly enabled categories are executed immediately, without a reload
        CATEGORIES.forEach((category) => {
            if (next[category] === true) {
                runCategory(category);
            }
        });
    }

    // -----------------------------------------------------------------------
    // 5. ПОКАЗ И СКРЫТИЕ БАННЕРА / SHOWING AND HIDING THE BANNER
    // -----------------------------------------------------------------------

    /**
     * Установка флага видимости на баннере и затемнении.
     * Set the visibility flag on the banner and the backdrop.
     *
     * @param {boolean} visible Видимость / Visibility
     */
    function setVisible(visible) {
        [banner, backdrop].forEach((node) => {
            if (!node) {
                return;
            }

            node.classList.toggle('is-visible', visible === true);
            node.setAttribute('aria-hidden', visible === true ? 'false' : 'true');
        });

        isOpen = visible === true;
    }

    /**
     * Подстановка сохранённых значений в чекбоксы.
     * Fill the checkboxes with the stored values.
     *
     * @param {Object|null} consent Сохранённое согласие / Stored consent
     */
    function fillCheckboxes(consent) {
        if (!banner) {
            return;
        }

        CATEGORIES.forEach((category) => {
            const checkbox = banner.querySelector(CHECKBOX_SELECTORS[category]);

            if (checkbox) {
                checkbox.checked = consent ? consent[category] === true : false;
            }
        });
    }

    /**
     * Свернуть блок категорий и скрыть кнопку сохранения.
     * Collapse the categories block and hide the save button.
     */
    function collapseCategories() {
        if (categories) {
            categories.setAttribute('hidden', '');
        }

        if (saveBtn) {
            saveBtn.setAttribute('hidden', '');
        }

        if (toggleBtn) {
            toggleBtn.textContent = text('preferences_btn', 'Preferences');
            toggleBtn.setAttribute('aria-expanded', 'false');
        }
    }

    /**
     * Открытие баннера / Open the banner.
     */
    function openBanner() {
        if (!banner) {
            return;
        }

        if (isOpen === false) {
            lastFocused = (document.activeElement instanceof HTMLElement) ? document.activeElement : null;
        }

        fillCheckboxes(readConsent());
        collapseCategories();
        setVisible(true);

        // Перенос фокуса внутрь баннера / Move focus inside the banner
        const focusable = banner.querySelector(FOCUSABLE_SELECTOR);

        if (focusable instanceof HTMLElement && typeof focusable.focus === 'function') {
            focusable.focus({ preventScroll: true });
        }
    }

    /**
     * Закрытие баннера БЕЗ записи согласия (крестик, Escape, клик по фону).
     * Close the banner WITHOUT writing consent (cross, Escape, backdrop click).
     */
    function closeBanner() {
        if (!banner) {
            return;
        }

        setVisible(false);

        if (lastFocused instanceof HTMLElement && document.body.contains(lastFocused)
            && typeof lastFocused.focus === 'function') {
            lastFocused.focus({ preventScroll: true });
        }

        lastFocused = null;
    }

    // -----------------------------------------------------------------------
    // 6. ЗАПУСК СКРИПТОВ ПО СОГЛАСИЮ / RUNNING SCRIPTS ON CONSENT
    // -----------------------------------------------------------------------

    /**
     * Запуск всех скриптов категории (один раз за загрузку страницы).
     * Run all scripts of a category (once per page load).
     *
     * @param {string} category Категория / Category
     */
    function runCategory(category) {
        if (!CATEGORIES.includes(category)) {
            return;
        }

        if (executedCategories.has(category)) {
            return;
        }

        executedCategories.add(category);

        activatePlainScripts(category);

        const code = config.scripts ? config.scripts[category] : null;

        if (typeof code === 'string' && code.trim() !== '') {
            injectCode(code);
        }
    }

    /**
     * Активация тегов <script type="text/plain" data-cookie-category="...">.
     * Activate <script type="text/plain" data-cookie-category="..."> tags.
     *
     * @param {string} category Категория / Category
     */
    function activatePlainScripts(category) {
        const selector = 'script[type="text/plain"][data-cookie-category="' + category + '"]';
        let nodes = [];

        try {
            nodes = Array.from(document.querySelectorAll(selector));
        } catch (error) {
            return;
        }

        nodes.forEach((node) => {
            const parent = node.parentNode;

            if (!parent) {
                return;
            }

            const script = buildScript(node.attributes, node.textContent || '');

            parent.replaceChild(script, node);
        });
    }

    /**
     * Создание исполняемого <script> из набора атрибутов.
     * Build an executable <script> from an attribute collection.
     *
     * @param {NamedNodeMap|Array} attributes Атрибуты / Attributes
     * @param {string} inlineCode Встроенный код / Inline code
     * @returns {HTMLScriptElement}
     */
    function buildScript(attributes, inlineCode) {
        const script = document.createElement('script');

        Array.from(attributes).forEach((attr) => {
            const name = String(attr.name).toLowerCase();

            // Служебные атрибуты не переносим: тип и маркер категории
            // Service attributes are not copied: the type and the category marker
            if (name === 'type' || name === 'data-cookie-category' || name === 'data-cc-activated') {
                return;
            }

            script.setAttribute(attr.name, attr.value);
        });

        if (script.getAttribute('src')) {
            script.async = false;
        } else {
            script.textContent = inlineCode;
        }

        return script;
    }

    /**
     * Внедрение и выполнение кода из настроек плагина (config.scripts).
     * Inject and execute the code from the plugin settings (config.scripts).
     *
     * Внешние <script src> и встроенные <script> пересоздаются через
     * document.createElement('script'), чтобы браузер их действительно выполнил.
     * External <script src> and inline <script> tags are recreated via
     * document.createElement('script') so the browser really executes them.
     *
     * @param {string} code HTML-фрагмент со скриптами / HTML fragment with scripts
     */
    function injectCode(code) {
        if (!document.body) {
            return;
        }

        const holder = document.createElement('div');
        holder.innerHTML = code;

        const nodes = Array.from(holder.childNodes);

        nodes.forEach((node) => {
            // Теги <script> пересоздаём, иначе innerHTML их не исполняет
            // <script> tags are recreated, otherwise innerHTML does not execute them
            if (node.nodeType === 1 && node.nodeName.toUpperCase() === 'SCRIPT') {
                document.body.appendChild(buildScript(node.attributes, node.textContent || ''));
                return;
            }

            // Остальные узлы (iframe, noscript, img, комментарии) переносим как есть
            // The remaining nodes (iframe, noscript, img, comments) are moved as is
            if (node.nodeType === 1 || node.nodeType === 3 || node.nodeType === 8) {
                document.body.appendChild(node);
            }
        });
    }

    // -----------------------------------------------------------------------
    // 7. ЧЕКБОКСЫ И КНОПКИ БАННЕРА / BANNER CHECKBOXES AND BUTTONS
    // -----------------------------------------------------------------------

    /**
     * Чтение текущего выбора из чекбоксов баннера.
     * Read the current choice from the banner checkboxes.
     *
     * @returns {Object}
     */
    function readCheckboxes() {
        const result = {
            preferences: false,
            statistics: false,
            marketing: false
        };

        if (!banner) {
            return result;
        }

        CATEGORIES.forEach((category) => {
            const checkbox = banner.querySelector(CHECKBOX_SELECTORS[category]);

            if (checkbox) {
                result[category] = checkbox.checked === true;
            }
        });

        return result;
    }

    /**
     * Привязка обработчиков кнопок и чекбоксов баннера.
     * Bind handlers to the banner buttons and checkboxes.
     */
    function bindBannerControls() {
        if (!banner) {
            return;
        }

        // «Принять все» и «Отклонить необязательные»
        // "Accept all" and "Reject optional"
        banner.querySelectorAll('[data-cookie]').forEach((button) => {
            button.addEventListener('click', () => {
                const type = button.getAttribute('data-cookie');

                if (type === 'all') {
                    saveConsent({ preferences: true, statistics: true, marketing: true });
                } else if (type === 'essential') {
                    saveConsent({ preferences: false, statistics: false, marketing: false });
                }
            });
        });

        // Раскрытие и сворачивание блока категорий
        // Expanding and collapsing the categories block
        if (toggleBtn && categories) {
            toggleBtn.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();

                const isHidden = categories.hasAttribute('hidden');

                if (isHidden === true) {
                    categories.removeAttribute('hidden');
                    toggleBtn.textContent = text('show_less_btn', 'Show less');
                    toggleBtn.setAttribute('aria-expanded', 'true');

                    if (saveBtn) {
                        saveBtn.removeAttribute('hidden');
                    }
                } else {
                    categories.setAttribute('hidden', '');
                    toggleBtn.textContent = text('preferences_btn', 'Preferences');
                    toggleBtn.setAttribute('aria-expanded', 'false');

                    if (saveBtn) {
                        saveBtn.setAttribute('hidden', '');
                    }
                }
            });
        }

        // Сохранение выбранных галочек / Saving the selected checkboxes
        if (saveBtn) {
            saveBtn.addEventListener('click', () => {
                saveConsent(readCheckboxes());
            });
        }

        // Крестик: только закрыть окно, согласие не пишем и не затираем
        // Cross: close the window only, consent is neither written nor cleared
        if (closeBtn) {
            closeBtn.addEventListener('click', (event) => {
                event.preventDefault();
                closeBanner();
            });
        }

        // Клик по затемнению: только закрыть окно / Backdrop click: close only
        if (backdrop) {
            backdrop.addEventListener('click', () => {
                closeBanner();
            });
        }
    }

    // -----------------------------------------------------------------------
    // 8. ПОВТОРНОЕ ОТКРЫТИЕ НАСТРОЕК / RE-OPENING THE SETTINGS
    // -----------------------------------------------------------------------

    /**
     * Список пользовательских селекторов из настроек.
     * List of the custom selectors from the settings.
     *
     * @returns {Array<string>}
     */
    function reopenSelectors() {
        if (config.reopenMode !== 'selector' && config.reopenMode !== 'auto') {
            return [];
        }

        return String(config.reopenSelector || '')
            .split(',')
            .map((item) => item.trim())
            .filter((item) => item !== '');
    }

    /**
     * Привязка делегированного клика по кнопкам повторного открытия.
     * Bind the delegated click on the re-open buttons.
     */
    function bindReopen() {
        const selectors = reopenSelectors();

        document.addEventListener('click', (event) => {
            const target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            // Кнопка, вставленная плагином или сайтом вручную
            // Button injected by the plugin or placed by the site manually
            let trigger = target.closest('[data-cc-reopen], #cookie-reopen');

            if (!trigger) {
                selectors.forEach((selector) => {
                    if (trigger) {
                        return;
                    }

                    try {
                        trigger = target.closest(selector);
                    } catch (error) {
                        trigger = null;
                    }
                });
            }

            if (!trigger) {
                return;
            }

            // Клик внутри самого баннера игнорируем / Clicks inside the banner are ignored
            if (banner && banner.contains(trigger)) {
                return;
            }

            event.preventDefault();
            openBanner();
        });
    }

    // -----------------------------------------------------------------------
    // 9. КЛАВИАТУРА / KEYBOARD
    // -----------------------------------------------------------------------

    /**
     * Закрытие баннера по клавише Escape.
     * Close the banner with the Escape key.
     */
    function bindKeyboard() {
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || isOpen === false) {
                return;
            }

            closeBanner();
        });
    }

    // -----------------------------------------------------------------------
    // 10. ТОЧКА ВХОДА / ENTRY POINT
    // -----------------------------------------------------------------------

    /**
     * Инициализация контроллера.
     * Controller initialisation.
     */
    function init() {
        // Без баннера работать не с чем, но скрипты по согласию всё равно нужны
        // Without the banner there is nothing to control, yet consent scripts still matter
        bindBannerControls();
        collapseCategories();
        bindReopen();
        bindKeyboard();

        const consent = readConsent();

        if (consent === null) {
            // Согласия нет или срок истёк: показываем баннер с задержкой
            // No consent or it has expired: show the banner with a delay
            if (banner) {
                window.setTimeout(openBanner, config.delayMs);
            }

            return;
        }

        // Согласие есть: запускаем разрешённые категории
        // Consent exists: run the allowed categories
        CATEGORIES.forEach((category) => {
            if (consent[category] === true) {
                runCategory(category);
            }
        });

        if (banner) {
            fillCheckboxes(consent);
            banner.setAttribute('aria-hidden', 'true');
        }

        if (backdrop) {
            backdrop.setAttribute('aria-hidden', 'true');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();