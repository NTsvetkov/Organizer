<?php

namespace App\Service;

use Doctrine\DBAL\Connection;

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
     */
    public function import(string $path): void
    {
        $sql = file_get_contents($path);
        if (false === $sql || !str_contains($sql, 'CREATE TABLE')) {
            throw new BackupException('Във файла няма копие на базата.');
        }

        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        try {
            // Also the tables that are newer than the copy, so its migrations can add them again.
            foreach ($this->tables() as $table) {
                $this->connection->executeStatement('DROP TABLE ' . $this->quoteName($table));
            }
            foreach (explode(self::STATEMENT_END, $sql) as $statement) {
                if ('' !== trim($statement)) {
                    $this->connection->executeStatement($statement);
                }
            }
        } finally {
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return $this->connection->fetchFirstColumn("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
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
