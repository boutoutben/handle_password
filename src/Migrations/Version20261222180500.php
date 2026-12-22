<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222180500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow encrypted password payloads to exceed the previous varchar limit.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE passwords ALTER COLUMN password TYPE TEXT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE passwords ALTER COLUMN password TYPE VARCHAR(255)');
    }
}
