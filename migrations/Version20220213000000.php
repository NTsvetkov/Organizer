<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220213000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the original tables, which predate the first migration. Does nothing when they already exist.';
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('tray')) {
            return;
        }

        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, fullname VARCHAR(255) NOT NULL, is_verified TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE organizer (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, num_rows INT NOT NULL, num_columns INT NOT NULL, picture VARCHAR(255) DEFAULT NULL, INDEX IDX_99D47173A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE tray (id INT AUTO_INCREMENT NOT NULL, organizer_id INT NOT NULL, picture VARCHAR(255) DEFAULT NULL, content LONGTEXT DEFAULT NULL, `row` INT DEFAULT NULL, pillar INT DEFAULT NULL, INDEX IDX_C753C797876C4DDA (organizer_id), UNIQUE INDEX unique_tray (`row`, pillar), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE organizer ADD CONSTRAINT FK_99D47173A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE tray ADD CONSTRAINT FK_C753C797876C4DDA FOREIGN KEY (organizer_id) REFERENCES organizer (id)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Dropping the original tables would delete the whole inventory.');
    }
}
