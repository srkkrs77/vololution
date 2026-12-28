<?php
/**
 * VoloLution CMS — Cookie Consent (v1.0.0)
 *
 * Представление настроек модуля: четыре вкладки, две классические POST-формы
 * (сохранение и сброс до стандартных) и JSON-блок данных для admin.js.
 *
 * Module settings view: four tabs, two classic POST forms (save and reset to
 * defaults) and a JSON data block for admin.js.
 *
 * Ожидаемые переменные от index.php / Expected variables from index.php:
 *  $config, $errors, $flashSuccess, $lang, $csrfToken, $csrfField, $actionUrl,
 *  $configPath, $assetsUrl, $moduleId, $textKeys, $positions, $reopenModes,
 *  $presets, $colorKeys, $linkKeys, $scriptKeys, $defaultsData, $defaultsItems,
 *  $fallbackTexts, $isRussianUi, $modx
 *
 * @package  VoloLution\CookieConsent
 * @version  1.0.0
 * @php      8.5.10
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// 0. ЗАЩИТА ОТ ПРЯМОГО ВЫЗОВА / PROTECTION AGAINST DIRECT CALLS
// ---------------------------------------------------------------------------
// Файл подключается только из index.php модуля / The file is included from the module index.php only
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    exit('Cookie Consent: direct access denied.');
}

// ---------------------------------------------------------------------------
// 1. БЕЗОПАСНЫЕ ЗНАЧЕНИЯ ПО УМОЛЧАНИЮ / SAFE DEFAULT VALUES
// ---------------------------------------------------------------------------

$config = (isset($config) && is_array($config)) ? $config : [];
$errors = (isset($errors) && is_array($errors)) ? array_values(array_filter($errors, 'is_string')) : [];
$flashSuccess = (isset($flashSuccess) && is_array($flashSuccess))
    ? array_values(array_filter($flashSuccess, 'is_string'))
    : [];
$lang = (isset($lang) && is_array($lang)) ? $lang : [];
$csrfToken = isset($csrfToken) ? (string)$csrfToken : '';
$csrfField = isset($csrfField) ? (string)$csrfField : '';
$actionUrl = isset($actionUrl) ? (string)$actionUrl : 'index.php?a=112&id=0';
$configPath = isset($configPath) ? (string)$configPath : '';
$assetsUrl = isset($assetsUrl) ? (string)$assetsUrl : '/assets/modules/cookieconsent/assets/';
$moduleId = isset($moduleId) ? (int)$moduleId : 0;
$isRussianUi = (isset($isRussianUi) && (bool)$isRussianUi === true);

$textKeys = (isset($textKeys) && is_array($textKeys)) ? array_values($textKeys) : [];
$positions = (isset($positions) && is_array($positions)) ? array_values($positions) : [];
$reopenModes = (isset($reopenModes) && is_array($reopenModes)) ? array_values($reopenModes) : [];
$presets = (isset($presets) && is_array($presets)) ? array_values($presets) : [];
$colorKeys = (isset($colorKeys) && is_array($colorKeys)) ? array_values($colorKeys) : [];
$linkKeys = (isset($linkKeys) && is_array($linkKeys)) ? array_values($linkKeys) : [];
$scriptKeys = (isset($scriptKeys) && is_array($scriptKeys)) ? array_values($scriptKeys) : [];

$defaultsData = (isset($defaultsData) && is_array($defaultsData)) ? $defaultsData : [];
$defaultsItems = (isset($defaultsItems) && is_array($defaultsItems)) ? $defaultsItems : [];
$fallbackTexts = (isset($fallbackTexts) && is_array($fallbackTexts)) ? $fallbackTexts : [];

// ---------------------------------------------------------------------------
// 2. ЗАКРЫТИЯ ДЛЯ ЭКРАНИРОВАНИЯ И ПЕРЕВОДОВ / ESCAPING AND TRANSLATION CLOSURES
// ---------------------------------------------------------------------------

/**
 * Экранирование значения для вывода в HTML.
 * Escape a value for HTML output.
 *
 * @param mixed $value Исходное значение / Source value
 * @return string
 */
$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

/**
 * Получение перевода без экранирования.
 * Get a translation without escaping.
 *
 * @param string $key Ключ перевода / Translation key
 * @return string
 */
$t = static function (string $key) use ($lang): string {
    $value = $lang[$key] ?? null;

    return is_string($value) ? $value : $key;
};

/**
 * Получение перевода с немедленным экранированием.
 * Get a translation escaped for HTML output.
 *
 * @param string $key Ключ перевода / Translation key
 * @return string
 */
$te = static fn (string $key): string => htmlspecialchars($t($key), ENT_QUOTES, 'UTF-8');

// ---------------------------------------------------------------------------
// 3. НОРМАЛИЗОВАННЫЕ СЕКЦИИ КОНФИГУРАЦИИ / NORMALISED CONFIG SECTIONS
// ---------------------------------------------------------------------------

$general = (isset($config['general']) && is_array($config['general'])) ? $config['general'] : [];
$reopen = (isset($general['reopen']) && is_array($general['reopen'])) ? $general['reopen'] : [];
$appearance = (isset($config['appearance']) && is_array($config['appearance'])) ? $config['appearance'] : [];
$colors = (isset($appearance['colors']) && is_array($appearance['colors'])) ? $appearance['colors'] : [];
$languages = (isset($config['languages']) && is_array($config['languages'])) ? $config['languages'] : [];
$items = (isset($languages['items']) && is_array($languages['items'])) ? $languages['items'] : [];
$scripts = (isset($config['scripts']) && is_array($config['scripts'])) ? $config['scripts'] : [];

$enabled = (bool)($general['enabled'] ?? true);
$position = (string)($general['position'] ?? 'bottom-right');
$consentDays = (int)($general['consent_days'] ?? 180);
$delayMs = (int)($general['delay_ms'] ?? 800);
$reopenMode = (string)($reopen['mode'] ?? 'selector');
$reopenSelector = (string)($reopen['selector'] ?? '');
$reopenAutoInsert = (bool)($reopen['auto_insert'] ?? false);

$preset = (string)($appearance['preset'] ?? 'light');
$radiusPx = (int)($appearance['radius_px'] ?? 12);

$languageDefault = (string)($languages['default'] ?? 'de');
$languageAutoDetect = (bool)($languages['auto_detect'] ?? true);

$version = (string)($config['version'] ?? '1.0.0');

// Базовый URL ассетов без завершающего слэша / Asset base URL without trailing slash
$assetsBase = rtrim($assetsUrl, '/');

// Язык документа для атрибута lang / Document language for the lang attribute
$documentLanguage = $isRussianUi ? 'ru' : 'en';

// ---------------------------------------------------------------------------
// 4. ПОДПИСИ ТЕКСТОВ И ССЫЛОК ДЛЯ ВЬЮ И JS / TEXT AND LINK LABELS FOR VIEW AND JS
// ---------------------------------------------------------------------------

$textLabels = [];
foreach ($textKeys as $textKey) {
    $textLabels[(string)$textKey] = $t('text_' . (string)$textKey);
}

$linkLabels = [];
foreach ($linkKeys as $linkKey) {
    $linkLabels[(string)$linkKey] = $t('field_link_' . (string)$linkKey);
}

// ---------------------------------------------------------------------------
// 5. JSON-ДАННЫЕ ДЛЯ ADMIN.JS / JSON DATA FOR ADMIN.JS
// ---------------------------------------------------------------------------

$adminData = [
    'textKeys' => array_values($textKeys),
    'linkKeys' => array_values($linkKeys),
    'defaultsItems' => $defaultsItems,
    'fallbackTexts' => $fallbackTexts,
    'textLabels' => $textLabels,
    'linkLabels' => $linkLabels,
    'defaultLanguage' => $languageDefault,
    'i18n' => [
        'languagesSectionTranslations' => $t('languages_section_translations'),
        'languagesSectionLinks' => $t('languages_section_links'),
        'fieldLanguageLabel' => $t('field_language_label'),
        'fieldLanguageEnabled' => $t('field_language_enabled'),
        'hintLanguageNewTexts' => $t('hint_language_new_texts'),
        'hintLinkDocumentIdShort' => $t('hint_link_document_id_short'),
        'labelLanguageCode' => $t('label_language_code'),
        'labelLanguage' => $t('label_language'),
        'btnRemoveLanguage' => $t('btn_remove_language'),
        'btnAddLanguage' => $t('btn_add_language'),
        'hintTextsPlain' => $t('hint_texts_plain'),
        'hintTextsEmpty' => $t('hint_texts_empty'),
        'errorBadLanguageCode' => $t('error_bad_language_code'),
        'errorDuplicateLanguage' => $t('error_duplicate_language'),
        'errorNoLanguage' => $t('error_no_language'),
    ],
];

$adminJson = json_encode(
    $adminData,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

if ($adminJson === false) {
    $adminJson = '{}';
}

?>
<!DOCTYPE html>
<html lang="<?= $e($documentLanguage) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $te('module_title') ?></title>
    <link rel="stylesheet" href="<?= $e($assetsBase) ?>/admin.css?v=1.0.0">
</head>
<body class="cc-admin">

<div class="cc-wrap">

    <header class="cc-header">
        <div class="cc-header__text">
            <h1 class="cc-heading"><?= $te('module_title') ?></h1>
            <p class="cc-subheading"><?= $te('module_subtitle') ?></p>
        </div>
        <div class="cc-header__meta">
            <span class="cc-badge"><?= $te('module_version') ?> <?= $e($version) ?></span>
        </div>
    </header>

    <?php // Сообщения об успешном сохранении / Success messages ?>
    <?php if ($flashSuccess !== []): ?>
        <div class="cc-alerts">
            <?php foreach ($flashSuccess as $successMessage): ?>
                <div class="cc-alert cc-alert--success" role="status"><?= $e($successMessage) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php // Ошибки загрузки, валидации и сохранения / Load, validation and save errors ?>
    <?php if ($errors !== []): ?>
        <div class="cc-alerts">
            <?php foreach ($errors as $errorMessage): ?>
                <div class="cc-alert cc-alert--error" role="alert"><?= $e($errorMessage) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php // Основная POST-форма настроек / Main settings POST form ?>
    <form method="post" action="<?= $e($actionUrl) ?>" class="cc-form" id="cc-form-save" autocomplete="off">
        <?= $csrfField ?>
        <input type="hidden" name="cc_action" value="save">

        <div class="cc-tabs" data-cc-tabs>

            <nav class="cc-tabnav" role="tablist" aria-label="<?= $te('module_title') ?>">
                <button type="button" class="cc-tabnav__btn is-active" role="tab"
                        id="cc-tabbtn-general" aria-controls="cc-panel-general" aria-selected="true"
                        data-cc-tab="general"><?= $te('tab_general') ?></button>
                <button type="button" class="cc-tabnav__btn" role="tab"
                        id="cc-tabbtn-appearance" aria-controls="cc-panel-appearance" aria-selected="false"
                        data-cc-tab="appearance"><?= $te('tab_appearance') ?></button>
                <button type="button" class="cc-tabnav__btn" role="tab"
                        id="cc-tabbtn-languages" aria-controls="cc-panel-languages" aria-selected="false"
                        data-cc-tab="languages"><?= $te('tab_languages') ?></button>
                <button type="button" class="cc-tabnav__btn" role="tab"
                        id="cc-tabbtn-scripts" aria-controls="cc-panel-scripts" aria-selected="false"
                        data-cc-tab="scripts"><?= $te('tab_scripts') ?></button>
            </nav>

            <?php // ================= ВКЛАДКА 1: ОБЩИЕ И РАСПОЛОЖЕНИЕ ================= ?>
            <section class="cc-panel is-active" id="cc-panel-general" role="tabpanel"
                     aria-labelledby="cc-tabbtn-general" data-cc-panel="general">

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('general_section_banner') ?></legend>

                    <div class="cc-field cc-field--checkbox">
                        <input type="hidden" name="general[enabled]" value="0">
                        <label class="cc-checkbox" for="cc-enabled">
                            <input type="checkbox" id="cc-enabled" name="general[enabled]" value="1"
                                <?= $enabled ? 'checked' : '' ?>>
                            <span class="cc-checkbox__text"><?= $te('field_enabled') ?></span>
                        </label>
                        <p class="cc-hint"><?= $te('hint_enabled') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('general_section_position') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-position"><?= $te('field_position') ?></label>
                        <select id="cc-position" name="general[position]" class="cc-input cc-input--select">
                            <?php foreach ($positions as $positionOption): ?>
                                <?php $positionOption = (string)$positionOption; ?>
                                <?php $positionKey = 'position_' . str_replace('-', '_', $positionOption); ?>
                                <option value="<?= $e($positionOption) ?>"
                                    <?= ($position === $positionOption) ? 'selected' : '' ?>>
                                    <?= $te($positionKey) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cc-hint"><?= $te('hint_position') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('general_section_behavior') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-consent-days"><?= $te('field_consent_days') ?></label>
                        <input type="number" id="cc-consent-days" name="general[consent_days]"
                               class="cc-input cc-input--number"
                               value="<?= $e($consentDays) ?>" min="1" max="3650" step="1" required>
                        <p class="cc-hint"><?= $te('hint_consent_days') ?></p>
                    </div>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-delay-ms"><?= $te('field_delay_ms') ?></label>
                        <input type="number" id="cc-delay-ms" name="general[delay_ms]"
                               class="cc-input cc-input--number"
                               value="<?= $e($delayMs) ?>" min="0" max="60000" step="50" required>
                        <p class="cc-hint"><?= $te('hint_delay_ms') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('general_section_reopen') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-reopen-mode"><?= $te('field_reopen_mode') ?></label>
                        <select id="cc-reopen-mode" name="general[reopen][mode]"
                                class="cc-input cc-input--select">
                            <?php foreach ($reopenModes as $reopenOption): ?>
                                <?php $reopenOption = (string)$reopenOption; ?>
                                <option value="<?= $e($reopenOption) ?>"
                                    <?= ($reopenMode === $reopenOption) ? 'selected' : '' ?>>
                                    <?= $te('reopen_mode_' . $reopenOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cc-hint"><?= $te('hint_reopen_mode') ?></p>
                    </div>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-reopen-selector"><?= $te('field_reopen_selector') ?></label>
                        <input type="text" id="cc-reopen-selector" name="general[reopen][selector]"
                               class="cc-input cc-input--text" value="<?= $e($reopenSelector) ?>"
                               maxlength="255" spellcheck="false">
                        <p class="cc-hint"><?= $te('hint_reopen_selector') ?></p>
                    </div>

                    <div class="cc-field cc-field--checkbox">
                        <input type="hidden" name="general[reopen][auto_insert]" value="0">
                        <label class="cc-checkbox" for="cc-reopen-autoinsert">
                            <input type="checkbox" id="cc-reopen-autoinsert" name="general[reopen][auto_insert]"
                                   value="1" <?= $reopenAutoInsert ? 'checked' : '' ?>>
                            <span class="cc-checkbox__text"><?= $te('reopen_mode_auto') ?></span>
                        </label>
                    </div>
                </fieldset>
            </section>

            <?php // ================= ВКЛАДКА 2: ОФОРМЛЕНИЕ И ЦВЕТА ================= ?>
            <section class="cc-panel" id="cc-panel-appearance" role="tabpanel"
                     aria-labelledby="cc-tabbtn-appearance" data-cc-panel="appearance">

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('appearance_section_preset') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-preset"><?= $te('field_preset') ?></label>
                        <select id="cc-preset" name="appearance[preset]" class="cc-input cc-input--select"
                                data-cc-preset-select>
                            <?php foreach ($presets as $presetOption): ?>
                                <?php $presetOption = (string)$presetOption; ?>
                                <option value="<?= $e($presetOption) ?>"
                                    <?= ($preset === $presetOption) ? 'selected' : '' ?>>
                                    <?= $te('preset_' . $presetOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cc-hint"><?= $te('hint_preset') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('appearance_section_shape') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-radius-px"><?= $te('field_radius_px') ?></label>
                        <input type="number" id="cc-radius-px" name="appearance[radius_px]"
                               class="cc-input cc-input--number"
                               value="<?= $e($radiusPx) ?>" min="0" max="32" step="1" required>
                        <p class="cc-hint"><?= $te('hint_radius_px') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset" data-cc-colors>
                    <legend class="cc-legend"><?= $te('appearance_section_colors') ?></legend>

                    <div class="cc-color-grid">
                        <?php foreach ($colorKeys as $colorKey): ?>
                            <?php
                            $colorKey = (string)$colorKey;
                            $colorValue = (string)($colors[$colorKey] ?? '#000000');
                            ?>
                            <div class="cc-field cc-field--color">
                                <label class="cc-label" for="cc-color-<?= $e($colorKey) ?>">
                                    <?= $te('color_' . $colorKey) ?>
                                </label>
                                <div class="cc-color-row">
                                    <input type="color" id="cc-color-<?= $e($colorKey) ?>"
                                           name="appearance[colors][<?= $e($colorKey) ?>]"
                                           class="cc-input cc-input--color"
                                           value="<?= $e($colorValue) ?>">
                                    <code class="cc-color-code"><?= $e($colorValue) ?></code>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <p class="cc-hint"><?= $te('hint_colors') ?></p>
                </fieldset>
            </section>

            <?php // ================= ВКЛАДКА 3: ЯЗЫКИ И ТЕКСТЫ ================= ?>
            <section class="cc-panel" id="cc-panel-languages" role="tabpanel"
                     aria-labelledby="cc-tabbtn-languages" data-cc-panel="languages">

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('languages_section_common') ?></legend>

                    <div class="cc-field">
                        <label class="cc-label" for="cc-language-default"><?= $te('field_language_default') ?></label>
                        <select id="cc-language-default" name="languages[default]"
                                class="cc-input cc-input--select" data-cc-language-select>
                            <?php foreach ($items as $itemCode => $itemData): ?>
                                <?php
                                $itemCode = (string)$itemCode;
                                $itemLabel = is_array($itemData) ? (string)($itemData['label'] ?? strtoupper($itemCode)) : strtoupper($itemCode);
                                ?>
                                <option value="<?= $e($itemCode) ?>"
                                    <?= ($languageDefault === $itemCode) ? 'selected' : '' ?>>
                                    <?= $e($itemLabel) ?> (<?= $e($itemCode) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cc-hint"><?= $te('hint_language_default') ?></p>
                    </div>

                    <div class="cc-field cc-field--checkbox">
                        <input type="hidden" name="languages[auto_detect]" value="0">
                        <label class="cc-checkbox" for="cc-language-autodetect">
                            <input type="checkbox" id="cc-language-autodetect" name="languages[auto_detect]"
                                   value="1" <?= $languageAutoDetect ? 'checked' : '' ?>>
                            <span class="cc-checkbox__text"><?= $te('field_language_auto_detect') ?></span>
                        </label>
                        <p class="cc-hint"><?= $te('hint_language_auto_detect') ?></p>
                    </div>
                </fieldset>

                <fieldset class="cc-fieldset">
                    <legend class="cc-legend"><?= $te('languages_section_add') ?></legend>

                    <div class="cc-field cc-field--inline">
                        <label class="cc-label" for="cc-language-new-code"><?= $te('field_language_new_code') ?></label>

                        <div class="cc-inline-row">
                            <input type="text" id="cc-language-new-code" class="cc-input cc-input--code"
                                   value="" maxlength="2" spellcheck="false" autocomplete="off"
                                   data-cc-new-language-code>
                            <button type="button" class="cc-btn cc-btn--secondary"
                                    data-cc-add-language><?= $te('btn_add_language') ?></button>
                        </div>

                        <p class="cc-inline-error" data-cc-language-error hidden></p>
                        <p class="cc-hint"><?= $te('hint_language_new_code') ?></p>
                        <p class="cc-hint"><?= $te('hint_language_new_texts') ?></p>
                    </div>
                </fieldset>

                <div class="cc-languages" data-cc-languages>

                    <?php if ($items === []): ?>
                        <p class="cc-hint cc-hint--warn"><?= $te('languages_list_empty') ?></p>
                    <?php endif; ?>

                    <?php foreach ($items as $itemCode => $itemData): ?>
                        <?php
                        $itemCode = (string)$itemCode;
                        $itemData = is_array($itemData) ? $itemData : [];
                        $itemEnabled = (bool)($itemData['enabled'] ?? true);
                        $itemLabel = (string)($itemData['label'] ?? strtoupper($itemCode));
                        $itemTexts = (isset($itemData['texts']) && is_array($itemData['texts'])) ? $itemData['texts'] : [];
                        $itemLinks = (isset($itemData['links']) && is_array($itemData['links'])) ? $itemData['links'] : [];
                        ?>
                        <fieldset class="cc-lang" data-cc-lang="<?= $e($itemCode) ?>">
                            <legend class="cc-legend cc-legend--lang">
                                <span class="cc-lang-code"><?= $e(strtoupper($itemCode)) ?></span>
                                <span class="cc-lang-label" data-cc-lang-legend><?= $e($itemLabel) ?></span>
                            </legend>

                            <?php // Активность языка / Language activity ?>
                            <div class="cc-field cc-field--checkbox">
                                <input type="hidden"
                                       name="languages[items][<?= $e($itemCode) ?>][enabled]" value="0">
                                <label class="cc-checkbox"
                                       for="cc-lang-enabled-<?= $e($itemCode) ?>">
                                    <input type="checkbox"
                                           id="cc-lang-enabled-<?= $e($itemCode) ?>"
                                           name="languages[items][<?= $e($itemCode) ?>][enabled]"
                                           value="1" <?= $itemEnabled ? 'checked' : '' ?>>
                                    <span class="cc-checkbox__text"><?= $te('field_language_enabled') ?></span>
                                </label>
                                <p class="cc-hint"><?= $te('hint_language_enabled') ?></p>
                            </div>

                            <?php // Название языка / Language label ?>
                            <div class="cc-field">
                                <label class="cc-label" for="cc-lang-label-<?= $e($itemCode) ?>">
                                    <?= $te('field_language_label') ?>
                                </label>
                                <input type="text" id="cc-lang-label-<?= $e($itemCode) ?>"
                                       name="languages[items][<?= $e($itemCode) ?>][label]"
                                       class="cc-input cc-input--text"
                                       value="<?= $e($itemLabel) ?>" maxlength="64"
                                       data-cc-lang-label>
                                <p class="cc-hint"><?= $te('hint_language_label') ?></p>
                            </div>

                            <?php // ID документов для ссылок / Document IDs for links ?>
                            <div class="cc-lang__block">
                                <h3 class="cc-subtitle"><?= $te('languages_section_links') ?></h3>

                                <div class="cc-link-grid">
                                    <?php foreach ($linkKeys as $linkKey): ?>
                                        <?php
                                        $linkKey = (string)$linkKey;
                                        $linkValue = (int)($itemLinks[$linkKey] ?? 0);
                                        ?>
                                        <div class="cc-field">
                                            <label class="cc-label"
                                                   for="cc-lang-link-<?= $e($itemCode) ?>-<?= $e($linkKey) ?>">
                                                <?= $te('field_link_' . $linkKey) ?>
                                            </label>
                                            <input type="number"
                                                   id="cc-lang-link-<?= $e($itemCode) ?>-<?= $e($linkKey) ?>"
                                                   name="languages[items][<?= $e($itemCode) ?>][links][<?= $e($linkKey) ?>]"
                                                   class="cc-input cc-input--number"
                                                   value="<?= $e($linkValue) ?>" min="0" step="1"
                                                   title="<?= $te('hint_link_document_id_short') ?>">
                                            <p class="cc-hint"><?= $te('hint_link_document_id_short') ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <p class="cc-hint"><?= $te('hint_link_document_id') ?></p>
                            </div>

                            <?php // Тексты баннера (21 ключ) / Banner texts (21 keys) ?>
                            <div class="cc-lang__block">
                                <h3 class="cc-subtitle"><?= $te('languages_section_translations') ?></h3>

                                <div class="cc-text-grid">
                                    <?php foreach ($textKeys as $textKey): ?>
                                        <?php
                                        $textKey = (string)$textKey;
                                        $textValue = (string)($itemTexts[$textKey] ?? '');
                                        ?>
                                        <div class="cc-field cc-field--wide">
                                            <label class="cc-label"
                                                   for="cc-lang-text-<?= $e($itemCode) ?>-<?= $e($textKey) ?>">
                                                <?= $te('text_' . $textKey) ?>
                                            </label>
                                            <textarea rows="2"
                                                      id="cc-lang-text-<?= $e($itemCode) ?>-<?= $e($textKey) ?>"
                                                      name="languages[items][<?= $e($itemCode) ?>][texts][<?= $e($textKey) ?>]"
                                                      class="cc-input cc-input--textarea"
                                                      spellcheck="true"><?= $e($textValue) ?></textarea>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <p class="cc-hint"><?= $te('hint_texts_plain') ?></p>
                                <p class="cc-hint"><?= $te('hint_texts_empty') ?></p>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php // ================= ВКЛАДКА 4: СКРИПТЫ ПО СОГЛАСИЮ ================= ?>
            <section class="cc-panel" id="cc-panel-scripts" role="tabpanel"
                     aria-labelledby="cc-tabbtn-scripts" data-cc-panel="scripts">

                <div class="cc-alert cc-alert--warning" role="note">
                    <strong class="cc-alert__title"><?= $te('scripts_warning_title') ?></strong>
                    <p class="cc-alert__text"><?= $te('scripts_warning') ?></p>
                </div>

                <?php foreach ($scriptKeys as $scriptKey): ?>
                    <?php
                    $scriptKey = (string)$scriptKey;
                    $scriptValue = (string)($scripts[$scriptKey] ?? '');
                    ?>
                    <fieldset class="cc-fieldset">
                        <legend class="cc-legend"><?= $te('scripts_section_' . $scriptKey) ?></legend>

                        <div class="cc-field">
                            <label class="cc-label" for="cc-script-<?= $e($scriptKey) ?>">
                                <?= $te('field_script_' . $scriptKey) ?>
                            </label>
                            <textarea rows="6" id="cc-script-<?= $e($scriptKey) ?>"
                                      name="scripts[<?= $e($scriptKey) ?>]"
                                      class="cc-input cc-input--code"
                                      spellcheck="false"
                                      data-cc-script="<?= $e($scriptKey) ?>"><?= $e($scriptValue) ?></textarea>
                            <p class="cc-hint"><?= $te('hint_script_' . $scriptKey) ?></p>
                        </div>
                    </fieldset>
                <?php endforeach; ?>

                <p class="cc-hint"><?= $te('hint_scripts_general') ?></p>
            </section>

        </div>

        <div class="cc-form-actions">
            <button type="submit" class="cc-btn cc-btn--primary"><?= $te('btn_save') ?></button>
            <span class="cc-config-path">
                <?= $te('label_config_file') ?>:
                <code><?= $e($configPath) ?></code>
            </span>
        </div>
    </form>

    <?php // Отдельная форма сброса: подтверждение без JS через details/summary / Separate reset form: JS-free confirmation via details/summary ?>
    <details class="cc-reset-confirm">
        <summary class="cc-reset-confirm__summary"><?= $te('btn_reset') ?></summary>

        <form method="post" action="<?= $e($actionUrl) ?>" class="cc-reset-form" autocomplete="off">
            <?= $csrfField ?>
            <input type="hidden" name="cc_action" value="reset">

            <p class="cc-hint"><?= $te('btn_reset') ?> &mdash; <?= $te('label_state') ?>: <?= $te('msg_reset') ?></p>

            <button type="submit" class="cc-btn cc-btn--danger"><?= $te('btn_reset') ?></button>
        </form>
    </details>

</div>

<script type="application/json" id="cc-admin-data"><?= $adminJson ?></script>
<script src="<?= $e($assetsBase) ?>/admin.js?v=1.0.0"></script>
</body>
</html>