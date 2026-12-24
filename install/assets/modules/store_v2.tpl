//<?php
/**
 * VoloLution Store
 *
 * <strong>2.0.3</strong> Каталог и установщик пакетов VoloLution CMS / VoloLution CMS package catalog and installer
 *
 * @category    module
 * @version     2.0.3
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @modx_category Manager and Admin
 * @internal    @guid c4a9e71b2d834f609e15a8b37c204d91
 * @internal    @properties {}
 * @internal    @installset base, sample
 */

// ---------------------------------------------------------------------------
// Защита от прямого вызова / Direct-call protection
// ---------------------------------------------------------------------------
// Код модуля попадает в site_modules.modulecode и выполняется только из менеджера.
// The module code lands in site_modules.modulecode and runs from the manager only.
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the MODX Content Manager instead of accessing this file directly.');
}

// Без базового пути сайта подключить модуль невозможно.
// Without the site base path the module cannot be included.
if (!defined('MODX_BASE_PATH')) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />MODX_BASE_PATH is not defined.');
}

// ---------------------------------------------------------------------------
// Подключение точки входа модуля / Including the module entry point
// ---------------------------------------------------------------------------
// Файлы модуля лежат в assets/modules/store/, автозагрузка классов — внутри store.php.
// The module files live in assets/modules/store/, the class autoloader is inside store.php.
$voloStoreEntry = MODX_BASE_PATH . 'assets/modules/store/store.php';

if (is_file($voloStoreEntry)) {
    // Штатное подключение: require не используется, чтобы не ронять админку.
    // The regular inclusion: require is not used so the manager is not broken.
    include_once $voloStoreEntry;
} else {
    // Файлы модуля не найдены (модуль установлен без assets/) — сообщаем аккуратно.
    // The module files are missing (installed without assets/) — report it politely.
    echo '<div style="padding:16px;margin:16px 0;border:1px solid #d0a0a0;background:#fff5f5;color:#7a1f1f;font:14px/1.5 sans-serif;">'
        . '<strong>VoloLution Store:</strong> '
        . 'файл модуля не найден &mdash; '
        . htmlspecialchars($voloStoreEntry, ENT_QUOTES, 'UTF-8')
        . '<br />'
        . 'The module entry file is missing &mdash; '
        . htmlspecialchars($voloStoreEntry, ENT_QUOTES, 'UTF-8')
        . '<br />'
        . 'Скопируйте каталог <code>assets/modules/store/</code> из дистрибутива VoloLution CMS. / '
        . 'Copy the <code>assets/modules/store/</code> directory from the VoloLution CMS distribution.'
        . '</div>';
}

// Служебная переменная больше не нужна / The helper variable is no longer needed
unset($voloStoreEntry);