<?php
// migrations/Version20230926000000.php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20230926000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create orders table with status, items (JSON), createdAt, and indexes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE orders (
                id INT AUTO_INCREMENT NOT NULL,
                status VARCHAR(64) NOT NULL,
                items JSON NOT NULL,
                created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
                PRIMARY KEY(id),
                INDEX idx_orders_status (status),
                INDEX idx_orders_created_at (created_at)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE orders');
    }
}
