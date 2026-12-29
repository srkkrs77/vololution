<?php
/**
 * multiTV — основной класс дополнения / Core add-on class.
 *
 * Адаптировано для Evolution CMS / VoloLution CMS и PHP 8.5+.
 * Adapted for Evolution CMS / VoloLution CMS and PHP 8.5+.
 *
 * @category    classfile
 * @license     http://gnu.org GNU Public License (GPL)
 * @author      Jako (thomas.jakobi@partout.info)
 */

declare(strict_types=1);

if (!function_exists('renderFormElement')) {
    require_once MODX_MANAGER_PATH . 'includes/tmplvars.inc.php';
}
if (!function_exists('ProcessTVCommand')) {
    require_once MODX_MANAGER_PATH . 'includes/tmplvars.commands.inc.php';
}
if (!class_exists('newChunkie')) {
    require_once MTV_BASE_PATH . 'includes/newchunkie.class.php';
}
if (!class_exists('Pagination')) {
    require_once MTV_BASE_PATH . 'includes/pagination.class.php';
}

class multiTV
{
    /** @var string Имя TV / TV name */
    public $tvName = '';

    /** @var int|string ID TV / TV ID */
    public $tvID = 0;

    /** @var string Заголовок TV / TV caption */
    public $tvCaption = '';

    /** @var string Описание TV / TV description */
    public $tvDescription = '';

    /** @var string Значение по умолчанию / Default value */
    public $tvDefault = '';

    /** @var string Текущее значение TV / Current TV value */
    public $tvValue = '';

    /** @var string Ключ конфигурации шаблонов / Templates config key */
    public $tvTemplates = '';

    /** @var string Режим отображения / Display mode */
    public $display = '';

    /** @var array<int, string> Имена полей / Field names */
    public $fieldnames = [];

    /** @var array<int, array<string, mixed>> Колонки таблицы / Table columns */
    public $fieldcolumns = [];

    /** @var array<string, mixed> Вкладки формы редактирования / Edit form tabs */
    public $fieldform = [];

    /** @var array<int, string> Типы полей / Field types */
    public $fieldtypes = [];

    /** @var array<int, string> Заголовки полей / Field titles */
    public $fieldtitles = [];

    /** @var array<string, array<string, mixed>> Описания полей / Field definitions */
    public $fields = [];

    /** @var array<int, string> Поля визуального редактора / Rich-text fields */
    public $fieldsrte = [];

    /** @var array<string, mixed> Кнопки модуля / Module buttons */
    public $modulebuttons = [];

    /** @var array<string, string> Шаблоны вывода / Output templates */
    public $templates = [];

    /** @var array<string, string> Языковой массив / Language strings */
    public $language = [];

    /** @var array<string, mixed> Конфигурация multiTV / multiTV configuration */
    public $configuration = [];

    /** @var string Поле сортировки / Sort key */
    public $sortkey = '';

    /** @var string Направление сортировки / Sort direction */
    public $sortdir = '';

    /** @var string Тип сортировки / Sort type */
    public $sorttype = '';

    /** @var array<string, string> Информация о CMS / CMS info */
    public $cmsinfo = [];

    /** @var array<string, mixed> Опции экземпляра / Instance options */
    public $options = [];

    /** @var object Экземпляр MODX / MODX instance */
    private $modx;

    /** @var array<string, mixed> Параметры вызова / Snippet call params */
    public $params = [];

    /** @var array<string, mixed> Хранилище для prepare-функций / Store for prepare functions */
    private array $_prepareStore = [];

    /** @var array<int, mixed> Функции подготовки строк / Row prepare functions */
    private array $_prepareFunctions = [];

    /** @var array<int, mixed> Функции подготовки обёртки / Wrapper prepare functions */
    private array $_prepareWrapFunctions = [];

    /**
     * Конструктор / Constructor.
     *
     * @param object               $modx    Экземпляр MODX / MODX instance
     * @param array<string, mixed> $options Параметры инициализации / Initialization options
     */
    public function __construct(&$modx, array $options)
    {
        $this->modx = &$modx;

        $this->language              = $this->loadLanguage((string) ($this->modx->config['manager_language'] ?? 'english'));
        $this->options               = $options;
        $this->options['modulename'] = $this->options['modulename'] ?? ($this->language['modulename'] ?? 'multiTV');

        $version    = $this->modx->getVersionData();
        $cmsBranch  = (string) ($version['branch'] ?? 'Evolution CMS');
        $cmsVersion = (string) ($version['version'] ?? '1.4.37');

        switch ($cmsBranch) {
            case 'ClipperCMS':
                $this->cmsinfo['clipper']   = 'Clipper';
                $this->cmsinfo['kcfinder']  = version_compare($cmsVersion, '1.1', '>') ? 'true' : 'false';
                $this->cmsinfo['thumbsdir'] = 'thumbs/';
                $this->cmsinfo['seturl']    = version_compare($cmsVersion, '1.2.0', '>') ? '' : 'old';
                break;

            case 'BolmerCMS':
                $this->cmsinfo['clipper']   = '';
                $this->cmsinfo['kcfinder']  = 'true';
                $this->cmsinfo['thumbsdir'] = !empty($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
                $this->cmsinfo['seturl']    = '';
                break;

            case 'Evolution':
            case 'Evolution CMS':
            default:
                $this->cmsinfo['clipper']   = '';
                $this->cmsinfo['kcfinder']  = version_compare($cmsVersion, '1.0.10', '>') ? 'true' : 'false';
                $this->cmsinfo['thumbsdir'] = !empty($this->modx->config['thumbsDir']) ? $this->modx->config['thumbsDir'] . '/' : '';
                $this->cmsinfo['seturl']    = version_compare($cmsVersion, '1.0.12', '>') ? '' : 'old';
                break;
        }

        $type = (string) ($options['type'] ?? 'tv');
        switch ($type) {
            case 'module':
                break;

            case 'tv':
            default:
                $this->initTV((array) ($options['tvDefinitions'] ?? []));
                break;
        }
    }

    /**
     * Инициализация TV-параметра / Initialize TV definitions.
     *
     * @param  array<string, mixed> $tvDefinitions Описание TV / TV definitions
     * @return void
     */
    public function initTV(array $tvDefinitions): void
    {
        if (isset($tvDefinitions['name'])) {
            $this->tvName        = (string) $tvDefinitions['name'];
            $this->tvID          = $tvDefinitions['id'] ?? 0;
            $this->tvCaption     = (string) ($tvDefinitions['caption'] ?? '');
            $this->tvDescription = (string) ($tvDefinitions['description'] ?? '');
            $this->tvDefault     = (string) ($tvDefinitions['default_text'] ?? '');
            $this->tvTemplates   = 'templates' . (string) ($tvDefinitions['tpl_config'] ?? '');
        } else {
            $this->modx->messageQuit('No multiTV definitions set');
        }

        $settings = $this->loadSettings($this->tvName, 'config');
        $this->prepareSettings($settings);

        if (isset($tvDefinitions['value'])) {
            $this->prepareValue((string) $tvDefinitions['value']);
        }
    }

    /**
     * Запуск модуля multiTV / Run Module.
     *
     * @param  array<int, string> $moduleConfigs Список конфигураций модуля / Module config names
     * @return string
     */
    public function runModule(array $moduleConfigs): string
    {
        $action = (string) ($this->options['action'] ?? 'load');

        switch ($action) {
            case 'save_config':
                $newModuleConfigs = $_POST['moduleconfigs'] ?? $moduleConfigs;
                if (method_exists($this, 'uploadLocalPackages')) {
                    echo $this->uploadLocalPackages();
                }
                exit();

            case 'load':
            default:
                $moduleTabs     = [];
                $moduleTabheads = [];

                foreach ($moduleConfigs as $moduleConfig) {
                    $settings = $this->loadSettings($moduleConfig, 'moduleconfig');
                    $this->prepareSettings($settings);
                    $settings['name'] = $moduleConfig;

                    $chunkie = new newChunkie($this->modx, ['basepath' => (string) ($this->options['tvUrl'] ?? '')]);
                    $chunkie->setPlaceholder('lang', $this->language, 'module');
                    $chunkie->setPlaceholder('options', $this->options, 'module');
                    $chunkie->setPlaceholder('', $settings, 'module');

                    if (!empty($settings['buttons']) && is_array($settings['buttons'])) {
                        $this->generateButtonGroups($settings['name'], $settings['buttons']);
                        $buttons = [
                            'top'    => $this->displayButtonGroups($settings['name'], 'topleft') . "\n" . $this->displayButtonGroups($settings['name'], 'topright'),
                            'bottom' => $this->displayButtonGroups($settings['name'], 'bottomleft') . "\n" . $this->displayButtonGroups($settings['name'], 'bottomright'),
                        ];
                        $chunkie->setPlaceholder('buttons', $buttons, 'module');
                    }

                    $chunkie->setPlaceholder('content', $this->generateModuleTab($settings), 'module');

                    $chunkie->setTpl($chunkie->getTemplateChunk('@FILE templates/moduleTabhead.template.html'));
                    $chunkie->prepareTemplate('', [], 'module');
                    $moduleTabheads[] = $chunkie->process('module', "\r\n", false);

                    $chunkie->setTpl($chunkie->getTemplateChunk('@FILE templates/moduleTab.template.html'));
                    $chunkie->prepareTemplate('', [], 'module');
                    $moduleTabs[] = $chunkie->process('module', "\r\n", true);
                }

                if ($this->fieldsrte !== []) {
                    $richTextEditor = $this->modx->invokeEvent('OnRichTextEditorInit', [
                        'editor'   => $this->modx->config['which_editor'] ?? 'none',
                        'elements' => $this->fieldsrte,
                        'height'   => '200px',
                    ]);
                    $richTextEditor = is_array($richTextEditor) ? implode('', $richTextEditor) : '';
                } else {
                    $richTextEditor = '';
                }

                $chunkie = new newChunkie($this->modx, ['basepath' => (string) ($this->options['tvUrl'] ?? '')]);
                $chunkie->setPlaceholder('lang', $this->language, 'module');
                $chunkie->setPlaceholder('options', $this->options, 'module');
                $chunkie->setPlaceholder('moduleTabheads', implode("\n", $moduleTabheads), 'module');
                $chunkie->setPlaceholder('moduleTabs', implode("\n", $moduleTabs), 'module');

                $chunkie->setTpl($chunkie->getTemplateChunk('@FILE templates/module.template.html'));
                $chunkie->prepareTemplate('', [], 'module');

                $output = str_replace('</head>', $richTextEditor . '</head>', $chunkie->process('module'));
                break;
        }

        return $output;
    }

    /**
     * Найти путь к файлу конфигурации или шаблона / Return the include path of a config/template file.
     *
     * @param  string       $name      Имя файла / File name
     * @param  string       $type      Тип файла / File type
     * @param  string       $extension Расширение / File extension
     * @param  string       $folder    Подпапка / Subfolder
     * @return string|false
     */
    public function includeFile(string $name, string $type = 'config', string $extension = '.inc.php', string $folder = '')
    {
        $typeDir = (substr($type, -1) !== 'y') ? $type . 's/' : substr($type, 0, -1) . 'ies/';

        if ($folder === '') {
            $folder = MTV_BASE_PATH . $typeDir;
        } elseif (is_dir(MTV_BASE_PATH . $typeDir . $folder)) {
            $folder = MTV_BASE_PATH . $typeDir . $folder . '/';
        } else {
            $folder = MODX_BASE_PATH . $folder . '/';
        }

        $allowedConfigs = glob($folder . '*.' . $type . $extension);

        if (is_array($allowedConfigs) && $allowedConfigs !== []) {
            $configs = [];
            foreach ($allowedConfigs as $config) {
                $configs[] = preg_replace('=' . preg_quote($folder, '=') . '([^.]*)\.' . preg_quote($type . $extension, '=') . '=', '$1', $config);
            }

            if (in_array($name, $configs, true)) {
                $filePath = $folder . $name . '.' . $type . $extension;
            } elseif (is_file($folder . 'default.' . $type . $extension)) {
                $filePath = $folder . 'default.' . $type . $extension;
            } else {
                $filePath = false;
            }
        } else {
            $filePath = false;
        }

        return $filePath;
    }

    /**
     * Загрузить настройки из JSON или PHP-файла / Load setting file (php array or json).
     *
     * @param  string               $name         Имя конфигурации / Config name
     * @param  string               $type         Тип / Type
     * @param  bool                 $breakOnError Останавливать ли работу при отсутствии файла / Halt on missing file
     * @return array<string, mixed>
     */
    public function loadSettings(string $name, string $type, bool $breakOnError = true): array
    {
        $types    = (substr($type, -1) !== 'y') ? $type . 's' : substr($type, 0, -1) . 'ies';
        $settings = [];

        if ($includeFile = $this->includeFile($name, $type, '.json')) {
            $decoded  = json_decode((string) file_get_contents($includeFile), true);
            $settings = is_array($decoded) ? $decoded : [];
        } elseif ($includeFile = $this->includeFile($name, $type, '.inc.php')) {
            include $includeFile;
        } elseif ($breakOnError) {
            $this->modx->messageQuit($name . ' multiTV ' . $type . ' file "' . MTV_BASE_PATH . $types . '/' . $name . '.' . $type . '.inc.php" not found.');
        }

        return is_array($settings) ? $settings : [];
    }

    /**
     * Загрузить языковой файл / Load language file and return language array.
     *
     * @param  string                $name Имя языка / Language name
     * @return array<string, string>
     */
    public function loadLanguage(string $name): array
    {
        $language = [];
        $enFile   = $this->includeFile('english', 'language');
        if ($enFile !== false) {
            include $enFile;
        }
        if ($languageFile = $this->includeFile($name, 'language')) {
            include $languageFile;
        }
        if ($language === []) {
            $this->modx->messageQuit($name . ' and english multiTV language file "' . MTV_BASE_PATH . 'languages/' . $name . '.language.inc.php" not found.');
        }

        return $language;
    }

    /**
     * Загрузить HTML-шаблон / Load template file and return template string.
     *
     * @param  string $name Имя шаблона / Template name
     * @return string
     */
    public function loadTemplate(string $name): string
    {
        $template = '';
        if ($templateFile = $this->includeFile($name, 'template', '.html')) {
            $template = (string) file_get_contents($templateFile);
        } else {
            $this->modx->messageQuit($name . ' multiTV template file "' . MTV_BASE_PATH . 'templates/' . $name . '.template.html" not found.');
        }

        return $template;
    }

    /**
     * Подготовить настройки TV / Initialize customtv settings.
     *
     * @param  array<string, mixed> $settings Массив настроек / Settings array
     * @return void
     */
    public function prepareSettings(array $settings): void
    {
        $this->fields     = (array) ($settings['fields'] ?? []);
        $this->fieldnames = array_keys($this->fields);
        $this->fieldtypes = [];

        foreach ($this->fields as $field) {
            $this->fieldtypes[] = (string) ($field['type'] ?? 'text');
        }

        $this->fieldtitles  = [];
        $this->fieldcolumns = (array) ($settings['columns'] ?? []);
        $this->fieldform    = (array) ($settings['form'] ?? []);
        $this->templates    = (array) ($settings[$this->tvTemplates] ?? []);
        $this->display      = (string) ($settings['display'] ?? 'vertical');

        $cfg = (array) ($settings['configuration'] ?? []);

        $this->configuration['csvseparator'] = (string) ($cfg['csvseparator'] ?? ',');
        $this->configuration['enablePaste']  = (bool) ($cfg['enablePaste'] ?? true);
        $this->configuration['enableClear']  = (bool) ($cfg['enableClear'] ?? true);
        $this->configuration['hideHeader']   = (bool) ($cfg['hideHeader'] ?? false);
        $this->configuration['radioTabs']    = (bool) ($cfg['radioTabs'] ?? false);
        $this->configuration['sorting']      = (bool) ($cfg['sorting'] ?? false);
        $this->configuration['sortindex']    = (string) ($cfg['sortindex'] ?? '');

        $this->configuration['displayLength']     = isset($cfg['displayLength']) ? (int) $cfg['displayLength'] : 10;
        $this->configuration['displayLengthMenu'] = isset($cfg['displayLengthMenu'])
            ? array_map('intval', explode(',', (string) $cfg['displayLengthMenu']))
            :;

        if (!in_array($this->configuration['displayLength'], $this->configuration['displayLengthMenu'], true)) {
            array_unshift($this->configuration['displayLengthMenu'], $this->configuration['displayLength']);
        }
        if (!in_array(-1, $this->configuration['displayLengthMenu'], true)) {
            $this->configuration['displayLengthMenu'][] = -1;
        }

        $this->configuration['displayLengthMenutext'] = [];
        foreach ($this->configuration['displayLengthMenu'] as $displayLength) {
            $this->configuration['displayLengthMenutext'][] = ($displayLength !== -1) ? $displayLength : ($this->language['all'] ?? 'All');
        }

        $this->configuration['editBoxWidth'] = (string) ($cfg['editBoxWidth'] ?? '');
        $this->configuration['css']          = (!empty($cfg['css'])) ? explode(',', (string) $cfg['css']) : [];
        $this->configuration['scripts']      = (!empty($cfg['scripts'])) ? explode(',', (string) $cfg['scripts']) : [];

        $this->configuration['prepare']     = $settings['prepare'] ?? null;
        $this->configuration['prepareWrap'] = $settings['prepareWrap'] ?? null;
    }

    /**
     * Подготовить значение TV для рендера / Prepare TV value for rendering.
     *
     * @param  string $value JSON-значение TV / Raw TV value
     * @return void
     */
    public function prepareValue(string $value): void
    {
        if ($this->display === 'datatable') {
            $val = json_decode($value);
            if (is_object($val) && isset($val->fieldValue) && is_array($val->fieldValue)) {
                foreach ($this->fieldcolumns as $column) {
                    if (!empty($column['render'])) {
                        foreach ($val->fieldValue as &$elem) {
                            $parser = new newChunkie($this->modx);
                            foreach ($elem as $k => $v) {
                                $parser->setPlaceholder((string) $k, $this->maskTags($v));
                            }
                            $parser->setTpl((string) $column['render']);
                            $parser->prepareTemplate();
                            $elem->{'mtvRender' . ucfirst((string) ($column['fieldname'] ?? ''))} = $parser->process();
                        }
                        unset($elem);
                    }
                }
                $value = (string) json_encode($val);
            }
        }

        $this->tvValue = $value;
    }

    /**
     * Замаскировать теги MODX / Mask MODX tags.
     *
     * @param  mixed  $value Входное значение / Input value
     * @return string
     */
    public function maskTags($value): string
    {
        $unmasked = ['[', ']', '{', '}'];
        $masked   = ['&#x005B;', '&#x005D;', '&#x007B;', '&#x007D;'];

        return str_replace($unmasked, $masked, (string) ($value ?? ''));
    }

    /**
     * Размаскировать теги MODX / Unmask MODX tags.
     *
     * @param  mixed  $value Входное значение / Input value
     * @return string
     */
    public function unmaskTags($value): string
    {
        $unmasked = ['[', ']', '{', '}'];
        $masked   = ['&#x005B;', '&#x005D;', '&#x007B;', '&#x007D;'];

        return str_replace($masked, $unmasked, (string) ($value ?? ''));
    }

    /**
     * Отрендерить HTML-шаблон с плейсхолдерами / Render a template in multiTV templates folder.
     *
     * @param  string               $template    Имя шаблона / Template name
     * @param  array<string, mixed> $placeholder Плейсхолдеры / Placeholders
     * @return string
     */
    public function renderTemplate(string $template, array $placeholder): string
    {
        $output = '';
        if ($templateFile = $this->includeFile($template, 'template', '.html')) {
            $output = (string) file_get_contents($templateFile);
            foreach ($this->language as $key => $value) {
                $placeholder['tvlang.' . $key] = $value;
            }
            foreach ($placeholder as $key => $value) {
                $output = str_replace('[+' . $key . '+]', (string) ($value ?? ''), $output);
            }
        }

        return $output;
    }
    /**
     * Отрендерить элемент формы MODX и адаптировать под multiTV / Render MODX form element for multiTV.
     *
     * @param  string $fieldType     Тип поля / Field type
     * @param  string $fieldName     Имя поля / Field name
     * @param  string $fieldElements Возможные значения / Field elements
     * @param  string $fieldClass    CSS-классы / CSS classes
     * @param  string $fieldDefault  Значение по умолчанию / Default value
     * @return string
     */
    public function renderMultiTVFormElement(string $fieldType, string $fieldName, string $fieldElements, string $fieldClass, string $fieldDefault): string
    {
        global $which_editor;

        $fieldName    .= '_mtv';
        $currentScript = [];
        $currentClass  = [];
        $fieldClassArr = explode(' ', $fieldClass);
        $theme         = '';
        $evtOut        = '';
        $optType       = (string) ($this->options['type'] ?? 'tv');

        switch ($fieldType) {
            case 'url':
            case 'color':
                $fieldType = 'text';
                break;

            case 'unixtime':
                $fieldType = 'date';
                break;

            case 'image':
                if (in_array($this->display, ['datatable', 'dbtatable', 'vertical', 'horizontal'], true)) {
                    $fieldClassArr[] = 'mtvImage';
                }
                break;

            case 'file':
                if (in_array($this->display, ['datatable', 'dbtatable', 'vertical', 'horizontal'], true)) {
                    $fieldClassArr[] = 'mtvFile';
                }
                break;

            case 'richtext':
                if (in_array($this->display, ['datatable', 'dbtable'], true) || $optType === 'module') {
                    $this->fieldsrte[] = ($optType === 'module') ? $fieldName : 'tv' . $this->tvID . $fieldName;
                    $fieldId           = substr($fieldName, 0, -4);
                    $theme             = (string) ($this->fields[$fieldId]['theme'] ?? '');
                    if ($theme !== '' && in_array($which_editor, ['TinyMCE4', 'CKEditor4'], true)) {
                        $evtOut = $this->modx->invokeEvent('OnRichTextEditorInit', [
                            'editor'  => $which_editor,
                            'options' => ['theme' => $theme],
                        ]);
                        $evtOut = is_array($evtOut) ? implode('', $evtOut) : '';
                    }
                    $fieldClassArr[] = 'tabEditor';
                } elseif (in_array($this->display, ['vertical', 'single'], true)) {
                    $this->fieldsrte[] = ($optType === 'module') ? $fieldName : 'tv' . $this->tvID . $fieldName;
                    $fieldId           = substr($fieldName, 0, -4);
                    $theme             = (string) ($this->fields[$fieldId]['theme'] ?? '');
                    if ($theme !== '' && in_array($which_editor, ['TinyMCE4', 'CKEditor4'], true)) {
                        $evtOut = $this->modx->invokeEvent('OnRichTextEditorInit', [
                            'editor'  => $which_editor,
                            'options' => ['theme' => $theme],
                        ]);
                        $evtOut = is_array($evtOut) ? implode('', $evtOut) : '';
                    }
                    $fieldClassArr[] = 'inlineTabEditor';
                } else {
                    $fieldType = 'textarea';
                }
                break;
        }

        $formElement = (string) $evtOut . (string) renderFormElement($fieldType, 0, '', $fieldElements, '', '', []);
        if ($theme !== '') {
            $formElement = str_replace('id="', 'data-theme="' . $theme . '" id="', $formElement);
        }

        $formElement = (string) preg_replace('/( tvtype="[^"]+")/', '', $formElement);
        $formElement = (string) preg_replace('/(<label[^>]*><\/label>)/', '', $formElement);
        $formElement = (string) preg_replace('/( id="[^"]+)/', ' id="[+tvid+]' . $fieldName, $formElement);
        $formElement = (string) preg_replace('/( name="[^"]+)/', ' name="[+tvid+]' . $fieldName, $formElement);

        preg_match('/(<script.*?script>)/s', $formElement, $currentScript);
        if (isset($currentScript[1])) {
            $formElement = (string) preg_replace('/(<script.*?script>)/s', '', $formElement);
            if (($this->cmsinfo['kcfinder'] ?? '') === 'false' || ($this->cmsinfo['seturl'] ?? '') === 'old') {
                $currentScript[1] = (string) preg_replace('/function SetUrl.*script>/s', '</script>', $currentScript[1]);
            }
            $formElement .= $currentScript[1];
        }

        preg_match('/<.*?class="([^"]*)/s', $formElement, $currentClass);
        $formElement = (string) preg_replace('/class="[^"]*"/s', '', $formElement, 1);

        if ($fieldDefault !== '') {
            $formElement     = (string) preg_replace('/(<\w+)/', '$1 alt="' . $fieldDefault . '"', $formElement, 1);
            $fieldClassArr[] = 'setdefault';
        }
        if (isset($currentClass[1])) {
            $fieldClassArr[] = str_replace('DatePicker', 'mtvDatePicker', $currentClass[1]);
        }

        $finalClass  = implode(' ', array_unique(array_filter($fieldClassArr)));
        $formElement = (string) preg_replace('/(<\w+)/', '$1 class="' . $finalClass . '"', $formElement, 1);
        $formElement = (string) preg_replace('/<label for=[^>]*>([^<]*)<\/label>/s', '<label class="inlinelabel">$1</label>', $formElement);
        $formElement = (string) preg_replace('/(onclick="BrowseServer[^"]+")/', 'class="browseimage ' . $finalClass . '"', $formElement, 1);
        $formElement = (string) preg_replace('/(onclick="BrowseFileServer[^"]+")/', 'class="browsefile ' . $finalClass . '"', $formElement, 1);
        $formElement = str_replace(
            'document.forms[\'mutate\'].elements[\'tv0\'].value=\'\';document.forms[\'mutate\'].elements[\'tv0\'].onblur(); return true;',
            '$j(this).prev(\'input\').val(\'\').trigger(\'change\');',
            $formElement
        );
        $formElement = (string) preg_replace('/(<script.*?DatePicker.*?script>)/s', '', $formElement);
        $formElement = (string) preg_replace('/( onmouseover="[^"]+")/', '', $formElement);
        $formElement = (string) preg_replace('/( onmouseout="[^"]+")/', '', $formElement);
        $formElement = str_replace(['&nbsp;'], ' ', $formElement);
        $formElement = str_replace(
            ['style="width:100%;"', 'style="width:100%"', ' width="100%"', '  width="100"', '<br />', 'onchange="documentDirty=true;"', " checked='checked'"],
            [''],
            $formElement
        );

        return trim($formElement);
    }

    /**
     * Собрать HTML, CSS и JS для редактирования TV в админке / Build multiTV script and CSS output.
     *
     * @return string
     */
    public function generateScript(): string
    {
        $tvid       = 'tv' . $this->tvID;
        $tvvalue    = ($this->tvValue !== '') ? $this->tvValue : '[]';
        $tvvalue    = $this->maskTags($tvvalue);
        $tvlanguage = (string) json_encode($this->language);
        $tvpath     = '../' . (string) ($this->options['tvUrl'] ?? '');

        $tvcss     = '';
        $hasthumb  = '';
        $tvheading = [];
        $tvelement = [];
        $tvfields  = '[]';

        switch ($this->display) {
            case 'horizontal':
                $tvfields  = (string) json_encode([
                    'fieldnames'   => $this->fieldnames,
                    'fieldtypes'   => $this->fieldtypes,
                    'csvseparator' => $this->configuration['csvseparator'],
                ]);
                $tvheading = ['<div id="[+tvid+]heading" class="heading">'];
                $tvelement = ['<li class="element inline' . $hasthumb . '"><div>'];

                foreach ($this->fieldnames as $fieldname) {
                    $fieldDef    = $this->fields[$fieldname] ?? [];
                    $caption     = (string) ($fieldDef['caption'] ?? $fieldname);
                    $tvheading[] = '<span class="inline mtv_' . $fieldname . '">' . $caption . '</span>';
                    $type        = (string) ($fieldDef['type'] ?? 'text');
                    $elements    = (string) ($fieldDef['elements'] ?? '');
                    $default     = (string) ($fieldDef['default'] ?? '');

                    if (!empty($fieldDef['width'])) {
                        $widthVal = (string) $fieldDef['width'];
                        $unit     = (substr($widthVal, -1) === '%') ? '' : 'px';
                        $tvcss   .= '.multitv #[+tvid+]list li.element .inline.mtv_' . $fieldname . ', .multitv #[+tvid+]heading .inline.mtv_' . $fieldname . ' { width: ' . $widthVal . $unit . '}';
                    }

                    switch ($type) {
                        case 'thumb':
                            $tvelement[] = '<div class="inline mtvThumb" id="' . $tvid . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
                            $hasthumb    = ' hasthumb';
                            break;
                        case 'date':
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'inline mtv_date mtv_' . $fieldname, $default);
                            $tvcss      .= '.multitv #[+tvid+]list li.element .inline.mtv_' . $fieldname . ' { margin-right: -21px }';
                            break;
                        case 'color':
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'inline jscolor mtv_' . $fieldname, $default);
                            break;
                        default:
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'inline mtv_' . $fieldname, $default);
                            break;
                    }
                }
                $tvheading[] = '</div>';
                $tvelement[] = '<a href="#" class="copy" title="[+tvlang.add+]"><i class="fa fa-plus-circle"></i></a>';
                $tvelement[] = '<a href="#" class="remove" title="[+tvlang.remove+]"><i class="fa fa-minus-circle"></i></a>';
                $tvelement[] = '</div><div class="clear"></div></li>';
                break;

            case 'vertical':
                $tvfields  = (string) json_encode([
                    'fieldnames'   => $this->fieldnames,
                    'fieldtypes'   => $this->fieldtypes,
                    'csvseparator' => $this->configuration['csvseparator'],
                ]);
                $tvheading = [];
                $tvelement = ['<li class="element' . $hasthumb . '"><i class="fa fa-fa-arrows-v"></i><div>'];

                foreach ($this->fieldnames as $fieldname) {
                    $fieldDef = $this->fields[$fieldname] ?? [];
                    $caption  = (string) ($fieldDef['caption'] ?? $fieldname);
                    $type     = (string) ($fieldDef['type'] ?? 'text');
                    $elements = (string) ($fieldDef['elements'] ?? '');
                    $default  = (string) ($fieldDef['default'] ?? '');

                    if (!empty($fieldDef['width'])) {
                        $widthVal = (string) $fieldDef['width'];
                        $unit     = (substr($widthVal, -1) === '%') ? '' : 'px';
                        $tvcss   .= '.multitv #[+tvid+]list li.element .mtv_' . $fieldname . ' { width: ' . $widthVal . $unit . ' !important }' . "\r\n";
                    }

                    switch ($type) {
                        case 'thumb':
                            $tvelement[] = '<div class="mtvThumb" id="' . $tvid . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
                            $hasthumb    = ' hasthumb';
                            break;
                        case 'color':
                            $tvelement[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>';
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'jscolor mtv_' . $fieldname, $default) . '<br />';
                            break;
                        default:
                            $tvelement[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>';
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'mtv_' . $fieldname, $default) . '<br />';
                            break;
                    }
                }
                $tvelement[] = '<a href="#" class="copy" title="[+tvlang.add+]"><i class="fa fa-plus-circle"></i></a>';
                $tvelement[] = '<a href="#" class="remove" title="[+tvlang.remove+]"><i class="fa fa-minus-circle"></i></a>';
                $tvelement[] = '</div><div class="clear"></div></li>';
                break;

            case 'single':
                $tvfields  = (string) json_encode([
                    'fieldnames'   => $this->fieldnames,
                    'fieldtypes'   => $this->fieldtypes,
                    'csvseparator' => $this->configuration['csvseparator'],
                ]);
                $tvheading = [];
                $tvelement = ['<li class="element single' . $hasthumb . '"><div>'];

                foreach ($this->fieldnames as $fieldname) {
                    $fieldDef = $this->fields[$fieldname] ?? [];
                    $caption  = (string) ($fieldDef['caption'] ?? $fieldname);
                    $type     = (string) ($fieldDef['type'] ?? 'text');
                    $elements = (string) ($fieldDef['elements'] ?? '');
                    $default  = (string) ($fieldDef['default'] ?? '');

                    switch ($type) {
                        case 'thumb':
                            $tvelement[] = '<div class="mtvThumb" id="' . $tvid . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
                            $hasthumb    = ' hasthumb';
                            break;
                        case 'color':
                            $tvelement[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>';
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'jscolor mtv_' . $fieldname, $default) . '<br />';
                            break;
                        default:
                            $tvelement[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>';
                            $tvelement[] = $this->renderMultiTVFormElement($type, $fieldname, $elements, 'mtv_' . $fieldname, $default) . '<br />';
                            break;
                    }
                }
                $tvelement[] = '</div><div class="clear"></div></li>';
                break;

            case 'datatable':
            case 'dbtable':
                $tableClasses = [];
                $fieldcolumns = [];

                if ($this->display === 'dbtable') {
                    $fieldcolumns[] = [
                        'mData'     => 'id',
                        'sTitle'    => '',
                        'bSortable' => false,
                        'bVisible'  => false,
                    ];
                }
                if (!$this->configuration['sorting'] && $this->display === 'datatable') {
                    $fieldcolumns[] = [
                        'mData'     => 'MTV_RowId',
                        'sTitle'    => '',
                        'sClass'    => 'handle',
                        'bSortable' => false,
                        'sWidth'    => '2px',
                    ];
                }
                if ($this->configuration['radioTabs']) {
                    $fieldcolumns[] = [
                        'mData'     => 'fieldTab',
                        'sTitle'    => '',
                        'bSortable' => false,
                        'bVisible'  => false,
                    ];
                }

                if ($this->fieldcolumns !== []) {
                    foreach ($this->fieldcolumns as $column) {
                        $colName        = (string) ($column['fieldname'] ?? '');
                        $fieldDef       = $this->fields[$colName] ?? [];
                        $fieldcolumns[] = [
                            'mData'     => !empty($column['render']) ? 'mtvRender' . ucfirst($colName) : $colName,
                            'sTitle'    => (string) ($column['caption'] ?? ($fieldDef['caption'] ?? $colName)),
                            'sWidth'    => (string) ($column['width'] ?? ($fieldDef['width'] ?? '')),
                            'bSortable' => $this->configuration['sorting'] ? (isset($column['sortable']) ? (bool) $column['sortable'] : true) : false,
                            'bVisible'  => isset($column['visible']) ? (bool) $column['visible'] : (isset($fieldDef['visible']) ? (bool) $fieldDef['visible'] : true),
                        ];
                    }
                } else {
                    foreach ($this->fields as $key => $column) {
                        $fieldcolumns[] = [
                            'mData'     => $key,
                            'sTitle'    => (string) ($column['caption'] ?? ($column['fieldname'] ?? $key)),
                            'bSortable' => $this->configuration['sorting'] ? (isset($column['sortable']) ? (bool) $column['sortable'] : true) : false,
                        ];
                    }
                }

                $tabs     = [];
                $tabPages = [];
                foreach ($this->fieldform as $key => $tab) {
                    $tvElements = [];
                    $tabContent = (array) ($tab['content'] ?? []);
                    foreach ($tabContent as $fieldname => $tv) {
                        $fieldDef = $this->fields[$fieldname] ?? [];
                        $type     = (string) ($fieldDef['type'] ?? 'text');
                        $elements = (string) ($fieldDef['elements'] ?? '');
                        $default  = (string) ($fieldDef['default'] ?? '');
                        $caption  = (is_array($tv) && isset($tv['caption'])) ? (string) $tv['caption'] : (string) ($fieldDef['caption'] ?? $fieldname);

                        switch ($type) {
                            case 'thumb':
                                $tvElements[] = '<div class="mtvThumb" id="' . $tvid . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
                                break;
                            case 'color':
                                $tvElements[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>' .
                                    $this->renderMultiTVFormElement($type, $fieldname, $elements, 'jscolor mtv_' . $fieldname, $default) . "\r\n";
                                break;
                            default:
                                $tvElements[] = '<label for="' . $tvid . $fieldname . '">' . $caption . '</label>' .
                                    $this->renderMultiTVFormElement($type, $fieldname, $elements, 'mtv_' . $fieldname, $default) . "\r\n";
                                break;
                        }
                    }

                    $tabplaceholder = [
                        'id'      => $this->configuration['radioTabs'] ? $tvid . 'tab_radio_' . (string) ($tab['value'] ?? $key) : $tvid . 'tab_' . $key,
                        'tvid'    => $tvid,
                        'caption' => (string) ($tab['caption'] ?? ''),
                        'value'   => (string) ($tab['value'] ?? ''),
                        'content' => implode("\n", $tvElements),
                        'radio'   => $this->configuration['radioTabs'] ? '1' : '0',
                    ];
                    $formTabTemplate = !$this->configuration['radioTabs'] ? 'editFormTab' : 'editFormTabRadio';
                    $tabs[]          = $this->renderTemplate($formTabTemplate, $tabplaceholder);
                    $tabPages[]      = $this->renderTemplate('editFormTabpage', $tabplaceholder);
                }

                $placeholder = [
                    'tabs'     => implode("\r\n", $tabs),
                    'tabpages' => implode("\r\n", $tabPages),
                ];
                $tvelement = [$this->renderTemplate('editForm', $placeholder)];

                if ($this->configuration['hideHeader']) {
                    $tableClasses[] = 'hideHeader';
                }

                $tvfields = (string) json_encode([
                    'fieldconfig'           => $this->tvName,
                    'fieldconfigtype'       => 'tv',
                    'fieldnames'            => $this->fieldnames,
                    'fieldtypes'            => $this->fieldtypes,
                    'fieldcolumns'          => $fieldcolumns,
                    'fieldrte'              => $this->fieldsrte,
                    'csvseparator'          => $this->configuration['csvseparator'],
                    'tableClasses'          => implode(' ', $tableClasses),
                    'radioTabs'             => $this->configuration['radioTabs'],
                    'sorting'               => $this->configuration['sorting'],
                    'sortindex'             => $this->configuration['sortindex'],
                    'displayLength'         => $this->configuration['displayLength'],
                    'displayLengthMenu'     => $this->configuration['displayLengthMenu'],
                    'displayLengthMenutext' => $this->configuration['displayLengthMenutext'],
                    'editBoxWidth'          => $this->configuration['editBoxWidth'],
                ]);
                break;
        }
        // Подключаем стили и скрипты / Populate TV template assets
        $scriptfiles = [];
        $cssfiles    = [];
        $files       = [];
        $placeholder = [];

        $settings         = $this->loadSettings('default' . ($this->cmsinfo['clipper'] ?? ''), 'setting');
        $files['scripts'] = (array) ($settings['scripts'] ?? []);
        $files['css']     = (array) ($settings['css'] ?? []);

        if ($this->configuration['enablePaste'] && $this->display !== 'dbtable') {
            $settings            = $this->loadSettings('paste' . ($this->cmsinfo['clipper'] ?? ''), 'setting');
            $files['scripts']    = array_merge($files['scripts'], (array) ($settings['scripts'] ?? []), $this->configuration['scripts']);
            $files['css']        = array_merge($files['css'], (array) ($settings['css'] ?? []), $this->configuration['css']);
            $placeholder['paste'] = $this->loadTemplate('paste');
        } else {
            $placeholder['paste'] = '';
        }

        if ($this->configuration['enableClear'] && $this->display !== 'datatable' && $this->display !== 'dbtable') {
            $placeholder['clear'] = $this->loadTemplate('clear');
        } else {
            $placeholder['clear'] = '';
        }

        if ($this->display === 'datatable' || $this->display === 'dbtable') {
            $settings                = $this->loadSettings('datatable' . ($this->cmsinfo['clipper'] ?? ''), 'setting');
            $files['scripts']        = array_merge($files['scripts'], (array) ($settings['scripts'] ?? []), $this->configuration['scripts']);
            $files['css']            = array_merge($files['css'], (array) ($settings['css'] ?? []), $this->configuration['css']);
            $placeholder['data']     = $this->loadTemplate('datatable');
            $placeholder['script']   = $this->loadTemplate('datatableScript' . ($this->cmsinfo['clipper'] ?? ''));
            $placeholder['edit']     = $this->loadTemplate('edit');
            $placeholder['editform'] = implode("\n", $tvelement);
        } else {
            $files['scripts']      = array_merge($files['scripts'], (array) ($settings['scripts'] ?? []), $this->configuration['scripts']);
            $files['css']          = array_merge($files['css'], (array) ($settings['css'] ?? []), $this->configuration['css']);
            $placeholder['data']   = $this->loadTemplate('sortablelist');
            $placeholder['script'] = $this->loadTemplate('sortablelistScript' . ($this->cmsinfo['clipper'] ?? ''));
        }

        foreach ($files['css'] as $file) {
            $cssfiles[] = '	<link rel="stylesheet" type="text/css" href="' . $tvpath . $file . '" />';
        }

        if (($this->cmsinfo['clipper'] ?? '') !== 'Clipper') {
            $files['scripts'] = array_merge($files['scripts'], ['js/multitvhelper' . ($this->cmsinfo['seturl'] ?? '') . '.js', 'js/multitv.js']);
            foreach ($files['scripts'] as $file) {
                $scriptfiles[] = '	<script type="text/javascript" src="' . $tvpath . $file . '"></script>';
            }
        } else {
            $files['scripts'] = array_merge($files['scripts'], [
                ['name' => 'multitvhelper', 'path' => 'js/multitvhelperclipper' . ($this->cmsinfo['seturl'] ?? '') . '.js'],
                ['name' => 'multitv', 'path' => 'js/multitv.js'],
            ]);
            foreach ($files['scripts'] as $file) {
                $scriptfiles[] = $this->modx->getJqueryPluginTag($file['name'], $tvpath . $file['path'], false);
            }
        }

        $placeholder['cssfiles']    = implode("\r\n", $cssfiles);
        $placeholder['scriptfiles'] = implode("\r\n", $scriptfiles);
        $placeholder['tvcss']       = '<style type="text/css">' . "\r\n" . $tvcss . "\r\n" . '</style>';
        $placeholder['tvheading']   = implode("\n", $tvheading);
        $placeholder['tvmode']      = $this->display;
        $placeholder['tvfields']    = $tvfields;
        $placeholder['tvlanguage']  = $tvlanguage;
        $placeholder['tvelement']   = implode("\n", $tvelement);
        $placeholder['tvvalue']     = $tvvalue;
        $placeholder['tvid']        = $tvid;
        $placeholder['tvpath']      = $tvpath;
        $placeholder['tvkcfinder']  = $this->cmsinfo['kcfinder'] ?? 'true';
        $placeholder['tvthumbs']    = $this->cmsinfo['thumbsdir'] ?? '';
        $placeholder['tvmtvpath']   = (string) ($this->options['tvUrl'] ?? '');

        return $this->renderTemplate('multitv', $placeholder);
    }

    /**
     * Сформировать вкладку модуля для режима dbtable / Build module tab HTML for dbtable mode.
     *
     * @param  array<string, mixed> $config Конфигурация вкладки модуля / Module tab config
     * @return string
     */
    public function generateModuleTab(array $config): string
    {
        $modulepath   = '../' . (string) ($this->options['tvUrl'] ?? '');
        $tableName    = (string) ($config['table'] ?? '');
        $tableClasses = [];
        $fieldcolumns = [];

        $fieldcolumns[] = [
            'mData'     => 'id',
            'sTitle'    => '',
            'bSortable' => false,
            'bVisible'  => false,
        ];

        if (!$this->configuration['sorting'] && $this->configuration['sortindex'] !== '') {
            $fieldcolumns[] = [
                'mData'     => 'MTV_RowId',
                'sTitle'    => '',
                'sClass'    => 'handle',
                'bSortable' => false,
                'sWidth'    => '2px',
            ];
        }

        if ($this->configuration['radioTabs']) {
            $fieldcolumns[] = [
                'mData'     => 'fieldTab',
                'sTitle'    => '',
                'bSortable' => false,
                'bVisible'  => false,
            ];
        }

        if ($this->fieldcolumns !== []) {
            foreach ($this->fieldcolumns as $column) {
                $colName        = (string) ($column['fieldname'] ?? '');
                $fieldDef       = $this->fields[$colName] ?? [];
                $fieldcolumns[] = [
                    'mData'     => !empty($column['render']) ? 'mtvRender' . ucfirst($colName) : $colName,
                    'sTitle'    => (string) ($column['caption'] ?? ($fieldDef['caption'] ?? $colName)),
                    'sWidth'    => (string) ($column['width'] ?? ($fieldDef['width'] ?? '')),
                    'bSortable' => $this->configuration['sorting'] ? (isset($column['sortable']) ? (bool) $column['sortable'] : true) : false,
                    'bVisible'  => isset($column['visible']) ? (bool) $column['visible'] : (isset($fieldDef['visible']) ? (bool) $fieldDef['visible'] : true),
                ];
            }
        } else {
            foreach ($this->fields as $key => $column) {
                $fieldcolumns[] = [
                    'mData'     => $key,
                    'sTitle'    => (string) ($column['caption'] ?? ($column['fieldname'] ?? $key)),
                    'bSortable' => $this->configuration['sorting'] ? (isset($column['sortable']) ? (bool) $column['sortable'] : true) : false,
                ];
            }
        }

        $tabs     = [];
        $tabPages = [];
        $formTabs = (array) ($config['form'] ?? []);

        foreach ($formTabs as $key => $tab) {
            $tvElements = [];
            $tabContent = (array) ($tab['content'] ?? []);

            foreach ($tabContent as $fieldname => $tv) {
                $fieldDef = $this->fields[$fieldname] ?? [];
                $type     = (string) ($fieldDef['type'] ?? 'text');
                $elements = (string) ($fieldDef['elements'] ?? '');
                $default  = (string) ($fieldDef['default'] ?? '');
                $caption  = (is_array($tv) && isset($tv['caption'])) ? (string) $tv['caption'] : (string) ($fieldDef['caption'] ?? $fieldname);

                switch ($type) {
                    case 'thumb':
                        $tvElements[] = '<div class="mtvThumb" id="' . $tableName . (string) ($fieldDef['thumbof'] ?? '') . '_mtvpreview"></div>';
                        break;
                    case 'color':
                        $tvElements[] = '<label for="' . $tableName . $fieldname . '_mtv">' . $caption . '</label>' .
                            $this->renderMultiTVFormElement($type, $fieldname, $elements, 'jscolor mtv_' . $fieldname, $default) . "\r\n";
                        break;
                    default:
                        $tvElements[] = '<label for="' . $tableName . $fieldname . '_mtv">' . $caption . '</label>' .
                            $this->renderMultiTVFormElement($type, $fieldname, $elements, 'mtv_' . $fieldname, $default) . "\r\n";
                        break;
                }
            }

            $tabplaceholder = [
                'id'      => $this->configuration['radioTabs'] ? $tableName . 'tab_radio_' . (string) ($tab['value'] ?? $key) : $tableName . 'tab_' . $key,
                'tvid'    => $tableName,
                'caption' => (string) ($tab['caption'] ?? ''),
                'value'   => (string) ($tab['value'] ?? ''),
                'content' => implode("\r\n", $tvElements),
                'radio'   => $this->configuration['radioTabs'] ? '1' : '0',
            ];
            $formTabTemplate = !$this->configuration['radioTabs'] ? 'editFormTab' : 'editFormTabRadio';
            $tabs[]          = $this->renderTemplate($formTabTemplate, $tabplaceholder);
            $tabPages[]      = $this->renderTemplate('editFormTabpage', $tabplaceholder);
        }

        $placeholder = [
            'tabs'     => implode("\r\n", $tabs),
            'tabpages' => implode("\r\n", $tabPages),
        ];
        $tvelement = $this->renderTemplate('editForm', $placeholder);

        $tvfields = (string) json_encode([
            'fieldconfig'           => (string) ($config['name'] ?? ''),
            'fieldconfigtype'       => 'module',
            'fieldnames'            => $this->fieldnames,
            'fieldtypes'            => $this->fieldtypes,
            'fieldcolumns'          => $fieldcolumns,
            'fieldrte'              => $this->fieldsrte,
            'tableClasses'          => implode(' ', $tableClasses),
            'radioTabs'             => $this->configuration['radioTabs'],
            'sorting'               => $this->configuration['sorting'],
            'sortindex'             => $this->configuration['sortindex'],
            'displayLength'         => $this->configuration['displayLength'],
            'displayLengthMenu'     => $this->configuration['displayLengthMenu'],
            'displayLengthMenutext' => $this->configuration['displayLengthMenutext'],
            'editBoxWidth'          => $this->configuration['editBoxWidth'],
        ]);

        // Подключаем стили и скрипты вкладки / Populate module tab assets
        $scriptfiles = [];
        $cssfiles    = [];
        $files       = [];
        $placeholder = [];

        $settings         = $this->loadSettings('default' . ($this->cmsinfo['clipper'] ?? ''), 'setting');
        $files['scripts'] = (array) ($settings['scripts'] ?? []);
        $files['css']     = (array) ($settings['css'] ?? []);
        $placeholder['paste'] = '';
        $placeholder['clear'] = '';

        $settings                = $this->loadSettings('datatable' . ($this->cmsinfo['clipper'] ?? ''), 'setting');
        $files['scripts']        = array_merge($files['scripts'], (array) ($settings['scripts'] ?? []), $this->configuration['scripts']);
        $files['css']            = array_merge($files['css'], (array) ($settings['css'] ?? []), $this->configuration['css']);
        $placeholder['data']     = $this->loadTemplate('datatable');
        $placeholder['script']   = $this->loadTemplate('datatableScript' . ($this->cmsinfo['clipper'] ?? ''));
        $placeholder['edit']     = $this->loadTemplate('edit');
        $placeholder['editform'] = $tvelement;

        foreach ($files['css'] as $file) {
            $cssfiles[] = '	<link rel="stylesheet" type="text/css" href="' . $modulepath . $file . '" />';
        }
        $files['scripts'] = array_merge($files['scripts'], ['js/multitvhelper' . ($this->cmsinfo['seturl'] ?? '') . '.js', 'js/multitv.js']);
        foreach ($files['scripts'] as $file) {
            $scriptfiles[] = '	<script type="text/javascript" src="' . $modulepath . $file . '"></script>';
        }

        $placeholder['cssfiles']    = implode("\r\n", $cssfiles);
        $placeholder['scriptfiles'] = implode("\r\n", $scriptfiles);
        $placeholder['tvmode']      = 'dbtable';
        $placeholder['tvfields']    = $tvfields;
        $placeholder['tvlanguage']  = (string) json_encode($this->language);
        $placeholder['tvelement']   = $tvelement;
        $placeholder['tvid']        = $tableName;
        $placeholder['tvkcfinder']  = $this->cmsinfo['kcfinder'] ?? 'true';
        $placeholder['tvthumbs']    = $this->cmsinfo['thumbsdir'] ?? '';
        $placeholder['tvmtvpath']   = (string) ($this->options['tvUrl'] ?? '');

        return $this->renderTemplate('multitv', $placeholder);
    }

    /**
     * Сгенерировать HTML кнопок модуля / Generate module buttons HTML.
     *
     * @param  array<string, array<string, mixed>> $buttons Кнопки / Buttons config
     * @param  string                              $group   Группа кнопок / Button group
     * @param  string                              $config  Имя конфигурации / Config name
     * @return string
     */
    public function generateButtons(array $buttons, string $group, string $config): string
    {
        $output = [];
        $tvUrl  = (string) ($this->options['tvUrl'] ?? '');

        foreach ($buttons as $name => $options) {
            $caption  = (string) ($options['caption'] ?? $name);
            $iconFile = (string) ($options['icon'] ?? '');
            $icon     = ($iconFile !== '') ? '<img alt="' . $caption . '" src="../' . $tvUrl . 'css/images/' . $iconFile . '">' : '';

            $output[] = '<li><a id="' . ucfirst($group) . ucfirst((string) $name) . '" href="#">' . $icon . ' ' . $caption . '</a></li>' .
                '<script type="text/javascript">var ' . $name . 'Config = "' . $config . '"</script>' .
                '<script type="text/javascript">var ' . $name . 'Group = "' . $group . '"</script>' .
                '<script type="text/javascript">var ' . $name . 'Button = "' . $name . '"</script>' .
                '<script type="text/javascript">var mtvpath = "' . $tvUrl . '"</script>' .
                '<script type="text/javascript" src="../' . $tvUrl . 'buttons/' . $group . '/' . $name . '.button.js"></script>';
        }

        return implode("\n", $output);
    }

    /**
     * Сформировать группы кнопок вкладки модуля / Generate button groups for module tab.
     *
     * @param  string                              $tab     Имя вкладки / Tab name
     * @param  array<string, array<string, mixed>> $buttons Описания групп кнопок / Button groups
     * @return void
     */
    public function generateButtonGroups(string $tab, array $buttons): void
    {
        foreach ($buttons as $name => $options) {
            $pos = (string) ($options['position'] ?? 'topleft');
            $btn = (array) ($options['buttons'] ?? []);
            $this->modulebuttons[$tab][$pos][$name] = '<ul class="actionButtons">' . $this->generateButtons($btn, (string) $name, $tab) . '</ul>';
        }
    }

    /**
     * Вывести группы кнопок по позиции / Display button groups by position.
     *
     * @param  string $tab      Имя вкладки / Tab name
     * @param  string $position Позиция / Position key
     * @return string
     */
    public function displayButtonGroups(string $tab, string $position): string
    {
        if (isset($this->modulebuttons[$tab][$position]) && is_array($this->modulebuttons[$tab][$position])) {
            return '<div class="modulebuttons ' . $position . '">' . implode("\n", $this->modulebuttons[$tab][$position]) . '</div>';
        }

        return '';
    }

    /**
     * Получить настройки плагина TransAlias / Get TransAlias plugin settings.
     *
     * @return array<string, mixed>|null
     */
    public function GetTransaliasSettings(): ?array
    {
        if (!isset($_SESSION['TransAliasSettings'])) {
            $setting = $this->modx->db->select('*', $this->modx->getFullTableName('system_settings'), 'setting_name="clean_uploaded_filename" AND setting_value=1');
            if ($this->modx->db->getRecordCount($setting)) {
                $res = $this->modx->db->select('*', $this->modx->getFullTableName('site_plugins'), 'name="TransAlias" AND disabled=0');
                if ($this->modx->db->getRecordCount($res)) {
                    $row        = $this->modx->db->getRow($res);
                    $properties = $this->modx->parseProperties((string) ($row['properties'] ?? ''));
                } else {
                    $properties = null;
                }
            } else {
                $properties = null;
            }
            $_SESSION['TransAliasSettings'] = $properties;
        } else {
            $properties = $_SESSION['TransAliasSettings'];
        }

        return is_array($properties) ? $properties : null;
    }

    /**
     * Очистить псевдоним файла или пути / Clean uploaded filename or alias.
     *
     * @param  string $string Исходная строка / Source string
     * @return string
     */
    public function CleanAlias(string $string): string
    {
        if ($transaliasSettings = $this->GetTransaliasSettings()) {
            $transFile = MODX_BASE_PATH . 'assets/plugins/transalias/transalias.class.php';
            if (!class_exists('TransAlias') && is_file($transFile)) {
                require_once $transFile;
            }
            if (class_exists('TransAlias')) {
                $trans = new TransAlias();
                $trans->loadTable((string) ($transaliasSettings['table_name'] ?? 'common'));
                return (string) $trans->stripAlias(
                    $string,
                    (string) ($transaliasSettings['char_restrict'] ?? 'lowercase alphanumeric'),
                    (string) ($transaliasSettings['word_separator'] ?? 'dash')
                );
            }
        }

        return (string) preg_replace('/[^0-9a-z\/\._-]+/', '', strtolower($string));
    }
    /**
     * Получить массив значений TV / Get template variable multi-values.
     *
     * @param  array<string, mixed> $params Параметры вызова / Snippet call params
     * @return array<int, mixed>
     */
    public function getMultiValue(array $params): array
    {
        $published = isset($_SESSION['mgrValidated']) ? '2' : (string) ($params['published'] ?? '1');
        $docid     = (int) ($params['docid'] ?? 0);
        $tvOutput  = false;

        switch (strtolower($published)) {
            case '0':
            case 'false':
                $tvOutput = $this->modx->getTemplateVarOutput([$this->tvName], $docid, '0');
                break;

            case '1':
            case '2':
            case 'true':
            default:
                $tvOutput = $this->modx->getTemplateVarOutput([$this->tvName], $docid, '1');
                if ($tvOutput === false && $published === '2') {
                    $tvOutput = $this->modx->getTemplateVarOutput([$this->tvName], $docid, '0');
                }
                break;
        }

        $rawValue = is_array($tvOutput) ? (string) ($tvOutput[$this->tvName] ?? '') : '';
        if ($rawValue === '') {
            return [];
        }

        $decoded = json_decode($rawValue, true);
        if (!is_array($decoded)) {
            return [];
        }

        if (isset($decoded['fieldValue']) && is_array($decoded['fieldValue'])) {
            return $decoded['fieldValue'];
        }

        return $decoded;
    }

    /**
     * Отфильтровать записи TV по условию where / Filter multiTV records by where clause.
     *
     * @param  array<int, array<string, mixed>> $tvOutput Записи / Records
     * @param  array<string, mixed>             $params   Параметры / Params
     * @return array<int, array<string, mixed>>
     */
    public function filterMultiValue(array $tvOutput, array $params): array
    {
        $where = (array) ($params['where'] ?? []);

        foreach ($where as $fieldclause => $value) {
            $clauseParts = explode(':', (string) $fieldclause, 2);
            $fieldname   = $clauseParts[0];
            $operator    = (count($clauseParts) === 1) ? '' : $clauseParts[1];

            switch (htmlspecialchars_decode($operator)) {
                case '':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) != $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case '!=':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) == $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case '>':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) <= $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case '<':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) >= $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case '>=':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) < $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case '<=':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (($tvOut[$fieldname] ?? null) > $value) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case 'LIKE':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (strpos((string) ($tvOut[$fieldname] ?? ''), (string) $value) === false) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case 'NOT LIKE':
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (strpos((string) ($tvOut[$fieldname] ?? ''), (string) $value) !== false) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case 'IN':
                    $list = explode(',', (string) $value);
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (!in_array((string) ($tvOut[$fieldname] ?? ''), $list, true)) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;

                case 'NOT IN':
                    $list = explode(',', (string) $value);
                    foreach ($tvOutput as $tvKey => $tvOut) {
                        if (in_array((string) ($tvOut[$fieldname] ?? ''), $list, true)) {
                            unset($tvOutput[$tvKey]);
                        }
                    }
                    break;
            }
        }

        return $tvOutput;
    }

    /**
     * Сформировать итоговый вывод значений TV / Render multiTV output.
     *
     * @param  mixed                $tvOutput Массив записей / Records array
     * @param  array<string, mixed> $params   Параметры вызова / Snippet call params
     * @return string
     */
    public function displayMultiValue($tvOutput, array $params): string
    {
        $this->initializePrepare($params);

        $maskedTags         = ['((' => '[+', '))' => '+]'];
        $params['outerTpl'] = str_replace(array_keys($maskedTags), array_values($maskedTags), (string) ($params['outerTpl'] ?? ''));
        $params['rowTpl']   = str_replace(array_keys($maskedTags), array_values($maskedTags), (string) ($params['rowTpl'] ?? ''));

        $countOutput = is_array($tvOutput) ? count($tvOutput) : 0;
        $firstEmpty  = true;

        if ($countOutput > 0 && is_array($tvOutput)) {
            $firstRow = current($tvOutput);
            if (is_array($firstRow)) {
                foreach ($firstRow as $value) {
                    if ($value !== '' && $value !== null) {
                        $firstEmpty = false;
                        break;
                    }
                }
            }
        }

        // Если данных нет — выводим noResults или пустой outerTpl / Stop when there is no output
        if ($countOutput === 0 || $firstEmpty) {
            $noResults = '';
            if (!empty($params['noResults'])) {
                $parser    = new newChunkie($this->modx);
                $noResults = $parser->getTemplateChunk((string) $params['noResults']);
            }
            if (!empty($params['emptyOutput'])) {
                return $noResults;
            }
            $parser = new newChunkie($this->modx);
            $parser->setPlaceholder('wrapper', $noResults);
            $parser->setTpl($parser->getTemplateChunk($params['outerTpl']));
            $parser->prepareTemplate();
            return $parser->process();
        }

        // Сортировка или перемешивание / Randomize, reverse or sort output
        if (!empty($params['randomize'])) {
            shuffle($tvOutput);
        } elseif (!empty($params['reverse'])) {
            $tvOutput = array_reverse($tvOutput);
        } elseif (!empty($params['sortBy'])) {
            $this->sort($tvOutput, trim((string) $params['sortBy']), strtolower(trim((string) ($params['sortDir'] ?? 'asc'))));
        }

        // Расчёт лимита и смещения / Calculate limit and offset
        $countOutput = ($params['rows'] === 'all') ? $countOutput : count((array) $params['rows']);
        $limit       = ($params['display'] !== 'all') ? max(1, (int) $params['display']) : $countOutput;
        $offset      = (int) ($params['offset'] ?? 0);
        $display     = (($limit + $offset) < $countOutput) ? $limit : max(0, $countOutput - $offset);

        $wrapper   = [];
        $i         = 1;
        $iteration = (int) ($params['iterationStart'] ?? 1);
        $classes   = [(string) ($params['firstClass'] ?? 'first')];

        foreach ($tvOutput as $value) {
            if ($display <= 0) {
                break;
            }
            if ($params['rows'] !== 'all' && !in_array($i, (array) $params['rows'], true)) {
                $i++;
                continue;
            }
            if ($offset > 0) {
                $offset--;
                $i++;
                continue;
            }

            if (!is_array($value)) {
                $value = ['value' => $value];
            }

            $value = $this->prepareRow(array_merge([
                'docid'     => $params['docid'],
                'iteration' => $iteration,
                'row'       => [
                    'number' => $i,
                    'total'  => $countOutput,
                ],
            ], $value));

            if ($value === false || !is_array($value)) {
                continue;
            }

            if (empty($params['toJson'])) {
                if ($display === 1 && !empty($params['lastClass'])) {
                    $classes[] = (string) $params['lastClass'];
                }
                if (($value['iteration'] % 2) !== 0) {
                    if (!empty($params['oddClass'])) {
                        $classes[] = (string) $params['oddClass'];
                    }
                } else {
                    if (!empty($params['evenClass'])) {
                        $classes[] = (string) $params['evenClass'];
                    }
                }

                $parser = new newChunkie($this->modx);
                foreach ($value as $key => $fieldvalue) {
                    $fieldname = is_int($key) ? (string) ($this->fieldnames[$key] ?? $key) : (string) $key;
                    $parser->setPlaceholder($fieldname, $fieldvalue);
                }
                $parser->setPlaceholder('iteration', $value['iteration']);
                $parser->setPlaceholder('row', array_merge((array) $value['row'], ['class' => implode(' ', array_filter($classes))]));
                $parser->setPlaceholder('docid', $value['docid']);
                $parser->setTpl($parser->getTemplateChunk($params['rowTpl']));
                $parser->prepareTemplate();

                $placeholder = $parser->process();
                if (!empty($params['toPlaceholder'])) {
                    $this->modx->setPlaceholder((string) $params['toPlaceholder'] . '.' . $i, $placeholder);
                }
                $wrapper[] = $placeholder;
                $classes   = [];
            } else {
                unset($value['iteration'], $value['docid'], $value['row']);
                $wrapper[] = $value;
            }

            $i++;
            $iteration++;
            $display--;
        }

        if (!empty($params['emptyOutput']) && $wrapper === []) {
            $output = '';
        } elseif (empty($params['toJson'])) {
            $wrap = $this->prepareWrap([
                'docid'   => $params['docid'],
                'wrapper' => $wrapper,
                'rows'    => [
                    'offset' => (int) ($params['offset'] ?? 0),
                    'total'  => $countOutput,
                ],
            ]);

            $parser = new newChunkie($this->modx);
            $parser->setPlaceholder('wrapper', implode((string) ($params['outputSeparator'] ?? ''), (array) $wrap['wrapper']));
            $parser->setPlaceholder('rows', $wrap['rows']);
            $parser->setPlaceholder('docid', $wrap['docid']);

            if (!empty($params['paginate'])) {
                $pagination = new Pagination([
                    'per_page'          => $limit,
                    'num_links'         => 2,
                    'cur_page'          => ((int) ($params['offset'] ?? 0) / $limit) + 1,
                    'total_rows'        => $countOutput,
                    'page_query_string' => (string) ($params['offsetKey'] ?? 'page'),
                    'use_page_numbers'  => true,
                    'first_link'        => $this->language['paginate.first'] ?? '&lsaquo; First',
                    'prev_link'         => $this->language['paginate.prev'] ?? '&lt;',
                    'next_link'         => $this->language['paginate.next'] ?? '&gt;',
                    'last_link'         => $this->language['paginate.last'] ?? 'Last &rsaquo;',
                ]);
                $parser->setPlaceholder('pagination', $pagination->create_links());
            }

            $parser->setTpl($parser->getTemplateChunk($params['outerTpl']));
            $parser->prepareTemplate();
            $output = $parser->process();
        } else {
            $output = (string) json_encode($wrapper);
        }

        if (!empty($params['toPlaceholder'])) {
            $this->modx->setPlaceholder((string) $params['toPlaceholder'], $output);
            $output = '';
        }

        return $output;
    }

    /**
     * Сортировать многомерный массив записей / Sort a multidimensional array.
     *
     * @param  array<int, array<string, mixed>> $array   Массив записей / Records array
     * @param  string                           $sortkey Поле и тип сортировки / Field and sort type
     * @param  string                           $sortdir Направление (asc|desc) / Sort direction
     * @return void
     */
    public function sort(array &$array, string $sortkey, string $sortdir = 'asc'): void
    {
        $parts = explode(':', $sortkey, 2);
        if (!in_array($parts[0], $this->fieldnames, true)) {
            return;
        }
        $this->sorttype = ($parts[1] ?? '') !== '' ? $parts[1] : 'text';
        $this->sortkey  = $parts[0];
        $this->sortdir  = ($sortdir === 'desc') ? 'desc' : 'asc';
        usort($array, [$this, 'compareSort']);
    }

    /**
     * Сравнить два элемента при сортировке / Compare sort values.
     *
     * @param  array<string, mixed> $a Первый элемент / First item
     * @param  array<string, mixed> $b Второй элемент / Second item
     * @return int
     */
    private function compareSort(array $a, array $b): int
    {
        switch ($this->sorttype) {
            case 'date':
                $val_a = (int) strtotime((string) ($a[$this->sortkey] ?? ''));
                $val_b = (int) strtotime((string) ($b[$this->sortkey] ?? ''));
                break;

            case 'text':
            default:
                $val_a = (string) ($a[$this->sortkey] ?? '');
                $val_b = (string) ($b[$this->sortkey] ?? '');
                break;
        }

        if ($val_a === $val_b) {
            return 0;
        }

        if ($val_a < $val_b) {
            return ($this->sortdir === 'asc') ? -1 : 1;
        }

        return ($this->sortdir === 'asc') ? 1 : -1;
    }

    /**
     * Сохранить значение в хранилище prepare / Store value in prepare store.
     *
     * @param  string $key   Ключ / Key
     * @param  mixed  $value Значение / Value
     * @return void
     */
    public function setStore(string $key, $value): void
    {
        $this->_prepareStore[$key] = $value;
    }

    /**
     * Получить значение из хранилища prepare / Get value from prepare store.
     *
     * @param  string $key Ключ / Key
     * @return mixed
     */
    public function getStore(string $key)
    {
        return $this->_prepareStore[$key] ?? null;
    }

    /**
     * Инициализировать prepare-обработчики / Initialize prepare callbacks.
     *
     * @param  array<string, mixed> $params Параметры вызова / Snippet params
     * @return void
     */
    public function initializePrepare(array $params): void
    {
        $this->params                = $params;
        $this->_prepareStore         = [];
        $this->_prepareFunctions     = [];
        $this->_prepareWrapFunctions = [];

        foreach (['_prepareFunctions' => 'prepare', '_prepareWrapFunctions' => 'prepareWrap'] as $attribute => $parameter) {
            $functions = [
                !empty($this->configuration[$parameter]) ? $this->configuration[$parameter] : [],
                !empty($params[$parameter]) ? $params[$parameter] : [],
            ];

            $prepare = [];
            foreach ($functions as $item) {
                if (is_scalar($item)) {
                    $prepare = array_merge($prepare, array_filter(array_map('trim', explode(',', (string) $item))));
                } elseif ($item instanceof Closure) {
                    $prepare[] = $item;
                } elseif (is_array($item)) {
                    $prepare = array_merge($prepare, $item);
                }
            }

            $this->{$attribute} = $prepare;
        }
    }

    /**
     * Выполнить цепочку prepare-функций / Execute prepare callbacks.
     *
     * @param  array<int, mixed>    $functions Список функций или сниппетов / Functions or snippet names
     * @param  array<string, mixed> $params    Аргументы / Arguments
     * @return mixed
     */
    public function doPrepare(array $functions, array $params)
    {
        foreach ($functions as $function) {
            if (is_callable($function)) {
                // array_values() предотвращает Fatal Error с именованными аргументами в PHP 8+
                // array_values() prevents PHP 8+ named-parameter Fatal Error
                $params['data'] = call_user_func_array($function, array_values($params));
            } else {
                $params['data'] = $this->modx->runSnippet((string) $function, $params);
            }
        }

        return $params['data'];
    }

    /**
     * Обработать строку через prepare / Run row prepare callbacks.
     *
     * @param  array<string, mixed> $data Данные строки / Row data
     * @return mixed
     */
    public function prepareRow(array $data)
    {
        if ($this->_prepareFunctions === []) {
            return $data;
        }

        return $this->doPrepare($this->_prepareFunctions, [
            'data'     => $data,
            'modx'     => $this->modx,
            '_multiTV' => $this,
        ]);
    }

    /**
     * Обработать обёртку через prepareWrap / Run wrapper prepare callbacks.
     *
     * @param  array<string, mixed> $data Данные обёртки / Wrapper data
     * @return mixed
     */
    public function prepareWrap(array $data)
    {
        if ($this->_prepareWrapFunctions === []) {
            return $data;
        }

        return $this->doPrepare($this->_prepareWrapFunctions, [
            'data'     => $data,
            'modx'     => $this->modx,
            '_multiTV' => $this,
        ]);
    }
}
