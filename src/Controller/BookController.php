<?php

namespace App\Controller;

use App\DTO\CreateBookDTO;
use App\DTO\UpdateBookDTO;
use App\Entity\Book;
use App\Security\BookVoter;
use App\Service\BookService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/books')]
class BookController extends AbstractController
{
    private BookService $bookService;
    private SerializerInterface $serializer;
    private ValidatorInterface $validator;

    public function __construct(
        BookService $bookService,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ) {
        $this->bookService = $bookService;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_books_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $title = $request->query->get('title');
        $author = $request->query->get('author');
        $genre = $request->query->get('genre');
        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = max(1, min(100, (int) $request->query->get('per_page', 15)));

        $result = $this->bookService->searchBooks($title, $author, $genre, $page, $perPage);

        return new JsonResponse([
            'success' => true,
            'data' => array_map(fn(Book $book) => $this->formatBook($book), $result['data']),
            'pagination' => $result['pagination'],
        ]);
    }

    #[Route('/{id}', name: 'api_books_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $book = $this->bookService->getBook($id);

        if (!$book) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        return new JsonResponse([
            'success' => true,
            'data' => $this->formatBook($book),
        ]);
    }

    #[Route('', name: 'api_books_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted(BookVoter::CREATE, null);

        $dto = $this->serializer->deserialize(
            $request->getContent(),
            CreateBookDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $book = $this->bookService->createBook($dto);

        return new JsonResponse([
            'success' => true,
            'message' => 'Book created successfully',
            'data' => $this->formatBook($book),
        ], 201);
    }

    #[Route('/{id}', name: 'api_books_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $book = $this->bookService->getBook($id);

        if (!$book) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        $this->denyAccessUnlessGranted(BookVoter::EDIT, $book);

        $dto = $this->serializer->deserialize(
            $request->getContent(),
            UpdateBookDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $book = $this->bookService->updateBook($book, $dto);

        return new JsonResponse([
            'success' => true,
            'message' => 'Book updated successfully',
            'data' => $this->formatBook($book),
        ]);
    }

    #[Route('/{id}', name: 'api_books_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $book = $this->bookService->getBook($id);

        if (!$book) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        $this->denyAccessUnlessGranted(BookVoter::DELETE, $book);

        $this->bookService->deleteBook($book);

        return new JsonResponse([
            'success' => true,
            'message' => 'Book deleted successfully',
        ]);
    }

    private function formatBook(Book $book): array
    {
        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'genre' => $book->getGenre(),
            'isbn' => $book->getIsbn(),
            'publishedAt' => $book->getPublishedAt() ? $book->getPublishedAt()->format('Y-m-d') : null,
            'copiesTotal' => $book->getCopiesTotal(),
            'copiesAvailable' => $book->getCopiesAvailable(),
            'createdAt' => $book->getCreatedAt()->format('Y-m-d H:i:s'),
            'updatedAt' => $book->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];
    }

    private function validationErrorResponse($errors): JsonResponse
    {
        $errorMessages = [];
        foreach ($errors as $error) {
            $errorMessages[] = [
                'field' => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        return new JsonResponse([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errorMessages,
        ], 422);
    }
}
