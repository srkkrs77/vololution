<?php
/**
 * PHx (Placeholders Xtended) — парсер модификаторов плейсхолдеров для multiTV.
 * PHx (Placeholders Xtended) — placeholder modifier parser for multiTV.
 *
 * Адаптировано для Evolution CMS / VoloLution CMS и PHP 8.5+.
 * Adapted for Evolution CMS / VoloLution CMS and PHP 8.5+.
 *
 * @version 2.1.4
 * @author  Armand "bS" Pondman (apondman@zerobarrier.nl)
 */

declare(strict_types=1);

class PHxParser
{
    /** @var array<string, mixed> Плейсхолдеры парсера / Parser placeholders */
    public array $placeholders = [];

    /** @var string Имя парсера / Parser name */
    public string $name = 'PHx';

    /** @var string Версия парсера / Parser version */
    public string $version = '2.1.4';

    /** @var array<string, mixed> Данные текущего пользователя / Current user info */
    public array $user = [];

    /** @var array<string, array<string, mixed>> Внутренний кэш / Internal cache */
    public array $cache = [];

    /** @var array<int, array<int, string>> Маски неактивных скобок / Safe-tag masks */
    public array $safetags = [];

    /** @var array<int, string> Журнал отладки / Debug log lines */
    public array $console = [];

    /** @var int Флаг режима отладки / Debug mode flag */
    public int $debug = 0;

    /** @var bool Флаг записи в лог / Flag indicating log entries exist */
    public bool $debugLog = false;

    /** @var int Текущий проход парсера / Current parsing pass */
    public int $curPass = 0;

    /** @var int Максимум проходов парсера / Maximum parsing passes */
    public int $maxPasses = 50;

    /** @var array<string, mixed> Кэш сниппетов / Snippet swap cache */
    public array $swapSnippetCache = [];

    /**
     * Конструктор / Constructor.
     *
     * @param int|string $debug   Включить отладку / Enable debug mode
     * @param int|string $maxpass Максимум проходов / Max parsing passes
     */
    public function __construct($debug = 0, $maxpass = 50)
    {
        global $modx;

        $this->name          = 'PHx';
        $this->version       = '2.1.4';
        $this->user['mgrid'] = isset($_SESSION['mgrInternalKey']) ? (int) $_SESSION['mgrInternalKey'] : 0;
        $this->user['usrid'] = isset($_SESSION['webInternalKey']) ? (int) $_SESSION['webInternalKey'] : 0;
        $this->user['id']    = ($this->user['usrid'] > 0) ? (-$this->user['usrid']) : $this->user['mgrid'];

        $this->cache['cm'] = [];
        $this->cache['ui'] = [];
        $this->cache['mo'] = [];

        $this->safetags[0][0] = '~(?<![\[]|^\^)\[(?=[^\+\*\(\[]|$)~s';
        $this->safetags[0][1] = '~(?<=[^\+\*\)\]]|^)\](?=[^\]]|$)~s';
        $this->safetags[1][0] = '&_PHX_INTERNAL_091_&';
        $this->safetags[1][1] = '&_PHX_INTERNAL_093_&';
        $this->safetags[2][0] = '[';
        $this->safetags[2][1] = ']';

        $this->console          = [];
        $this->debug            = ($debug !== '' && $debug !== null) ? (int) $debug : 0;
        $this->debugLog         = false;
        $this->curPass          = 0;
        $this->maxPasses        = ($maxpass !== '' && $maxpass !== null) ? (int) $maxpass : 50;
        $this->swapSnippetCache = [];

        if (isset($modx) && is_object($modx)) {
            $modx->setPlaceholder('phx', '&_PHX_INTERNAL_&');
        }
    }

    /**
     * Событие плагина MODX / Plugin event hook for MODX.
     *
     * @return void
     */
    public function OnParseDocument(): void
    {
        global $modx;
        $template             = (string) ($modx->documentOutput ?? '');
        $modx->documentOutput = $this->Parse($template);
    }

    /**
     * Основной цикл разбора шаблона / Preparation, cleaning and parsing.
     *
     * @param  string|null $template Исходный шаблон / Source template
     * @return string
     */
    public function Parse($template = ''): string
    {
        global $modx;

        $template = (string) ($template ?? '');

        if ($this->curPass >= $this->maxPasses) {
            return $template;
        }

        $st       = md5($template);
        $template = (string) preg_replace($this->safetags[0], $this->safetags[1], $template);
        $template = $this->ParseValues($template);

        preg_match_all('~\[(\+|\*|\()([^:\+\[\]]+)([^\[\]]*?)(\1|\))\]~s', $template, $matches);
        if (!empty($matches[0])) {
            $template = str_replace($matches[0], '', $template);
            $this->Log("Cleaning unsolved tags: \n" . implode("\n", $matches[2]));
        }

        $template = str_replace($this->safetags[1], $this->safetags[2], $template);
        $et       = md5($template);

        if ($st !== $et) {
            $template = $this->Parse($template);
        }

        if ($this->debug && $this->debugLog) {
            $modx->logEvent($this->curPass, 1, $this->createEventLog(), $this->name . ' ' . $this->version);
            $this->debugLog = false;
        }

        return $template;
    }

    /**
     * Поиск и замена тегов в шаблоне / Tag detection and replacements.
     *
     * @param  string|null $template Шаблон / Template
     * @return string
     */
    public function ParseValues($template = ''): string
    {
        global $modx;

        $template = (string) ($template ?? '');
        $this->curPass++;
        $st = md5($template);

        $this->LogPass();

        // Чанки MODX / MODX Chunks
        $this->Log('MODx Chunks -> Merging all chunk tags');
        $template = (string) $modx->mergeChunkContent($template);

        // Сниппеты MODX / MODX Snippets
        if (preg_match_all('~\[(\[)([^\[]*?)(\])\]~s', $template, $matches)) {
            $count       = count($matches[0]);
            $var_search  = [];
            $var_replace = [];

            for ($i = 0; $i < $count; $i++) {
                $snippet = $matches[2][$i];
                $this->Log('MODx Snippet -> ' . $snippet);

                $replace = (string) $modx->evalSnippets('[[' . $snippet . ']]');
                $this->LogSnippet($replace);

                $var_search[]  = $matches[0][$i];
                $var_replace[] = $replace;
            }
            $template = str_replace($var_search, $var_replace, $template);
        }

        // Теги PHx и MODX / PHx / MODX Tags
        if (preg_match_all('~\[(\+|\*|\()([^:\+\[\]]+)([^\[\]]*?)(\1|\))\]~s', $template, $matches)) {
            $count       = count($matches[0]);
            $var_search  = [];
            $var_replace = [];

            for ($i = 0; $i < $count; $i++) {
                $replace      = '';
                $match        = $matches[0][$i];
                $type         = $matches[1][$i];
                $input        = $matches[2][$i];
                $modifiers    = $matches[3][$i];
                $var_search[] = $match;

                switch ($type) {
                    case '*':
                        $this->Log('MODx TV/DV: ' . $input);
                        $input   = (string) $modx->mergeDocumentContent('[*' . $input . '*]');
                        $replace = $this->Filter($input, $modifiers);
                        break;

                    case '(':
                        $this->Log('MODx Setting variable: ' . $input);
                        $input   = (string) $modx->mergeSettingsContent('[(' . $input . ')]');
                        $replace = $this->Filter($input, $modifiers);
                        break;

                    default:
                        $this->Log('MODx / PHx placeholder variable: ' . $input);
                        if (!array_key_exists($input, $this->placeholders) && !array_key_exists($input, $modx->placeholders)) {
                            $replace = $match;
                            $this->Log("  |--- Skipping - hasn't been set yet.");
                        } else {
                            $input   = $this->getPHxVariable($input);
                            $replace = $this->Filter($input, $modifiers);
                        }
                        break;
                }
                $var_replace[] = (string) ($replace ?? '');
            }
            $template = str_replace($var_search, $var_replace, $template);
        }

        $et = md5($template);

        if ($this->curPass === $this->maxPasses) {
            $this->Log('Max passes reached. Infinite loop protection so exiting.');
        }

        if (($this->curPass < $this->maxPasses) && ($st !== $et)) {
            $template = $this->ParseValues($template);
        }

        return $template;
    }

    /**
     * Применить цепочку модификаторов / Modifier detection and processing.
     *
     * @param  mixed  $input     Входное значение / Input value
     * @param  string $modifiers Строка модификаторов / Modifiers string
     * @return string
     */
    public function Filter($input, string $modifiers): string
    {
        global $modx;

        $output = (string) ($input ?? '');
        $this->Log("  |--- Input = '" . $output . "'");

        if (preg_match_all('~:([^:=]+)(?:=`(.*?)`(?=:[^:=]+|$))?~s', $modifiers, $matches)) {
            $modifier_cmd   = $matches[1];
            $modifier_value = $matches[2];
            $count          = count($modifier_cmd);
            $condition      = [];

            for ($i = 0; $i < $count; $i++) {
                $output = trim((string) ($output ?? ''));
                $cmd    = $modifier_cmd[$i];
                $val    = (string) ($modifier_value[$i] ?? '');

                $this->Log("  |--- Modifier = '" . $cmd . "'");
                if ($val !== '') {
                    $this->Log("  |--- Options = '" . $val . "'");
                }

                switch ($cmd) {
                    // Условные модификаторы / Conditional Modifiers
                    case 'input':
                    case 'if':
                        $output = $val;
                        break;
                    case 'equals':
                    case 'is':
                    case 'eq':
                        $condition[] = (int) ($output == $val);
                        break;
                    case 'notequals':
                    case 'isnot':
                    case 'isnt':
                    case 'ne':
                        $condition[] = (int) ($output != $val);
                        break;
                    case 'isgreaterthan':
                    case 'isgt':
                    case 'eg':
                        $condition[] = (int) ($output >= $val);
                        break;
                    case 'islowerthan':
                    case 'islt':
                    case 'el':
                        $condition[] = (int) ($output <= $val);
                        break;
                    case 'greaterthan':
                    case 'gt':
                        $condition[] = (int) ($output > $val);
                        break;
                    case 'lowerthan':
                    case 'lt':
                        $condition[] = (int) ($output < $val);
                        break;
                    case 'isinrole':
                    case 'ir':
                    case 'memberof':
                    case 'mo':
                        if ($output === '&_PHX_INTERNAL_&') {
                            $output = $this->user['id'];
                        }
                        $grps        = ($val !== '') ? explode(',', $val) : [];
                        $condition[] = (int) $this->isMemberOfWebGroupByUserId($output, $grps);
                        break;
                    case 'or':
                        $condition[] = '||';
                        break;
                    case 'and':
                        $condition[] = '&&';
                        break;
                    case 'show':
                        $conditional = implode(' ', $condition);
                        $isvalid     = ($conditional !== '') ? (int) eval('return (' . $conditional . ');') : 0;
                        if (!$isvalid) {
                            $output = '';
                        }
                        break;
                    case 'then':
                        $conditional = implode(' ', $condition);
                        $isvalid     = ($conditional !== '') ? (int) eval('return (' . $conditional . ');') : 0;
                        $output      = $isvalid ? $val : '';
                        break;
                    case 'else':
                        $conditional = implode(' ', $condition);
                        $isvalid     = ($conditional !== '') ? (int) eval('return (' . $conditional . ');') : 0;
                        if (!$isvalid) {
                            $output = $val;
                        }
                        break;
                    case 'select':
                        $raw = explode('&', $val);
                        $map = [];
                        foreach ($raw as $item) {
                            $mi = explode('=', $item, 2);
                            if (isset($mi[1])) {
                                $map[$mi[0]] = $mi[1];
                            }
                        }
                        $output = $map[(string) $output] ?? '';
                        break;
                    // Строковые модификаторы / String Modifiers
                    case 'lcase':
                        $output = strtolower((string) $output);
                        break;
                    case 'ucase':
                        $output = strtoupper((string) $output);
                        break;
                    case 'ucfirst':
                        $output = ucfirst((string) $output);
                        break;
                    case 'htmlent':
                        $charset = (string) ($modx->config['etomite_charset'] ?? ($modx->config['modx_charset'] ?? 'UTF-8'));
                        $output  = htmlentities((string) $output, ENT_QUOTES, $charset);
                        break;
                    case 'esc':
                        $output = (string) preg_replace('/&amp;(#[0-9]+|[a-z]+);/i', '&$1;', htmlspecialchars((string) $output, ENT_QUOTES, 'UTF-8'));
                        $output = str_replace(['[', ']', '`'], ['&#91;', '&#93;', '&#96;'], $output);
                        break;
                    case 'strip':
                        $output = (string) preg_replace('~([\n\r\t\s]+)~', ' ', (string) $output);
                        break;
                    case 'notags':
                        $output = strip_tags((string) $output);
                        break;
                    case 'length':
                    case 'len':
                        $output = (string) strlen((string) $output);
                        break;
                    case 'reverse':
                        $output = strrev((string) $output);
                        break;
                    case 'wordwrap':
                        $wrapat = (int) $val > 0 ? (int) $val : 70;
                        $output = (string) preg_replace('~([^\s]{' . $wrapat . '})(?=[^\s])~u', '$1 ', (string) $output);
                        break;
                    case 'limit':
                        $limit  = (int) $val > 0 ? (int) $val : 100;
                        $output = substr((string) $output, 0, $limit);
                        break;

                    // Специальные функции / Special functions
                    case 'math':
                        $filter = (string) preg_replace('~([a-zA-Z\n\r\t\s])~', '', $val);
                        $filter = str_replace('?', (string) $output, $filter);
                        $output = ($filter !== '') ? (string) eval('return ' . $filter . ';') : '';
                        break;
                    case 'ifempty':
                        if (empty($output)) {
                            $output = $val;
                        }
                        break;
                    case 'nl2br':
                        $output = nl2br((string) $output);
                        break;
                    case 'date':
                        $output = $this->formatStrftimeCompat($val, (int) $output);
                        break;
                    case 'set':
                        $c = $i + 1;
                        if ($count > $c && $modifier_cmd[$c] === 'value') {
                            $output = (string) preg_replace('~([^a-zA-Z0-9])~', '', $val);
                        }
                        break;
                    case 'value':
                        if ($i > 0 && $modifier_cmd[$i - 1] === 'set') {
                            $modx->setPlaceholder('phx.' . $output, $val);
                        }
                        $output = '';
                        break;
                    case 'md5':
                        $output = md5((string) $output);
                        break;
                    case 'userinfo':
                        if ($output === '&_PHX_INTERNAL_&') {
                            $output = $this->user['id'];
                        }
                        $output = (string) $this->ModUser($output, $val);
                        break;
                    case 'inrole':
                        if ($output === '&_PHX_INTERNAL_&') {
                            $output = $this->user['id'];
                        }
                        $grps   = ($val !== '') ? explode(',', $val) : [];
                        $output = (string) ((int) $this->isMemberOfWebGroupByUserId($output, $grps));
                        break;
                    default:
                        $cm = '';
                        if (!array_key_exists($cmd, $this->cache['cm'])) {
                            $escapedCmd = $modx->db->escape('phx:' . $cmd);
                            $tbl        = $modx->getFullTableName('site_snippets');
                            $sql        = "SELECT snippet FROM {$tbl} WHERE {$tbl}.name='{$escapedCmd}';";
                            $result     = $modx->db->query($sql);
                            if ($modx->db->getRecordCount($result) === 1) {
                                $row = $modx->db->getRow($result);
                                $cm  = $this->cache['cm'][$cmd] = (string) ($row['snippet'] ?? '');
                                $this->Log('  |--- DB -> Custom Modifier');
                            } elseif ($modx->db->getRecordCount($result) === 0) {
                                $filename = MODX_BASE_PATH . 'assets/plugins/phx/modifiers/' . $cmd . '.phx.php';
                                if (is_file($filename)) {
                                    $file_contents = (string) file_get_contents($filename);
                                    $file_contents = str_replace(['<?php', '?>', '<?'], '', $file_contents);
                                    $cm            = $this->cache['cm'][$cmd] = $file_contents;
                                    $this->Log("  |--- File ($filename) -> Custom Modifier");
                                }
                            }
                        } else {
                            $cm = (string) $this->cache['cm'][$cmd];
                            $this->Log('  |--- Cache -> Custom Modifier');
                        }
                        if ($cm !== '') {
                            ob_start();
                            $options = $val;
                            $custom  = eval($cm);
                            $msg     = (string) ob_get_clean();
                            $output  = $msg . (string) ($custom ?? '');
                        }
                        break;
                }

                if ($condition !== []) {
                    $this->Log("  |--- Condition = '" . $condition[count($condition) - 1] . "'");
                }
                $this->Log("  |--- Output = '" . $output . "'");
            }
        }

        return (string) ($output ?? '');
    }

    /**
     * Замена устаревшей strftime() для PHP 8.1+ / Replacement for deprecated strftime() on PHP 8.1+.
     *
     * @param  string $format    Формат даты / Date format
     * @param  int    $timestamp Метка времени Unix / Unix timestamp
     * @return string
     */
    private function formatStrftimeCompat(string $format, int $timestamp): string
    {
        if ($format === '') {
            return '';
        }

        $map = [
            '%d' => 'd',
            '%e' => 'j',
            '%m' => 'm',
            '%Y' => 'Y',
            '%y' => 'y',
            '%H' => 'H',
            '%I' => 'h',
            '%M' => 'i',
            '%S' => 's',
            '%p' => 'A',
            '%P' => 'a',
            '%a' => 'D',
            '%A' => 'l',
            '%b' => 'M',
            '%B' => 'F',
            '%j' => 'z',
            '%W' => 'W',
            '%w' => 'w',
            '%Z' => 'T',
            '%%' => '%',
        ];

        $dateFormat = strtr($format, $map);

        return date($dateFormat, $timestamp);
    }

    /**
     * Сформировать HTML-лог отладки / Build debug event log.
     *
     * @return string
     */
    public function createEventLog(): string
    {
        if ($this->console !== []) {
            $console       = implode("\n", $this->console);
            $this->console = [];
            return '<pre style="overflow: auto;"> ' . $console . ' </pre>';
        }

        return '';
    }

    /**
     * Экранировать строку для лога / Clean string for debug log.
     *
     * @param  string|null $string Исходная строка / Source string
     * @return string
     */
    public function LogClean($string): string
    {
        $string = (string) preg_replace('/&amp;(#[0-9]+|[a-z]+);/i', '&$1;', htmlspecialchars((string) ($string ?? ''), ENT_QUOTES, 'UTF-8'));
        return str_replace(['[', ']', '`'], ['&#91;', '&#93;', '&#96;'], $string);
    }

    /**
     * Добавить запись в лог / Add log entry.
     *
     * @param  string $string Текст сообщения / Message
     * @return void
     */
    public function Log(string $string): void
    {
        if ($this->debug) {
            $this->debugLog  = true;
            $this->console[] = (count($this->console) + 1 - $this->curPass) . ' [' . date('H:i:s') . '] ' . $this->LogClean($string);
        }
    }

    /**
     * Записать вывод сниппета в лог / Log snippet output.
     *
     * @param  string $string Вывод сниппета / Snippet output
     * @return void
     */
    public function LogSnippet(string $string): void
    {
        if ($this->debug) {
            $this->debugLog  = true;
            $this->console[] = (count($this->console) + 1 - $this->curPass) . ' [' . date('H:i:s') . "]   |--- Returns: <div style='margin: 10px;'>" . $this->LogClean($string) . '</div>';
        }
    }

    /**
     * Зафиксировать проход парсера в логе / Log parsing pass.
     *
     * @return void
     */
    public function LogPass(): void
    {
        $this->console[] = "<div style='margin: 2px; margin-top: 5px; border-bottom: 1px solid black;'>Pass " . $this->curPass . '</div>';
    }

    /**
     * Записать исходник в лог / Log template source.
     *
     * @param  string $string Исходный текст / Source text
     * @return void
     */
    public function LogSource(string $string): void
    {
        $this->console[] = "<div style='margin: 2px; margin-top: 5px; border-bottom: 1px solid black;'>Source:</div>" . $this->LogClean($string);
    }

    /**
     * Получить поле профиля пользователя / Get specified field from user record.
     *
     * @param  int|string $userid ID пользователя / User ID
     * @param  string     $field  Имя поля / Field name
     * @return mixed
     */
    public function ModUser($userid, string $field)
    {
        global $modx;

        $uid = (int) $userid;
        if (!array_key_exists($uid, $this->cache['ui'])) {
            $user                    = ($uid < 0) ? $modx->getWebUserInfo(-$uid) : $modx->getUserInfo($uid);
            $this->cache['ui'][$uid] = is_array($user) ? $user : [];
        } else {
            $user = $this->cache['ui'][$uid];
        }

        return $user[$field] ?? '';
    }

    /**
     * Проверить принадлежность веб-пользователя к группам / Check webgroup membership.
     *
     * @param  int|string        $userid     ID пользователя / User ID
     * @param  array<int,string> $groupNames Имена групп / Group names
     * @return bool
     */
    public function isMemberOfWebGroupByUserId($userid = 0, array $groupNames = []): bool
    {
        global $modx;

        if ($groupNames === []) {
            return false;
        }

        $uid = abs((int) $userid);

        if (!array_key_exists($uid, $this->cache['mo'])) {
            $tbl                      = $modx->getFullTableName('webgroup_names');
            $tbl2                     = $modx->getFullTableName('web_groups');
            $sql                      = "SELECT wgn.name FROM {$tbl} wgn INNER JOIN {$tbl2} wg ON wg.webgroup=wgn.id AND wg.webuser='{$uid}'";
            $grpNames                 = $modx->db->getColumn('name', $sql);
            $this->cache['mo'][$uid] = is_array($grpNames) ? $grpNames : [];
        } else {
            $grpNames = $this->cache['mo'][$uid];
        }

        foreach ($groupNames as $v) {
            if (in_array(trim((string) $v), $grpNames, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Получить значение плейсхолдера PHx или MODX / Get PHx or MODX placeholder value.
     *
     * @param  string $name Имя плейсхолдера / Placeholder name
     * @return mixed
     */
    public function getPHxVariable(string $name)
    {
        global $modx;

        if (array_key_exists($name, $this->placeholders)) {
            return $this->placeholders[$name];
        }

        return $modx->getPlaceholder($name);
    }

    /**
     * Установить плейсхолдер PHx / Set PHx placeholder variable.
     *
     * @param  string $name  Имя плейсхолдера / Placeholder name
     * @param  mixed  $value Значение / Value
     * @return void
     */
    public function setPHxVariable(string $name, $value): void
    {
        if ($name !== 'phx') {
            $this->placeholders[$name] = $value;
        }
    }
}