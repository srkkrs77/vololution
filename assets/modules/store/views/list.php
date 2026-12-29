<?php
/**
 * VoloLution Store — шаблон списка пакетов / Package list template.
 *
 * Подключается из store.php через require. Переменные шаблона:
 * Included from store.php via require. Template variables:
 *  $modx, $storeConfig, $storeLang, $storeRows, $storeCounters, $storeFlashes,
 *  $storeCatalogMeta, $storeCatalogWarning, $storeModuleUrl, $storeModuleId,
 *  $storeInstalledAll, $storeUi.
 *
 * Вёрстка: классические классы админки Evolution CMS (таблицы, кнопки, шрифты),
 * без внешних CSS-фреймворков и без iframe.
 * Markup: the classic Evolution CMS manager classes (tables, buttons, fonts),
 * with no external CSS frameworks and no iframe.
 *
 * Все действия отправляются обычными POST-формами с CSRF-токеном через
 * csrfTokenField(); GET-запрос никогда не запускает установку.
 * Every action is submitted through a plain POST form with a CSRF token from
 * csrfTokenField(); a GET request never starts an installation.
 *
 * ВАЖНО / IMPORTANT:
 * Ни в одной форме нет onsubmit="return confirm(...)". Страница модуля
 * открывается внутри фрейма main админки Evolution CMS, и браузеры молча
 * блокируют модальный window.confirm() из такого контекста — обработчик
 * возвращал undefined/false, и форма не отправлялась вовсе.
 * No form uses onsubmit="return confirm(...)". The module page is rendered
 * inside the manager "main" frame, where browsers silently block the modal
 * window.confirm(); the handler returned undefined/false and the form was
 * never submitted. Buttons now POST immediately.
 *
 * @package  Vololution\Store
 * @version  2.0.0
 */

// Прямой вызов шаблона запрещён / Direct template access is forbidden
if (!defined('MODX_BASE_PATH') || !defined('IN_MANAGER_MODE')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Access denied');
}

// ---------------------------------------------------------------------------
// Подготовка значений шаблона / Template value preparation
// ---------------------------------------------------------------------------
// Все тексты берём из языкового файла с запасным значением
// Every text comes from the language file with a fallback value
$t = static function (string $key, string $fallback = '') use ($storeLang): string {
    $value = $storeLang[$key] ?? null;

    return is_string($value) && $value !== '' ? $value : $fallback;
};

// Экранирование для HTML / HTML escaping
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

// Экранирование для атрибутов и JS-строк / Escaping for attributes and JS strings
$attr = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

// Безопасный URL / A safe URL
$url = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

// CSRF-поле: штатная функция ядра либо скрытое поле с тем же именем
// The CSRF field: the native core helper or a hidden input with the same name
$csrfField = static function (): string {
    if (function_exists('csrfTokenField')) {
        return (string) csrfTokenField();
    }

    // Резерв: имя поля совпадает с тем, что проверяет store.php
    // Fallback: the field name matches the one checked by store.php
    $token = $_SESSION['csrf_token'] ?? ($_SESSION['csrfToken'] ?? '');

    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars((string) $token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" />';
};

// Человекочитаемое время / A human-readable time
$formatTime = static function (string $value): string {
    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }

    return date('d.m.Y H:i', $timestamp);
};

// Значения счётчиков / Counter values
$counters = [
    'total'     => (int) ($storeCounters['total'] ?? 0),
    'installed' => (int) ($storeCounters['installed'] ?? 0),
    'update'    => (int) ($storeCounters['update'] ?? 0),
    'new'       => (int) ($storeCounters['new'] ?? 0),
];

// Метаданные каталога / Catalog metadata
$catalogSource  = (string) ($storeCatalogMeta['source'] ?? 'empty');
$catalogFetched = $formatTime((string) ($storeCatalogMeta['fetched_at'] ?? ''));
$catalogCount   = (int) ($storeCatalogMeta['count'] ?? count($storeRows));
$catalogWarning = (string) ($storeCatalogWarning ?? '');

// Типы элементов для фильтра / Element types for the filter
$typeLabels = [
    'snippet'  => $t('type_snippet', 'Сниппет / Snippet'),
    'plugin'   => $t('type_plugin', 'Плагин / Plugin'),
    'module'   => $t('type_module', 'Модуль / Module'),
    'template' => $t('type_template', 'Шаблон / Template'),
    'chunk'    => $t('type_chunk', 'Чанк / Chunk'),
    'tv'       => $t('type_tv', 'TV-параметр / Template variable'),
];

// Статусы для фильтра / Statuses for the filter
$statusLabels = [
    'installed' => $t('status_installed', 'Установлено / Installed'),
    'update'    => $t('status_update', 'Доступно обновление / Update available'),
    'new'       => $t('status_new', 'Не установлено / Not installed'),
];

// Наборы типов и статусов, реально присутствующие в списке
// The type and status sets actually present in the list
$presentTypes    = [];
$presentStatuses = [];
foreach ($storeRows as $row) {
    $rowType = (string) ($row['type'] ?? '');
    if ($rowType !== '') {
        $presentTypes[$rowType] = true;
    }
    $rowStatus = (string) ($row['status'] ?? '');
    if ($rowStatus !== '') {
        $presentStatuses[$rowStatus] = true;
    }
}

// URL источника каталога без параметров / The catalog source URL without query parameters
$catalogHost = '';
if (!empty($storeCatalogMeta['url'])) {
    $parts = @parse_url((string) $storeCatalogMeta['url']);
    if (is_array($parts) && !empty($parts['host'])) {
        $catalogHost = (string) $parts['host'];
    }
}

// Путь к статике модуля / The module static assets path
$assetsBase = defined('MODX_SITE_URL')
    ? rtrim((string) MODX_SITE_URL, '/') . '/assets/modules/store/assets/'
    : 'assets/modules/store/assets/';
?>
<div class="sectionBody">
    <h1 class="pagetitle"><?= $e($t('module_title', 'VoloLution Store')) ?></h1>
    <p class="store-subtitle"><?= $e($t('module_subtitle', '')) ?></p>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Flash-сообщения / Flash messages                                       ?>
    <?php // ------------------------------------------------------------------ ?>
    <?php if (!empty($storeFlashes)): ?>
        <?php foreach ($storeFlashes as $flash): ?>
            <?php
            // Класс сообщения по типу / The message class by type
            $flashType = (string) ($flash['type'] ?? 'info');
            $flashClass = match ($flashType) {
                'success' => 'alert alert-success',
                'error'   => 'alert alert-error',
                'warning' => 'alert alert-warning',
                default   => 'alert alert-info',
            };
            ?>
            <div class="<?= $e($flashClass) ?>"><?= $e((string) ($flash['text'] ?? '')) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Предупреждение о работе из кэша / A warning when served from the cache ?>
    <?php // ------------------------------------------------------------------ ?>
    <?php if ($catalogWarning !== ''): ?>
        <div class="alert alert-warning"><?= $e($catalogWarning) ?></div>
    <?php endif; ?>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Панель каталога: источник, время, счётчики / Catalog panel          ?>
    <?php // ------------------------------------------------------------------ ?>
    <div class="store-toolbar">
        <table class="store-meta" cellpadding="0" cellspacing="0">
            <tr>
                <td class="store-meta-label"><?= $e($t('catalog_source', 'Источник каталога / Catalog source')) ?>:</td>
                <td class="store-meta-value">
                    <?php if ($catalogHost !== ''): ?>
                        <span title="<?= $attr((string) ($storeCatalogMeta['url'] ?? '')) ?>"><?= $e($catalogHost) ?></span>
                    <?php else: ?>
                        <?= $e($t('label_unavailable', 'Недоступно / Unavailable')) ?>
                    <?php endif; ?>
                </td>
                <td class="store-meta-label"><?= $e($t('catalog_count', 'Пакетов в каталоге / Packages in the catalog')) ?>:</td>
                <td class="store-meta-value"><?= $e((string) $catalogCount) ?></td>
                <?php if ($catalogFetched !== ''): ?>
                    <td class="store-meta-label">
                        <?= $e($t(
                            $catalogSource === 'network' ? 'catalog_fetched' : 'catalog_cached',
                            'Каталог обновлён / Catalog refreshed'
                        )) ?>:
                    </td>
                    <td class="store-meta-value"><?= $e($catalogFetched) ?></td>
                <?php endif; ?>
            </tr>
        </table>

        <?php // Обновление каталога — только POST с CSRF / A catalog refresh is POST + CSRF only ?>
        <form method="post" action="<?= $url($storeModuleUrl) ?>" class="store-inline-form">
            <?= $csrfField() ?>
            <input type="hidden" name="action" value="refresh_catalog" />
            <button type="submit" class="btn"><?= $e($t('btn_refresh', 'Обновить каталог / Refresh catalog')) ?></button>
        </form>
    </div>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Фильтры списка (клиентская фильтрация) / List filters (client side) ?>
    <?php // ------------------------------------------------------------------ ?>
    <div class="store-filters" id="store-filters">
        <label class="store-filter">
            <span><?= $e($t('filter_search', 'Поиск / Search')) ?></span>
            <input type="search"
                   id="store-filter-search"
                   class="store-input"
                   placeholder="<?= $attr($t('filter_search_placeholder', 'Название, идентификатор или автор / Title, identifier or author')) ?>"
                   autocomplete="off" />
        </label>

        <label class="store-filter">
            <span><?= $e($t('filter_type', 'Тип / Type')) ?></span>
            <select id="store-filter-type" class="store-input">
                <option value=""><?= $e($t('filter_type_all', 'Все типы / All types')) ?></option>
                <?php foreach ($typeLabels as $typeKey => $typeLabel): ?>
                    <?php if (!isset($presentTypes[$typeKey])) { continue; } ?>
                    <option value="<?= $attr($typeKey) ?>"><?= $e($typeLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="store-filter">
            <span><?= $e($t('filter_status', 'Статус / Status')) ?></span>
            <select id="store-filter-status" class="store-input">
                <option value=""><?= $e($t('filter_status_all', 'Все статусы / All statuses')) ?></option>
                <?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
                    <?php if (!isset($presentStatuses[$statusKey])) { continue; } ?>
                    <option value="<?= $attr($statusKey) ?>"><?= $e($statusLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <span class="store-filter-found">
            <?= $e($t('filter_found', 'Найдено / Found')) ?>:
            <strong id="store-filter-count"><?= $e((string) $counters['total']) ?></strong>
        </span>

        <button type="button" class="btn" id="store-filter-reset">
            <?= $e($t('btn_filter_reset', 'Сбросить фильтры / Reset filters')) ?>
        </button>
    </div>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Таблица пакетов / The package table                                    ?>
    <?php // ------------------------------------------------------------------ ?>
    <?php if ($storeRows === []): ?>
        <div class="alert alert-info">
            <?= $e($catalogSource === 'empty'
                ? $t('catalog_unavailable', 'Каталог пакетов недоступен / The package catalog is unavailable')
                : $t('msg_empty_catalog', 'Каталог пакетов пуст / The package catalog is empty')) ?>
        </div>
    <?php else: ?>
        <table class="store-table" cellpadding="0" cellspacing="0" id="store-list">
            <thead>
                <tr>
                    <th class="store-col-package"><?= $e($t('col_package', 'Пакет / Package')) ?></th>
                    <th class="store-col-type"><?= $e($t('col_type', 'Тип / Type')) ?></th>
                    <th class="store-col-version"><?= $e($t('col_version', 'Версия / Version')) ?></th>
                    <th class="store-col-installed"><?= $e($t('col_installed', 'Установлено / Installed')) ?></th>
                    <th class="store-col-status"><?= $e($t('col_status', 'Статус / Status')) ?></th>
                    <th class="store-col-date"><?= $e($t('col_date', 'Обновлён / Updated')) ?></th>
                    <th class="store-col-actions"><?= $e($t('col_actions', 'Действия / Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($storeRows as $row): ?>
                    <?php
                    // Значения строки / Row values
                    $rowId       = (string) ($row['id'] ?? '');
                    $rowStatus   = (string) ($row['status'] ?? 'new');
                    $rowType     = (string) ($row['type'] ?? '');
                    $rowVersion  = (string) ($row['version'] ?? '');
                    $installedV  = (string) ($row['installed_version'] ?? '');
                    $rowAuthor   = (string) ($row['author'] ?? '');
                    $rowDate     = (string) ($row['date'] ?? '');
                    $rowTitle    = (string) ($row['title'] ?? $rowId);

                    // Подпись типа / The type label
                    $typeLabel = $typeLabels[$rowType] ?? ($rowType !== '' ? $rowType : $t('type_unknown', 'Не определён / Unknown'));

                    // Класс бейджа статуса / The status badge class
                    $badgeClass = match ($rowStatus) {
                        'update'    => 'store-badge store-badge-update',
                        'installed' => 'store-badge store-badge-installed',
                        default     => 'store-badge store-badge-new',
                    };

                    // Действие и подпись кнопки / The action and the button label.
                    // Текст подтверждения ($confirmText) больше не нужен: блокирующий
                    // confirm() убран, кнопка отправляет POST сразу.
                    // The confirmation text ($confirmText) is no longer needed: the
                    // blocking confirm() is gone, the button POSTs immediately.
                    if ($rowStatus === 'update') {
                        $actionValue = 'reinstall';
                        $actionLabel = $t('btn_update', 'Обновить / Update');
                        $actionClass = 'btn btn-success';
                    } elseif ($rowStatus === 'installed') {
                        $actionValue = 'reinstall';
                        $actionLabel = $t('btn_reinstall', 'Переустановить / Reinstall');
                        $actionClass = 'btn';
                    } else {
                        $actionValue = 'install';
                        $actionLabel = $t('btn_install', 'Установить / Install');
                        $actionClass = 'btn btn-success';
                    }

                    // Строка поиска для фильтра / The search string for the filter
                    $searchIndex = mb_strtolower(
                        $rowTitle . ' ' . $rowId . ' ' . $rowAuthor . ' '
                        . (string) ($row['name_in_modx'] ?? '') . ' '
                        . (string) ($row['description'] ?? ''),
                        'UTF-8'
                    );
                    ?>
                    <tr class="store-row"
                        data-status="<?= $attr($rowStatus) ?>"
                        data-type="<?= $attr($rowType) ?>"
                        data-search="<?= $attr($searchIndex) ?>">
                        <td class="store-cell-package">
                            <div class="store-package-title"><?= $e($rowTitle) ?></div>
                            <div class="store-package-id"><?= $e($rowId) ?><?php if ($rowAuthor !== ''): ?> · <?= $e($rowAuthor) ?><?php endif; ?></div>
                            <?php if (!empty($row['description'])): ?>
                                <div class="store-package-desc"><?= $e((string) $row['description']) ?></div>
                            <?php endif; ?>

                            <?php // Подробности пакета / Package details ?>
                            <details class="store-details">
                                <summary><?= $e($t('btn_details', 'Подробнее / Details')) ?></summary>
                                <table class="store-details-table" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td><?= $e($t('details_installed_version', 'Установленная версия / Installed version')) ?></td>
                                        <td><?= $e($installedV !== '' ? $installedV : $t('label_none', '—')) ?></td>
                                    </tr>
                                    <tr>
                                        <td><?= $e($t('details_installed_at', 'Дата установки / Installation date')) ?></td>
                                        <td><?= $e($formatTime((string) ($row['installed_at'] ?? '')) ?: $t('label_none', '—')) ?></td>
                                    </tr>
                                    <tr>
                                        <td><?= $e($t('details_source', 'Источник / Source')) ?></td>
                                        <td>
                                            <?php
                                            // Подпись источника установки / The installation source label
                                            $sourceValue = (string) ($row['installed_source'] ?? '');
                                            echo $e(match ($sourceValue) {
                                                'catalog' => $t('source_catalog', 'Каталог / Catalog'),
                                                'local'   => $t('source_local', 'Локальный ZIP / Local ZIP'),
                                                default   => $t('label_none', '—'),
                                            });
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><?= $e($t('details_type', 'Тип элемента / Element type')) ?></td>
                                        <td><?= $e($typeLabel) ?></td>
                                    </tr>
                                    <tr>
                                        <td><?= $e($t('details_name_in_modx', 'Имя в системе / System name')) ?></td>
                                        <td><?= $e((string) ($row['name_in_modx'] ?? $rowId)) ?></td>
                                    </tr>
                                    <tr>
                                        <td><?= $e($t('details_catalog_status', 'Статус в каталоге / Catalog status')) ?></td>
                                        <td><?= $e((string) ($row['catalog_status'] ?? '') !== '' ? (string) $row['catalog_status'] : $t('label_none', '—')) ?></td>
                                    </tr>
                                    <?php if (!empty($row['patched'])): ?>
                                        <tr>
                                            <td><?= $e($t('details_patched', 'Пропатчен для VoloLution / Patched for VoloLution')) ?></td>
                                            <td><?= $e($t('label_yes', 'Да / Yes')) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </table>
                            </details>
                        </td>

                        <td class="store-cell-type"><?= $e($typeLabel) ?></td>

                        <td class="store-cell-version"><?= $e($rowVersion !== '' ? $rowVersion : $t('label_none', '—')) ?></td>

                        <td class="store-cell-installed">
                            <?= $e($installedV !== '' ? $installedV : $t('label_none', '—')) ?>
                        </td>

                        <td class="store-cell-status">
                            <span class="<?= $e($badgeClass) ?>">
                                <?= $e($statusLabels[$rowStatus] ?? $rowStatus) ?>
                            </span>
                        </td>

                        <td class="store-cell-date"><?= $e($rowDate !== '' ? $rowDate : $t('label_none', '—')) ?></td>

                                                <td class="store-cell-actions">
                            <div class="store-actions-group">
                                <form method="post"
                                      action="<?= $url($storeModuleUrl) ?>"
                                      class="store-action-form">
                                    <?= $csrfField() ?>
                                    <input type="hidden" name="action" value="<?= $attr($actionValue) ?>" />
                                    <input type="hidden" name="package_id" value="<?= $attr($rowId) ?>" />
                                    <button type="submit" class="<?= $e($actionClass) ?>"><?= $e($actionLabel) ?></button>
                                </form>

                                <?php // Сброс записи из реестра, если пакет отмечен как установленный ?>
                                <?php // Clear the registry entry when the package is marked as installed ?>
                                <?php if ($rowStatus !== 'new'): ?>
                                    <form method="post"
                                          action="<?= $url($storeModuleUrl) ?>"
                                          class="store-action-form">
                                        <?= $csrfField() ?>
                                        <input type="hidden" name="action" value="forget" />
                                        <input type="hidden" name="package_id" value="<?= $attr($rowId) ?>" />
                                        <button type="submit"
                                                class="btn"
                                                title="<?= $attr($t('btn_forget_title', 'Убрать отметку об установке из реестра Store / Remove installed mark from Store registry')) ?>">
                                            <?= $e($t('btn_forget', 'Сбросить / Forget')) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php // Строка «ничего не найдено» для JS-фильтра / The "nothing found" row for the JS filter ?>
        <div class="alert alert-info store-empty-filter" id="store-empty-filter" hidden>
            <?= $e($t('msg_nothing_found', 'По заданным условиям пакеты не найдены / No packages match the given conditions')) ?>
        </div>
    <?php endif; ?>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Счётчики под списком / Counters below the list                         ?>
    <?php // ------------------------------------------------------------------ ?>
    <div class="store-counters">
        <span class="store-counter">
            <strong><?= $e($t('counter_total', 'Всего / Total')) ?>:</strong> <?= $e((string) $counters['total']) ?>
        </span>
        <span class="store-counter">
            <strong><?= $e($t('counter_installed', 'Установлено / Installed')) ?>:</strong> <?= $e((string) $counters['installed']) ?>
        </span>
        <span class="store-counter">
            <strong><?= $e($t('counter_update', 'Доступно обновлений / Updates available')) ?>:</strong> <?= $e((string) $counters['update']) ?>
        </span>
        <span class="store-counter">
            <strong><?= $e($t('counter_new', 'Не установлено / Not installed')) ?>:</strong> <?= $e((string) $counters['new']) ?>
        </span>
    </div>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Установка из локального ZIP / Installation from a local ZIP          ?>
    <?php // ------------------------------------------------------------------ ?>
    <fieldset class="store-upload">
        <legend><?= $e($t('upload_legend', 'Установка из локального ZIP / Install from a local ZIP')) ?></legend>

        <?php // onsubmit="return confirm(...)" УДАЛЁН по той же причине: фрейм main ?>
        <?php // блокирует window.confirm(), форма не отправлялась.                   ?>
        <?php // The onsubmit="return confirm(...)" is REMOVED for the same reason:  ?>
        <?php // the "main" frame blocks window.confirm() and the form never posted.  ?>
        <form method="post"
              action="<?= $url($storeModuleUrl) ?>"
              enctype="multipart/form-data"
              class="store-upload-form">
            <?= $csrfField() ?>
            <input type="hidden" name="action" value="upload" />

            <p class="store-upload-hint"><?= $e($t('upload_hint', 'В корне архива ожидаются каталоги assets/ и install/. / The archive root should contain assets/ and install/.')) ?></p>

            <label class="store-upload-field">
                <span><?= $e($t('upload_file', 'Файл пакета / Package file')) ?></span>
                <input type="file" name="package" accept=".zip,application/zip" required />
            </label>

            <p class="store-upload-limit">
                <?= $e($t('upload_limit', 'Максимальный размер архива / Maximum archive size')) ?>:
                <strong><?= $e((string) round(((int) ($storeConfig['package']['max_zip_bytes'] ?? 67108864)) / 1048576)) ?> MB</strong>
            </p>

            <button type="submit" class="btn btn-success">
                <?= $e($t('upload_submit', 'Загрузить и установить / Upload and install')) ?>
            </button>
        </form>

        <p class="store-upload-hint"><?= $e($t('hint_clear_cache', 'После установки кэш CMS очищается автоматически. / The CMS cache is purged automatically after installation.')) ?></p>
    </fieldset>

    <?php // ------------------------------------------------------------------ ?>
    <?php // Подвал / The footer                                                   ?>
    <?php // ------------------------------------------------------------------ ?>
    <div class="store-footer">
        <?= $e($t('module_version', 'Версия модуля / Module version')) ?>:
        <?= $e((string) ($storeConfig['version'] ?? '')) ?>
    </div>
</div>

<?php // ---------------------------------------------------------------------- ?>
<?php // Стили модуля: только дополнения к админке, без фреймворков            ?>
<?php // Module styles: manager additions only, no frameworks                  ?>
<?php // ---------------------------------------------------------------------- ?>
<style>
    /* Подзаголовок модуля / Module subtitle */
    .store-subtitle {
        margin: 0 0 12px;
        color: #666;
        font-size: 12px;
    }

    /* Панель каталога / The catalog toolbar */
    .store-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        padding: 8px 0 12px;
        border-bottom: 1px solid #ddd;
        margin-bottom: 12px;
    }

    /* Таблица метаданных каталога / The catalog metadata table */
    .store-meta {
        border-collapse: collapse;
        font-size: 12px;
    }

    .store-meta td {
        padding: 2px 8px 2px 0;
        vertical-align: top;
    }

    .store-meta-label {
        color: #777;
        white-space: nowrap;
    }

    .store-meta-value {
        color: #222;
        font-weight: bold;
    }

    /* Встроенная форма в панели / The inline form inside the toolbar */
    .store-inline-form {
        margin: 0;
    }

    /* Блок фильтров / The filter block */
    .store-filters {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
        padding: 8px 0 12px;
    }

    .store-filter {
        display: flex;
        flex-direction: column;
        gap: 2px;
        font-size: 12px;
        color: #555;
    }

    .store-input {
        min-width: 180px;
        padding: 3px 5px;
        border: 1px solid #ccc;
        background: #fff;
        font-size: 12px;
    }

    .store-filter-found {
        font-size: 12px;
        color: #555;
        padding-bottom: 4px;
    }

    /* Основная таблица пакетов / The main package table */
    .store-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        background: #fff;
        border: 1px solid #ddd;
    }

    .store-table th {
        text-align: left;
        padding: 6px 8px;
        background: #f0f0f0;
        border-bottom: 1px solid #ddd;
        white-space: nowrap;
        font-weight: bold;
    }

    .store-table td {
        padding: 6px 8px;
        border-bottom: 1px solid #eee;
        vertical-align: top;
    }

    /* Скрытая фильтром строка / A row hidden by the filter */
    .store-row.is-hidden {
        display: none;
    }

    /* Название и идентификатор пакета / The package title and identifier */
    .store-package-title {
        font-weight: bold;
        color: #222;
    }

    .store-package-id {
        color: #888;
        font-size: 11px;
        margin-top: 2px;
    }

    .store-package-desc {
        color: #555;
        margin-top: 4px;
        max-width: 520px;
    }

    /* Бейджи статуса / The status badges */
    .store-badge {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 2px;
        font-size: 11px;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .store-badge-installed {
        background: #eef7ee;
        border-color: #bfd8bf;
        color: #2e6b2e;
    }

    .store-badge-update {
        background: #fff6e0;
        border-color: #e6c98a;
        color: #8a5a00;
    }

    .store-badge-new {
        background: #f2f2f2;
        border-color: #d5d5d5;
        color: #555;
    }

    /* Форма действия в строке / The row action form */
    .store-action-form {
        margin: 0;
    }
	
    /* Группа кнопок действий в строке / Action buttons group in a row */
    .store-actions-group {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: center;
    }
	
    /* Подробности пакета / The package details block */
    .store-details {
        margin-top: 6px;
    }

    .store-details summary {
        cursor: pointer;
        color: #3a6ea5;
        font-size: 11px;
    }

    .store-details-table {
        border-collapse: collapse;
        margin-top: 4px;
        font-size: 11px;
    }

    .store-details-table td {
        padding: 2px 10px 2px 0;
        border: 0;
        color: #555;
    }

    .store-details-table td:first-child {
        color: #888;
        white-space: nowrap;
    }

    /* Счётчики / The counters */
    .store-counters {
        display: flex;
        gap: 18px;
        flex-wrap: wrap;
        padding: 10px 0;
        font-size: 12px;
        color: #555;
    }

    /* Блок загрузки ZIP / The ZIP upload block */
    .store-upload {
        margin-top: 14px;
        padding: 10px 12px;
        border: 1px solid #ddd;
        background: #fafafa;
    }

    .store-upload legend {
        font-weight: bold;
        font-size: 12px;
        padding: 0 4px;
    }

    .store-upload-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        font-size: 12px;
        margin-bottom: 8px;
    }

    .store-upload-hint {
        font-size: 11px;
        color: #777;
        margin: 0 0 8px;
    }

    .store-upload-limit {
        font-size: 11px;
        color: #777;
        margin: 0 0 8px;
    }

    /* Подвал / The footer */
    .store-footer {
        margin-top: 14px;
        padding-top: 8px;
        border-top: 1px solid #eee;
        font-size: 11px;
        color: #999;
    }
</style>

<?php // ---------------------------------------------------------------------- ?>
<?php // Минимальный JS-фильтр; файл подключается как модуль, но работает       ?>
<?php // и при отсутствии js/store-filter.js за счёт встроенной копии.          ?>
<?php // The minimal JS filter; the file is loaded as a module but the inline   ?>
<?php // copy keeps working when js/store-filter.js is missing.                 ?>
<?php // ---------------------------------------------------------------------- ?>
<script>
(function () {
    'use strict';

    // Элементы фильтра / The filter elements
    var searchInput = document.getElementById('store-filter-search');
    var typeSelect  = document.getElementById('store-filter-type');
    var statusSelect = document.getElementById('store-filter-status');
    var resetButton = document.getElementById('store-filter-reset');
    var countLabel  = document.getElementById('store-filter-count');
    var emptyNotice = document.getElementById('store-empty-filter');
    var list        = document.getElementById('store-list');

    // Списка нет — фильтровать нечего / No list — nothing to filter
    if (!list) {
        return;
    }

    // Строки таблицы / The table rows
    var rows = Array.prototype.slice.call(list.querySelectorAll('tbody tr.store-row'));

    // Нормализация строки поиска / Search string normalisation
    function normalise(value) {
        return (value || '').toString().toLowerCase().trim();
    }

    // Применить фильтр / Apply the filter
    function applyFilter() {
        var needle = normalise(searchInput ? searchInput.value : '');
        var type   = normalise(typeSelect ? typeSelect.value : '');
        var status = normalise(statusSelect ? statusSelect.value : '');
        var visible = 0;

        rows.forEach(function (row) {
            var rowSearch = normalise(row.getAttribute('data-search'));
            var rowType   = normalise(row.getAttribute('data-type'));
            var rowStatus = normalise(row.getAttribute('data-status'));

            var matches = true;

            if (needle !== '' && rowSearch.indexOf(needle) === -1) {
                matches = false;
            }
            if (matches && type !== '' && rowType !== type) {
                matches = false;
            }
            if (matches && status !== '' && rowStatus !== status) {
                matches = false;
            }

            if (matches) {
                row.classList.remove('is-hidden');
                visible++;
            } else {
                row.classList.add('is-hidden');
            }
        });

        // Счётчик найденного / The found counter
        if (countLabel) {
            countLabel.textContent = String(visible);
        }

        // Сообщение о пустом результате / The empty result notice
        if (emptyNotice) {
            if (visible === 0) {
                emptyNotice.removeAttribute('hidden');
            } else {
                emptyNotice.setAttribute('hidden', 'hidden');
            }
        }
    }

    // Сброс фильтров / Reset the filters
    function resetFilter() {
        if (searchInput) { searchInput.value = ''; }
        if (typeSelect) { typeSelect.value = ''; }
        if (statusSelect) { statusSelect.value = ''; }
        applyFilter();
    }

    // Обработчики / The handlers
    if (searchInput) { searchInput.addEventListener('input', applyFilter); }
    if (typeSelect) { typeSelect.addEventListener('change', applyFilter); }
    if (statusSelect) { statusSelect.addEventListener('change', applyFilter); }
    if (resetButton) { resetButton.addEventListener('click', resetFilter); }

    // Первичный расчёт / The initial pass
    applyFilter();
})();
</script>