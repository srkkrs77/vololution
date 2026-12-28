//<?php
/**
 * Cookie Consent
 *
 * <strong>1.0.0</strong> Настройка cookie-баннера, категорий согласия и скриптов по согласию (GDPR) / Cookie banner, consent categories and consent-based scripts manager (GDPR)
 *
 * Модуль админки: настройка cookie-баннера, категорий согласия и скриптов,
 * которые запускаются только после согласия посетителя.
 * Manager module: configures the cookie banner, consent categories and
 * scripts that run only after the visitor grants consent.
 *
 * Все настройки хранятся в JSON-файле assets/modules/cookieconsent/config.json;
 * таблицы в базе данных не создаются.
 * All settings live in the JSON file assets/modules/cookieconsent/config.json;
 * no database tables are created.
 *
 * @category    module
 * @version     1.0.0
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @modx_category Manager and Admin
 * @internal    @guid 8f3b2c4e91a74d56b0e4c92a1f8d3e70
 * @internal    @properties {}
 * @internal    @installset base
 */

// Проверка контекста: файл запускается только внутри менеджера
// Context check: the file is executed inside the manager only
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true || !defined('MODX_BASE_PATH')) {
    exit('Cookie Consent: direct access denied / прямой доступ запрещён.');
}

// Безопасное подключение точки входа модуля / Safe inclusion of the module entry point
$ccModuleEntry = MODX_BASE_PATH . 'assets/modules/cookieconsent/index.php';

if (is_file($ccModuleEntry)) {
    include_once $ccModuleEntry;
} else {
    // Файлы модуля не установлены или удалены: сообщение вместо фатальной ошибки
    // Module files are missing or removed: show a notice instead of a fatal error
    echo '<div class="alert alert-danger" role="alert">'
        . '<strong>Cookie Consent:</strong> '
        . 'файлы модуля не найдены, переустановите пакет (assets/modules/cookieconsent/index.php) / '
        . 'module files are missing, please reinstall the package (assets/modules/cookieconsent/index.php)'
        . '</div>';
}