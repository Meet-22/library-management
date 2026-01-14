<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Book;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Create librarian user
        $librarian = new User();
        $librarian->setName('Librarian Admin');
        $librarian->setEmail('librarian@example.com');
        $librarian->setRoles(['ROLE_LIBRARIAN']);
        $hashedPassword = $this->passwordHasher->hashPassword($librarian, 'librarian123');
        $librarian->setPassword($hashedPassword);
        $manager->persist($librarian);

        // Create regular user
        $user = new User();
        $user->setName('John Doe');
        $user->setEmail('user@example.com');
        $user->setRoles(['ROLE_USER']);
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'user123');
        $user->setPassword($hashedPassword);
        $manager->persist($user);

        // Create sample books
        $books = [
            [
                'title' => 'Harry Potter and the Philosopher\'s Stone',
                'author' => 'J.K. Rowling',
                'genre' => 'Fantasy',
                'isbn' => '978-0439708180',
                'publishedAt' => '1997-06-26',
                'copies' => 10,
            ],
            [
                'title' => 'To Kill a Mockingbird',
                'author' => 'Harper Lee',
                'genre' => 'Fiction',
                'isbn' => '978-0061120084',
                'publishedAt' => '1960-07-11',
                'copies' => 8,
            ],
            [
                'title' => '1984',
                'author' => 'George Orwell',
                'genre' => 'Dystopian',
                'isbn' => '978-0451524935',
                'publishedAt' => '1949-06-08',
                'copies' => 12,
            ],
            [
                'title' => 'The Great Gatsby',
                'author' => 'F. Scott Fitzgerald',
                'genre' => 'Fiction',
                'isbn' => '978-0743273565',
                'publishedAt' => '1925-04-10',
                'copies' => 7,
            ],
            [
                'title' => 'Pride and Prejudice',
                'author' => 'Jane Austen',
                'genre' => 'Romance',
                'isbn' => '978-0141439518',
                'publishedAt' => '1813-01-28',
                'copies' => 9,
            ],
            [
                'title' => 'The Catcher in the Rye',
                'author' => 'J.D. Salinger',
                'genre' => 'Fiction',
                'isbn' => '978-0316769174',
                'publishedAt' => '1951-07-16',
                'copies' => 6,
            ],
            [
                'title' => 'The Hobbit',
                'author' => 'J.R.R. Tolkien',
                'genre' => 'Fantasy',
                'isbn' => '978-0547928227',
                'publishedAt' => '1937-09-21',
                'copies' => 11,
            ],
            [
                'title' => 'Fahrenheit 451',
                'author' => 'Ray Bradbury',
                'genre' => 'Science Fiction',
                'isbn' => '978-1451673319',
                'publishedAt' => '1953-10-19',
                'copies' => 5,
            ],
        ];

        foreach ($books as $bookData) {
            $book = new Book();
            $book->setTitle($bookData['title']);
            $book->setAuthor($bookData['author']);
            $book->setGenre($bookData['genre']);
            $book->setIsbn($bookData['isbn']);
            $book->setPublishedAt(new \DateTimeImmutable($bookData['publishedAt']));
            $book->setCopiesTotal($bookData['copies']);
            $book->setCopiesAvailable($bookData['copies']);
            $manager->persist($book);
        }

        $manager->flush();
    }
}
