<?php
declare(strict_types=1);

final class BackupRestoreService
{
    private const FORMAT = 'simpati-database-backup';
    private const VERSION = 1;
    private const SAFETY_BACKUP_PATTERN = '/^SIMPATI_pre_restore_[0-9]{8}_[0-9]{6}_[a-f0-9]{8}\.json$/D';

    public static function createBackupJson(): string
    {
        $pdo = Database::getConnection();
        $tables = [];

        foreach (self::baseTableNames($pdo) as $tableName) {
            $columns = self::writableColumns($pdo, $tableName);
            $columnSql = implode(', ', array_map([self::class, 'quoteIdentifier'], $columns));
            $rows = $pdo->query(
                'SELECT ' . $columnSql . ' FROM ' . self::quoteIdentifier($tableName)
            )->fetchAll(PDO::FETCH_ASSOC);

            $tables[$tableName] = [
                'columns' => $columns,
                'rows' => $rows,
            ];
        }

        if ($tables === []) {
            throw new RuntimeException('Tidak ada tabel aplikasi yang dapat dicadangkan.');
        }

        $payload = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'database' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(),
            'created_at' => date(DATE_ATOM),
            'tables' => $tables,
        ];

        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    }

    public static function savePreRestoreBackup(): string
    {
        $directory = self::backupDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder penyimpanan backup otomatis tidak dapat dibuat.');
        }

        $filename = sprintf(
            'SIMPATI_pre_restore_%s_%s.json',
            date('Ymd_His'),
            bin2hex(random_bytes(4))
        );
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        if (file_put_contents($path, self::createBackupJson(), LOCK_EX) === false) {
            throw new RuntimeException('Backup otomatis sebelum restore gagal disimpan.');
        }

        return $filename;
    }

    public static function getPreRestoreBackupPath(string $filename): ?string
    {
        if (!preg_match(self::SAFETY_BACKUP_PATTERN, $filename)) {
            return null;
        }

        $directory = realpath(self::backupDirectory());
        $path = realpath(self::backupDirectory() . DIRECTORY_SEPARATOR . $filename);
        if ($directory === false || $path === false || dirname($path) !== $directory || !is_file($path)) {
            return null;
        }

        return $path;
    }

    public static function restoreMerge(string $backupPath): array
    {
        $contents = file_get_contents($backupPath);
        if ($contents === false) {
            throw new RuntimeException('File backup tidak dapat dibaca.');
        }

        try {
            $backup = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('File backup bukan JSON yang valid.', 0, $exception);
        }

        if (
            !is_array($backup)
            || ($backup['format'] ?? null) !== self::FORMAT
            || ($backup['version'] ?? null) !== self::VERSION
            || !is_array($backup['tables'] ?? null)
            || $backup['tables'] === []
        ) {
            throw new RuntimeException('Format file tidak dikenali. Gunakan file backup SIMPATI.');
        }

        $pdo = Database::getConnection();
        $availableTables = array_fill_keys(self::baseTableNames($pdo), true);
        $preparedTables = [];

        foreach ($backup['tables'] as $tableName => $tableData) {
            if (!is_string($tableName) || !isset($availableTables[$tableName]) || !is_array($tableData)) {
                throw new RuntimeException('File backup memuat tabel yang tidak tersedia pada database ini.');
            }

            $backupColumns = $tableData['columns'] ?? null;
            $rows = $tableData['rows'] ?? null;
            if (!is_array($backupColumns) || !is_array($rows)) {
                throw new RuntimeException("Struktur data tabel {$tableName} pada file backup tidak valid.");
            }

            $currentColumns = array_fill_keys(self::writableColumns($pdo, $tableName), true);
            $columns = [];
            foreach ($backupColumns as $column) {
                if (!is_string($column) || !isset($currentColumns[$column]) || in_array($column, $columns, true)) {
                    throw new RuntimeException("Kolom tabel {$tableName} pada file backup tidak cocok dengan database.");
                }
                $columns[] = $column;
            }
            if ($columns === []) {
                throw new RuntimeException("Tabel {$tableName} tidak memiliki kolom yang dapat dipulihkan.");
            }

            foreach ($rows as $row) {
                if (!is_array($row) || array_is_list($row)) {
                    throw new RuntimeException("Baris data tabel {$tableName} pada file backup tidak valid.");
                }

                $rowColumns = array_keys($row);
                sort($rowColumns);
                $expectedColumns = $columns;
                sort($expectedColumns);
                if ($rowColumns !== $expectedColumns) {
                    throw new RuntimeException("Kolom baris data tabel {$tableName} tidak sesuai dengan file backup.");
                }
                foreach ($row as $value) {
                    if (!is_null($value) && !is_scalar($value)) {
                        throw new RuntimeException("Nilai pada tabel {$tableName} memiliki format yang tidak valid.");
                    }
                }
            }

            $preparedTables[$tableName] = [
                'columns' => $columns,
                'rows' => $rows,
            ];
        }

        $orderedTableNames = self::dependencyOrder($pdo, array_keys($preparedTables));
        $inserted = 0;
        $skipped = 0;
        $pdo->beginTransaction();

        try {
            foreach ($orderedTableNames as $tableName) {
                $tableData = $preparedTables[$tableName];
                if ($tableData['rows'] === []) {
                    continue;
                }

                $quotedColumns = array_map([self::class, 'quoteIdentifier'], $tableData['columns']);
                $placeholders = implode(', ', array_fill(0, count($quotedColumns), '?'));
                $statement = $pdo->prepare(
                    'INSERT INTO ' . self::quoteIdentifier($tableName)
                    . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . $placeholders . ')'
                );

                foreach ($tableData['rows'] as $row) {
                    try {
                        $values = array_map(
                            static fn(string $column) => $row[$column],
                            $tableData['columns']
                        );
                        $statement->execute($values);
                        $inserted++;
                    } catch (PDOException $exception) {
                        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                            $skipped++;
                            continue;
                        }
                        throw $exception;
                    }
                }
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }

    private static function baseTableNames(PDO $pdo): array
    {
        $tables = [];
        foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
            if (($row[1] ?? null) === 'BASE TABLE') {
                $tables[] = (string) $row[0];
            }
        }
        sort($tables, SORT_STRING);
        return $tables;
    }

    private static function writableColumns(PDO $pdo, string $tableName): array
    {
        $columns = [];
        $statement = $pdo->query('SHOW COLUMNS FROM ' . self::quoteIdentifier($tableName));
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $column) {
            if (stripos((string) ($column['Extra'] ?? ''), 'GENERATED') === false) {
                $columns[] = (string) $column['Field'];
            }
        }
        return $columns;
    }

    private static function dependencyOrder(PDO $pdo, array $tableNames): array
    {
        $selected = array_fill_keys($tableNames, true);
        $dependencies = array_fill_keys($tableNames, []);
        $statement = $pdo->query(
            'SELECT TABLE_NAME, REFERENCED_TABLE_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME IS NOT NULL'
        );

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $relation) {
            $child = (string) $relation['TABLE_NAME'];
            $parent = (string) $relation['REFERENCED_TABLE_NAME'];
            if (isset($selected[$child], $selected[$parent]) && $child !== $parent) {
                $dependencies[$child][$parent] = true;
            }
        }

        $ordered = [];
        while (count($ordered) < count($tableNames)) {
            $progress = false;
            foreach ($tableNames as $tableName) {
                if (in_array($tableName, $ordered, true)) {
                    continue;
                }
                if (array_diff(array_keys($dependencies[$tableName]), $ordered) === []) {
                    $ordered[] = $tableName;
                    $progress = true;
                }
            }
            if (!$progress) {
                throw new RuntimeException('Relasi foreign key pada database tidak dapat diurutkan untuk proses restore.');
            }
        }

        return $ordered;
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private static function backupDirectory(): string
    {
        return STORAGE_PATH . DIRECTORY_SEPARATOR . 'backups';
    }
}
