<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209110942 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE allegato (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, tipo VARCHAR(100) NOT NULL, storage_key VARCHAR(500) NOT NULL, hash_sha256 CHAR(64) NOT NULL, mime_type VARCHAR(100) DEFAULT \'application/octet-stream\' NOT NULL, dimensione_byte INTEGER DEFAULT NULL, verificato_il DATETIME DEFAULT NULL, rilasciata_il DATE DEFAULT NULL, scadenza DATE DEFAULT NULL, stato_verifica VARCHAR(30) NOT NULL, note CLOB DEFAULT NULL, caricato_il DATETIME NOT NULL, collaboratore_id INTEGER NOT NULL, verificato_da_id INTEGER DEFAULT NULL, CONSTRAINT FK_622BC057763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_622BC057D0B8C2D2 FOREIGN KEY (verificato_da_id) REFERENCES staff (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_622BC057763D73E1 ON allegato (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_622BC057D0B8C2D2 ON allegato (verificato_da_id)');
        $this->addSql('CREATE TABLE cambio_stato (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, attore VARCHAR(20) NOT NULL, da_stato VARCHAR(40) NOT NULL, a_stato VARCHAR(40) NOT NULL, motivo CLOB DEFAULT NULL, created_at DATETIME NOT NULL, collaboratore_id INTEGER NOT NULL, staff_id INTEGER DEFAULT NULL, CONSTRAINT FK_2929E6CB763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_2929E6CBD4D57CD FOREIGN KEY (staff_id) REFERENCES staff (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_2929E6CB763D73E1 ON cambio_stato (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_2929E6CBD4D57CD ON cambio_stato (staff_id)');
        $this->addSql('CREATE TABLE collaboratore (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nome VARCHAR(100) NOT NULL, cognome VARCHAR(100) NOT NULL, telefono VARCHAR(20) NOT NULL, uuid VARCHAR(36) NOT NULL, email VARCHAR(180) DEFAULT NULL, esperienze CLOB DEFAULT NULL, disponibilita VARCHAR(100) DEFAULT NULL, stato VARCHAR(40) NOT NULL, crm_external_id VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B6092A05D17F50A6 ON collaboratore (uuid)');
        $this->addSql('CREATE TABLE collaboratore_competenza (collaboratore_id INTEGER NOT NULL, competenza_id INTEGER NOT NULL, PRIMARY KEY (collaboratore_id, competenza_id), CONSTRAINT FK_FEE0A326763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_FEE0A326F7E47F0F FOREIGN KEY (competenza_id) REFERENCES competenza (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_FEE0A326763D73E1 ON collaboratore_competenza (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_FEE0A326F7E47F0F ON collaboratore_competenza (competenza_id)');
        $this->addSql('CREATE TABLE competenza (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nome VARCHAR(100) NOT NULL, attiva BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8B9057E54BD530C ON competenza (nome)');
        $this->addSql('CREATE TABLE dati_riservati (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codice_fiscale_cifrato VARCHAR(255) DEFAULT NULL, codice_fiscale_indice VARCHAR(64) DEFAULT NULL, data_nascita DATE DEFAULT NULL, indirizzo_cifrato VARCHAR(512) DEFAULT NULL, iban_cifrato VARCHAR(512) DEFAULT NULL, inps_dichiarato BOOLEAN DEFAULT NULL, inps_verificato_il DATETIME DEFAULT NULL, collaboratore_id INTEGER NOT NULL, inps_verificato_da_id INTEGER DEFAULT NULL, CONSTRAINT FK_BC4339B7763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BC4339B7454F32F7 FOREIGN KEY (inps_verificato_da_id) REFERENCES staff (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BC4339B793EA437 ON dati_riservati (codice_fiscale_indice)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BC4339B7763D73E1 ON dati_riservati (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_BC4339B7454F32F7 ON dati_riservati (inps_verificato_da_id)');
        $this->addSql('CREATE TABLE documento_aziendale (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, tipo VARCHAR(30) NOT NULL, titolo VARCHAR(150) NOT NULL, versione VARCHAR(20) NOT NULL, storage_key VARCHAR(500) NOT NULL, hash_sha256 CHAR(64) NOT NULL, valido_dal DATE NOT NULL, valido_al DATETIME DEFAULT NULL, corrente BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_documento_aziendale_tipo_versione ON documento_aziendale (tipo, versione)');
        $this->addSql('CREATE TABLE invito (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, token_hash CHAR(64) NOT NULL, scade_il DATETIME NOT NULL, aperto_il DATETIME DEFAULT NULL, completato_il DATETIME DEFAULT NULL, revocato_il DATETIME DEFAULT NULL, telefono_destinatario VARCHAR(20) DEFAULT NULL, collaboratore_id INTEGER NOT NULL, creato_da_staff_id INTEGER NOT NULL, CONSTRAINT FK_2737F9C9763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_2737F9C9ED0030EE FOREIGN KEY (creato_da_staff_id) REFERENCES staff (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2737F9C9B3BC57DA ON invito (token_hash)');
        $this->addSql('CREATE INDEX IDX_2737F9C9763D73E1 ON invito (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_2737F9C9ED0030EE ON invito (creato_da_staff_id)');
        $this->addSql('CREATE TABLE presa_visione (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, visualizzato_il DATETIME NOT NULL, accettato_il DATETIME DEFAULT NULL, ip VARCHAR(45) NOT NULL, user_agent VARCHAR(255) NOT NULL, hash_sha256_al_momento CHAR(64) NOT NULL, collaboratore_id INTEGER NOT NULL, documento_aziendale_id INTEGER NOT NULL, CONSTRAINT FK_5B2093F7763D73E1 FOREIGN KEY (collaboratore_id) REFERENCES collaboratore (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_5B2093F789810267 FOREIGN KEY (documento_aziendale_id) REFERENCES documento_aziendale (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_presa_collaboratore_documento ON presa_visione (collaboratore_id, documento_aziendale_id)');
        $this->addSql('CREATE INDEX IDX_5B2093F7763D73E1 ON presa_visione (collaboratore_id)');
        $this->addSql('CREATE INDEX IDX_5B2093F789810267 ON presa_visione (documento_aziendale_id)');
        $this->addSql('CREATE TABLE staff (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_426EF392E7927C74 ON staff (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE allegato');
        $this->addSql('DROP TABLE cambio_stato');
        $this->addSql('DROP TABLE collaboratore');
        $this->addSql('DROP TABLE collaboratore_competenza');
        $this->addSql('DROP TABLE competenza');
        $this->addSql('DROP TABLE dati_riservati');
        $this->addSql('DROP TABLE documento_aziendale');
        $this->addSql('DROP TABLE invito');
        $this->addSql('DROP TABLE presa_visione');
        $this->addSql('DROP TABLE staff');
    }
}
