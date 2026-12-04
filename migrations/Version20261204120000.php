<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convives : choix adulte / enfant au lieu de l\'âge';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE guest ADD child TINYINT(1) DEFAULT 0 NOT NULL');
        // Enfant = convive facturé moins cher que le tarif adulte (24 EUR) : le tarif déjà payé fait foi.
        $this->addSql('UPDATE guest SET child = (price < 2400)');
        $this->addSql('ALTER TABLE guest ALTER child DROP DEFAULT, DROP age');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE guest ADD age SMALLINT DEFAULT NULL');
        $this->addSql('UPDATE guest SET age = IF(child, 10, 18)');
        $this->addSql('ALTER TABLE guest MODIFY age SMALLINT NOT NULL, DROP child');
    }
}
