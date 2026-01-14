<?php

namespace App\Service;

use App\DTO\BorrowBookDTO;
use App\DTO\ReturnBookDTO;
use App\Entity\Borrowing;
use App\Entity\User;
use App\Entity\Book;
use App\Repository\BorrowingRepository;
use App\Repository\BookRepository;
use Psr\Log\LoggerInterface;

class BorrowingService
{
    private BookRepository $bookRepository;
    private BorrowingRepository $borrowingRepository;
    private LoggerInterface $logger;
    private int $maxActiveBorrows;
    private int $borrowDurationDays;

    public function __construct(
        BookRepository $bookRepository,
        BorrowingRepository $borrowingRepository,
        LoggerInterface $borrowingLogger,
        int $maxActiveBorrows = 5,
        int $borrowDurationDays = 14
    ) {
        $this->bookRepository = $bookRepository;
        $this->borrowingRepository = $borrowingRepository;
        $this->logger = $borrowingLogger;
        $this->maxActiveBorrows = $maxActiveBorrows;
        $this->borrowDurationDays = $borrowDurationDays;
    }

    public function borrowBook(User $user, BorrowBookDTO $dto): Borrowing
    {
        $book = $this->bookRepository->find($dto->book_id);
        if (!$book) {
            throw new \DomainException('Book not found');
        }

        // Check if book is available
        if (!$book->isAvailable()) {
            throw new \DomainException('Book is not available');
        }

        // Check if user already borrowed this book
        $existingBorrowing = $this->borrowingRepository->findActiveBorrowing($user, $book);
        if ($existingBorrowing) {
            throw new \DomainException('You have already borrowed this book');
        }

        // Check user's active borrowings limit
        $activeBorrowingsCount = $this->borrowingRepository->countActiveBorrowingsByUser($user);
        if ($activeBorrowingsCount >= $this->maxActiveBorrows) {
            throw new \DomainException(sprintf('Maximum active borrows limit reached (%d)', $this->maxActiveBorrows));
        }

        // Create borrowing
        $borrowing = new Borrowing();
        $borrowing->setUser($user);
        $borrowing->setBook($book);
        $borrowing->setBorrowedAt(new \DateTimeImmutable());
        $borrowing->setDueAt(new \DateTimeImmutable('+' . $this->borrowDurationDays . ' days'));
        $borrowing->setStatus('borrowed');

        // Decrement available copies
        $book->decrementAvailableCopies();

        $this->borrowingRepository->save($borrowing, true);

        // Log the borrowing action
        $this->logger->info('Book borrowed', [
            'user_id' => $user->getId(),
            'user_email' => $user->getEmail(),
            'book_id' => $book->getId(),
            'book_title' => $book->getTitle(),
            'borrowing_id' => $borrowing->getId(),
            'due_at' => $borrowing->getDueAt()->format('Y-m-d H:i:s'),
        ]);

        return $borrowing;
    }

    public function returnBook(User $user, ReturnBookDTO $dto): Borrowing
    {
        $borrowing = null;

        if ($dto->borrowing_id) {
            $borrowing = $this->borrowingRepository->find($dto->borrowing_id);
            if (!$borrowing) {
                throw new \DomainException('Borrowing not found');
            }

            // Verify ownership
            if ($borrowing->getUser()->getId() !== $user->getId()) {
                throw new \DomainException('This borrowing does not belong to you');
            }
        } elseif ($dto->book_id) {
            $book = $this->bookRepository->find($dto->book_id);
            if (!$book) {
                throw new \DomainException('Book not found');
            }

            $borrowing = $this->borrowingRepository->findActiveBorrowing($user, $book);
            if (!$borrowing) {
                throw new \DomainException('No active borrowing found for this book');
            }
        } else {
            throw new \DomainException('Either borrowing_id or book_id must be provided');
        }

        // Check if already returned
        if ($borrowing->getStatus() === 'returned') {
            throw new \DomainException('This book has already been returned');
        }

        // Mark as returned
        $borrowing->markAsReturned();

        // Increment available copies
        $book = $borrowing->getBook();
        $book->incrementAvailableCopies();

        $this->borrowingRepository->save($borrowing, true);

        // Log the return action
        $this->logger->info('Book returned', [
            'user_id' => $user->getId(),
            'user_email' => $user->getEmail(),
            'book_id' => $book->getId(),
            'book_title' => $book->getTitle(),
            'borrowing_id' => $borrowing->getId(),
            'borrowed_at' => $borrowing->getBorrowedAt()->format('Y-m-d H:i:s'),
            'returned_at' => $borrowing->getReturnedAt()->format('Y-m-d H:i:s'),
            'was_overdue' => $borrowing->isOverdue(),
        ]);

        return $borrowing;
    }

    public function getUserBorrowings(User $user): array
    {
        return $this->borrowingRepository->findActiveBorrowingsByUser($user);
    }

    public function getOverdueBorrowings(): array
    {
        return $this->borrowingRepository->findOverdueBorrowings();
    }
}
