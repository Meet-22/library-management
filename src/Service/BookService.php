<?php

namespace App\Service;

use App\DTO\CreateBookDTO;
use App\DTO\UpdateBookDTO;
use App\Entity\Book;
use App\Repository\BookRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class BookService
{
    private BookRepository $bookRepository;

    public function __construct(BookRepository $bookRepository)
    {
        $this->bookRepository = $bookRepository;
    }

    public function createBook(CreateBookDTO $dto): Book
    {
        // Check for duplicate ISBN
        $existingBook = $this->bookRepository->findByIsbn($dto->isbn);
        if ($existingBook) {
            throw new \DomainException('A book with this ISBN already exists');
        }

        $book = new Book();
        $book->setTitle($dto->title);
        $book->setAuthor($dto->author);
        $book->setGenre($dto->genre);
        $book->setIsbn($dto->isbn);
        $book->setCopiesTotal($dto->copiesTotal);
        $book->setCopiesAvailable($dto->copiesAvailable);

        if ($dto->publishedAt) {
            $book->setPublishedAt(new \DateTimeImmutable($dto->publishedAt));
        }

        $this->bookRepository->save($book, true);

        return $book;
    }

    public function updateBook(Book $book, UpdateBookDTO $dto): Book
    {
        if ($dto->title !== null) {
            $book->setTitle($dto->title);
        }

        if ($dto->author !== null) {
            $book->setAuthor($dto->author);
        }

        if ($dto->genre !== null) {
            $book->setGenre($dto->genre);
        }

        if ($dto->isbn !== null) {
            // Check for duplicate ISBN
            $existingBook = $this->bookRepository->findByIsbn($dto->isbn);
            if ($existingBook && $existingBook->getId() !== $book->getId()) {
                throw new \DomainException('A book with this ISBN already exists');
            }
            $book->setIsbn($dto->isbn);
        }

        if ($dto->publishedAt !== null) {
            $book->setPublishedAt(new \DateTimeImmutable($dto->publishedAt));
        }

        if ($dto->copiesTotal !== null) {
            $book->setCopiesTotal($dto->copiesTotal);
        }

        if ($dto->copiesAvailable !== null) {
            $book->setCopiesAvailable($dto->copiesAvailable);
        }

        $this->bookRepository->save($book, true);

        return $book;
    }

    public function deleteBook(Book $book): void
    {
        // Check if book has active borrowings
        foreach ($book->getBorrowings() as $borrowing) {
            if ($borrowing->isActive()) {
                throw new \DomainException('Cannot delete book with active borrowings');
            }
        }

        $this->bookRepository->remove($book, true);
    }

    public function getBook(int $id): ?Book
    {
        return $this->bookRepository->find($id);
    }

    public function searchBooks(?string $title, ?string $author, ?string $genre, int $page = 1, int $perPage = 15): array
    {
        $qb = $this->bookRepository->createSearchQueryBuilder($title, $author, $genre);

        return $this->paginate($qb, $page, $perPage);
    }

    private function paginate(QueryBuilder $qb, int $page, int $perPage): array
    {
        $paginator = new Paginator($qb);
        $totalItems = count($paginator);
        $totalPages = (int) ceil($totalItems / $perPage);

        $paginator->getQuery()
            ->setFirstResult($perPage * ($page - 1))
            ->setMaxResults($perPage);

        return [
            'data' => iterator_to_array($paginator),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
            ],
        ];
    }
}
