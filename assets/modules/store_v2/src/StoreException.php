<?php
/**
 * VoloLution Store — исключение модуля / Module exception.
 *
 * Единый тип исключения для всех классов модуля. Сообщение такого исключения
 * считается безопасным для показа администратору: технические детали (пути,
 * трассировка, текст SQL) в него не попадают, они уходят в контекст и в журнал.
 * A single exception type for every module class. The message of such an exception
 * is considered safe to display to an administrator: technical details (paths,
 * stack trace, raw SQL) never end up in it — they go to the context and the log.
 *
 * Namespace Vololution\Store\ — автозагрузка из assets/modules/store/src/
 * (см. spl_autoload_register в store.php), без Composer.
 * Namespace Vololution\Store\ — autoloaded from assets/modules/store/src/
 * (see spl_autoload_register in store.php), with no Composer.
 *
 * @package  Vololution\Store
 * @version  2.0.0
 */

declare(strict_types=1);

namespace Vololution\Store;

// Наследуем стандартное RuntimeException / Extends the standard RuntimeException
use RuntimeException;
use Throwable;

/**
 * Исключение модуля Store / Store module exception.
 *
 * Наследует RuntimeException и добавляет:
 * Inherits RuntimeException and adds:
 *  - код причины в виде константы (для выбора текста в интерфейсе);
 *    a reason code as a constant (used to pick a UI message);
 *  - машиночитаемый контекст (пакет, файл, этап) для журнала;
 *    machine-readable context (package, file, stage) for the log;
 *  - безопасный текст сообщения без абсолютных путей сайта.
 *    a safe message text without absolute site paths.
 */
class StoreException extends RuntimeException
{
    // -----------------------------------------------------------------------
    // Коды причин / Reason codes
    // -----------------------------------------------------------------------

    /** Общая ошибка модуля / Generic module error */
    public const CODE_GENERIC = 0;

    /** Ошибка каталога: сеть, JSON, схема, контрольная сумма / Catalog error: network, JSON, schema, checksum */
    public const CODE_CATALOG = 10;

    /** Ошибка архива: тип, размер, структура, недопустимые пути / Archive error: type, size, layout, forbidden paths */
    public const CODE_ARCHIVE = 20;

    /** Ошибка установки: права на файлы, дескриптор, SQL / Install error: file permissions, descriptor, SQL */
    public const CODE_INSTALL = 30;

    /** Ошибка реестра установленных версий / Installed-versions registry error */
    public const CODE_REGISTRY = 40;

    /** Ошибка безопасности: CSRF, права, сессия / Security error: CSRF, permissions, session */
    public const CODE_SECURITY = 50;

    // -----------------------------------------------------------------------
    // Состояние / State
    // -----------------------------------------------------------------------

    /**
     * Машиночитаемый контекст ошибки / Machine-readable error context.
     *
     * Пример / Example:
     * ['package' => 'simplegallery', 'stage' => 'extract', 'file' => 'assets/plugins/...']
     *
     * @var array<string, mixed>
     */
    private array $context;

    // -----------------------------------------------------------------------
    // Конструктор / Constructor
    // -----------------------------------------------------------------------

    /**
     * Создать исключение модуля / Create a module exception.
     *
     * @param string         $message  Безопасный текст сообщения / Safe message text
     * @param int            $code     Код причины (CODE_*) / Reason code (CODE_*)
     * @param Throwable|null $previous Предыдущее исключение / Previous exception
     * @param array<string, mixed> $context Контекст для журнала / Context for the log
     */
    public function __construct(
        string $message = '',
        int $code = self::CODE_GENERIC,
        ?Throwable $previous = null,
        array $context = []
    ) {
        // Сохраняем контекст до вызова родительского конструктора / Store the context before calling the parent constructor
        $this->context = $context;

        // Инициализируем стандартное исключение / Initialise the standard exception
        parent::__construct($message, $code, $previous);
    }

    // -----------------------------------------------------------------------
    // Фабричные методы / Factory methods
    // -----------------------------------------------------------------------

    /**
     * Обернуть произвольное исключение в исключение модуля / Wrap any exception into a module exception.
     *
     * Исходное исключение сохраняется в previous — для журнала, но не для показа.
     * The original exception is kept in previous — for the log, never for display.
     *
     * @param  Throwable           $previous Исходное исключение / Original exception
     * @param  string              $message  Безопасный текст сообщения / Safe message text
     * @param  int                 $code     Код причины (CODE_*) / Reason code (CODE_*)
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @return self
     */
    public static function wrap(
        Throwable $previous,
        string $message = '',
        int $code = self::CODE_GENERIC,
        array $context = []
    ): self {
        // Пустое сообщение заменяем нейтральным / Replace an empty message with a neutral one
        if ($message === '') {
            $message = 'Store operation failed.';
        }

        return new self($message, $code, $previous, $context);
    }

    /**
     * Ошибка каталога пакетов / Package catalog error.
     *
     * @param  string              $message Текст сообщения / Message text
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @return self
     */
    public static function catalog(string $message, array $context = []): self
    {
        return new self($message, self::CODE_CATALOG, null, $context);
    }

    /**
     * Ошибка архива пакета / Package archive error.
     *
     * @param  string              $message Текст сообщения / Message text
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @return self
     */
    public static function archive(string $message, array $context = []): self
    {
        return new self($message, self::CODE_ARCHIVE, null, $context);
    }

    /**
     * Ошибка установки пакета / Package installation error.
     *
     * @param  string              $message  Текст сообщения / Message text
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @param  Throwable|null      $previous Предыдущее исключение / Previous exception
     * @return self
     */
    public static function install(string $message, array $context = [], ?Throwable $previous = null): self
    {
        return new self($message, self::CODE_INSTALL, $previous, $context);
    }

    /**
     * Ошибка реестра установленных версий / Installed registry error.
     *
     * @param  string              $message Текст сообщения / Message text
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @return self
     */
    public static function registry(string $message, array $context = []): self
    {
        return new self($message, self::CODE_REGISTRY, null, $context);
    }

    /**
     * Ошибка безопасности / Security error.
     *
     * @param  string              $message Текст сообщения / Message text
     * @param  array<string, mixed> $context Контекст для журнала / Context for the log
     * @return self
     */
    public static function security(string $message, array $context = []): self
    {
        return new self($message, self::CODE_SECURITY, null, $context);
    }

    // -----------------------------------------------------------------------
    // Аксессоры / Accessors
    // -----------------------------------------------------------------------

    /**
     * Получить контекст ошибки / Get the error context.
     *
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Получить одно значение контекста / Get a single context value.
     *
     * @param  string $key     Ключ контекста / Context key
     * @param  mixed  $default Значение по умолчанию / Default value
     * @return mixed
     */
    public function getContextValue(string $key, $default = null)
    {
        return $this->context[$key] ?? $default;
    }

    /**
     * Добавить значение в контекст (иммутабельно) / Add a context value (immutably).
     *
     * @param  string $key   Ключ контекста / Context key
     * @param  mixed  $value Значение / Value
     * @return self          Новый экземпляр / A new instance
     */
    public function withContext(string $key, $value): self
    {
        // Копируем контекст, чтобы не менять исходное исключение
        // Copy the context so the original exception stays untouched
        $context = $this->context;
        $context[$key] = $value;

        return new self($this->getMessage(), $this->getCode(), $this->getPrevious(), $context);
    }

    // -----------------------------------------------------------------------
    // Вывод / Output
    // -----------------------------------------------------------------------

    /**
     * Безопасный текст сообщения для интерфейса / Safe message text for the UI.
     *
     * Убираем абсолютный путь сайта, чтобы не раскрывать структуру сервера.
     * Strips the absolute site path so the server layout is not exposed.
     *
     * @return string
     */
    public function getSafeMessage(): string
    {
        $message = $this->getMessage();

        // Абсолютный путь сайта заменяем относительным / Replace the absolute site path with a relative one
        if (defined('MODX_BASE_PATH') && MODX_BASE_PATH !== '') {
            $message = str_replace(MODX_BASE_PATH, '', $message);
        }

        // Убираем возможные дубли слешей после замены / Remove duplicate slashes left after the replacement
        $message = preg_replace('#(?<!:)//+#', '/', $message) ?? $message;

        return trim($message);
    }

    /**
     * Строка для журнала / A single log line.
     *
     * Включает код, сообщение, контекст и место возникновения.
     * Includes the code, the message, the context and the origin.
     *
     * @return string
     */
    public function toLogString(): string
    {
        // Код причины в читаемом виде / The reason code in a readable form
        $code = '#' . $this->getCode();

        // Контекст в компактном JSON / The context as compact JSON
        $context = $this->context === []
            ? ''
            : ' context=' . json_encode($this->context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Предыдущее исключение, если есть / The previous exception, when present
        $previous = '';
        if ($this->getPrevious() !== null) {
            $previous = ' previous=' . get_class($this->getPrevious()) . ': ' . $this->getPrevious()->getMessage();
        }

        // Место возникновения / The origin
        $origin = ' at ' . $this->getFile() . ':' . $this->getLine();

        return $code . ' ' . $this->getMessage() . $context . $previous . $origin;
    }

    /**
     * Строковое представление / String representation.
     *
     * Удобно при отладке: код, сообщение и контекст.
     * Handy while debugging: the code, the message and the context.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->toLogString();
    }
}