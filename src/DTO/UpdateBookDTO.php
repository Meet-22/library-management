<?php

namespace App\DTO;

use App\Validator\ValidIsbn;
use Symfony\Component\Validator\Constraints as Assert;

class UpdateBookDTO
{
    #[Assert\Length(min: 1, max: 255)]
    public ?string $title = null;

    #[Assert\Length(min: 1, max: 255)]
    public ?string $author = null;

    #[Assert\Length(max: 100)]
    public ?string $genre = null;

    #[ValidIsbn]
    public ?string $isbn = null;

    #[Assert\Date(message: 'Invalid date format')]
    public ?string $publishedAt = null;

    #[Assert\PositiveOrZero(message: 'Total copies must be non-negative')]
    public ?int $copiesTotal = null;

    #[Assert\PositiveOrZero(message: 'Available copies must be non-negative')]
    public ?int $copiesAvailable = null;
}
