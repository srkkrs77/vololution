/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Скрипт интерфейса модуля админки: вкладки, пресеты цветов,
 * управление языками (добавление, удаление, синхронизация полей).
 * Чистый нативный JS (ES6+), без jQuery и сторонних библиотек.
 *
 * Manager interface script: tabs, color presets, language management
 * (adding, removing, field synchronisation).
 * Pure native JS (ES6+), no jQuery and no third-party libraries.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 */
(() => {
    'use strict';

    // -----------------------------------------------------------------------
    // 0. КОНСТАНТЫ И СОСТОЯНИЕ / CONSTANTS AND STATE
    // -----------------------------------------------------------------------

    /** Ключ sessionStorage с активной вкладкой / sessionStorage key of the active tab */
    const TAB_STORAGE_KEY = 'cookieconsent_admin_tab';

    /** Допустимый код языка (две латинские буквы) / Allowed language code (two latin letters) */
    const LANG_CODE_PATTERN = /^[a-z]{2}$/;

    /** Палитры пресетов / Preset palettes */
    const PRESET_PALETTES = {
        light: {
            window_background: '#ffffff',
            heading_text: '#1e293b',
            body_text: '#475569',
            primary_background: '#facc15',
            primary_text: '#1e293b',
            category_background: '#f8fafc'
        },
        dark: {
            window_background: '#0f172a',
            heading_text: '#f8fafc',
            body_text: '#cbd5e1',
            primary_background: '#facc15',
            primary_text: '#0f172a',
            category_background: '#1e293b'
        }
    };

    /** Данные из JSON-блока #cc-admin-data / Data from the #cc-admin-data JSON block */
    const adminData = readAdminData();

    // -----------------------------------------------------------------------
    // 1. ТОЧКА ВХОДА / ENTRY POINT
    // -----------------------------------------------------------------------

    document.addEventListener('DOMContentLoaded', () => {
        initTabs();
        initPresets();
        initLanguages();
    });

    // -----------------------------------------------------------------------
    // 2. ОБЩИЕ УТИЛИТЫ / COMMON HELPERS
    // -----------------------------------------------------------------------

    /**
     * Чтение и разбор JSON-блока данных админки.
     * Read and parse the admin data JSON block.
     *
     * @returns {Object}
     */
    function readAdminData() {
        const empty = {
            textKeys: [],
            linkKeys: [],
            defaultsItems: {},
            fallbackTexts: {},
            textLabels: {},
            linkLabels: {},
            defaultLanguage: 'de',
            i18n: {}
        };

        const node = document.getElementById('cc-admin-data');

        if (!node) {
            return empty;
        }

        try {
            const parsed = JSON.parse(node.textContent || '{}');

            if (!parsed || typeof parsed !== 'object') {
                return empty;
            }

            return Object.assign(empty, parsed);
        } catch (error) {
            // Повреждённый JSON: модуль работает без JS-подстановок
            // Broken JSON: the module keeps working without JS substitutions
            return empty;
        }
    }

    /**
     * Короткий доступ к переводу из i18n.
     * Short accessor for an i18n string.
     *
     * @param {string} key Ключ / Key
     * @param {string} fallback Запасной текст / Fallback text
     * @returns {string}
     */
    function t(key, fallback) {
        const value = adminData && adminData.i18n ? adminData.i18n[key] : null;

        return (typeof value === 'string' && value !== '') ? value : fallback;
    }

    /**
     * Создание DOM-элемента с атрибутами и потомками.
     * Create a DOM element with attributes and children.
     *
     * @param {string} tag Имя тега / Tag name
     * @param {Object} [attrs] Атрибуты / Attributes
     * @param {Array} [children] Потомки / Children
     * @returns {HTMLElement}
     */
    function el(tag, attrs, children) {
        const node = document.createElement(tag);

        if (attrs && typeof attrs === 'object') {
            Object.keys(attrs).forEach((name) => {
                const value = attrs[name];

                if (value === null || value === undefined || value === false) {
                    return;
                }

                if (value === true) {
                    node.setAttribute(name, '');
                    return;
                }

                node.setAttribute(name, String(value));
            });
        }

        if (Array.isArray(children)) {
            children.forEach((child) => {
                if (child === null || child === undefined) {
                    return;
                }

                if (typeof child === 'string' || typeof child === 'number') {
                    node.appendChild(document.createTextNode(String(child)));
                    return;
                }

                if (child instanceof Node) {
                    node.appendChild(child);
                }
            });
        }

        return node;
    }

    // -----------------------------------------------------------------------
    // 3. ВКЛАДКИ / TABS
    // -----------------------------------------------------------------------

    /**
     * Инициализация вкладок: класс is-js, переключение, запоминание в sessionStorage.
     * Tabs initialisation: is-js class, switching, sessionStorage persistence.
     */
    function initTabs() {
        const container = document.querySelector('[data-cc-tabs]');

        if (!container) {
            return;
        }

        const buttons = Array.from(container.querySelectorAll('[data-cc-tab]'));
        const panels = Array.from(container.querySelectorAll('[data-cc-panel]'));

        if (buttons.length === 0 || panels.length === 0) {
            return;
        }

        // CSS скрывает панели только при наличии .is-js
        // CSS hides panels only when .is-js is present
        container.classList.add('is-js');

        /**
         * Активирует вкладку по имени / Activate a tab by name.
         *
         * @param {string} name Имя вкладки / Tab name
         * @param {boolean} persist Сохранять ли в sessionStorage / Whether to store it
         */
        const activate = (name, persist) => {
            let matched = false;

            buttons.forEach((button) => {
                const isActive = button.dataset.ccTab === name;

                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');

                if (isActive) {
                    matched = true;
                }
            });

            if (!matched) {
                return;
            }

            panels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.dataset.ccPanel === name);
            });

            if (persist === true) {
                try {
                    window.sessionStorage.setItem(TAB_STORAGE_KEY, name);
                } catch (error) {
                    // sessionStorage недоступен — не критично
                    // sessionStorage unavailable — not critical
                }
            }
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                activate(button.dataset.ccTab, true);
            });
        });

        // Восстановление активной вкладки после редиректа PRG
        // Restore the active tab after the PRG redirect
        let stored = null;

        try {
            stored = window.sessionStorage.getItem(TAB_STORAGE_KEY);
        } catch (error) {
            stored = null;
        }

        if (stored) {
            activate(stored, false);
        } else {
            const first = buttons[0];
            const initial = first.dataset.ccTab;

            if (initial) {
                activate(initial, false);
            }
        }
    }

    // -----------------------------------------------------------------------
    // 4. ПРЕСЕТЫ И ЦВЕТА / PRESETS AND COLORS
    // -----------------------------------------------------------------------

    /**
     * Инициализация управления пресетами и полями цветов.
     * Preset and color field management initialisation.
     */
    function initPresets() {
        const presetSelect = document.querySelector('[data-cc-preset-select]');
        const colorsBlock = document.querySelector('[data-cc-colors]');

        if (!presetSelect || !colorsBlock) {
            return;
        }

        const colorInputs = Array.from(colorsBlock.querySelectorAll('.cc-input--color'));

        /**
         * Обновление текста кода рядом с полем цвета.
         * Update the hex code text next to a color field.
         *
         * @param {HTMLInputElement} input Поле цвета / Color field
         */
        const syncCode = (input) => {
            const row = input.closest('.cc-color-row');
            const code = row ? row.querySelector('.cc-color-code') : null;

            if (code) {
                code.textContent = String(input.value).toLowerCase();
            }
        };

        /**
         * Применение палитры пресета к полям цветов.
         * Apply a preset palette to the color fields.
         *
         * @param {Object} palette Палитра / Palette
         */
        const applyPalette = (palette) => {
            if (!palette || typeof palette !== 'object') {
                return;
            }

            colorInputs.forEach((input) => {
                const match = String(input.name).match(/\[colors\]\[([a-z_]+)\]/);
                const key = match ? match[1] : null;

                if (key && typeof palette[key] === 'string') {
                    input.value = String(palette[key]).toLowerCase();
                    syncCode(input);
                }
            });
        };

        // Применение пресета при изменении списка / Apply the preset on select change
        presetSelect.addEventListener('change', () => {
            const value = String(presetSelect.value);

            if (Object.prototype.hasOwnProperty.call(PRESET_PALETTES, value)) {
                applyPalette(PRESET_PALETTES[value]);
            }
        });

        // Ручное изменение цвета переводит пресет в «Свой»
        // A manual color change switches the preset to "Custom"
        colorInputs.forEach((input) => {
            const handler = () => {
                syncCode(input);

                if (presetSelect.value !== 'custom') {
                    presetSelect.value = 'custom';
                }
            };

            input.addEventListener('input', handler);
            input.addEventListener('change', handler);
        });
    }

    // -----------------------------------------------------------------------
    // 5. УПРАВЛЕНИЕ ЯЗЫКАМИ / LANGUAGE MANAGEMENT
    // -----------------------------------------------------------------------

    /**
     * Инициализация блока работы с языками.
     * Language management block initialisation.
     */
    function initLanguages() {
        const listContainer = document.querySelector('[data-cc-languages]');
        const select = document.querySelector('[data-cc-language-select]');
        const addButton = document.querySelector('[data-cc-add-language]');
        const codeInput = document.querySelector('[data-cc-new-language-code]');
        const errorNode = document.querySelector('[data-cc-language-error]');

        if (!listContainer) {
            return;
        }

        /**
         * Показать сообщение об ошибке языка (без alert).
         * Show a language error message (no alert).
         *
         * @param {string} message Текст ошибки / Error text
         */
        const showError = (message) => {
            if (!errorNode) {
                return;
            }

            errorNode.textContent = message;
            errorNode.hidden = false;
        };

        /**
         * Скрыть сообщение об ошибке языка.
         * Hide the language error message.
         */
        const clearError = () => {
            if (!errorNode) {
                return;
            }

            errorNode.textContent = '';
            errorNode.hidden = true;
        };

        /**
         * Список блоков языков / List of language blocks.
         *
         * @returns {Array<HTMLFieldSetElement>}
         */
        const blocks = () => Array.from(listContainer.querySelectorAll('[data-cc-lang]'));

        /**
         * Язык блока / Block language code.
         *
         * @param {Element} block Блок языка / Language block
         * @returns {string}
         */
        const blockCode = (block) => String(block.dataset.ccLang || '').toLowerCase();

        /**
         * Подпись языка из поля ввода / Language label from the input field.
         *
         * @param {Element} block Блок языка / Language block
         * @returns {string}
         */
        const blockLabel = (block) => {
            const input = block.querySelector('[data-cc-lang-label]');
            const code = blockCode(block);
            const value = input ? String(input.value).trim() : '';

            return value !== '' ? value : code.toUpperCase();
        };

        /**
         * Пересборка списка «Язык по умолчанию» по существующим блокам.
         * Rebuild the "Default language" select from the existing blocks.
         *
         * @param {string} [preferred] Желаемый выбранный код / Desired selected code
         */
        const rebuildSelect = (preferred) => {
            if (!select) {
                return;
            }

            const current = (typeof preferred === 'string' && preferred !== '')
                ? preferred
                : select.value;

            const list = blocks();

            Array.from(select.options).forEach((option) => option.remove());

            list.forEach((block) => {
                const code = blockCode(block);
                const option = el('option', { value: code }, [`${blockLabel(block)} (${code})`]);
                select.appendChild(option);
            });

            const available = Array.from(select.options).map((option) => option.value);

            if (available.length === 0) {
                return;
            }

            select.value = available.includes(current) ? current : available[0];
        };

        /**
         * Синхронизация подписей языка в блоке и в списке выбора.
         * Synchronise the language label inside the block and in the select.
         *
         * @param {HTMLInputElement} input Поле названия языка / Language label input
         */
        const syncLabel = (input) => {
            const block = input.closest('[data-cc-lang]');

            if (!block) {
                return;
            }

            const code = blockCode(block);
            const label = blockLabel(block);

            const legend = block.querySelector('[data-cc-lang-legend]');

            if (legend) {
                legend.textContent = label;
            }

            const title = block.querySelector('[data-cc-lang-title]');

            if (title) {
                title.textContent = label;
            }

            if (select) {
                Array.from(select.options).forEach((option) => {
                    if (option.value === code) {
                        option.textContent = `${label} (${code})`;
                    }
                });
            }
        };

        /**
         * Менеджер сообщения об ошибке языка.
         * Language error handler.
         *
         * @param {Event} event Событие / Event
         */
        const handleLabelInput = (event) => {
            const target = event.target;

            if (target instanceof HTMLInputElement && target.matches('[data-cc-lang-label]')) {
                syncLabel(target);
            }
        };

        // -------------------------------------------------------------------
        // 5.1. Добавление шапки блока языка с кнопкой удаления
        //      Adding the language block header with the remove button
        // -------------------------------------------------------------------

        /**
         * Обеспечить наличие .cc-lang-header с кнопкой удаления.
         * Ensure the .cc-lang-header with the remove button exists.
         *
         * @param {Element} block Блок языка / Language block
         */
        const enhanceBlock = (block) => {
            if (block.querySelector('.cc-lang-header')) {
                return;
            }

            const header = el('div', { class: 'cc-lang-header' }, [
                el('span', { class: 'cc-lang-label', 'data-cc-lang-title': '' }, [blockLabel(block)]),
                el('button', {
                    type: 'button',
                    class: 'cc-btn cc-btn--danger cc-btn--small',
                    'data-cc-remove-language': ''
                }, [t('btnRemoveLanguage', 'Remove language')])
            ]);

            const legend = block.querySelector('legend');

            if (legend && legend.nextSibling) {
                block.insertBefore(header, legend.nextSibling);
            } else {
                block.appendChild(header);
            }
        };

        blocks().forEach(enhanceBlock);

        // -------------------------------------------------------------------
        // 5.2. Удаление языка / Removing a language
        // -------------------------------------------------------------------

        /**
         * Удаление блока языка с проверкой «последний язык».
         * Remove a language block with the "last language" check.
         *
         * @param {Element} block Блок языка / Language block
         */
        const removeBlock = (block) => {
            const list = blocks();

            if (list.length <= 1) {
                showError(t('errorNoLanguage', 'At least one language must stay.'));
                return;
            }

            const code = blockCode(block);

            block.remove();
            clearError();

            const remaining = blocks().map(blockCode);
            const nextPreferred = remaining.includes(select ? select.value : '') ? (select ? select.value : '') : remaining[0];

            rebuildSelect(nextPreferred);

            if (code === nextPreferred) {
                rebuildSelect(remaining[0]);
            }
        };

        listContainer.addEventListener('click', (event) => {
            const target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            const button = target.closest('[data-cc-remove-language]');

            if (!button) {
                return;
            }

            const block = button.closest('[data-cc-lang]');

            if (block) {
                removeBlock(block);
            }
        });

        // -------------------------------------------------------------------
        // 5.3. Построение нового блока языка / Building a new language block
        // -------------------------------------------------------------------

        /**
         * Тексты для нового языка: из defaultsItems или из fallbackTexts.
         * Texts for a new language: from defaultsItems or from fallbackTexts.
         *
         * @param {string} code Код языка / Language code
         * @returns {Object}
         */
        const textsFor = (code) => {
            const items = adminData.defaultsItems || {};
            const preset = items[code];

            if (preset && typeof preset === 'object' && preset.texts && typeof preset.texts === 'object') {
                return preset.texts;
            }

            return adminData.fallbackTexts || {};
        };

        /**
         * Создание блока языка со всеми полями, как во views/settings.php.
         * Create a language block with all fields, exactly like in views/settings.php.
         *
         * @param {string} code Код языка / Language code
         * @returns {HTMLFieldSetElement}
         */
        const buildBlock = (code) => {
            const items = adminData.defaultsItems || {};
            const preset = items[code];
            const label = (preset && typeof preset.label === 'string' && preset.label !== '')
                ? preset.label
                : code.toUpperCase();

            const texts = textsFor(code);
            const links = (preset && preset.links && typeof preset.links === 'object') ? preset.links : {};

            const block = el('fieldset', { class: 'cc-lang', 'data-cc-lang': code });

            // Легенда / Legend
            block.appendChild(el('legend', { class: 'cc-legend cc-legend--lang' }, [
                el('span', { class: 'cc-lang-code' }, [code.toUpperCase()]),
                el('span', { class: 'cc-lang-label', 'data-cc-lang-legend': '' }, [label])
            ]));

            // Шапка с кнопкой удаления / Header with the remove button
            block.appendChild(el('div', { class: 'cc-lang-header' }, [
                el('span', { class: 'cc-lang-label', 'data-cc-lang-title': '' }, [label]),
                el('button', {
                    type: 'button',
                    class: 'cc-btn cc-btn--danger cc-btn--small',
                    'data-cc-remove-language': ''
                }, [t('btnRemoveLanguage', 'Remove language')])
            ]));

            // Активность языка: скрытое 0 + чекбокс / Language activity: hidden 0 + checkbox
            const enabledName = `languages[items][${code}][enabled]`;

            const checkbox = el('input', {
                type: 'checkbox',
                id: `cc-lang-enabled-${code}`,
                name: enabledName,
                value: '1',
                checked: true
            });

            block.appendChild(el('div', { class: 'cc-field cc-field--checkbox' }, [
                el('input', { type: 'hidden', name: enabledName, value: '0' }),
                el('label', { class: 'cc-checkbox', for: `cc-lang-enabled-${code}` }, [
                    checkbox,
                    el('span', { class: 'cc-checkbox__text' }, [t('fieldLanguageEnabled', 'Language enabled')])
                ]),
                el('p', { class: 'cc-hint' }, [t('hintLanguageEnabled', '')])
            ]));

            // Название языка / Language label
            const labelInput = el('input', {
                type: 'text',
                id: `cc-lang-label-${code}`,
                name: `languages[items][${code}][label]`,
                class: 'cc-input cc-input--text',
                value: label,
                maxlength: '64',
                'data-cc-lang-label': ''
            });

            block.appendChild(el('div', { class: 'cc-field' }, [
                el('label', { class: 'cc-label', for: `cc-lang-label-${code}` }, [
                    t('fieldLanguageLabel', 'Language name')
                ]),
                labelInput,
                el('p', { class: 'cc-hint' }, [t('hintLanguageLabel', '')])
            ]));

            // Ссылки на документы / Document links
            const linkGrid = el('div', { class: 'cc-link-grid' });

            (adminData.linkKeys || []).forEach((linkKey) => {
                const key = String(linkKey);
                const value = (links[key] !== undefined && links[key] !== null) ? parseInt(links[key], 10) || 0 : 0;
                const fieldId = `cc-lang-link-${code}-${key}`;

                linkGrid.appendChild(el('div', { class: 'cc-field' }, [
                    el('label', { class: 'cc-label', for: fieldId }, [
                        (adminData.linkLabels && adminData.linkLabels[key]) ? adminData.linkLabels[key] : key
                    ]),
                    el('input', {
                        type: 'number',
                        id: fieldId,
                        name: `languages[items][${code}][links][${key}]`,
                        class: 'cc-input cc-input--number',
                        value: String(value),
                        min: '0',
                        step: '1',
                        title: t('hintLinkDocumentIdShort', '')
                    }),
                    el('p', { class: 'cc-hint' }, [t('hintLinkDocumentIdShort', '')])
                ]));
            });

            block.appendChild(el('div', { class: 'cc-lang__block' }, [
                el('h3', { class: 'cc-subtitle' }, [t('languagesSectionLinks', 'Document IDs')]),
                linkGrid,
                el('p', { class: 'cc-hint' }, [t('hintLinkDocumentId', '')])
            ]));

            // Тексты баннера (21 ключ) / Banner texts (21 keys)
            const textGrid = el('div', { class: 'cc-text-grid' });

            (adminData.textKeys || []).forEach((textKey) => {
                const key = String(textKey);
                const value = (texts[key] !== undefined && texts[key] !== null) ? String(texts[key]) : '';
                const fieldId = `cc-lang-text-${code}-${key}`;

                const textarea = el('textarea', {
                    rows: '2',
                    id: fieldId,
                    name: `languages[items][${code}][texts][${key}]`,
                    class: 'cc-input cc-input--textarea',
                    spellcheck: 'true'
                });

                textarea.value = value;

                textGrid.appendChild(el('div', { class: 'cc-field cc-field--wide' }, [
                    el('label', { class: 'cc-label', for: fieldId }, [
                        (adminData.textLabels && adminData.textLabels[key]) ? adminData.textLabels[key] : key
                    ]),
                    textarea
                ]));
            });

            block.appendChild(el('div', { class: 'cc-lang__block' }, [
                el('h3', { class: 'cc-subtitle' }, [t('languagesSectionTranslations', 'Banner texts')]),
                textGrid,
                el('p', { class: 'cc-hint' }, [t('hintTextsPlain', '')]),
                el('p', { class: 'cc-hint' }, [t('hintTextsEmpty', '')])
            ]));

            return block;
        };

        // -------------------------------------------------------------------
        // 5.4. Добавление нового языка / Adding a new language
        // -------------------------------------------------------------------

        if (addButton && codeInput) {
            addButton.addEventListener('click', () => {
                clearError();

                const code = String(codeInput.value || '').trim().toLowerCase();

                if (LANG_CODE_PATTERN.test(code) === false) {
                    showError(t('errorBadLanguageCode', 'The language code must be two latin letters.'));
                    codeInput.focus();
                    return;
                }

                const exists = blocks().some((block) => blockCode(block) === code);

                if (exists) {
                    showError(t('errorDuplicateLanguage', 'A language with this code already exists.'));
                    codeInput.focus();
                    return;
                }

                const block = buildBlock(code);
                listContainer.appendChild(block);

                rebuildSelect(code);

                codeInput.value = '';
                codeInput.focus();

                // Прокрутка к новому блоку / Scroll to the new block
                if (typeof block.scrollIntoView === 'function') {
                    block.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });

            // Ввод кода языка: только строчные латинские буквы
            // Language code input: lowercase latin letters only
            codeInput.addEventListener('input', () => {
                const cleaned = String(codeInput.value || '').toLowerCase().replace(/[^a-z]/g, '').slice(0, 2);

                if (cleaned !== codeInput.value) {
                    codeInput.value = cleaned;
                }

                clearError();
            });
        }

        // Синхронизация названия языка при вводе / Label synchronisation on input
        listContainer.addEventListener('input', handleLabelInput);

        // Первичная пересборка списка языков / Initial select rebuild
        rebuildSelect(select ? select.value : undefined);
    }
})();