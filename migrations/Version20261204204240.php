<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204204240 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE job (id INT AUTO_INCREMENT NOT NULL, refnr VARCHAR(100) NOT NULL, title VARCHAR(255) NOT NULL, company VARCHAR(255) NOT NULL, city VARCHAR(120) DEFAULT NULL, distance_km INT DEFAULT NULL, home_office TINYINT NOT NULL, published_at DATE DEFAULT NULL, url VARCHAR(1000) NOT NULL, salary_from INT DEFAULT NULL, salary_to INT DEFAULT NULL, permanent TINYINT NOT NULL, status VARCHAR(20) NOT NULL, first_seen_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_JOB_REFNR (refnr), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE job');
    }
}
