<?php
// migrations/Version20230927000000.php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20230927000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Expand orders table: add totalAmount and updatedAt fields, plus indexes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            ALTER TABLE orders 
            ADD total_amount DOUBLE PRECISION NOT NULL,
            ADD updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'
        ');
        $this->addSql('CREATE INDEX idx_orders_status_created ON orders (status, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE orders DROP total_amount, DROP updated_at');
        $this->addSql('DROP INDEX idx_orders_status_created ON orders');
    }
}
