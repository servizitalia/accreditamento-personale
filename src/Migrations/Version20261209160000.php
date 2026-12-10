<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store encrypted registration drafts on invitations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invito ADD COLUMN bozza_cifrata CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE invito ADD COLUMN bozza_aggiornata_il DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invito DROP COLUMN bozza_cifrata');
        $this->addSql('ALTER TABLE invito DROP COLUMN bozza_aggiornata_il');
    }
}
