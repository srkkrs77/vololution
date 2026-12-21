<?php
/**
 * VoloLution Store — русский язык интерфейса / Russian UI language file.
 *
 * Эталонный языковой файл №1 из двух базовых. Файл возвращает плоский массив
 * строк; ключи обязаны полностью совпадать с lang/english.php — порядок и
 * состав ключей в обоих файлах одинаковы.
 * Reference language file #1 of the two base languages. The file returns a flat
 * string array; the keys must match lang/english.php exactly — both files share
 * the same key set and ordering.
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
    'module_subtitle'     => 'Каталог пакетов: установка, обновление и загрузка из ZIP',
    // Версия модуля в подвале / The module version in the footer
    'module_version'      => 'Версия модуля',

    // -----------------------------------------------------------------------
    // Состояние каталога / Catalog state
    // -----------------------------------------------------------------------
    // Источник каталога пакетов / The package catalog source
    'catalog_source'      => 'Источник каталога',
    // Время получения каталога из сети / The time the catalog was fetched from the network
    'catalog_fetched'     => 'Каталог обновлён',
    // Время чтения каталога из локального кэша / The time the catalog was read from the local cache
    'catalog_cached'      => 'Из локального кэша',
    // Количество пакетов в каталоге / The number of packages in the catalog
    'catalog_count'       => 'Пакетов в каталоге',
    // Каталог недоступен, показать нечего / The catalog is unavailable, nothing to show
    'catalog_unavailable' => 'Каталог пакетов недоступен. Проверьте подключение к сети и адрес каталога.',

    // -----------------------------------------------------------------------
    // Кнопки и действия / Buttons and actions
    // -----------------------------------------------------------------------
    // Обновить каталог с сервера / Refresh the catalog from the server
    'btn_refresh'         => 'Обновить каталог',
    // Установить пакет / Install the package
    'btn_install'         => 'Установить',
    // Переустановить пакет / Reinstall the package
    'btn_reinstall'       => 'Переустановить',
    // Обновить пакет до версии каталога / Update the package to the catalog version
    'btn_update'          => 'Обновить',
    // Загрузить локальный ZIP / Upload a local ZIP
    'btn_upload'          => 'Установить из ZIP',
    // Сбросить фильтры списка / Reset the list filters
    'btn_filter_reset'    => 'Сбросить фильтры',
    // Раскрыть подробности пакета / Expand the package details
    'btn_details'         => 'Подробнее',

    // -----------------------------------------------------------------------
    // Колонки таблицы / Table columns
    // -----------------------------------------------------------------------
    // Пакет / Package
    'col_package'         => 'Пакет',
    // Тип элемента / Element type
    'col_type'            => 'Тип',
    // Версия в каталоге / The catalog version
    'col_version'         => 'Версия',
    // Установленная версия / The installed version
    'col_installed'       => 'Установлено',
    // Статус пакета / The package status
    'col_status'          => 'Статус',
    // Действия с пакетом / Package actions
    'col_actions'         => 'Действия',
    // Автор пакета / The package author
    'col_author'          => 'Автор',
    // Дата обновления пакета / The package update date
    'col_date'            => 'Обновлён',

    // -----------------------------------------------------------------------
    // Статусы и бейджи / Statuses and badges
    // -----------------------------------------------------------------------
    // Пакет установлен, обновление не требуется / The package is installed, no update needed
    'status_installed'    => 'Установлено',
    // Версия в каталоге выше установленной / The catalog version is higher than the installed one
    'status_update'       => 'Доступно обновление',
    // Пакет отсутствует в реестре установленных / The package is missing from the installed registry
    'status_new'          => 'Не установлено',

    // -----------------------------------------------------------------------
    // Фильтрация списка / List filtering
    // -----------------------------------------------------------------------
    // Поле поиска по названию / The search field by title
    'filter_search'          => 'Поиск',
    // Подсказка в поле поиска / The placeholder inside the search field
    'filter_search_placeholder' => 'Название, идентификатор или автор',
    // Фильтр по типу элемента / The element type filter
    'filter_type'            => 'Тип',
    // Фильтр по статусу установки / The install status filter
    'filter_status'          => 'Статус',
    // Все типы в фильтре / All types in the filter
    'filter_type_all'        => 'Все типы',
    // Все статусы в фильтре / All statuses in the filter
    'filter_status_all'      => 'Все статусы',
    // Подпись найденного количества / The found count label
    'filter_found'           => 'Найдено',

    // -----------------------------------------------------------------------
    // Установка из локального ZIP / Installation from a local ZIP
    // -----------------------------------------------------------------------
    // Заголовок блока загрузки / The upload block heading
    'upload_legend'       => 'Установка из локального ZIP',
    // Подпись поля файла / The file field label
    'upload_file'         => 'Файл пакета',
    // Подсказка по структуре архива / The archive layout hint
    'upload_hint'         => 'В корне архива ожидаются каталоги assets/ и install/. Допускается одна общая папка-обёртка.',
    // Кнопка отправки формы загрузки / The upload form submit button
    'upload_submit'       => 'Загрузить и установить',
    // Ограничение размера файла / The file size limit
    'upload_limit'        => 'Максимальный размер архива',

    // -----------------------------------------------------------------------
    // Подтверждения и подсказки / Confirmations and hints
    // -----------------------------------------------------------------------
    // Подтверждение установки / The installation confirmation
    'confirm_install'     => 'Установить выбранный пакет?',
    // Подтверждение переустановки / The reinstall confirmation
    'confirm_reinstall'   => 'Переустановить пакет? Существующие файлы будут перезаписаны.',
    // Подтверждение очистки кэша / Placeholder for the cache purge confirmation
    'hint_clear_cache'    => 'После установки кэш CMS очищается автоматически.',

    // -----------------------------------------------------------------------
    // Служебные сообщения об ошибках / Error messages
    // -----------------------------------------------------------------------
    // Неизвестное действие формы / An unknown form action
    'error_unknown_action' => 'Неизвестное действие',
    // Провал проверки CSRF-токена / The CSRF token check failed
    'error_csrf'          => 'Проверка CSRF-токена не пройдена',
    // Пакет не найден в каталоге / The package was not found in the catalog
    'error_package_id'    => 'Пакет не найден в каталоге',
    // Общая ошибка установки / A generic installation error
    'error_install'       => 'Ошибка установки',
    // Файл не выбран или не загружен / The file was not selected or not uploaded
    'error_no_file'       => 'Файл пакета не выбран или не загружен',
    // Каталог не загружен / The catalog was not loaded
    'error_catalog'       => 'Не удалось загрузить каталог пакетов',
    // Недостаточно прав / Insufficient permissions
    'error_forbidden'     => 'Недостаточно прав для работы с магазином',
    // Архив не прошёл проверку / The archive did not pass validation
    'error_archive'       => 'Архив не прошёл проверку',
    // Нет доступа на запись в рабочий каталог / The working directory is not writable
    'error_writable'      => 'Нет доступа на запись в рабочий каталог модуля',

    // -----------------------------------------------------------------------
    // Сообщения об успехе и предупреждения / Success messages and warnings
    // -----------------------------------------------------------------------
    // Пакет успешно установлен / The package was installed successfully
    'flash_installed'     => 'Пакет установлен',
    // Каталог успешно обновлён / The catalog was refreshed successfully
    'flash_refresh'       => 'Каталог обновлён',
    // Не удалось сохранить реестр версий / The versions registry could not be saved
    'warning_registry'    => 'Не удалось сохранить реестр установленных версий',
    // Ошибка очистки кэша CMS / A CMS cache purge error
    'warning_cache'       => 'Ошибка очистки кэша CMS',
    // Каталог показан из кэша / The catalog was served from the cache
    'warning_stale'       => 'Каталог не обновлён, показана последняя сохранённая копия',
    // В пакете нет элементов для установки / The package has no elements to install
    'warning_no_elements' => 'В пакете нет дескрипторов элементов для установки',
    // Версия пакета не определена / The package version could not be determined
    'warning_no_version'  => 'Версия пакета не определена',
    // Список пуст / The list is empty
    'msg_nothing_found'   => 'По заданным условиям пакеты не найдены',
    // Каталог пуст / The catalog is empty
    'msg_empty_catalog'   => 'Каталог пакетов пуст',

    // -----------------------------------------------------------------------
    // Счётчики под списком / Counters below the list
    // -----------------------------------------------------------------------
    // Всего пакетов / Total packages
    'counter_total'       => 'Всего',
    // Установлено пакетов / Installed packages
    'counter_installed'   => 'Установлено',
    // Доступно обновлений / Available updates
    'counter_update'      => 'Доступно обновлений',
    // Не установлено пакетов / Not installed packages
    'counter_new'         => 'Не установлено',

    // -----------------------------------------------------------------------
    // Подробности пакета / Package details
    // -----------------------------------------------------------------------
    // Установленная версия пакета / The installed package version
    'details_installed_version' => 'Установленная версия',
    // Дата установки пакета / The package installation date
    'details_installed_at'      => 'Дата установки',
    // Источник установки пакета / The package installation source
    'details_source'            => 'Источник',
    // Тип элемента пакета / The package element type
    'details_type'              => 'Тип элемента',
    // Имя элемента в базе данных / The element name in the database
    'details_name_in_modx'      => 'Имя в системе',
    // Статус пакета в каталоге / The package status in the catalog
    'details_catalog_status'    => 'Статус в каталоге',
    // Пометка о пропатченной сборке / The note about a patched build
    'details_patched'           => 'Пропатчен для VoloLution',

    // -----------------------------------------------------------------------
    // Источники установки / Installation sources
    // -----------------------------------------------------------------------
    // Установлено из каталога / Installed from the catalog
    'source_catalog'      => 'Каталог',
    // Установлено из локального ZIP / Installed from a local ZIP
    'source_local'        => 'Локальный ZIP',

    // -----------------------------------------------------------------------
    // Типы элементов / Element types
    // -----------------------------------------------------------------------
    // Сниппет / Snippet
    'type_snippet'        => 'Сниппет',
    // Плагин / Plugin
    'type_plugin'         => 'Плагин',
    // Модуль / Module
    'type_module'         => 'Модуль',
    // Шаблон / Template
    'type_template'       => 'Шаблон',
    // Чанк / Chunk
    'type_chunk'          => 'Чанк',
    // TV-параметр / Template variable
    'type_tv'             => 'TV-параметр',
    // Тип не определён / The type is unknown
    'type_unknown'        => 'Не определён',

    // -----------------------------------------------------------------------
    // Общие подписи / Generic labels
    // -----------------------------------------------------------------------
    // Да, подтверждение / Yes, a confirmation
    'label_yes'           => 'Да',
    // Нет, отказ / No, a refusal
    'label_no'            => 'Нет',
    // Не задано / Not set
    'label_none'          => '—',
    // Недоступно / Unavailable
    'label_unavailable'   => 'Недоступно',
];