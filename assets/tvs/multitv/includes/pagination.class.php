<?php
/**
 * Pagination Class — постраничная навигация multiTV / Pagination helper for multiTV.
 *
 * Адаптировано для Evolution CMS / VoloLution CMS и PHP 8.5+.
 * Adapted for Evolution CMS / VoloLution CMS and PHP 8.5+.
 *
 * @category    Pagination
 * @author      ExpressionEngine Dev Team. Adopted to MODX by Thomas Jakobi
 * @license     http://codeigniter.com
 */

declare(strict_types=1);

class Pagination
{
    /** @var int Общее количество элементов / Total number of items */
    public $total_rows = 0;

    /** @var int Элементов на страницу / Max number of items shown per page */
    public $per_page = 10;

    /** @var int Количество цифровых ссылок до/после текущей / Number of digit links before/after current page */
    public $num_links = 2;

    /** @var int|float Текущая страница или смещение / Current page or offset */
    public $cur_page = 0;

    /** @var bool Использовать номера страниц вместо смещения / Use page numbers instead of offset */
    public $use_page_numbers = false;

    /** @var string|false Текст ссылки на первую страницу / First page link text */
    public $first_link = '&lsaquo; First';

    /** @var string|false Текст ссылки на следующую страницу / Next page link text */
    public $next_link = '&gt;';

    /** @var string|false Текст ссылки на предыдущую страницу / Previous page link text */
    public $prev_link = '&lt;';

    /** @var string|false Текст ссылки на последнюю страницу / Last page link text */
    public $last_link = 'Last &rsaquo;';

    /** @var string Открывающий тег контейнера / Container opening tag */
    public $full_tag_open = '';

    /** @var string Закрывающий тег контейнера / Container closing tag */
    public $full_tag_close = '';

    /** @var string Открывающий тег первой ссылки / First link opening tag */
    public $first_tag_open = '';

    /** @var string Закрывающий тег первой ссылки / First link closing tag */
    public $first_tag_close = '&nbsp;';

    /** @var string Открывающий тег последней ссылки / Last link opening tag */
    public $last_tag_open = '&nbsp;';

    /** @var string Закрывающий тег последней ссылки / Last link closing tag */
    public $last_tag_close = '';

    /** @var string Альтернативный URL первой страницы / Alternative URL for the first page */
    public $first_url = '';

    /** @var string Открывающий тег текущей страницы / Current page opening tag */
    public $cur_tag_open = '&nbsp;<span id="currentPage">';

    /** @var string Закрывающий тег текущей страницы / Current page closing tag */
    public $cur_tag_close = '</span>';

    /** @var string Открывающий тег следующей страницы / Next page opening tag */
    public $next_tag_open = '&nbsp;';

    /** @var string Закрывающий тег следующей страницы / Next page closing tag */
    public $next_tag_close = '&nbsp;';

    /** @var string Открывающий тег предыдущей страницы / Previous page opening tag */
    public $prev_tag_open = '&nbsp;';

    /** @var string Закрывающий тег предыдущей страницы / Previous page closing tag */
    public $prev_tag_close = '';

    /** @var string Открывающий тег номера страницы / Page number opening tag */
    public $num_tag_open = '&nbsp;';

    /** @var string Закрывающий тег номера страницы / Page number closing tag */
    public $num_tag_close = '';

    /** @var string GET-параметр страницы / Page query string parameter name */
    public $page_query_string = 'page';

    /** @var string Дополнительная строка запроса / Additional query string */
    public $original_query_string = '';

    /** @var bool Показывать номера страниц / Display page numbers */
    public $display_pages = true;

    /** @var string CSS-класс ссылок / Anchor CSS class */
    public $anchor_class = '';

    /**
     * Конструктор / Constructor.
     *
     * @param array<string, mixed> $params Параметры инициализации / Initialization parameters
     */
    public function __construct(array $params = [])
    {
        if ($params !== []) {
            $this->initialize($params);
        }

        if ($this->anchor_class !== '') {
            $this->anchor_class = 'class="' . $this->anchor_class . '" ';
        }
    }

    /**
     * Инициализация настроек / Initialize preferences.
     *
     * @param  array<string, mixed> $params Параметры инициализации / Initialization parameters
     * @return void
     */
    public function initialize(array $params = []): void
    {
        foreach ($params as $key => $val) {
            if (property_exists($this, (string) $key)) {
                $this->$key = $val;
            }
        }
    }
    /**
     * Сформировать HTML-ссылки пагинации / Generate the pagination links.
     *
     * @return string
     */
    public function create_links(): string
    {
        global $modx;

        $totalRows = (int) $this->total_rows;
        $perPage   = (int) $this->per_page;

        // Если записей нет или размер страницы <= 0 — пагинация не нужна
        // When total rows or per-page count is zero, nothing to render
        if ($totalRows <= 0 || $perPage <= 0) {
            return '';
        }

        // Общее число страниц / Calculate the total number of pages
        $numPages = (int) ceil($totalRows / $perPage);

        // Если страница всего одна — выводить нечего / Only one page — nothing to output
        if ($numPages <= 1) {
            return '';
        }

        // Базовый индекс первой страницы / Base index for the starting page
        $basePage = $this->use_page_numbers ? 1 : 0;

        // Текущий ID документа в CMS / Current document ID in CMS
        $curId = (int) ($modx->documentObject['id'] ?? ($modx->documentIdentifier ?? 0));

        // Подготовка дополнительной строки запроса / Normalize original query string
        $origQuery = (string) $this->original_query_string;
        if ($origQuery !== '' && ($origQuery[0] === '&' || $origQuery[0] === '?')) {
            $origQuery = substr($origQuery, 1);
        }
        $this->original_query_string = ($origQuery !== '') ? '&' . $origQuery : '';

        // Текущая страница / Normalize current page
        if ($this->use_page_numbers && (int) $this->cur_page === 0) {
            $this->cur_page = $basePage;
        }

        $this->num_links = max(1, (int) $this->num_links);

        if (!is_numeric($this->cur_page)) {
            $this->cur_page = $basePage;
        }

        $curPage = (int) $this->cur_page;

        // Ограничиваем выход за пределы диапазона страниц / Clamp out-of-range page numbers
        if ($this->use_page_numbers) {
            if ($curPage > $numPages) {
                $curPage = $numPages;
            }
        } else {
            if ($curPage > $totalRows) {
                $curPage = ($numPages - 1) * $perPage;
            }
        }

        $uriPageNumber = $curPage;

        if (!$this->use_page_numbers) {
            $curPage = (int) floor(($curPage / $perPage) + 1);
        }

        $this->cur_page = $curPage;

        // Диапазон отображаемых номеров страниц / Start and end digit links
        $start = (($curPage - $this->num_links) > 0) ? $curPage - ($this->num_links - 1) : 1;
        $end   = (($curPage + $this->num_links) < $numPages) ? $curPage + $this->num_links : $numPages;

        $output = '';

        // Ссылка «Первая» / Render the "First" link
        if ($this->first_link !== false && $curPage > ($this->num_links + 1)) {
            $firstUrl = ($this->first_url === '') ? $modx->makeUrl($curId, '', $this->original_query_string) : $this->first_url;
            $output  .= $this->first_tag_open . '<a ' . $this->anchor_class . 'href="' . $firstUrl . '">' . $this->first_link . '</a>' . $this->first_tag_close;
        }

        // Ссылка «Предыдущая» / Render the "Previous" link
        if ($this->prev_link !== false && $curPage !== 1) {
            $i = $this->use_page_numbers ? ($uriPageNumber - 1) : ($uriPageNumber - $perPage);
            if ($i === 1 && $this->first_url !== '') {
                $output .= $this->prev_tag_open . '<a ' . $this->anchor_class . 'href="' . $this->first_url . '">' . $this->prev_link . '</a>' . $this->prev_tag_close;
            } else {
                $query   = ($i === 1) ? $this->original_query_string : $this->page_query_string . '=' . $i . $this->original_query_string;
                $output .= $this->prev_tag_open . '<a ' . $this->anchor_class . 'href="' . $modx->makeUrl($curId, '', $query) . '">' . $this->prev_link . '</a>' . $this->prev_tag_close;
            }
        }

        // Цифровые ссылки страниц / Render page digit links
        if ($this->display_pages !== false) {
            for ($loop = $start - 1; $loop <= $end; $loop++) {
                $i = $this->use_page_numbers ? $loop : (($loop * $perPage) - $perPage);

                if ($i >= $basePage) {
                    if ($curPage === $loop) {
                        $output .= $this->cur_tag_open . $loop . $this->cur_tag_close;
                    } else {
                        $n = ($i === $basePage) ? '' : (string) $i;

                        if ($n === '' && $this->first_url !== '') {
                            $output .= $this->num_tag_open . '<a ' . $this->anchor_class . 'href="' . $this->first_url . '">' . $loop . '</a>' . $this->num_tag_close;
                        } else {
                            $n       = ($n === '') ? '' : $this->page_query_string . '=' . $n;
                            $output .= $this->num_tag_open . '<a ' . $this->anchor_class . 'href="' . $modx->makeUrl($curId, '', $n . $this->original_query_string) . '">' . $loop . '</a>' . $this->num_tag_close;
                        }
                    }
                }
            }
        }

        // Ссылка «Следующая» / Render the "Next" link
        if ($this->next_link !== false && $curPage < $numPages) {
            $i       = $this->use_page_numbers ? ($curPage + 1) : ($curPage * $perPage);
            $output .= $this->next_tag_open . '<a ' . $this->anchor_class . 'href="' . $modx->makeUrl($curId, '', $this->page_query_string . '=' . $i . $this->original_query_string) . '">' . $this->next_link . '</a>' . $this->next_tag_close;
        }

        // Ссылка «Последняя» / Render the "Last" link
        if ($this->last_link !== false && ($curPage + $this->num_links) < $numPages) {
            $i       = $this->use_page_numbers ? $numPages : (($numPages * $perPage) - $perPage);
            $output .= $this->last_tag_open . '<a ' . $this->anchor_class . 'href="' . $modx->makeUrl($curId, '', $this->page_query_string . '=' . $i . $this->original_query_string) . '">' . $this->last_link . '</a>' . $this->last_tag_close;
        }

        // Убираем двойные слеши в относительных путях / Strip double slashes
        $output = (string) preg_replace('#([^:])//+#', '\1/', $output);

        return $this->full_tag_open . $output . $this->full_tag_close;
    }
}
