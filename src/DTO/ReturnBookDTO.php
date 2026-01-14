<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ReturnBookDTO
{
    #[Assert\Positive(message: 'Borrowing ID must be positive')]
    public ?int $borrowing_id = null;

    #[Assert\Positive(message: 'Book ID must be positive')]
    public ?int $book_id = null;
}
