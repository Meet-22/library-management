<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create initial database schema for Library Management System';
    }

    public function up(Schema $schema): void
    {
        // Create users table
        $this->addSql('CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(180) NOT NULL,
            password VARCHAR(255) NOT NULL,
            roles JSON NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create books table
        $this->addSql('CREATE TABLE books (
            id INT AUTO_INCREMENT NOT NULL,
            title VARCHAR(255) NOT NULL,
            author VARCHAR(255) NOT NULL,
            genre VARCHAR(100) DEFAULT NULL,
            isbn VARCHAR(20) NOT NULL,
            published_at DATE DEFAULT NULL COMMENT \'(DC2Type:date_immutable)\',
            copies_total INT NOT NULL,
            copies_available INT NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_4A1B2A92CC1CF4E6 (isbn),
            INDEX search_idx (title, author, genre),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create borrowings table
        $this->addSql('CREATE TABLE borrowings (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            book_id INT NOT NULL,
            borrowed_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            due_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            returned_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            status VARCHAR(20) NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_6CA6753DA76ED395 (user_id),
            INDEX IDX_6CA6753D16A2B381 (book_id),
            INDEX status_idx (status),
            INDEX user_status_idx (user_id, status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Add foreign keys
        $this->addSql('ALTER TABLE borrowings ADD CONSTRAINT FK_6CA6753DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE borrowings ADD CONSTRAINT FK_6CA6753D16A2B381 FOREIGN KEY (book_id) REFERENCES books (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE borrowings DROP FOREIGN KEY FK_6CA6753DA76ED395');
        $this->addSql('ALTER TABLE borrowings DROP FOREIGN KEY FK_6CA6753D16A2B381');
        $this->addSql('DROP TABLE borrowings');
        $this->addSql('DROP TABLE books');
        $this->addSql('DROP TABLE users');
    }
}
