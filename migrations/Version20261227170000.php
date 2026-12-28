<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add things with a category, kept in a drawer, in a box or without a place.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, color VARCHAR(7) NOT NULL, UNIQUE INDEX UNIQ_64C19C15E237E06 (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE item (id INT AUTO_INCREMENT NOT NULL, category_id INT DEFAULT NULL, tray_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, picture VARCHAR(255) DEFAULT NULL, INDEX IDX_1F1B251E12469DE2 (category_id), INDEX IDX_1F1B251EE8C42A45 (tray_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT FK_1F1B251E12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT FK_1F1B251EE8C42A45 FOREIGN KEY (tray_id) REFERENCES tray (id) ON DELETE SET NULL');
        // A box saved without content has no tray yet, and things need one to be put in.
        $this->addSql('INSERT INTO tray (organizer_id, tray_row, tray_column, row_span, column_span) SELECT organizer.id, 1, 1, 1, 1 FROM organizer LEFT JOIN tray existing ON existing.organizer_id = organizer.id WHERE organizer.is_container = 1 AND existing.id IS NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE item');
        $this->addSql('DROP TABLE category');
    }
}
