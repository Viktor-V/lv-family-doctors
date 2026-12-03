<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace practice email with an email list and remove address city.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE practices ADD COLUMN emails CLOB DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE practices SET emails = json_array(email) WHERE email IS NOT NULL
            SQL);
        $this->addSql('ALTER TABLE practices DROP COLUMN email');

        $this->addSql('DROP INDEX IF EXISTS idx_addresses_city');
        $this->addSql('ALTER TABLE addresses DROP COLUMN city');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE addresses ADD COLUMN city VARCHAR(128) DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_addresses_city ON addresses (city)');

        $this->addSql('ALTER TABLE practices ADD COLUMN email VARCHAR(255) DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE practices SET email = json_extract(emails, '$[0]') WHERE emails IS NOT NULL
            SQL);
        $this->addSql('ALTER TABLE practices DROP COLUMN emails');
    }
}
