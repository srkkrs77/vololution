//<?php
/**
 * Cookie Consent
 *
 * <strong>1.0.0</strong> Автоматический вывод cookie-баннера и блокировка скриптов до согласия (GDPR) / Automatic cookie banner injection and consent-based script blocking (GDPR)
 *
 * Плагин события OnWebPagePrerender: внедряет стили, разметку баннера,
 * JSON-конфигурацию и контроллер cookie-consent.js, а также переводит
 * скрипты с атрибутом data-cookie-category в неисполняемый вид до согласия.
 * Plugin for the OnWebPagePrerender event: injects the styles, banner markup,
 * JSON configuration and the cookie-consent.js controller, and converts
 * scripts with the data-cookie-category attribute into a non-executable form
 * until consent is granted.
 *
 * @category    plugin
 * @version     1.0.0
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @properties
 * @internal    @events OnWebPagePrerender
 * @internal    @modx_category Manager and Admin
 * @internal    @disabled 0
 * @internal    @installset base
 */

// Проверка контекста: константа базового пути должна быть определена
// Context check: the base path constant must be defined
if (!defined('MODX_BASE_PATH')) {
    exit('Cookie Consent: direct access denied / прямой доступ запрещён.');
}

// Безопасное подключение логики плагина / Safe inclusion of the plugin logic
$ccPluginFile = MODX_BASE_PATH . 'assets/plugins/cookieconsent/plugin.cookieconsent.php';

if (is_file($ccPluginFile)) {
    include_once $ccPluginFile;
}
// Файл отсутствует: на фронтенде молча ничего не выводим, чтобы не ломать страницы сайта
// File missing: print nothing on the frontend so that site pages are not broken