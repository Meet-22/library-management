<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'books')]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['isbn'], message: 'A book with this ISBN already exists')]
#[ORM\Index(columns: ['title', 'author', 'genre'], name: 'search_idx')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Title is required')]
    #[Assert\Length(min: 1, max: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Author is required')]
    #[Assert\Length(min: 1, max: 255)]
    private ?string $author = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $genre = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank(message: 'ISBN is required')]
    private ?string $isbn = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Total copies is required')]
    #[Assert\PositiveOrZero(message: 'Total copies must be non-negative')]
    private ?int $copiesTotal = 0;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Available copies is required')]
    #[Assert\PositiveOrZero(message: 'Available copies must be non-negative')]
    private ?int $copiesAvailable = 0;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToMany(targetEntity: Borrowing::class, mappedBy: 'book', orphanRemoval: true)]
    private Collection $borrowings;

    public function __construct()
    {
        $this->borrowings = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(string $author): self
    {
        $this->author = $author;
        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): self
    {
        $this->genre = $genre;
        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): self
    {
        $this->isbn = $isbn;
        return $this;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?\DateTimeImmutable $publishedAt): self
    {
        $this->publishedAt = $publishedAt;
        return $this;
    }

    public function getCopiesTotal(): ?int
    {
        return $this->copiesTotal;
    }

    public function setCopiesTotal(int $copiesTotal): self
    {
        $this->copiesTotal = $copiesTotal;
        return $this;
    }

    public function getCopiesAvailable(): ?int
    {
        return $this->copiesAvailable;
    }

    public function setCopiesAvailable(int $copiesAvailable): self
    {
        $this->copiesAvailable = $copiesAvailable;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, Borrowing>
     */
    public function getBorrowings(): Collection
    {
        return $this->borrowings;
    }

    public function addBorrowing(Borrowing $borrowing): self
    {
        if (!$this->borrowings->contains($borrowing)) {
            $this->borrowings->add($borrowing);
            $borrowing->setBook($this);
        }

        return $this;
    }

    public function removeBorrowing(Borrowing $borrowing): self
    {
        if ($this->borrowings->removeElement($borrowing)) {
            if ($borrowing->getBook() === $this) {
                $borrowing->setBook(null);
            }
        }

        return $this;
    }

    /**
     * Check if book is available for borrowing
     */
    public function isAvailable(): bool
    {
        return $this->copiesAvailable > 0;
    }

    /**
     * Decrement available copies (when borrowed)
     */
    public function decrementAvailableCopies(): void
    {
        if ($this->copiesAvailable > 0) {
            $this->copiesAvailable--;
        }
    }

    /**
     * Increment available copies (when returned)
     */
    public function incrementAvailableCopies(): void
    {
        if ($this->copiesAvailable < $this->copiesTotal) {
            $this->copiesAvailable++;
        }
    }
}
