<?php

namespace App\Repository;

use App\Entity\Borrowing;
use App\Entity\User;
use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Borrowing>
 */
class BorrowingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Borrowing::class);
    }

    public function save(Borrowing $borrowing, bool $flush = false): void
    {
        $this->getEntityManager()->persist($borrowing);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find active borrowing for a user and book
     */
    public function findActiveBorrowing(User $user, Book $book): ?Borrowing
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.book = :book')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('book', $book)
            ->setParameter('status', 'borrowed')
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Count active borrowings for a user
     */
    public function countActiveBorrowingsByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.user = :user')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'borrowed')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find all active borrowings for a user
     */
    public function findActiveBorrowingsByUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'borrowed')
            ->orderBy('b.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find overdue borrowings
     */
    public function findOverdueBorrowings(): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.status = :status')
            ->andWhere('b.dueAt < :now')
            ->setParameter('status', 'borrowed')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('b.dueAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
