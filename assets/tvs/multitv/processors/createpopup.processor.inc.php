<?php
/**
 * multiTV — процессор создания всплывающей формы кнопки / Create popup processor.
 *
 * @category    processor
 * @version     2.0.16
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

$config = isset($_POST['config']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['config']) : '';
$group  = isset($_POST['group']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['group']) : '';
$button = isset($_POST['button']) ? (string) preg_replace('/[^a-zA-Z0-9_-]+/', '', (string) $_POST['button']) : '';

$btnDef = $settings['buttons'][$group]['buttons'][$button] ?? null;
$form   = is_array($btnDef) && isset($btnDef['form']) && is_array($btnDef['form']) ? $btnDef['form'] : null;

if ($form !== null) {
    $buttoncaption = (string) ($btnDef['caption'] ?? $button);
    $icon          = (string) ($btnDef['icon'] ?? '');
    $radioTabs     = !empty($settings['configuration']['radioTabs']);
    $fieldsDef     = (array) ($settings['fields'] ?? []);

    $tabs     = [];
    $tabPages = [];
    foreach ($form as $key => $tab) {
        $tvElements = [];
        $tabContent = (array) ($tab['content'] ?? []);

        foreach ($tabContent as $fieldname => $tv) {
            $fieldDef = is_array($fieldsDef[$fieldname] ?? null) ? $fieldsDef[$fieldname] : [];
            $type     = (string) ($fieldDef['type'] ?? 'text');
            $elements = (string) ($fieldDef['elements'] ?? '');
            $default  = (string) ($fieldDef['default'] ?? '');
            $caption  = (is_array($tv) && isset($tv['caption']))
                ? (string) $tv['caption']
                : (string) ($fieldDef['caption'] ?? $fieldname);

            if ($type === 'thumb') {
                $tvElements[] = '<div class="mtvThumb" id="' . $button . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
            } else {
                $tvElements[] = '<label for="' . $button . $fieldname . '_mtv">' . $caption . '</label>' .
                    str_replace('[+tvid+]', $button, $multiTV->renderMultiTVFormElement($type, (string) $fieldname, $elements, (string) $fieldname, $default));
            }
        }

        $tabplaceholder = [
            'id'      => $radioTabs ? $button . 'tab_radio_' . (string) ($tab['value'] ?? $key) : $button . 'tab_' . $key,
            'tvid'    => $button,
            'caption' => (string) ($tab['caption'] ?? ''),
            'value'   => (string) ($tab['value'] ?? ''),
            'content' => implode("\r\n", $tvElements),
            'radio'   => $radioTabs ? '1' : '0',
        ];
        $formTabTemplate = !$radioTabs ? 'editFormTab' : 'editFormTabRadio';
        $tabs[]          = $multiTV->renderTemplate($formTabTemplate, $tabplaceholder);
        $tabPages[]      = $multiTV->renderTemplate('editFormTabpage', $tabplaceholder);
    }

    $placeholder = [
        'tabs'     => implode("\r\n", $tabs),
        'tvid'     => $button,
        'tabpages' => implode("\r\n", $tabPages),
    ];

    $mgrTheme = (string) ($modx->config['manager_theme'] ?? 'default');
    $editForm = '<div class="tveditform"><form id="' . $button . 'form">' .
        '<h2>' . $buttoncaption . '</h2>' .
        str_replace(
            ['<img src="" border="0" alt="No date" />'],
            ['<img src="media/style/' . $mgrTheme . '/images/icons/cal_nodate.gif" border="0" alt="No date" />'],
            $multiTV->renderTemplate('editForm', $placeholder)
        ) .
        '<ul class="actionButtons buttons">' .
        '<li><a class="' . $button . '" href="#"><img alt="' . $buttoncaption . '" src="../' . MTV_PATH . 'css/images/' . $icon . '"> ' . $buttoncaption . '</a></li>' .
        '<li><a class="cancel" href="#"><img alt="Abbrechen" src="../' . MTV_PATH . 'css/images/cancel.png"> Abbrechen</a></li>' .
        '</ul></form></div>';

    $answer['error'] = false;
    $answer['msg']   = $editForm;
    return;
}
