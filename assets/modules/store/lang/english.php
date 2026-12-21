<?php
/**
 * VoloLution Store — английский язык интерфейса / English UI language file.
 *
 * Эталонный языковой файл №2 из двух базовых. Файл возвращает плоский массив
 * строк; набор и порядок ключей полностью совпадают с lang/russian-UTF8.php.
 * По этому файлу переводятся остальные языки дистрибутива.
 * Reference language file #2 of the two base languages. The file returns a flat
 * string array; the key set and ordering match lang/russian-UTF8.php exactly.
 * Every other language of the distribution is translated from this file.
 *
 * Обязательный минимум, который читает store.php:
 * The mandatory minimum read by store.php:
 *  error_unknown_action, error_csrf, error_package_id, error_install,
 *  flash_installed, flash_refresh, warning_registry, warning_cache.
 *
 * Остальные ключи используются шаблоном views/list.php и JS-фильтром.
 * The remaining keys are used by the views/list.php template and the JS filter.
 *
 * @package  Vololution\Store
 * @version  2.0.0
 */

declare(strict_types=1);

// Прямой вызов файла запрещён / Direct file access is forbidden
if (!defined('MODX_BASE_PATH')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Access denied');
}

return [
    // -----------------------------------------------------------------------
    // Заголовок модуля / Module header
    // -----------------------------------------------------------------------
    // Название модуля в шапке страницы / The module name in the page header
    'module_title'        => 'VoloLution Store',
    // Подзаголовок под названием / The subtitle under the name
    'module_subtitle'     => 'Package catalog: installation, updates and ZIP uploads',
    // Версия модуля в подвале / The module version in the footer
    'module_version'      => 'Module version',

    // -----------------------------------------------------------------------
    // Состояние каталога / Catalog state
    // -----------------------------------------------------------------------
    // Источник каталога пакетов / The package catalog source
    'catalog_source'      => 'Catalog source',
    // Время получения каталога из сети / The time the catalog was fetched from the network
    'catalog_fetched'     => 'Catalog refreshed',
    // Время чтения каталога из локального кэша / The time the catalog was read from the local cache
    'catalog_cached'      => 'From the local cache',
    // Количество пакетов в каталоге / The number of packages in the catalog
    'catalog_count'       => 'Packages in the catalog',
    // Каталог недоступен, показать нечего / The catalog is unavailable, nothing to show
    'catalog_unavailable' => 'The package catalog is unavailable. Check the network connection and the catalog URL.',

    // -----------------------------------------------------------------------
    // Кнопки и действия / Buttons and actions
    // -----------------------------------------------------------------------
    // Обновить каталог с сервера / Refresh the catalog from the server
    'btn_refresh'         => 'Refresh catalog',
    // Установить пакет / Install the package
    'btn_install'         => 'Install',
    // Переустановить пакет / Reinstall the package
    'btn_reinstall'       => 'Reinstall',
    // Обновить пакет до версии каталога / Update the package to the catalog version
    'btn_update'          => 'Update',
    // Загрузить локальный ZIP / Upload a local ZIP
    'btn_upload'          => 'Install from ZIP',
    // Сбросить фильтры списка / Reset the list filters
    'btn_filter_reset'    => 'Reset filters',
    // Раскрыть подробности пакета / Expand the package details
    'btn_details'         => 'Details',

    // -----------------------------------------------------------------------
    // Колонки таблицы / Table columns
    // -----------------------------------------------------------------------
    // Пакет / Package
    'col_package'         => 'Package',
    // Тип элемента / Element type
    'col_type'            => 'Type',
    // Версия в каталоге / The catalog version
    'col_version'         => 'Version',
    // Установленная версия / The installed version
    'col_installed'       => 'Installed',
    // Статус пакета / The package status
    'col_status'          => 'Status',
    // Действия с пакетом / Package actions
    'col_actions'         => 'Actions',
    // Автор пакета / The package author
    'col_author'          => 'Author',
    // Дата обновления пакета / The package update date
    'col_date'            => 'Updated',

    // -----------------------------------------------------------------------
    // Статусы и бейджи / Statuses and badges
    // -----------------------------------------------------------------------
    // Пакет установлен, обновление не требуется / The package is installed, no update needed
    'status_installed'    => 'Installed',
    // Версия в каталоге выше установленной / The catalog version is higher than the installed one
    'status_update'       => 'Update available',
    // Пакет отсутствует в реестре установленных / The package is missing from the installed registry
    'status_new'          => 'Not installed',

    // -----------------------------------------------------------------------
    // Фильтрация списка / List filtering
    // -----------------------------------------------------------------------
    // Поле поиска по названию / The search field by title
    'filter_search'          => 'Search',
    // Подсказка в поле поиска / The placeholder inside the search field
    'filter_search_placeholder' => 'Title, identifier or author',
    // Фильтр по типу элемента / The element type filter
    'filter_type'            => 'Type',
    // Фильтр по статусу установки / The install status filter
    'filter_status'          => 'Status',
    // Все типы в фильтре / All types in the filter
    'filter_type_all'        => 'All types',
    // Все статусы в фильтре / All statuses in the filter
    'filter_status_all'      => 'All statuses',
    // Подпись найденного количества / The found count label
    'filter_found'           => 'Found',

    // -----------------------------------------------------------------------
    // Установка из локального ZIP / Installation from a local ZIP
    // -----------------------------------------------------------------------
    // Заголовок блока загрузки / The upload block heading
    'upload_legend'       => 'Install from a local ZIP',
    // Подпись поля файла / The file field label
    'upload_file'         => 'Package file',
    // Подсказка по структуре архива / The archive layout hint
    'upload_hint'         => 'The archive root should contain assets/ and install/. A single wrapping folder is tolerated.',
    // Кнопка отправки формы загрузки / The upload form submit button
    'upload_submit'       => 'Upload and install',
    // Ограничение размера файла / The file size limit
    'upload_limit'        => 'Maximum archive size',

    // -----------------------------------------------------------------------
    // Подтверждения и подсказки / Confirmations and hints
    // -----------------------------------------------------------------------
    // Подтверждение установки / The installation confirmation
    'confirm_install'     => 'Install the selected package?',
    // Подтверждение переустановки / The reinstall confirmation
    'confirm_reinstall'   => 'Reinstall the package? Existing files will be overwritten.',
    // Подсказка об автоматической очистке кэша / The hint about the automatic cache purge
    'hint_clear_cache'    => 'The CMS cache is purged automatically after installation.',

    // -----------------------------------------------------------------------
    // Служебные сообщения об ошибках / Error messages
    // -----------------------------------------------------------------------
    // Неизвестное действие формы / An unknown form action
    'error_unknown_action' => 'Unknown action',
    // Провал проверки CSRF-токена / The CSRF token check failed
    'error_csrf'          => 'CSRF token check failed',
    // Пакет не найден в каталоге / The package was not found in the catalog
    'error_package_id'    => 'Package not found in the catalog',
    // Общая ошибка установки / A generic installation error
    'error_install'       => 'Installation error',
    // Файл не выбран или не загружен / The file was not selected or not uploaded
    'error_no_file'       => 'The package file was not selected or not uploaded',
    // Каталог не загружен / The catalog was not loaded
    'error_catalog'       => 'Cannot load the package catalog',
    // Недостаточно прав / Insufficient permissions
    'error_forbidden'     => 'You do not have permission to use the store',
    // Архив не прошёл проверку / The archive did not pass validation
    'error_archive'       => 'The archive did not pass validation',
    // Нет доступа на запись в рабочий каталог / The working directory is not writable
    'error_writable'      => 'The module working directory is not writable',

    // -----------------------------------------------------------------------
    // Сообщения об успехе и предупреждения / Success messages and warnings
    // -----------------------------------------------------------------------
    // Пакет успешно установлен / The package was installed successfully
    'flash_installed'     => 'Package installed',
    // Каталог успешно обновлён / The catalog was refreshed successfully
    'flash_refresh'       => 'Catalog refreshed',
    // Не удалось сохранить реестр версий / The versions registry could not be saved
    'warning_registry'    => 'Cannot save the installed versions registry',
    // Ошибка очистки кэша CMS / A CMS cache purge error
    'warning_cache'       => 'CMS cache purge error',
    // Каталог показан из кэша / The catalog was served from the cache
    'warning_stale'       => 'The catalog was not refreshed, the last saved copy is shown',
    // В пакете нет элементов для установки / The package has no elements to install
    'warning_no_elements' => 'The package has no element descriptors to install',
    // Версия пакета не определена / The package version could not be determined
    'warning_no_version'  => 'The package version could not be determined',
    // Список пуст / The list is empty
    'msg_nothing_found'   => 'No packages match the given conditions',
    // Каталог пуст / The catalog is empty
    'msg_empty_catalog'   => 'The package catalog is empty',

    // -----------------------------------------------------------------------
    // Счётчики под списком / Counters below the list
    // -----------------------------------------------------------------------
    // Всего пакетов / Total packages
    'counter_total'       => 'Total',
    // Установлено пакетов / Installed packages
    'counter_installed'   => 'Installed',
    // Доступно обновлений / Available updates
    'counter_update'      => 'Updates available',
    // Не установлено пакетов / Not installed packages
    'counter_new'         => 'Not installed',

    // -----------------------------------------------------------------------
    // Подробности пакета / Package details
    // -----------------------------------------------------------------------
    // Установленная версия пакета / The installed package version
    'details_installed_version' => 'Installed version',
    // Дата установки пакета / The package installation date
    'details_installed_at'      => 'Installation date',
    // Источник установки пакета / The package installation source
    'details_source'            => 'Source',
    // Тип элемента пакета / The package element type
    'details_type'              => 'Element type',
    // Имя элемента в базе данных / The element name in the database
    'details_name_in_modx'      => 'System name',
    // Статус пакета в каталоге / The package status in the catalog
    'details_catalog_status'    => 'Catalog status',
    // Пометка о пропатченной сборке / The note about a patched build
    'details_patched'           => 'Patched for VoloLution',

    // -----------------------------------------------------------------------
    // Источники установки / Installation sources
    // -----------------------------------------------------------------------
    // Установлено из каталога / Installed from the catalog
    'source_catalog'      => 'Catalog',
    // Установлено из локального ZIP / Installed from a local ZIP
    'source_local'        => 'Local ZIP',

    // -----------------------------------------------------------------------
    // Типы элементов / Element types
    // -----------------------------------------------------------------------
    // Сниппет / Snippet
    'type_snippet'        => 'Snippet',
    // Плагин / Plugin
    'type_plugin'         => 'Plugin',
    // Модуль / Module
    'type_module'         => 'Module',
    // Шаблон / Template
    'type_template'       => 'Template',
    // Чанк / Chunk
    'type_chunk'          => 'Chunk',
    // TV-параметр / Template variable
    'type_tv'             => 'Template variable',
    // Тип не определён / The type is unknown
    'type_unknown'        => 'Unknown',

    // -----------------------------------------------------------------------
    // Общие подписи / Generic labels
    // -----------------------------------------------------------------------
    // Да, подтверждение / Yes, a confirmation
    'label_yes'           => 'Yes',
    // Нет, отказ / No, a refusal
    'label_no'            => 'No',
    // Не задано / Not set
    'label_none'          => '—',
    // Недоступно / Unavailable
    'label_unavailable'   => 'Unavailable',
];