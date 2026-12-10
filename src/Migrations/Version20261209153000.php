<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209153000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Keep a separate record for every document consultation.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('presa_visione')->dropIndex('uniq_presa_collaboratore_documento');
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('presa_visione')->addUniqueIndex(
            ['collaboratore_id', 'documento_aziendale_id'],
            'uniq_presa_collaboratore_documento',
        );
    }
}
