<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260905175000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow trays to span multiple rows and columns within an organizer grid.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tray ADD row_span INT NOT NULL DEFAULT 1, ADD column_span INT NOT NULL DEFAULT 1');
        $this->addSql('DROP INDEX unique_tray ON tray');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tray DROP row_span, DROP column_span');
        $this->addSql('CREATE UNIQUE INDEX unique_tray ON tray (`row`, pillar, organizer_id)');
    }
}
