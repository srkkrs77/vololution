<?php
/**
 * newChunkie — шаблонизатор плейсхолдеров для multiTV / Placeholder template engine for multiTV.
 *
 * Адаптировано для Evolution CMS / VoloLution CMS и PHP 8.5+.
 * Adapted for Evolution CMS / VoloLution CMS and PHP 8.5+.
 *
 * @package    chunkie
 * @subpackage classfile
 * @version    1.0.4
 */

declare(strict_types=1);

class newChunkie
{
    /** @var object Экземпляр MODX / Reference to the modX instance */
    public $modx;

    /** @var PHxParser Экземпляр парсера PHx / Reference to the PHx instance */
    public $phx;

    /** @var string Шаблон строки / Row template */
    private string $tpl = '';

    /** @var string Шаблон обёртки / Wrapper template */
    private string $tplWrapper = '';

    /** @var string Текущая очередь рендера / Current rendering queue */
    private string $queue = 'default';

    /** @var array<string, mixed> Подготовленные шаблоны / Prepared templates */
    private array $templates = [];

    /** @var array<string, mixed> Настройки класса / Global options */
    private array $options = [];

    /** @var array<string, array<string, mixed>> Плейсхолдеры / Placeholders collection */
    private array $placeholders = [];

    /** @var int Текущая глубина вложенности / Current placeholder nesting depth */
    private int $depth = 0;

    /** @var array<string, array<string, float>> Профилирование / Profiling info */
    private array $profile = [];

    /**
     * Конструктор / Constructor.
     *
     * @param object               $modx   Экземпляр DocumentParser / DocumentParser instance
     * @param array<string, mixed> $config Настройки / Configuration options
     */
    public function __construct(&$modx, array $config = [])
    {
        $this->modx = &$modx;

        if (!class_exists('PHxParser')) {
            require_once strtr((string) realpath(__DIR__), '\\', '/') . '/phx.parser.class.inc.php';
        }
        $this->phx = new PHxParser();
        $this->options['phxcheck'] = version_compare((string) $this->phx->version, '2.0.0', '>=') ? 1 : 0;

        $this->depth                = 0;
        $this->options['basepath']  = MODX_BASE_PATH . (string) ($config['basepath'] ?? '');
        $this->options['maxdepth']  = (int) ($config['maxdepth'] ?? 4);
        $this->options['parseLazy'] = (bool) ($config['parseLazy'] ?? false);
        $this->options['profile']   = (bool) ($config['profile'] ?? false);

        $this->tpl        = isset($config['tpl']) ? $this->getTemplateChunk((string) $config['tpl']) : '';
        $this->tplWrapper = isset($config['tplWrapper']) ? $this->getTemplateChunk((string) $config['tplWrapper']) : '';
        $this->queue      = (string) ($config['queue'] ?? 'default');
    }

    /**
     * Установить настройку / Set an option.
     *
     * @param  string $key   Ключ / Option key
     * @param  mixed  $value Значение / Option value
     * @return void
     */
    public function setOption(string $key, $value): void
    {
        $this->options[$key] = $value;
    }

    /**
     * Установить текущую очередь / Set current rendering queue.
     *
     * @param  string $queue Имя очереди / Queue name
     * @return void
     */
    public function setQueue(string $queue): void
    {
        $this->queue = $queue;
    }

    /**
     * Получить текущую очередь / Get current rendering queue.
     *
     * @return string
     */
    public function getQueue(): string
    {
        return $this->queue;
    }

    /**
     * Задать шаблон для рендера / Change the template for rendering.
     *
     * @param  string $tpl     Текст шаблона / Template string
     * @param  bool   $wrapper Флаг шаблона-обёртки / Set wrapper template if true
     * @return void
     */
    public function setTpl(string $tpl, bool $wrapper = false): void
    {
        if (!empty($this->options['parseLazy'])) {
            $tpl = str_replace('[[!', '[[¡', $tpl);
        }
        if (!$wrapper) {
            $this->tpl = $tpl;
        } else {
            $this->tplWrapper = $tpl;
        }
    }

    /**
     * Задать шаблон-обёртку / Change the wrapper template for rendering.
     *
     * @param  string $tpl Текст шаблона / Wrapper template string
     * @return void
     */
    public function setTplWrapper(string $tpl): void
    {
        $this->setTpl($tpl, true);
    }
    /**
     * Рекурсивно заполнить массив плейсхолдеров / Fill placeholder array recursively.
     *
     * @param  mixed  $value   Значение или массив / Value or nested array
     * @param  string $key     Ключ / Key
     * @param  string $keypath Префикс пути / Keypath prefix
     * @param  string $queue   Очередь / Queue name
     * @return void
     */
    public function setPlaceholders($value = '', $key = '', string $keypath = '', string $queue = ''): void
    {
        if ($this->depth > (int) $this->options['maxdepth']) {
            return;
        }
        $queue   = ($queue !== '') ? $queue : $this->queue;
        $key     = (string) $key;
        $keypath = ($keypath !== '') ? $keypath . '.' . $key : $key;

        if (is_array($value)) {
            $this->depth++;
            foreach ($value as $subkey => $subval) {
                $this->setPlaceholders($subval, (string) $subkey, $keypath, $queue);
            }
            $this->depth--;
        } else {
            $this->placeholders[$queue][$keypath] = $value;
        }
    }

    /**
     * Добавить один плейсхолдер / Add one value to the placeholder array.
     *
     * @param  string $key   Ключ / Key
     * @param  mixed  $value Значение / Value
     * @param  string $queue Очередь / Queue name
     * @return void
     */
    public function setPlaceholder($key, $value, string $queue = ''): void
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        $key   = (string) $key;

        if (is_array($value)) {
            $this->depth++;
            foreach ($value as $subkey => $subval) {
                $this->setPlaceholders($subval, (string) $subkey, $key, $queue);
            }
            $this->depth--;
        } else {
            $this->placeholders[$queue][$key] = $value;
        }
    }

    /**
     * Получить все плейсхолдеры очереди / Get the placeholder array.
     *
     * @param  string               $queue Очередь / Queue name
     * @return array<string, mixed>
     */
    public function getPlaceholders(string $queue = ''): array
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        return $this->placeholders[$queue] ?? [];
    }

    /**
     * Получить значение плейсхолдера / Get a placeholder value by key.
     *
     * @param  string $key   Ключ / Key
     * @param  string $queue Очередь / Queue name
     * @return mixed
     */
    public function getPlaceholder(string $key, string $queue = '')
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        return $this->placeholders[$queue][$key] ?? null;
    }

    /**
     * Очистить плейсхолдеры очереди / Clear the placeholder array.
     *
     * @param  string $queue Очередь / Queue name
     * @return void
     */
    public function clearPlaceholders(string $queue = ''): void
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        unset($this->placeholders[$queue]);
    }

    /**
     * Получить шаблоны очереди / Get the templates object.
     *
     * @param  string $queue Очередь / Queue name
     * @return mixed
     */
    public function getTemplates(string $queue = '')
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        return $this->templates[$queue] ?? null;
    }

    /**
     * Очистить шаблоны очереди / Clear the templates array.
     *
     * @param  string $queue Очередь / Queue name
     * @return void
     */
    public function clearTemplates(string $queue = ''): void
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        unset($this->templates[$queue]);
    }

    /**
     * Подготовить шаблон с префиксными плейсхолдерами / Prepare template with key-based placeholders.
     *
     * @param  string               $key          Префикс плейсхолдеров / Key to prepend to placeholder names
     * @param  array<string, mixed> $placeholders Массив плейсхолдеров / Placeholders
     * @param  string               $queue        Очередь / Queue name
     * @return void
     */
    public function prepareTemplate(string $key = '', array $placeholders = [], string $queue = ''): void
    {
        $queue = ($queue !== '') ? $queue : $this->queue;
        $start = 0.0;

        if (!empty($this->options['profile'])) {
            $this->profile[$queue]['prepare'] = $this->profile[$queue]['prepare'] ?? 0.0;
            $start = microtime(true);
        }

        $keypath = explode('.', $key);

        if (!isset($this->templates[$queue])) {
            $this->templates[$queue]            = new stdClass();
            $this->templates[$queue]->templates = [];
            $this->templates[$queue]->wrapper   = ($this->tplWrapper !== '') ? $this->tplWrapper : '[+wrapper+]';
        }
        $current = &$this->templates[$queue];

        $currentkeypath = '';
        foreach ($keypath as $currentkey) {
            $currentkeypath .= $currentkey . '.';
            if (!isset($current->templates[$currentkey])) {
                $current->templates[$currentkey]            = new stdClass();
                $current->templates[$currentkey]->templates = [];
                $current->templates[$currentkey]->wrapper   = ($this->tplWrapper !== '') ? $this->tplWrapper : '[+wrapper+]';
                $current->templates[$currentkey]->template  = '[+' . trim($currentkeypath, '.') . '+]';
            }
            $current = &$current->templates[$currentkey];
        }

        if ($this->tpl !== '') {
            $current->template = $this->tpl;
            if ($placeholders === []) {
                $placeholders = $this->getPlaceholders($queue);
                foreach ($placeholders as $k => $v) {
                    $k = str_replace($key . '.', '', (string) $k);
                    $current->template = str_replace('[+' . $k . '+]', (string) ($v ?? ''), $current->template);
                }
            } else {
                foreach ($placeholders as $k => $v) {
                    $current->template = str_replace('[+' . $k . '+]', (string) ($v ?? ''), $current->template);
                }
            }
            $current->template = str_replace('[+', '[+' . ltrim($key . '.', '.'), $current->template);
        } else {
            $current->template = '';
        }

        if (empty($current->wrapper)) {
            $current->wrapper = ($this->tplWrapper !== '') ? $this->tplWrapper : '[+wrapper+]';
        }
        unset($current);

        if (!empty($this->options['profile'])) {
            $this->profile[$queue]['prepare'] += microtime(true) - $start;
        }
    }
    /**
     * Рекурсивная сортировка дерева шаблонов по ключу / Recursive sort of templates object by key.
     *
     * @param  stdClass $object Объект шаблонов / Templates object
     * @return void
     */
    private function templatesSortRecursive(stdClass &$object): void
    {
        foreach ($object->templates as &$value) {
            if (is_object($value)) {
                $this->templatesSortRecursive($value);
            }
        }
        ksort($object->templates);
    }

    /**
     * Рекурсивная сборка вложенных шаблонов / Join the templates object recursively.
     *
     * @param  stdClass             $object          Объект шаблонов / Object to flatten
     * @param  string               $prefix          Префикс верхнего уровня / Top-level prefix
     * @param  string               $outputSeparator Разделитель элементов / Separator between elements
     * @return array<string, string>
     */
    private function templatesJoinRecursive(stdClass $object, string $prefix = '', string $outputSeparator = "\r\n"): array
    {
        $return = [];

        if (!empty($object->templates)) {
            $flat = [];
            foreach ($object->templates as $key => $value) {
                $flat = array_merge($flat, $this->templatesJoinRecursive($value, $prefix . $key . '.', $outputSeparator));
            }
            if ($prefix !== '') {
                $trimmed = trim($prefix, '.');
                $inner   = str_replace('[+' . $trimmed . '+]', implode($outputSeparator, $flat), (string) $object->template);
                $return  = [$trimmed => str_replace('[+wrapper+]', $inner, (string) $object->wrapper)];
                foreach ($flat as $key => $value) {
                    $return = str_replace('[+' . $key . '+]', $value, $return);
                }
            } else {
                $return = $flat;
            }
        } else {
            $return = [trim($prefix, '.') => str_replace('[+wrapper+]', (string) $object->template, (string) $object->wrapper)];
        }

        return $return;
    }

    /**
     * Получить данные профилирования / Get profiling value.
     *
     * @param  string $type  Тип метрики / Profiling type
     * @param  string $queue Очередь / Queue name
     * @return float
     */
    public function getProfile(string $type, string $queue = ''): float
    {
        $queue  = ($queue !== '') ? $queue : $this->queue;
        $output = (float) ($this->profile[$queue][$type] ?? 0.0);
        $this->profile[$queue][$type] = 0.0;

        return $output;
    }

    /**
     * Рекурсивно передать переменные в PHx / Set PHx variables recursively.
     *
     * @param  mixed  $value Значение / Value
     * @param  string $key   Ключ / Key
     * @param  string $path  Путь / Keypath
     * @return void
     */
    private function setPHxVariables($value = '', string $key = '', string $path = ''): void
    {
        $keypath = ($path !== '') ? $path . '.' . $key : $key;
        if (is_array($value)) {
            foreach ($value as $subkey => $subval) {
                $this->setPHxVariables($subval, (string) $subkey, $keypath);
            }
        } else {
            $this->phx->setPHxVariable($keypath, $value);
        }
    }

    /**
     * Выполнить рендер очереди через PHx / Process the current queue with placeholders.
     *
     * @param  string $queue           Очередь / Queue name
     * @param  string $outputSeparator Разделитель / Separator between joined elements
     * @param  bool   $clear           Очистить очередь после рендера / Clear queue after process
     * @return string
     */
    public function process(string $queue = '', string $outputSeparator = "\r\n", bool $clear = true): string
    {
        $queue = ($queue !== '') ? $queue : $this->queue;

        if (!empty($this->options['phxcheck'])) {
            $start = 0.0;
            if (!empty($this->options['profile'])) {
                $this->profile[$queue]['render'] = $this->profile[$queue]['render'] ?? 0.0;
                $start = microtime(true);
            }

            if (!empty($this->templates[$queue])) {
                $templates = [];
                foreach ($this->templates[$queue]->templates as $key => $value) {
                    $templates = array_merge($templates, $this->templatesJoinRecursive($value, $key . '.', $outputSeparator));
                }
                $template = implode($outputSeparator, $templates);

                $this->phx->placeholders = [];
                $this->setPHxVariables($this->placeholders[$queue] ?? []);
                $output = $this->phx->Parse($template);

                if (!empty($this->options['parseLazy'])) {
                    $output = str_replace(['[[¡'], ['[[!'], $output);
                }
            } else {
                $output = '';
            }

            if ($clear) {
                $this->clearPlaceholders($queue);
                $this->clearTemplates($queue);
            }

            if (!empty($this->options['profile'])) {
                $this->profile[$queue]['render'] += microtime(true) - $start;
            }
        } else {
            $output  = '<div style="border: 1px solid red;font-weight: bold;margin: 10px;padding: 5px;">';
            $output .= 'Error! This MODx installation is running an older version of the PHx plugin.<br /><br />';
            $output .= 'Please update PHx to version 2.0.0 or higher.<br />OR - Disable the PHx plugin in the MODx Manager.';
            $output .= '</div>';
        }

        return $output;
    }

    /**
     * Получить код шаблона (@FILE, @CODE, @CHUNK) / Get a template chunk.
     *
     * @param  string $tpl Строка шаблона / Template reference
     * @return string
     */
    public function getTemplateChunk(string $tpl): string
    {
        if (!isset($this->modx->chunkieCache) || !is_array($this->modx->chunkieCache)) {
            $this->modx->chunkieCache = [];
        }

        switch (true) {
            case (strncmp($tpl, '@FILE', 5) === 0):
                $filename = trim(substr($tpl, 5), ' :');
                if (!isset($this->modx->chunkieCache['@FILE'])) {
                    $this->modx->chunkieCache['@FILE'] = [];
                }
                if ($filename !== '' && !array_key_exists($filename, $this->modx->chunkieCache['@FILE'])) {
                    $fullPath = (string) $this->options['basepath'] . $filename;
                    $template = is_file($fullPath) ? (string) file_get_contents($fullPath) : '';
                    $this->modx->chunkieCache['@FILE'][$filename] = $template;
                } else {
                    $template = ($filename !== '') ? (string) $this->modx->chunkieCache['@FILE'][$filename] : '';
                }
                break;

            case (strncmp($tpl, '@CODE', 5) === 0):
                $template = trim(substr($tpl, 5), ' :');
                break;

            default:
                $chunkname = (strncmp($tpl, '@CHUNK', 6) === 0) ? trim(substr($tpl, 6), ' :') : $tpl;
                if (!isset($this->modx->chunkieCache['@CHUNK'])) {
                    $this->modx->chunkieCache['@CHUNK'] = [];
                }
                if ($chunkname !== '' && !array_key_exists($chunkname, $this->modx->chunkieCache['@CHUNK'])) {
                    $chunk    = $this->modx->getChunk($chunkname);
                    $template = ($chunk !== false && $chunk !== null && $chunk !== '') ? (string) $chunk : $chunkname;
                    $this->modx->chunkieCache['@CHUNK'][$chunkname] = $template;
                } else {
                    $template = ($chunkname !== '') ? (string) $this->modx->chunkieCache['@CHUNK'][$chunkname] : '';
                }
                break;
        }

        return $template;
    }
}