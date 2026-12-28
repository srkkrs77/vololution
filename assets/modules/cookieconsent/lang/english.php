<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Языковой файл интерфейса админки: английский.
 * Admin interface language file: English.
 *
 * Файл возвращает плоский массив строк. Ключи используются во вью
 * views/settings.php и в index.php.
 * The file returns a flat string array. Keys are used in the view
 * views/settings.php and in index.php.
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

/**
 * Переводы интерфейса модуля (английский).
 * Module interface translations (English).
 *
 * @return array<string, string>
 */
return [
    // -----------------------------------------------------------------
    // ЗАГОЛОВОК МОДУЛЯ / MODULE HEADER
    // -----------------------------------------------------------------
    'module_title' => 'Cookie Consent',
    'module_subtitle' => 'Cookie banner, consent categories and consent-based scripts (GDPR / TTDSG)',
    'module_version' => 'Version',

    // Кнопки действий / Action buttons
    'btn_save' => 'Save settings',
    'btn_reset' => 'Reset to defaults',
    'btn_add_language' => 'Add language',
    'btn_remove_language' => 'Remove language',

    // -----------------------------------------------------------------
    // ВКЛАДКИ / TABS
    // -----------------------------------------------------------------
    'tab_general' => 'General & Position',
    'tab_appearance' => 'Appearance & Colors',
    'tab_languages' => 'Languages & Texts',
    'tab_scripts' => 'Consent Scripts (GDPR)',

    // -----------------------------------------------------------------
    // ВКЛАДКА 1 — ОБЩИЕ И РАСПОЛОЖЕНИЕ / TAB 1 — GENERAL & POSITION
    // -----------------------------------------------------------------
    'general_section_banner' => 'Banner',
    'general_section_position' => 'Position',
    'general_section_behavior' => 'Display behaviour',
    'general_section_reopen' => 'Re-opening the settings',

    'field_enabled' => 'Show the cookie banner on the website',
    'hint_enabled' => 'When disabled, neither the banner nor the consent scripts are output on the frontend.',

    'field_position' => 'Banner position',
    'hint_position' => 'Where the banner is shown on the screen. The "bottom bar" option stretches across the full page width.',

    'position_bottom_right' => 'Bottom right',
    'position_bottom_left' => 'Bottom left',
    'position_bottom_center' => 'Bottom center',
    'position_bottom_bar' => 'Bottom bar (full width)',
    'position_modal_center' => 'Center modal window (with backdrop)',

    'field_consent_days' => 'Consent lifetime, days',
    'hint_consent_days' => 'After this period the visitor is asked again. Allowed range: 1 to 3650 days.',

    'field_delay_ms' => 'Show delay, ms',
    'hint_delay_ms' => 'Delay before the banner appears, in milliseconds. 0 shows the banner immediately. Allowed range: 0 to 60000.',

    'field_reopen_mode' => 'Re-open mode',
    'hint_reopen_mode' => 'How visitors can change their consent later: bind to existing site buttons by CSS selector, inject an own button into the footer, or disable the feature.',
    'reopen_mode_selector' => 'By CSS selector (existing site buttons)',
    'reopen_mode_auto' => 'Automatic injection into the footer',
    'reopen_mode_none' => 'Disabled',

    'field_reopen_selector' => 'CSS selector of the re-open buttons',
    'hint_reopen_selector' => 'Comma-separated list of selectors, for example: #cookie-reopen, .footer-cookie-link. Maximum 255 characters.',

    // -----------------------------------------------------------------
    // ВКЛАДКА 2 — ОФОРМЛЕНИЕ И ЦВЕТА / TAB 2 — APPEARANCE & COLORS
    // -----------------------------------------------------------------
    'appearance_section_preset' => 'Preset',
    'appearance_section_colors' => 'Colors',
    'appearance_section_shape' => 'Shape',

    'field_preset' => 'Appearance preset',
    'hint_preset' => 'The "Light" and "Dark" presets apply their own color palette. The "Custom" preset uses the colors configured below.',
    'preset_light' => 'Light',
    'preset_dark' => 'Dark',
    'preset_custom' => 'Custom',

    'field_radius_px' => 'Corner radius, px',
    'hint_radius_px' => 'Corner rounding of the banner window and its buttons. Allowed range: 0 to 32 pixels.',

    'color_window_background' => 'Window background',
    'color_heading_text' => 'Headings color',
    'color_body_text' => 'Body text color',
    'color_primary_background' => 'Primary button "Accept" background',
    'color_primary_text' => 'Primary button "Accept" text',
    'color_category_background' => 'Category cards background',

    'hint_colors' => 'Colors are stored in #RRGGBB format. An invalid value is replaced by the default color.',

    // -----------------------------------------------------------------
    // ВКЛАДКА 3 — ЯЗЫКИ И ТЕКСТЫ / TAB 3 — LANGUAGES & TEXTS
    // -----------------------------------------------------------------
    'languages_section_common' => 'Language detection',
    'languages_section_add' => 'Add a new language',
    'languages_section_items' => 'Languages and texts',
    'languages_section_links' => 'Document IDs for links',
    'languages_section_translations' => 'Banner texts',

    'field_language_default' => 'Default (fallback) language',
    'hint_language_default' => 'Used when the language of the page cannot be detected.',

    'field_language_auto_detect' => 'Detect the page language automatically',
    'hint_language_auto_detect' => 'The frontend language is taken from the site language setting, from multilingual placeholders (when available) and from a URL prefix such as /de/, /en/ or /ru/.',

    'field_language_new_code' => 'Two-letter language code',
    'hint_language_new_code' => 'Exactly two Latin letters, for example: fr, pl, es. A duplicate code cannot be added.',

    'field_language_enabled' => 'Language enabled',
    'hint_language_enabled' => 'A disabled language is never shown on the frontend.',

    'field_language_label' => 'Language name',
    'hint_language_label' => 'Shown in this list, for example: Deutsch, English, Русский.',

    'hint_language_new_texts' => 'A newly added language receives the texts of the default language. Please adjust them manually.',

    // Ссылки на документы / Document links
    'field_link_cookie_policy' => 'Cookie Policy',
    'field_link_privacy' => 'Privacy Policy',
    'field_link_imprint' => 'Imprint',
    'hint_link_document_id' => 'Document ID (resource ID). 0 hides the link. If a multilingual plugin is filled in, the linked document is used automatically.',
    'hint_link_document_id_short' => 'Document ID, 0 — hide the link',

    // Подписи 21 ключа текстов / Labels of the 21 text keys
    'text_title' => 'Banner heading',
    'text_description' => 'Main text',
    'text_accept_all' => 'Button "Accept all"',
    'text_reject_all' => 'Button "Reject all"',
    'text_preferences_btn' => 'Button "Preferences"',
    'text_show_less_btn' => 'Button "Show less"',
    'text_save_btn' => 'Button "Save settings"',
    'text_close_aria' => 'Close button aria-label',
    'text_reopen_text' => 'Re-open button text',
    'text_always_active' => 'Badge "Always active"',
    'text_cat_functional_title' => 'Category "Functional" — title',
    'text_cat_functional_desc' => 'Category "Functional" — description',
    'text_cat_preferences_title' => 'Category "Preferences" — title',
    'text_cat_preferences_desc' => 'Category "Preferences" — description',
    'text_cat_statistics_title' => 'Category "Statistics" — title',
    'text_cat_statistics_desc' => 'Category "Statistics" — description',
    'text_cat_marketing_title' => 'Category "Marketing" — title',
    'text_cat_marketing_desc' => 'Category "Marketing" — description',
    'text_link_cookie_policy' => 'Link text "Cookie Policy"',
    'text_link_privacy' => 'Link text "Privacy Policy"',
    'text_link_imprint' => 'Link text "Imprint"',

    'hint_texts_plain' => 'Texts are plain text without HTML. Special characters are escaped automatically.',
    'hint_texts_empty' => 'An empty field falls back to the default text of that language.',

    'languages_list_empty' => 'No languages configured. The module will restore the built-in set on save.',

    // -----------------------------------------------------------------
    // ВКЛАДКА 4 — СКРИПТЫ ПО СОГЛАСИЮ / TAB 4 — CONSENT SCRIPTS
    // -----------------------------------------------------------------
    'scripts_warning_title' => 'Security notice',
    'scripts_warning' => 'The code entered here is executed on the website frontend after the visitor grants the matching consent. Enter only trusted code from verified providers. Never paste code you have not checked.',

    'scripts_section_preferences' => 'Preferences',
    'scripts_section_statistics' => 'Statistics',
    'scripts_section_marketing' => 'Marketing',

    'field_script_preferences' => 'Script code for the "Preferences" category',
    'field_script_statistics' => 'Script code for the "Statistics" category',
    'field_script_marketing' => 'Script code for the "Marketing" category',

    'hint_script_preferences' => 'For example, language selection or display preferences services. Loaded only after consent to "Preferences".',
    'hint_script_statistics' => 'For example, Matomo, Google Analytics. Loaded only after consent to "Statistics".',
    'hint_script_marketing' => 'For example, Google Ads, Meta Pixel. Loaded only after consent to "Marketing".',
    'hint_scripts_general' => 'The "Functional" category is always active and has no script field: scripts required for the site to work must be connected in the templates directly.',

    // -----------------------------------------------------------------
    // СООБЩЕНИЯ / MESSAGES
    // -----------------------------------------------------------------
    'msg_saved' => 'Settings saved successfully.',
    'msg_reset' => 'Settings were reset to the defaults.',

    'error_csrf' => 'Security token check failed. Reload the page and try again.',
    'error_read' => 'Could not read config.json. Check the file permissions.',
    'error_write' => 'Could not write config.json. Check the write permissions of the module directory.',
    'error_decode' => 'config.json is damaged: the JSON could not be parsed. The file was NOT overwritten — fix the JSON manually.',
    'error_invalid_data' => 'The form data is invalid. Please check the highlighted fields.',
    'error_no_language' => 'At least one language must stay enabled.',
    'error_bad_language_code' => 'The language code must consist of exactly two Latin letters.',
    'error_duplicate_language' => 'A language with this code already exists.',
    'error_too_many_languages' => 'The language limit has been reached.',
    'error_defaults_missing' => 'The defaults.php file is missing or cannot be read. Reinstall the module files.',
    'error_access' => 'Access denied: administrator permissions are required.',
    'error_unknown' => 'An unknown error occurred while saving the settings.',

    // -----------------------------------------------------------------
    // ОБЩИЕ ПОДПИСИ / COMMON LABELS
    // -----------------------------------------------------------------
    'label_yes' => 'Yes',
    'label_no' => 'No',
    'label_on' => 'On',
    'label_off' => 'Off',
    'label_language_code' => 'Code',
    'label_language' => 'Language',
    'label_config_file' => 'Configuration file',
    'label_state' => 'State',
    'label_required' => 'Required',
];