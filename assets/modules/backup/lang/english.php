<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — английские языковые строки модуля.
 * VoloLution Backup 2.0.0 — English language strings of the module.
 *
 * Файл дополняет существующий глобальный $_lang и никогда не перезаписывает
 * его целиком. Набор ключей полностью совпадает с russian-UTF8.php.
 * The file extends the existing global $_lang and never replaces it entirely.
 * The key set is identical to russian-UTF8.php.
 *
 * @package VoloLution\Modules\Backup
 * @version 2.0.0
 */

/* Инициализация массива переводов, если его ещё нет.
   Initialise the translation array if it does not exist yet. */
if (!isset($_lang) || !is_array($_lang)) {
    $_lang = [];
}

/* --- Заголовок и описание / Title and description --- */
$_lang['backup_title'] = 'Backup';
$_lang['backup_desc'] = 'Create backups of the database and site files.';
$_lang['backup_page_title'] = 'Backup — VoloLution CMS';

/* --- Форма создания / Creation form --- */
$_lang['backup_options'] = 'Include in archive:';
$_lang['backup_include_db'] = 'Database (database.sql)';
$_lang['backup_include_files'] = 'Site files (including vendor, except .git and cache)';
$_lang['backup_btn_create'] = '🚀 Create Backup';
$_lang['backup_no_options'] = 'Select at least one data type (DB or Files).';

/* --- Статусы создания / Creation statuses --- */
$_lang['backup_status_creating'] = 'Creating the backup, please wait. Do not close the page...';
$_lang['backup_success'] = 'Backup created successfully!';
$_lang['backup_error'] = 'Error';
$_lang['backup_error_generic'] = 'The operation failed. Details are recorded in the Event Log.';
$_lang['backup_error_csrf'] = 'Security token check failed. Reload the page and try again.';
$_lang['backup_zip_unavailable'] = 'The PHP ZipArchive extension is not available on this server.';
$_lang['backup_flash_file'] = 'Archive:';

/* --- Список архивов / List of archives --- */
$_lang['backup_list_title'] = 'Existing backups';
$_lang['backup_empty_list'] = 'There are no backups yet.';
$_lang['backup_col_name'] = 'File';
$_lang['backup_col_size'] = 'Size';
$_lang['backup_col_date'] = 'Date';
$_lang['backup_col_actions'] = 'Actions';

/* --- Действия со строками таблицы / Table row actions --- */
$_lang['backup_btn_download'] = '⬇️ Download';
$_lang['backup_btn_delete'] = '❌ Delete';
$_lang['backup_btn_confirm'] = 'Confirm';
$_lang['backup_btn_cancel'] = 'Cancel';
$_lang['backup_confirm_question'] = 'Delete this archive?';
$_lang['backup_confirm_hint'] = 'Confirm deletion';

/* --- Результаты удаления / Deletion results --- */
$_lang['backup_delete_success'] = 'The archive has been deleted.';
$_lang['backup_delete_error'] = 'The archive could not be deleted.';

/* --- Доступность (aria) / Accessibility (aria) --- */
$_lang['backup_aria_download'] = 'Download archive';
$_lang['backup_aria_delete'] = 'Delete archive';