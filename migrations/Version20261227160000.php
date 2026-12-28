<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add places for organizers and boxes without drawers.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE place (id INT AUTO_INCREMENT NOT NULL, parent_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, INDEX IDX_741D53CD727ACA70 (parent_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE place ADD CONSTRAINT FK_741D53CD727ACA70 FOREIGN KEY (parent_id) REFERENCES place (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE organizer ADD place_id INT DEFAULT NULL, ADD is_container TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE organizer ADD CONSTRAINT FK_99D47173DA6A219 FOREIGN KEY (place_id) REFERENCES place (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_99D47173DA6A219 ON organizer (place_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organizer DROP FOREIGN KEY FK_99D47173DA6A219');
        $this->addSql('DROP INDEX IDX_99D47173DA6A219 ON organizer');
        $this->addSql('ALTER TABLE organizer DROP place_id, DROP is_container');
        $this->addSql('DROP TABLE place');
    }
}
