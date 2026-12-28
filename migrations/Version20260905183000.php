<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260905183000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normalize legacy organizer picture paths to stored filenames.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE organizer SET Picture = SUBSTRING_INDEX(REPLACE(Picture, CHAR(92), '/'), '/', -1) WHERE INSTR(Picture, '/') > 0 OR INSTR(Picture, CHAR(92)) > 0");
    }

    public function down(Schema $schema): void
    {
        // A filename cannot be reliably expanded back to the original absolute path.
    }
}
