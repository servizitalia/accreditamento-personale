<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209143439 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE assegnazione_servizio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, stato_risposta VARCHAR(20) NOT NULL, token_hash CHAR(64) NOT NULL, risposto_il DATETIME DEFAULT NULL, note CLOB DEFAULT NULL, created_at DATETIME NOT NULL, ordine_servizio_id INTEGER NOT NULL, collaboratore_id INTEGER NOT NULL, CONSTRAINT FK_7A687B843BFA598C FOREIGN KEY (ordine_servizio_id) REFERENCES ordine_servizio (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_7A687B84763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7A687B84B3BC57DA ON assegnazione_servizio (token_hash)');
        $this->addSql('CREATE UNIQUE INDEX uniq_ordine_collaboratore ON assegnazione_servizio (ordine_servizio_id, collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_7A687B843BFA598C ON assegnazione_servizio (ordine_servizio_id)');
        $this->addSql('CREATE INDEX IDX_7A687B84763D73E1 ON assegnazione_servizio (collaboratore_id)');
        $this->addSql('CREATE TABLE ordine_servizio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titolo VARCHAR(150) NOT NULL, luogo VARCHAR(200) NOT NULL, data_inizio DATETIME NOT NULL, data_fine DATETIME DEFAULT NULL, mansione VARCHAR(120) NOT NULL, note CLOB DEFAULT NULL, stato VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL, creato_da_staff_id INTEGER NOT NULL, CONSTRAINT FK_94015D31ED0030EE FOREIGN KEY (creato_da_staff_id) REFERENCES staff (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_94015D31ED0030EE ON ordine_servizio (creato_da_staff_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE assegnazione_servizio');
        $this->addSql('DROP TABLE ordine_servizio');
    }
}
