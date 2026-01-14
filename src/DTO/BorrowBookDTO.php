<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class BorrowBookDTO
{
    #[Assert\NotNull(message: 'Book ID is required')]
    #[Assert\Positive(message: 'Book ID must be positive')]
    public int $book_id;
}
