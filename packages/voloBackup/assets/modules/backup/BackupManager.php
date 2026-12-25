<?php
declare(strict_types=1);

/**
 * VoloLution Backup 2.0.0 — сервис создания резервных копий.
 * VoloLution Backup 2.0.0 — backup creation service.
 *
 * Автономный класс без внешних зависимостей. Использует штатное соединение
 * Evo (`$modx->db->conn`) только для чтения и никогда не открывает новое.
 * Standalone class with no external dependencies. It reuses the Evo
 * connection (`$modx->db->conn`) for reading only and never opens a new one.
 *
 * Что осознанно НЕ делается / What is deliberately NOT done:
 *  - соединение не закрывается: mysqli::close() не вызывается, внутренние
 *    флаги DBAPI не меняются;
 *    the connection is not closed: mysqli::close() is never called and
 *    DBAPI internal flags stay untouched;
 *  - согласованный snapshot по всем таблицам не заявляется;
 *    no consistent snapshot across all tables is claimed;
 *  - дамп не собирается целиком в PHP-переменной.
 *    the dump is never accumulated in a single PHP variable.
 *
 * @package VoloLution\Modules\Backup
 * @version 2.0.0
 */

/**
 * Контролируемая ошибка резервного копирования.
 * Controlled backup error.
 */
final class BackupException extends RuntimeException
{
}

/**
 * Менеджер резервного копирования.
 * Backup manager.
 */
final class BackupManager
{
    /** Шаблон допустимого имени готового архива / Allowed archive name pattern */
    private const ARCHIVE_PATTERN = '/^backup_\d{8}_\d{6}(?:_[a-z]+)?\.zip$/';

    /** Максимум строк в одном INSERT / Maximum rows per single INSERT */
    private const MAX_ROWS_PER_INSERT = 500;

    /** Максимум байт в одном INSERT / Maximum bytes per single INSERT */
    private const MAX_INSERT_BYTES = 4194304; /* 4 MB */

    /** Объект ядра Evo / The Evo core object */
    private object $modx;

    /** Реальный корень сайта / Real site root directory */
    private string $siteRoot = '';

    /**
     * @param object $modx Объект ядра Evolution CMS / Evolution CMS core object
     */
    public function __construct(object $modx)
    {
        $this->modx = $modx;
    }

    /**
     * Каталог хранения архивов.
     * Archives storage directory.
     */
    public function getBackupDirectory(): string
    {
        return MODX_BASE_PATH . 'assets/backups/';
    }

    /**
     * Создать резервную копию и вернуть имя опубликованного архива.
     * Creates a backup and returns the published archive name.
     *
     * @throws BackupException При любой контролируемой ошибке / On any controlled error
     */
    public function createBackup(bool $includeDb = true, bool $includeFiles = true): string
    {
        /* Расширение ZIP должно быть доступно до начала работы.
           The ZIP extension must be available before we start. */
        if (!class_exists('ZipArchive')) {
            throw new BackupException('ZipArchive extension is not available');
        }

        if (!$includeDb && !$includeFiles) {
            throw new BackupException('Nothing selected for backup');
        }

        $backupDir = $this->getBackupDirectory();
        $this->ensureDirectory($backupDir);

        $realRoot = realpath(MODX_BASE_PATH);
        if ($realRoot === false || !is_dir($realRoot)) {
            throw new BackupException('Site root directory is not resolvable');
        }
        /* Корень без завершающего разделителя: используется для проверки
           вложенности путей при обходе файлов.
           Root without a trailing separator: used to verify path containment
           while walking the file tree. */
        $this->siteRoot = rtrim($realRoot, DIRECTORY_SEPARATOR);

        $tempZipPath = $this->makeTempZipPath($backupDir);
        $tempSqlPath = null;
        $zip = null;
        $zipIsOpen = false;
        $published = false;

        /*
         * Соединение с БД во время упаковки файлов остаётся открытым.
         * mysqli::close() не вызывается, внутренние флаги DBAPI не меняются:
         * это совместимо с DBAPI Evo 1.4.37 и не требует угадывать методы
         * disconnect()/connect().
         * The DB connection stays open while files are packed. mysqli::close()
         * is never called and DBAPI internal flags stay untouched: this is
         * compatible with the Evo 1.4.37 DBAPI and needs no guessing about
         * disconnect()/connect().
         */
        try {
            $zip = new ZipArchive();
            $openResult = $zip->open($tempZipPath, ZipArchive::CREATE);
            if ($openResult !== true) {
                throw new BackupException('Cannot create temporary ZIP archive');
            }
            $zipIsOpen = true;

            if ($includeDb) {
                $tempSqlPath = $this->makeTempSqlPath();
                $this->dumpDatabaseToFile($tempSqlPath);

                /*
                 * addFile() не читает файл сразу: ZipArchive может обращаться
                 * к нему вплоть до close(). Поэтому временный SQL удаляется
                 * только в finally, после закрытия архива.
                 * addFile() does not read the file immediately: ZipArchive may
                 * access it until close(). That is why the temporary SQL file
                 * is removed in finally, after the archive has been closed.
                 */
                if (!$zip->addFile($tempSqlPath, 'database.sql')) {
                    throw new BackupException('Cannot add database dump to the archive');
                }
            }

            if ($includeFiles) {
                $excludedAbsolute = [];
                $realTempZip = realpath($tempZipPath);
                $excludedAbsolute[] = $realTempZip !== false ? $realTempZip : $tempZipPath;

                if ($tempSqlPath !== null) {
                    $realTempSql = realpath($tempSqlPath);
                    $excludedAbsolute[] = $realTempSql !== false ? $realTempSql : $tempSqlPath;
                }

                $this->addSiteFilesToArchive($zip, $excludedAbsolute);
            }

            /* Архив публикуется только после успешного закрытия.
               The archive is published only after a successful close. */
            if ($zip->close() !== true) {
                throw new BackupException('Cannot finalize ZIP archive');
            }
            $zipIsOpen = false;
            $zip = null;

            $finalName = $this->pickFinalName($backupDir);
            $finalPath = $backupDir . $finalName;

            /* Никогда не перезаписываем готовый архив.
               Never overwrite an existing archive. */
            if (file_exists($finalPath)) {
                throw new BackupException('Target archive already exists');
            }
            if (!@rename($tempZipPath, $finalPath)) {
                throw new BackupException('Cannot publish the archive');
            }
            $published = true;

            return $finalName;
        } finally {
            /* Закрываем архив до удаления временного SQL.
               Close the archive before removing the temporary SQL file. */
            if ($zipIsOpen && $zip instanceof ZipArchive) {
                @$zip->close();
            }
            if ($tempSqlPath !== null && is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
            /* Неопубликованный временный архив удаляем.
               An unpublished temporary archive is removed. */
            if (!$published && is_file($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }
    }

    /**
     * Получить штатное соединение mysqli из DBAPI Evo.
     * Get the native mysqli connection from the Evo DBAPI.
     *
     * Предположение / Assumption: DBAPI Evo 1.4.37 хранит объект mysqli
     * в публичном свойстве `conn`. Соединение не создаётся заново.
     * DBAPI Evo 1.4.37 keeps the mysqli object in the public `conn` property.
     * No new connection is created.
     *
     * @throws BackupException Если соединение недоступно / If unavailable
     */
    private function getConnection(): mysqli
    {
        $db = null;
        if (isset($this->modx->db) && is_object($this->modx->db)) {
            $db = $this->modx->db;
        }

        if ($db === null || !isset($db->conn) || !($db->conn instanceof mysqli)) {
            throw new BackupException('Evo database connection is not available');
        }

        return $db->conn;
    }

    /**
     * Безопасно создать каталог архивов.
     * Safely create the backups directory.
     *
     * @throws BackupException Если каталог создать или записать нельзя / If unusable
     */
    private function ensureDirectory(string $directory): void
    {
        $normalized = rtrim($directory, "/\\") . DIRECTORY_SEPARATOR;

        if (!is_dir($normalized)) {
            /* Минимально необходимые права: 0755.
               Minimal required permissions: 0755. */
            @mkdir($normalized, 0755, true);
        }

        if (!is_dir($normalized)) {
            throw new BackupException('Backup directory cannot be created');
        }
        if (!is_writable($normalized)) {
            throw new BackupException('Backup directory is not writable');
        }
    }

    /**
     * Уникальное временное имя ZIP в каталоге бэкапов.
     * Unique temporary ZIP name inside the backups directory.
     *
     * Расширение `.zip.part` не попадает под ARCHIVE_PATTERN, поэтому
     * недописанный архив никогда не виден в списке готовых.
     * The `.zip.part` extension does not match ARCHIVE_PATTERN, so a partially
     * written archive never appears in the list of finished backups.
     */
    private function makeTempZipPath(string $directory): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = $directory . 'tmp_backup_' . date('Ymd_His') . '_'
                . bin2hex(random_bytes(6)) . '.zip.part';
            if (!file_exists($candidate)) {
                return $candidate;
            }
        }

        throw new BackupException('Cannot allocate temporary ZIP name');
    }

    /**
     * Уникальное временное имя SQL-дампа в системном temp.
     * Unique temporary SQL dump name in the system temp directory.
     */
    private function makeTempSqlPath(): string
    {
        $tempDir = sys_get_temp_dir();
        if ($tempDir === '' || !is_dir($tempDir)) {
            throw new BackupException('System temporary directory is not available');
        }

        return rtrim($tempDir, "/\\") . DIRECTORY_SEPARATOR
            . 'backup_sql_' . bin2hex(random_bytes(8)) . '.sql';
    }

    /**
     * Подобрать свободное финальное имя архива.
     * Pick a free final archive name.
     *
     * Формат: backup_YYYYMMDD_HHMMSS.zip или backup_YYYYMMDD_HHMMSS_a.zip.
     * Format: backup_YYYYMMDD_HHMMSS.zip or backup_YYYYMMDD_HHMMSS_a.zip.
     */
    private function pickFinalName(string $directory): string
    {
        $stamp = date('Ymd_His');
        $baseName = 'backup_' . $stamp . '.zip';

        if (!file_exists($directory . $baseName)) {
            return $baseName;
        }

        for ($index = 1; $index <= 1000; $index++) {
            $suffix = $this->letterSuffix($index);
            if (preg_match('/^[a-z]{1,3}$/', $suffix) !== 1) {
                break;
            }
            $candidate = 'backup_' . $stamp . '_' . $suffix . '.zip';
            if (!file_exists($directory . $candidate)) {
                return $candidate;
            }
        }

        throw new BackupException('Cannot allocate a unique archive name');
    }

    /**
     * Суффикс из строчных букв: 1 → a, 26 → z, 27 → aa.
     * Lowercase letter suffix: 1 → a, 26 → z, 27 → aa.
     */
    private function letterSuffix(int $number): string
    {
        $suffix = '';
        while ($number > 0) {
            $number--;
            $suffix = chr(97 + ($number % 26)) . $suffix;
            $number = intdiv($number, 26);
        }

        return $suffix;
    }

    /**
     * Потоково записать SQL-дамп в файл.
     * Stream the SQL dump into a file.
     *
     * @throws BackupException При ошибке файла или БД / On file or DB errors
     */
    private function dumpDatabaseToFile(string $sqlFilePath): void
    {
        $conn = $this->getConnection();
        $charset = $this->getConnectionCharset($conn);
        $serverVersion = $this->readServerVersion($conn);

        try {
            /* 'xb' — эксклюзивное создание: файл не будет перезаписан.
               'xb' — exclusive creation: the file is never overwritten. */
            $handle = fopen($sqlFilePath, 'xb');
        } catch (Throwable $error) {
            throw new BackupException('Cannot open temporary SQL file', 0, $error);
        }

        if (!is_resource($handle)) {
            throw new BackupException('Cannot open temporary SQL file');
        }
        @chmod($sqlFilePath, 0600);

        $completed = false;

        try {
            $this->writeAll($handle, $this->buildDumpHeader($charset, $serverVersion));

            $objects = $this->listDatabaseObjects($conn);

            /* Сначала BASE TABLE, затем VIEW: представления могут ссылаться
               на таблицы, поэтому создаются после них.
               BASE TABLE first, VIEW second: views may reference tables, so
               they are created after them. */
            foreach ($objects['tables'] as $tableName) {
                $this->dumpTable($conn, $handle, $tableName, $charset);
            }
            foreach ($objects['views'] as $viewName) {
                $this->dumpView($conn, $handle, $viewName);
            }

            $this->writeAll($handle, "\n" . $this->buildDumpFooter());
            $completed = true;
        } finally {
            if (is_resource($handle)) {
                if (!$completed) {
                    /*
                     * Даже при обрыве возвращаем сессионные настройки, чтобы
                     * частично применённый файл не оставил их изменёнными.
                     * Even on abort, restore session settings so a partially
                     * applied file does not leave them changed.
                     */
                    try {
                        $this->writeAll($handle, "\n" . $this->buildDumpFooter());
                    } catch (Throwable $ignored) {
                        /* Файл всё равно удаляется / The file is deleted anyway */
                    }
                }
                @fclose($handle);
            }
        }
    }

    /**
     * Заголовок SQL-дампа с настройками восстановления.
     * SQL dump header with restore settings.
     */
    private function buildDumpHeader(string $charset, string $serverVersion): string
    {
        $lines = [];
        $lines[] = '-- VoloLution Backup 2.0.0 — дамп базы данных / database dump';
        $lines[] = '-- Создано / Created: ' . date('Y-m-d H:i:s');
        $lines[] = '-- Сервер MySQL / MySQL server: ' . $this->sanitizeComment($serverVersion);
        $lines[] = '-- Кодировка соединения / Connection charset: ' . $charset;
        $lines[] = '-- Внимание (RU): таблицы выгружаются последовательно,';
        $lines[] = '-- согласованный snapshot по всем таблицам не гарантируется.';
        $lines[] = '-- Note (EN): tables are dumped one by one, no consistent';
        $lines[] = '-- snapshot across all tables is guaranteed.';
        $lines[] = '';
        $lines[] = "SET NAMES '" . $charset . "';";
        $lines[] = 'SET @VOLOLUTION_OLD_SQL_MODE = @@SQL_MODE;';
        $lines[] = 'SET @VOLOLUTION_OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;';
        /* NO_AUTO_VALUE_ON_ZERO отключает NO_BACKSLASH_ESCAPES на время
           восстановления, поэтому экранирование строк работает штатно.
           NO_AUTO_VALUE_ON_ZERO drops NO_BACKSLASH_ESCAPES during restore, so
           string escaping behaves as expected. */
        $lines[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        return implode("\n", $lines) . "\n";
    }

    /**
     * Хвост SQL-дампа: возврат сессионных настроек.
     * SQL dump footer: restore the session settings.
     */
    private function buildDumpFooter(): string
    {
        return "-- Возврат настроек сессии / Restoring session settings\n"
            . "SET SQL_MODE = @VOLOLUTION_OLD_SQL_MODE;\n"
            . "SET FOREIGN_KEY_CHECKS = @VOLOLUTION_OLD_FOREIGN_KEY_CHECKS;\n"
            . "-- Конец дампа / End of dump\n";
    }

    /**
     * Список объектов БД: таблицы и представления раздельно.
     * List DB objects: tables and views separately.
     *
     * @return array{tables: list<string>, views: list<string>}
     *
     * @throws BackupException При ошибке запроса / On query failure
     */
    private function listDatabaseObjects(mysqli $conn): array
    {
        $tables = [];
        $views = [];

        $result = $this->queryOrFail($conn, 'SHOW FULL TABLES', 'list tables');

        try {
            while (true) {
                $row = mysqli_fetch_row($result);
                if ($row === null || $row === false) {
                    break;
                }

                $name = (string)($row[0] ?? '');
                $type = strtoupper(trim((string)($row[1] ?? '')));

                if ($name === '') {
                    continue;
                }
                if ($type === 'VIEW') {
                    $views[] = $name;
                } elseif ($type === 'BASE TABLE') {
                    $tables[] = $name;
                }
                /* SYSTEM VIEW и неизвестные типы пропускаем: их нельзя
                   безопасно выгружать как данные пользователя.
                   SYSTEM VIEW and unknown types are skipped: they must not be
                   dumped as user data. */
            }
        } finally {
            mysqli_free_result($result);
        }

        return ['tables' => $tables, 'views' => $views];
    }

    /**
     * Выгрузить структуру и данные одной таблицы.
     * Dump the structure and data of a single table.
     *
     * @param mixed $handle Открытый файловый дескриптор / Open file handle
     *
     * @throws BackupException При любой контролируемой ошибке / On any controlled error
     */
    private function dumpTable(mysqli $conn, $handle, string $tableName, string $charset): void
    {
        $identifier = $this->quoteIdentifier($tableName);
        $create = $this->fetchCreateStatement($conn, 'SHOW CREATE TABLE ' . $identifier, $tableName);

        $this->writeAll($handle, "\n-- Таблица / Table: " . $this->sanitizeComment($tableName) . "\n");
        $this->writeAll($handle, 'DROP TABLE IF EXISTS ' . $identifier . ";\n");
        $this->writeAll($handle, rtrim($create, "; \t\n\r") . ";\n\n");

        /*
         * Небуферизированный результат: строки читаются по одной и не
         * занимают всю память. Пока результат не вычитан и не освобождён,
         * другие запросы на этом соединении не выполняются.
         * Unbuffered result: rows are read one by one and do not occupy all
         * memory. While the result is not consumed and freed, no other query
         * runs on this connection.
         */
        $result = $this->queryUnbufferedOrFail(
            $conn,
            'SELECT * FROM ' . $identifier,
            'table ' . $tableName
        );

        try {
            $fields = mysqli_fetch_fields($result);
            $binaryColumns = [];
            $numericColumns = [];

            if (is_array($fields)) {
                foreach ($fields as $index => $field) {
                    $flags = (int)($field->flags ?? 0);
                    $binaryColumns[$index] = ($flags & MYSQLI_BINARY_FLAG) !== 0;
                    $numericColumns[$index] = ($flags & MYSQLI_NUM_FLAG) !== 0;
                }
            }

            $insertPrefix = 'INSERT INTO ' . $identifier . ' VALUES ';
            $batch = [];
            $batchCount = 0;
            $batchBytes = 0;

            while (true) {
                $row = mysqli_fetch_row($result);
                if ($row === null || $row === false) {
                    break;
                }

                $values = [];
                foreach ($row as $index => $value) {
                    $values[] = $this->serializeValue(
                        $value === null ? null : (string)$value,
                        $binaryColumns[$index] ?? false,
                        $numericColumns[$index] ?? false,
                        $charset,
                        $conn
                    );
                }

                $tuple = '(' . implode(', ', $values) . ')';
                $tupleBytes = strlen($tuple) + 2; /* ",\n" */

                /* Одна строка больше лимита — дальше копить нельзя.
                   A single row above the limit — we must not keep buffering. */
                if ($tupleBytes > self::MAX_INSERT_BYTES) {
                    throw new BackupException(
                        'Row too large for a single INSERT statement in table: ' . $tableName
                    );
                }

                if ($batchCount >= self::MAX_ROWS_PER_INSERT
                    || ($batchBytes + $tupleBytes) > self::MAX_INSERT_BYTES) {
                    $this->flushInsertBatch($handle, $insertPrefix, $batch);
                    $batch = [];
                    $batchCount = 0;
                    $batchBytes = 0;
                }

                $batch[] = $tuple;
                $batchCount++;
                $batchBytes += $tupleBytes;
            }

            /* Последняя неполная группа строк.
               The last incomplete group of rows. */
            if ($batchCount > 0) {
                $this->flushInsertBatch($handle, $insertPrefix, $batch);
            }
        } finally {
            /* Результат освобождается всегда, включая исключения.
               The result is always freed, exceptions included. */
            mysqli_free_result($result);
        }
    }

    /**
     * Выгрузить представление (без данных).
     * Dump a view (no row data).
     *
     * @param mixed $handle Открытый файловый дескриптор / Open file handle
     *
     * @throws BackupException При любой контролируемой ошибке / On any controlled error
     */
    private function dumpView(mysqli $conn, $handle, string $viewName): void
    {
        $identifier = $this->quoteIdentifier($viewName);
        $create = $this->fetchCreateStatement($conn, 'SHOW CREATE VIEW ' . $identifier, $viewName);

        /* DEFINER привязан к конкретному пользователю сервера и ломает
           восстановление на другом хостинге — удаляем его.
           DEFINER is bound to a specific server user and breaks restore on
           another host — it is stripped. */
        $create = $this->stripDefiner($create);

        $this->writeAll($handle, "\n-- Представление / View: " . $this->sanitizeComment($viewName) . "\n");
        $this->writeAll($handle, 'DROP VIEW IF EXISTS ' . $identifier . ";\n");
        $this->writeAll($handle, rtrim($create, "; \t\n\r") . ";\n");

        /* Строки представления не выгружаются и INSERT не формируется.
           View rows are not dumped and no INSERT is generated. */
    }

    /**
     * Записать накопленный пакет INSERT.
     * Write the accumulated INSERT batch.
     *
     * @param mixed        $handle       Файловый дескриптор / File handle
     * @param list<string> $rows         Кортежи значений / Value tuples
     *
     * @throws BackupException При ошибке записи / On write failure
     */
    private function flushInsertBatch($handle, string $insertPrefix, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $this->writeAll($handle, $insertPrefix . implode(",\n", $rows) . ";\n");
    }

    /**
     * Сериализовать одно значение для SQL.
     * Serialize a single value for SQL.
     *
     * Стратегия (RU):
     *  - NULL → SQL NULL;
     *  - числовые колонки → литерал без кавычек;
     *  - бинарные колонки → X'..' (hex), полностью независимо от sql_mode;
     *  - печатный ASCII без управляющих символов → строка в кавычках с
     *    mysqli_real_escape_string (совместимо с кодировкой соединения);
     *  - всё остальное (NUL-байты, BLOB, многобайтные символы) →
     *    CONVERT(X'..' USING <charset>), что не зависит от обратных слешей и
     *    от режима NO_BACKSLASH_ESCAPES.
     *
     * Strategy (EN):
     *  - NULL → SQL NULL;
     *  - numeric columns → unquoted literal;
     *  - binary columns → X'..' (hex), fully independent of sql_mode;
     *  - printable ASCII without control chars → quoted string with
     *    mysqli_real_escape_string (connection charset aware);
     *  - everything else (NUL bytes, BLOB, multibyte text) →
     *    CONVERT(X'..' USING <charset>), independent of backslashes and of
     *    the NO_BACKSLASH_ESCAPES mode.
     *
     * Совместимость с MySQL 8.0: hex-литералы и CONVERT(... USING ...)
     * входят в стандартный синтаксис 8.0, а дамп дополнительно выставляет
     * SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO' до начала INSERT.
     * MySQL 8.0 compatibility: hex literals and CONVERT(... USING ...) are
     * standard 8.0 syntax, and the dump sets SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO'
     * before any INSERT.
     */
    private function serializeValue(
        ?string $value,
        bool $isBinaryColumn,
        bool $isNumericColumn,
        string $charset,
        mysqli $conn
    ): string {
        if ($value === null) {
            return 'NULL';
        }

        if ($isNumericColumn
            && preg_match('/^-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?$/', $value) === 1) {
            return $value;
        }

        if ($isBinaryColumn) {
            return "X'" . bin2hex($value) . "'";
        }

        if (preg_match('/^[\x20-\x7E]*$/', $value) === 1) {
            return "'" . mysqli_real_escape_string($conn, $value) . "'";
        }

        return "CONVERT(X'" . bin2hex($value) . "' USING " . $charset . ')';
    }

    /**
     * Получить DDL объекта через SHOW CREATE ... .
     * Fetch the object DDL through SHOW CREATE ... .
     *
     * Позиция колонки с DDL не фиксируется: у SHOW CREATE TABLE и
     * SHOW CREATE VIEW разный набор колонок, поэтому ищем строку по
     * содержимому. NULL в колонке DDL (нет прав) — контролируемая ошибка.
     * The DDL column position is not hardcoded: SHOW CREATE TABLE and
     * SHOW CREATE VIEW return different column sets, so the DDL is located
     * by content. A NULL DDL value (missing privileges) is a controlled error.
     *
     * @throws BackupException При отсутствии прав или DDL / On missing grant or DDL
     */
    private function fetchCreateStatement(mysqli $conn, string $sql, string $objectName): string
    {
        $result = $this->queryOrFail($conn, $sql, 'SHOW CREATE ' . $objectName);

        try {
            $row = mysqli_fetch_row($result);
            if ($row === null || $row === false) {
                throw new BackupException('Empty SHOW CREATE result for: ' . $objectName);
            }

            foreach ($row as $columnValue) {
                if (!is_string($columnValue)) {
                    continue;
                }
                $candidate = ltrim($columnValue);
                if (preg_match(
                    '/^CREATE\s+(?:OR\s+REPLACE\s+)?(?:ALGORITHM|DEFINER|SQL\s+SECURITY|VIEW|TABLE)/i',
                    $candidate
                ) === 1) {
                    return $columnValue;
                }
            }

            throw new BackupException(
                'DDL statement is not available (check privileges) for: ' . $objectName
            );
        } finally {
            mysqli_free_result($result);
        }
    }

    /**
     * Удалить из DDL представления конструкцию DEFINER=... .
     * Strip the DEFINER=... clause from a view DDL.
     */
    private function stripDefiner(string $ddl): string
    {
        $pattern = '/DEFINER\s*=\s*'
            . '(?:`(?:[^`]|``)*`|\'[^\']*\'|[^\s@]+)'
            . '@'
            . '(?:`(?:[^`]|``)*`|\'[^\']*\'|[^\s]+)'
            . '\s*/i';

        $result = preg_replace($pattern, '', $ddl, 1);

        return is_string($result) ? $result : $ddl;
    }

    /**
     * Экранировать SQL-идентификатор.
     * Escape a SQL identifier.
     *
     * Обратная кавычка удваивается — это единственный безопасный способ
     * для имён таблиц и представлений.
     * A backtick is doubled — the only safe way for table and view names.
     */
    private function quoteIdentifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * Очистить текст для SQL-комментария.
     * Sanitize text for a SQL comment.
     */
    private function sanitizeComment(string $text): string
    {
        $clean = preg_replace('/[\r\n\t]+/', ' ', $text) ?? '';
        $clean = trim($clean);

        return substr($clean, 0, 200);
    }

    /**
     * Кодировка текущего соединения (без изменения соединения).
     * Current connection charset (without altering the connection).
     */
    private function getConnectionCharset(mysqli $conn): string
    {
        $charset = '';
        try {
            $charset = (string)mysqli_character_set_name($conn);
        } catch (Throwable $ignored) {
            $charset = '';
        }

        if (preg_match('/^[A-Za-z0-9_]+$/', $charset) !== 1) {
            return 'utf8mb4';
        }

        return $charset;
    }

    /**
     * Версия сервера MySQL для комментария дампа.
     * MySQL server version for the dump comment.
     */
    private function readServerVersion(mysqli $conn): string
    {
        try {
            return (string)mysqli_get_server_info($conn);
        } catch (Throwable $ignored) {
            return 'unknown';
        }
    }

    /**
     * Обычный (буферизированный) запрос с контролируемой ошибкой.
     * Regular (buffered) query with a controlled error.
     *
     * @throws BackupException При ошибке запроса / On query failure
     */
    private function queryOrFail(mysqli $conn, string $sql, string $context): mysqli_result
    {
        try {
            $result = mysqli_query($conn, $sql);
        } catch (mysqli_sql_exception $error) {
            throw new BackupException(
                'MySQL query failed (' . $context . '), code ' . $error->getCode(),
                0,
                $error
            );
        }

        if (!$result instanceof mysqli_result) {
            throw new BackupException(
                'MySQL query failed (' . $context . '), code ' . mysqli_errno($conn)
            );
        }

        return $result;
    }

    /**
     * Небуферизированный запрос MYSQLI_USE_RESULT.
     * Unbuffered MYSQLI_USE_RESULT query.
     *
     * @throws BackupException При ошибке запроса / On query failure
     */
    private function queryUnbufferedOrFail(mysqli $conn, string $sql, string $context): mysqli_result
    {
        try {
            $result = mysqli_query($conn, $sql, MYSQLI_USE_RESULT);
        } catch (mysqli_sql_exception $error) {
            throw new BackupException(
                'MySQL query failed (' . $context . '), code ' . $error->getCode(),
                0,
                $error
            );
        }

        if (!$result instanceof mysqli_result) {
            throw new BackupException(
                'MySQL query failed (' . $context . '), code ' . mysqli_errno($conn)
            );
        }

        return $result;
    }

    /**
     * Полная запись строки в файл с проверкой результата.
     * Write the whole string into the file, checking the result.
     *
     * При частичной записи дописываем остаток, пока строка не будет
     * записана полностью.
     * On a partial write the remainder is appended until the string is
     * written completely.
     *
     * @param mixed $handle Файловый дескриптор / File handle
     *
     * @throws BackupException При ошибке записи / On write failure
     */
    private function writeAll($handle, string $data): void
    {
        if (!is_resource($handle)) {
            throw new BackupException('SQL dump file handle is not valid');
        }

        $length = strlen($data);
        $offset = 0;

        while ($offset < $length) {
            $chunk = $offset === 0 ? $data : substr($data, $offset);
            $written = @fwrite($handle, $chunk);

            if ($written === false || $written === 0) {
                throw new BackupException('Cannot write to the SQL dump file');
            }

            $offset += $written;
        }
    }

    /**
     * Добавить файлы сайта в архив.
     * Add the site files to the archive.
     *
     * @param list<string> $excludedAbsolute Абсолютные пути, которые нельзя
     *                                       включать / Absolute paths to skip
     *
     * @throws BackupException При ошибке обхода или чтения / On walk or read error
     */
    private function addSiteFilesToArchive(ZipArchive $zip, array $excludedAbsolute): void
    {
        if ($this->siteRoot === '' || !is_dir($this->siteRoot)) {
            throw new BackupException('Site root directory is not available');
        }

        $this->walkDirectory($zip, $this->siteRoot, '', $excludedAbsolute);
    }

    /**
     * Рекурсивный обход каталога внутри корня сайта.
     * Recursive directory walk inside the site root.
     *
     * Символические ссылки не раскрываются: symlink может уводить за пределы
     * корня, поэтому такие записи пропускаются (безопасное поведение).
     * Symlinks are not followed: a symlink may point outside the root, so
     * such entries are skipped (safe behaviour).
     *
     * @param list<string> $excludedAbsolute Абсолютные пути-исключения / Excluded absolute paths
     *
     * @throws BackupException При ошибке обхода или чтения / On walk or read error
     */
    private function walkDirectory(
        ZipArchive $zip,
        string $absoluteDirectory,
        string $relativeDirectory,
        array $excludedAbsolute
    ): void {
        $entries = @scandir($absoluteDirectory);
        if ($entries === false) {
            throw new BackupException('Cannot read directory: ' . $relativeDirectory);
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $relativePath = $relativeDirectory === ''
                ? $entry
                : $relativeDirectory . '/' . $entry;

            /* Исключения сравниваются по сегментам относительного пути.
               Exclusions are compared by relative path segments. */
            if ($this->isExcludedPath($relativePath)) {
                continue;
            }

            $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $entry;

            /* Символические ссылки пропускаем / Symlinks are skipped */
            if (is_link($absolutePath)) {
                continue;
            }

            $realPath = realpath($absolutePath);
            if ($realPath === false) {
                /* Нечитаемая запись: заведомо неполный архив не создаём.
                   Unreadable entry: we refuse to build a knowingly incomplete archive. */
                throw new BackupException('Cannot resolve path: ' . $relativePath);
            }

            /* Путь обязан оставаться внутри корня сайта.
               The path must stay inside the site root. */
            if (!$this->isInsideSiteRoot($realPath)) {
                continue;
            }

            if (in_array($realPath, $excludedAbsolute, true)) {
                continue;
            }

            if (is_dir($realPath)) {
                $zip->addEmptyDir($relativePath);
                $this->walkDirectory($zip, $realPath, $relativePath, $excludedAbsolute);
                continue;
            }

            if (is_file($realPath)) {
                if (!is_readable($realPath)) {
                    throw new BackupException('File is not readable: ' . $relativePath);
                }
                if (!$zip->addFile($realPath, $relativePath)) {
                    throw new BackupException('Cannot add file to the archive: ' . $relativePath);
                }
                continue;
            }

            /* Сокеты, FIFO и прочие специальные файлы пропускаем.
               Sockets, FIFOs and other special files are skipped. */
        }
    }

    /**
     * Проверить, что реальный путь внутри корня сайта.
     * Check that a real path stays inside the site root.
     */
    private function isInsideSiteRoot(string $realPath): bool
    {
        if ($realPath === $this->siteRoot) {
            return true;
        }

        return str_starts_with($realPath, $this->siteRoot . DIRECTORY_SEPARATOR);
    }

    /**
     * Исключаемые пути: .git, assets/cache, assets/backups, служебные файлы.
     * Excluded paths: .git, assets/cache, assets/backups and service files.
     *
     * Каталог `vendor` не исключается и попадает в архив.
     * The `vendor` directory is not excluded and goes into the archive.
     */
    private function isExcludedPath(string $relativePath): bool
    {
        $segments = explode('/', $relativePath);

        if (in_array('.git', $segments, true)) {
            return true;
        }

        $excludedPrefixes = ['assets/cache', 'assets/backups'];
        foreach ($excludedPrefixes as $prefix) {
            if ($relativePath === $prefix || str_starts_with($relativePath, $prefix . '/')) {
                return true;
            }
        }

        /* Временные файлы самого модуля / Temporary files of the module itself */
        $baseName = basename($relativePath);
        if (str_ends_with($baseName, '.zip.part')) {
            return true;
        }
        if (str_starts_with($baseName, 'tmp_backup_')) {
            return true;
        }
        if (preg_match(self::ARCHIVE_PATTERN, $baseName) === 1) {
            return true;
        }

        return false;
    }
}