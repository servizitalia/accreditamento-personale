<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the result of the INPS verification.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dati_riservati ADD inps_verificato BOOLEAN DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dati_riservati DROP inps_verificato');
    }
}
