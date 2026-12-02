<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202135348 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE proposition_correction (id INT AUTO_INCREMENT NOT NULL, champ VARCHAR(50) NOT NULL, ancienne_valeur LONGTEXT DEFAULT NULL, valeur_proposee LONGTEXT DEFAULT NULL, motif LONGTEXT NOT NULL, source VARCHAR(10) NOT NULL, statut VARCHAR(20) NOT NULL, date_creation DATETIME NOT NULL, livre_id INT NOT NULL, INDEX IDX_8AE9F57637D925CB (livre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE proposition_correction ADD CONSTRAINT FK_8AE9F57637D925CB FOREIGN KEY (livre_id) REFERENCES livre (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE proposition_correction DROP FOREIGN KEY FK_8AE9F57637D925CB');
        $this->addSql('DROP TABLE proposition_correction');
    }
}
