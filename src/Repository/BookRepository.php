<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function save(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->persist($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->remove($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Create a query builder with search filters
     */
    public function createSearchQueryBuilder(?string $title, ?string $author, ?string $genre): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b');

        if ($title) {
            $qb->andWhere('b.title LIKE :title')
                ->setParameter('title', '%' . $title . '%');
        }

        if ($author) {
            $qb->andWhere('b.author LIKE :author')
                ->setParameter('author', '%' . $author . '%');
        }

        if ($genre) {
            $qb->andWhere('b.genre LIKE :genre')
                ->setParameter('genre', '%' . $genre . '%');
        }

        return $qb->orderBy('b.title', 'ASC');
    }

    public function findByIsbn(string $isbn): ?Book
    {
        return $this->findOneBy(['isbn' => $isbn]);
    }

    /**
     * Find available books (with copies available > 0)
     */
    public function findAvailableBooks(): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.copiesAvailable > 0')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
