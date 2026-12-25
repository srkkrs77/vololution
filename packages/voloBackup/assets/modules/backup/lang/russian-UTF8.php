<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — русские языковые строки модуля.
 * VoloLution Backup 2.0.0 — Russian language strings of the module.
 *
 * Файл дополняет существующий глобальный $_lang и никогда не перезаписывает
 * его целиком. Набор ключей полностью совпадает с english.php.
 * The file extends the existing global $_lang and never replaces it entirely.
 * The key set is identical to english.php.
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
$_lang['backup_title'] = 'Резервное копирование';
$_lang['backup_desc'] = 'Создание резервных копий базы данных и файлов сайта.';
$_lang['backup_page_title'] = 'Резервное копирование — VoloLution CMS';

/* --- Форма создания / Creation form --- */
$_lang['backup_options'] = 'Что включить в архив:';
$_lang['backup_include_db'] = 'База данных (database.sql)';
$_lang['backup_include_files'] = 'Файлы сайта (включая vendor, кроме .git и кэша)';
$_lang['backup_btn_create'] = '🚀 Создать резервную копию';
$_lang['backup_no_options'] = 'Выберите хотя бы один тип данных (БД или Файлы).';

/* --- Статусы создания / Creation statuses --- */
$_lang['backup_status_creating'] = 'Создаётся резервная копия, подождите. Не закрывайте страницу...';
$_lang['backup_success'] = 'Бэкап успешно создан!';
$_lang['backup_error'] = 'Ошибка';
$_lang['backup_error_generic'] = 'Операция не выполнена. Подробности записаны в журнал событий.';
$_lang['backup_error_csrf'] = 'Проверка защитного токена не пройдена. Обновите страницу и повторите действие.';
$_lang['backup_zip_unavailable'] = 'Расширение PHP ZipArchive на этом сервере недоступно.';
$_lang['backup_flash_file'] = 'Архив:';

/* --- Список архивов / List of archives --- */
$_lang['backup_list_title'] = 'Существующие резервные копии';
$_lang['backup_empty_list'] = 'Архивов пока нет.';
$_lang['backup_col_name'] = 'Файл';
$_lang['backup_col_size'] = 'Размер';
$_lang['backup_col_date'] = 'Дата';
$_lang['backup_col_actions'] = 'Действия';

/* --- Действия со строками таблицы / Table row actions --- */
$_lang['backup_btn_download'] = '⬇️ Скачать';
$_lang['backup_btn_delete'] = '❌ Удалить';
$_lang['backup_btn_confirm'] = 'Подтвердить';
$_lang['backup_btn_cancel'] = 'Отмена';
$_lang['backup_confirm_question'] = 'Удалить этот архив?';
$_lang['backup_confirm_hint'] = 'Подтверждаю удаление';

/* --- Результаты удаления / Deletion results --- */
$_lang['backup_delete_success'] = 'Архив удалён.';
$_lang['backup_delete_error'] = 'Не удалось удалить архив.';

/* --- Доступность (aria) / Accessibility (aria) --- */
$_lang['backup_aria_download'] = 'Скачать архив';
$_lang['backup_aria_delete'] = 'Удалить архив';