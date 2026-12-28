<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260905190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename tray position columns to avoid the reserved SQL keyword row.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tray RENAME COLUMN `row` TO tray_row');
        $this->addSql('ALTER TABLE tray RENAME COLUMN pillar TO tray_column');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tray RENAME COLUMN tray_row TO `row`');
        $this->addSql('ALTER TABLE tray RENAME COLUMN tray_column TO pillar');
    }
}
