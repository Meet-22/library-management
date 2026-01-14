<?php

namespace App\DTO;

use App\Validator\ValidIsbn;
use Symfony\Component\Validator\Constraints as Assert;

class CreateBookDTO
{
    #[Assert\NotBlank(message: 'Title is required')]
    #[Assert\Length(min: 1, max: 255)]
    public string $title;

    #[Assert\NotBlank(message: 'Author is required')]
    #[Assert\Length(min: 1, max: 255)]
    public string $author;

    #[Assert\Length(max: 100)]
    public ?string $genre = null;

    #[Assert\NotBlank(message: 'ISBN is required')]
    #[ValidIsbn]
    public string $isbn;

    #[Assert\Date(message: 'Invalid date format')]
    public ?string $publishedAt = null;

    #[Assert\NotNull(message: 'Total copies is required')]
    #[Assert\PositiveOrZero(message: 'Total copies must be non-negative')]
    public int $copiesTotal;

    #[Assert\NotNull(message: 'Available copies is required')]
    #[Assert\PositiveOrZero(message: 'Available copies must be non-negative')]
    public int $copiesAvailable;
}
