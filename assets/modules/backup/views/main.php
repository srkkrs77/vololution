<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — представление модуля.
 * VoloLution Backup 2.0.0 — module view.
 *
 * Чистое представление: никаких запросов к БД, файловых операций и бизнес-логики.
 * Pure view: no database queries, no file operations, no business logic.
 *
 * Ожидаемые переменные от контроллера / Variables provided by the controller:
 *  - array  $lang          переводы модуля / module translations
 *  - string $csrfToken     CSRF-токен / CSRF token
 *  - string $csrfFieldName имя поля CSRF / CSRF field name
 *  - array  $archives      список архивов / list of archives
 *  - array  $formState     состояние формы / form state
 *  - array|null $flash     flash-сообщение / flash message
 *  - string $moduleUrl     URL страницы модуля / module page URL
 *
 * @package VoloLution\Modules\Backup
 * @version 2.0.0
 */

/**
 * Экранирование любого динамического значения для HTML.
 * Escapes any dynamic value for HTML output.
 */
$esc = static function (mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

/* Безопасные значения по умолчанию / Safe defaults */
$lang = (isset($lang) && is_array($lang)) ? $lang : [];
$csrfToken = isset($csrfToken) ? (string)$csrfToken : '';
$csrfFieldName = isset($csrfFieldName) && (string)$csrfFieldName !== ''
    ? (string)$csrfFieldName
    : 'backup_csrf_token';
$archives = (isset($archives) && is_array($archives)) ? $archives : [];
$formState = (isset($formState) && is_array($formState)) ? $formState : [];
$flash = (isset($flash) && is_array($flash)) ? $flash : null;
$moduleUrl = isset($moduleUrl) ? (string)$moduleUrl : 'index.php?a=112&id=0';

/* Подписи по умолчанию, если ключ перевода отсутствует.
   Fallback labels when a translation key is missing. */
$t = static function (string $key, string $fallback = '') use ($lang): string {
    return isset($lang[$key]) ? (string)$lang[$key] : $fallback;
};

$includeDbChecked = ($formState['include_db'] ?? true) === true;
$includeFilesChecked = ($formState['include_files'] ?? true) === true;

$pageTitle = $t('backup_page_title', $t('backup_title', 'Backup'));
$creatingText = $t('backup_status_creating');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $esc($pageTitle) ?></title>
    <style>
        /* Стили модуля, изолированные префиксом .vl-backup.
           Module styles, isolated with the .vl-backup prefix. */
        .vl-backup {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: #1f2937;
            max-width: 1000px;
            padding: 16px;
            box-sizing: border-box;
        }

        .vl-backup * {
            box-sizing: border-box;
        }

        .vl-backup h2 {
            margin: 0 0 8px 0;
            font-size: 22px;
            font-weight: 600;
            color: #111827;
        }

        .vl-backup h3 {
            margin: 0 0 12px 0;
            font-size: 16px;
            font-weight: 600;
            color: #111827;
        }

        .vl-backup__desc {
            margin: 0 0 20px 0;
            color: #4b5563;
        }

        .vl-backup__panel {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .vl-backup__field {
            margin-bottom: 12px;
        }

        .vl-backup__checkbox {
            display: inline-flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
        }

        .vl-backup__checkbox input[type="checkbox"] {
            margin: 3px 0 0 0;
            width: 16px;
            height: 16px;
            flex: 0 0 auto;
        }

        .vl-btn {
            display: inline-block;
            padding: 8px 16px;
            font-size: 14px;
            font-family: inherit;
            line-height: 1.4;
            color: #1f2937;
            background: #f3f4f6;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }

        .vl-btn:hover {
            background: #e5e7eb;
        }

        .vl-btn--primary {
            color: #ffffff;
            background: #2e7d32;
            border-color: #256428;
        }

        .vl-btn--primary:hover {
            background: #256428;
        }

        .vl-btn--danger {
            color: #ffffff;
            background: #c62828;
            border-color: #a51f1f;
        }

        .vl-btn--danger:hover {
            background: #a51f1f;
        }

        .vl-btn[disabled] {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .vl-btn:focus-visible,
        .vl-backup a:focus-visible,
        .vl-backup input[type="checkbox"]:focus-visible {
            outline: 2px solid #1d4ed8;
            outline-offset: 2px;
        }

        .vl-backup__status {
            margin: 12px 0 0 0;
            min-height: 20px;
            color: #1d4ed8;
            font-weight: 500;
        }

        .vl-backup__flash {
            border-left: 4px solid #6b7280;
            background: #f3f4f6;
            padding: 12px 14px;
            margin-bottom: 20px;
            border-radius: 2px;
        }

        .vl-backup__flash--success {
            border-left-color: #2e7d32;
            background: #eef7ee;
        }

        .vl-backup__flash--error {
            border-left-color: #c62828;
            background: #fdeeee;
        }

        .vl-backup__table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }

        .vl-backup__table th,
        .vl-backup__table td {
            padding: 10px 8px;
            border: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: middle;
        }

        .vl-backup__table th {
            background: #f3f4f6;
            font-weight: 600;
        }

        .vl-backup__table td.vl-backup__cell-actions {
            white-space: nowrap;
        }

        .vl-backup__name {
            font-family: "Consolas", "Courier New", monospace;
            word-break: break-all;
        }

        .vl-backup__actions {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .vl-backup__delete-form {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            flex-wrap: wrap;
        }

        .vl-backup__fallback {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .vl-backup__steps {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .vl-backup__confirm {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .vl-backup__confirm-question {
            color: #a51f1f;
            font-weight: 500;
        }

        .vl-backup__empty {
            padding: 16px;
            background: #f9fafb;
            border: 1px dashed #d1d5db;
            border-radius: 4px;
            color: #4b5563;
        }

        .vl-backup__hidden {
            display: none;
        }

        .vl-backup [hidden] {
            display: none !important;
        }
    </style>
</head>
<body>
<div class="vl-backup">

    <h2><?= $esc($t('backup_title', 'Backup')) ?></h2>
    <p class="vl-backup__desc"><?= $esc($t('backup_desc')) ?></p>

    <?php /* Flash-сообщение: только переведённый текст и безопасное имя файла.
             Flash message: translated text and a safe file name only. */ ?>
    <?php if ($flash !== null): ?>
        <?php
        $flashType = ($flash['type'] ?? 'error') === 'success' ? 'success' : 'error';
        $flashText = (string)($flash['text'] ?? '');
        $flashFile = (string)($flash['file'] ?? '');
        ?>
        <div class="vl-backup__flash vl-backup__flash--<?= $esc($flashType) ?>" role="status" aria-live="polite">
            <?= $esc($flashText) ?>
            <?php if ($flashFile !== ''): ?>
                <span class="vl-backup__name"> <?= $esc($t('backup_flash_file')) ?> <?= $esc($flashFile) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php /* Форма создания архива: обычная POST-форма + CSRF.
             Archive creation form: a classic POST form + CSRF. */ ?>
    <div class="vl-backup__panel">
        <h3><?= $esc($t('backup_options')) ?></h3>

        <form method="post"
              action="<?= $esc($moduleUrl) ?>"
              id="vl-backup-create-form"
              data-create-form
              data-creating-text="<?= $esc($creatingText) ?>"
              data-nothing-selected-text="<?= $esc($t('backup_no_options')) ?>">

            <input type="hidden" name="action" value="create">
            <input type="hidden" name="<?= $esc($csrfFieldName) ?>" value="<?= $esc($csrfToken) ?>">

            <div class="vl-backup__field">
                <label class="vl-backup__checkbox" for="vl-backup-include-db">
                    <input type="checkbox"
                           id="vl-backup-include-db"
                           name="include_db"
                           value="1"
                           <?= $includeDbChecked ? ' checked' : '' ?>>
                    <span><?= $esc($t('backup_include_db')) ?></span>
                </label>
            </div>

            <div class="vl-backup__field">
                <label class="vl-backup__checkbox" for="vl-backup-include-files">
                    <input type="checkbox"
                           id="vl-backup-include-files"
                           name="include_files"
                           value="1"
                           <?= $includeFilesChecked ? ' checked' : '' ?>>
                    <span><?= $esc($t('backup_include_files')) ?></span>
                </label>
            </div>

            <button type="submit"
                    class="vl-btn vl-btn--primary"
                    id="vl-backup-create-button"
                    name="submit_create"
                    value="1">
                <?= $esc($t('backup_btn_create')) ?>
            </button>

            <?php /* Область статуса для скринридеров / Status region for screen readers */ ?>
            <p class="vl-backup__status" id="vl-backup-create-status" role="status" aria-live="polite"></p>
        </form>
    </div>

    <?php /* Список архивов / List of archives */ ?>
    <div class="vl-backup__panel">
        <h3><?= $esc($t('backup_list_title')) ?></h3>

        <?php if ($archives === []): ?>
            <p class="vl-backup__empty"><?= $esc($t('backup_empty_list')) ?></p>
        <?php else: ?>
            <table class="vl-backup__table">
                <caption class="vl-backup__hidden"><?= $esc($t('backup_list_title')) ?></caption>
                <thead>
                <tr>
                    <th scope="col"><?= $esc($t('backup_col_name')) ?></th>
                    <th scope="col"><?= $esc($t('backup_col_size')) ?></th>
                    <th scope="col"><?= $esc($t('backup_col_date')) ?></th>
                    <th scope="col"><?= $esc($t('backup_col_actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($archives as $archive): ?>
                    <?php
                    $archiveName = (string)($archive['name'] ?? '');
                    $archiveSize = (string)($archive['size_human'] ?? '');
                    $archiveDate = (string)($archive['date'] ?? '');
                    $downloadUrl = (string)($archive['download_url'] ?? '');
                    $downloadAria = $t('backup_aria_download') . ': ' . $archiveName;
                    $deleteAria = $t('backup_aria_delete') . ': ' . $archiveName;
                    ?>
                    <tr>
                        <td class="vl-backup__name"><?= $esc($archiveName) ?></td>
                        <td><?= $esc($archiveSize) ?></td>
                        <td><?= $esc($archiveDate) ?></td>
                        <td class="vl-backup__cell-actions">
                            <div class="vl-backup__actions">
                                <a class="vl-btn"
                                   href="<?= $esc($downloadUrl) ?>"
                                   aria-label="<?= $esc($downloadAria) ?>">
                                    <?= $esc($t('backup_btn_download')) ?>
                                </a>

                                <?php /* Удаление: только POST + CSRF. Двухшаговое подтверждение
                                             внутри строки; без JavaScript работает обязательный
                                             checkbox подтверждения.
                                             Deletion: POST + CSRF only. Two-step confirmation
                                             inside the row; without JavaScript a required
                                             confirmation checkbox is used. */ ?>
                                <form class="vl-backup__delete-form"
                                      method="post"
                                      action="<?= $esc($moduleUrl) ?>"
                                      data-delete-form>

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="file" value="<?= $esc($archiveName) ?>">
                                    <input type="hidden" name="<?= $esc($csrfFieldName) ?>" value="<?= $esc($csrfToken) ?>">

                                    <span class="vl-backup__fallback" data-delete-fallback>
                                        <label class="vl-backup__checkbox"
                                               for="vl-backup-confirm-<?= $esc(md5($archiveName)) ?>">
                                            <input type="checkbox"
                                                   id="vl-backup-confirm-<?= $esc(md5($archiveName)) ?>"
                                                   name="confirm_delete"
                                                   value="1"
                                                   required
                                                   data-fallback-checkbox>
                                            <span><?= $esc($t('backup_confirm_hint')) ?></span>
                                        </label>
                                        <button type="submit"
                                                class="vl-btn vl-btn--danger"
                                                aria-label="<?= $esc($deleteAria) ?>"
                                                data-fallback-submit>
                                            <?= $esc($t('backup_btn_delete')) ?>
                                        </button>
                                    </span>

                                    <span class="vl-backup__steps" data-delete-steps hidden>
                                        <button type="button"
                                                class="vl-btn vl-btn--danger"
                                                aria-label="<?= $esc($deleteAria) ?>"
                                                data-delete-start>
                                            <?= $esc($t('backup_btn_delete')) ?>
                                        </button>

                                        <span class="vl-backup__confirm" data-delete-confirm hidden>
                                            <span class="vl-backup__confirm-question">
                                                <?= $esc($t('backup_confirm_question')) ?>
                                            </span>
                                            <button type="submit"
                                                    class="vl-btn vl-btn--danger"
                                                    aria-label="<?= $esc($t('backup_btn_confirm')) ?>"
                                                    data-delete-confirm-yes>
                                                <?= $esc($t('backup_btn_confirm')) ?>
                                            </button>
                                            <button type="button"
                                                    class="vl-btn"
                                                    data-delete-cancel>
                                                <?= $esc($t('backup_btn_cancel')) ?>
                                            </button>
                                        </span>
                                    </span>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
/*
 * Прогрессивное улучшение интерфейса: без JavaScript формы работают
 * через обязательный checkbox подтверждения.
 * Progressive enhancement: without JavaScript the forms still work
 * through the required confirmation checkbox.
 */
(function () {
    'use strict';

    /* --- Форма создания: индикатор и блокировка кнопки ---
           Creation form: progress indicator and button locking --- */
    var createForm = document.querySelector('[data-create-form]');

    if (createForm) {
        createForm.addEventListener('submit', function (event) {
            var dbBox = createForm.querySelector('input[name="include_db"]');
            var filesBox = createForm.querySelector('input[name="include_files"]');
            var button = createForm.querySelector('#vl-backup-create-button');
            var status = createForm.querySelector('#vl-backup-create-status');

            var dbSelected = !!(dbBox && dbBox.checked);
            var filesSelected = !!(filesBox && filesBox.checked);

            if (!dbSelected && !filesSelected) {
                event.preventDefault();
                if (status) {
                    status.textContent = createForm.getAttribute('data-nothing-selected-text') || '';
                }
                return;
            }

            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }
            if (status) {
                status.textContent = createForm.getAttribute('data-creating-text') || '';
            }
        });
    }

    /* --- Удаление: двухшаговое подтверждение внутри строки ---
           Deletion: two-step confirmation inside the row --- */
    var deleteForms = document.querySelectorAll('[data-delete-form]');

    Array.prototype.forEach.call(deleteForms, function (form) {
        var fallback = form.querySelector('[data-delete-fallback]');
        var steps = form.querySelector('[data-delete-steps]');
        var startButton = form.querySelector('[data-delete-start]');
        var confirmBox = form.querySelector('[data-delete-confirm]');
        var cancelButton = form.querySelector('[data-delete-cancel]');
        var fallbackCheckbox = form.querySelector('[data-fallback-checkbox]');
        var fallbackSubmit = form.querySelector('[data-fallback-submit]');

        /* JavaScript доступен: скрываем fallback, показываем шаги.
           JavaScript is available: hide the fallback, show the steps. */
        if (fallback) {
            fallback.hidden = true;
        }
        if (fallbackCheckbox) {
            fallbackCheckbox.disabled = true;
            fallbackCheckbox.required = false;
        }
        if (fallbackSubmit) {
            fallbackSubmit.disabled = true;
        }
        if (steps) {
            steps.hidden = false;
        }

        if (startButton && confirmBox && cancelButton) {
            startButton.addEventListener('click', function () {
                startButton.hidden = true;
                confirmBox.hidden = false;
                cancelButton.focus();
            });

            cancelButton.addEventListener('click', function () {
                confirmBox.hidden = true;
                startButton.hidden = false;
                startButton.focus();
            });
        }
    });
})();
</script>
</body>
</html>