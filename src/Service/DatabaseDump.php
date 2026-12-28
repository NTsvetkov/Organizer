<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DBALException;

/**
 * Writes the whole MySQL database to an SQL file and reads it back, without needing the mysqldump program.
 */
final class DatabaseDump
{
    private const ROWS_PER_INSERT = 100;
    // Quoted values never hold a real line break, so this can only be the end of a statement.
    private const STATEMENT_END = ";\n";

    public function __construct(private readonly Connection $connection)
    {
    }

    public function export(string $path): void
    {
        $file = fopen($path, 'wb');
        if (false === $file) {
            throw new BackupException('Копието не може да се запише. Провери папката и дали има свободно място на диска.');
        }

        try {
            // One moment in time for all tables, even if somebody is saving right now.
            $this->connection->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->connection->beginTransaction();
            $this->write($file, 'SET NAMES utf8mb4');
            $this->write($file, 'SET FOREIGN_KEY_CHECKS=0');
            foreach ($this->tables() as $table) {
                $this->exportTable($file, $table);
            }
            $this->write($file, 'SET FOREIGN_KEY_CHECKS=1');
        } finally {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            fclose($file);
        }
    }

    /**
     * Replaces everything in the database with the content of the file.
     *
     * The file is loaded in a new database first. Its tables then take the place of the present ones in one step, which
     * MySQL does completely or not at all.
     *
     * @param \Closure(): void $whenLoaded Called right before that step. It can still stop it with an exception.
     */
    public function import(string $path, \Closure $whenLoaded): void
    {
        $sql = file_get_contents($path);
        if (false === $sql || !str_contains($sql, 'CREATE TABLE')) {
            throw new BackupException('Във файла няма копие на базата.');
        }

        $current = (string) $this->connection->fetchOne('SELECT DATABASE()');
        $suffix = bin2hex(random_bytes(4));
        $loaded = mb_substr($current, 0, 40) . '_new_' . $suffix;
        $replaced = mb_substr($current, 0, 40) . '_old_' . $suffix;
        $created = [];
        try {
            try {
                foreach ([$loaded, $replaced] as $database) {
                    $this->connection->executeStatement('CREATE DATABASE ' . $this->quoteName($database));
                    $created[] = $database;
                }
            } catch (DBALException $exception) {
                throw new BackupException('Потребителят на MySQL трябва да може да създава бази: копието се зарежда първо в отделна.', 0, $exception);
            }

            $this->load($sql, $loaded);
            $this->connection->executeStatement('USE ' . $this->quoteName($current));
            $whenLoaded();
            $this->switchTables($current, $loaded, $replaced);
        } finally {
            $this->connection->executeStatement('USE ' . $this->quoteName($current));
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
            foreach ($created as $database) {
                $this->connection->executeStatement('DROP DATABASE ' . $this->quoteName($database));
            }
        }
    }

    private function load(string $sql, string $database): void
    {
        try {
            $this->connection->executeStatement('USE ' . $this->quoteName($database));
            foreach (explode(self::STATEMENT_END, $sql) as $statement) {
                if ('' !== trim($statement)) {
                    $this->connection->executeStatement($statement);
                }
            }
            $tables = $this->tables();
        } catch (DBALException $exception) {
            throw new BackupException('Базата от копието не може да се зареди.', 0, $exception);
        }

        if ([] !== array_diff(['organizer', 'tray', 'user'], $tables)) {
            throw new BackupException('Базата в копието не е пълна.');
        }
    }

    /**
     * Also moves away the tables that are newer than the copy, so its migrations can add them again.
     */
    private function switchTables(string $current, string $loaded, string $replaced): void
    {
        $moves = [];
        foreach ([[$current, $replaced], [$loaded, $current]] as [$from, $to]) {
            foreach ($this->tables($from) as $table) {
                $moves[] = sprintf(
                    '%s.%s TO %s.%s',
                    $this->quoteName($from),
                    $this->quoteName($table),
                    $this->quoteName($to),
                    $this->quoteName($table),
                );
            }
        }

        try {
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
            $this->connection->executeStatement('RENAME TABLE ' . implode(', ', $moves));
        } catch (DBALException $exception) {
            throw new BackupException('Таблиците в базата не могат да се подменят.', 0, $exception);
        }
    }

    /**
     * @return list<string>
     */
    private function tables(?string $database = null): array
    {
        $from = null === $database ? '' : ' FROM ' . $this->quoteName($database);

        return $this->connection->fetchFirstColumn('SHOW FULL TABLES' . $from . " WHERE Table_type = 'BASE TABLE'");
    }

    /**
     * @param resource $file
     */
    private function exportTable($file, string $table): void
    {
        $name = $this->quoteName($table);
        $this->write($file, 'DROP TABLE IF EXISTS ' . $name);
        $this->write($file, $this->connection->fetchNumeric('SHOW CREATE TABLE ' . $name)[1]);

        $rows = [];
        foreach ($this->connection->iterateNumeric('SELECT * FROM ' . $name) as $row) {
            $rows[] = '(' . implode(',', array_map($this->quoteValue(...), $row)) . ')';
            if (self::ROWS_PER_INSERT === count($rows)) {
                $this->write($file, 'INSERT INTO ' . $name . ' VALUES ' . implode(',', $rows));
                $rows = [];
            }
        }
        if ([] !== $rows) {
            $this->write($file, 'INSERT INTO ' . $name . ' VALUES ' . implode(',', $rows));
        }
    }

    private function quoteValue(mixed $value): string
    {
        return null === $value ? 'NULL' : $this->connection->quote((string) $value);
    }

    private function quoteName(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * @param resource $file
     */
    private function write($file, string $statement): void
    {
        $line = $statement . self::STATEMENT_END;
        if (fwrite($file, $line) !== strlen($line)) {
            throw new BackupException('Копието не може да се запише. Провери папката и дали има свободно място на диска.');
        }
    }
}
