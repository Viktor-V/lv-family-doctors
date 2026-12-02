<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create import versions, practices and addresses.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE addresses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                normalized_address VARCHAR(512) NOT NULL,
                raw_address VARCHAR(512) NOT NULL,
                city VARCHAR(128) DEFAULT NULL,
                region VARCHAR(32) DEFAULT NULL,
                lat REAL DEFAULT NULL,
                lon REAL DEFAULT NULL,
                geocode_status VARCHAR(16) NOT NULL DEFAULT 'pending',
                geocode_precision VARCHAR(16) DEFAULT NULL,
                geocode_provider VARCHAR(32) DEFAULT NULL,
                geocoded_at DATETIME DEFAULT NULL,
                CONSTRAINT uniq_addresses_normalized_address UNIQUE (normalized_address),
                CONSTRAINT chk_addresses_geocode_status
                    CHECK (geocode_status IN ('pending', 'exact', 'street', 'locality', 'failed'))
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE import_version (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                source_key VARCHAR(32) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_hash CHAR(64) NOT NULL,
                imported_at DATETIME NOT NULL,
                source_modified_at DATETIME DEFAULT NULL,
                status VARCHAR(16) NOT NULL,
                row_count INTEGER NOT NULL DEFAULT 0,
                validation CLOB DEFAULT NULL,
                CONSTRAINT chk_import_version_status
                    CHECK (status IN ('candidate', 'active', 'superseded', 'rejected'))
            )
            SQL);

        $this->addSql(
            'CREATE UNIQUE INDEX uniq_import_version_source_hash
             ON import_version (source_key, file_hash)'
        );
        $this->addSql(
            'CREATE UNIQUE INDEX uniq_import_version_active_source
             ON import_version (source_key)
             WHERE status = \'active\''
        );

        $this->addSql(<<<'SQL'
            CREATE TABLE practices (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                version_id INTEGER NOT NULL,
                address_id INTEGER DEFAULT NULL,
                doctor_name VARCHAR(255) NOT NULL,
                specialty VARCHAR(255) DEFAULT NULL,
                institution_code VARCHAR(64) DEFAULT NULL,
                institution_name VARCHAR(255) DEFAULT NULL,
                phones CLOB DEFAULT NULL,
                email VARCHAR(255) DEFAULT NULL,
                territory VARCHAR(255) DEFAULT NULL,
                patients_total INTEGER DEFAULT NULL,
                patients_children INTEGER DEFAULT NULL,
                practice_hours CLOB DEFAULT NULL,
                reception_hours CLOB DEFAULT NULL,
                raw_data CLOB DEFAULT NULL,
                CONSTRAINT fk_practices_version
                    FOREIGN KEY (version_id) REFERENCES import_version (id) ON DELETE CASCADE,
                CONSTRAINT fk_practices_address
                    FOREIGN KEY (address_id) REFERENCES addresses (id) ON DELETE SET NULL
            )
            SQL);

        $this->addSql('CREATE INDEX idx_practices_version_id ON practices (version_id)');
        $this->addSql('CREATE INDEX idx_practices_address_id ON practices (address_id)');
        $this->addSql('CREATE INDEX idx_practices_doctor_name ON practices (doctor_name)');
        $this->addSql('CREATE INDEX idx_addresses_city ON addresses (city)');
        $this->addSql('CREATE INDEX idx_addresses_region ON addresses (region)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS practices');
        $this->addSql('DROP TABLE IF EXISTS import_version');
        $this->addSql('DROP TABLE IF EXISTS addresses');
    }
}
