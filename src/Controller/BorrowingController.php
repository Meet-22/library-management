<?php

namespace App\Controller;

use App\DTO\BorrowBookDTO;
use App\DTO\ReturnBookDTO;
use App\Entity\Borrowing;
use App\Service\BorrowingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class BorrowingController extends AbstractController
{
    private BorrowingService $borrowingService;
    private SerializerInterface $serializer;
    private ValidatorInterface $validator;

    public function __construct(
        BorrowingService $borrowingService,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ) {
        $this->borrowingService = $borrowingService;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('/api/borrow', name: 'api_borrow', methods: ['POST'])]
    public function borrow(Request $request): JsonResponse
    {
        $user = $this->getUser();

        $dto = $this->serializer->deserialize(
            $request->getContent(),
            BorrowBookDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $borrowing = $this->borrowingService->borrowBook($user, $dto);

        return new JsonResponse([
            'success' => true,
            'message' => 'Book borrowed successfully',
            'data' => $this->formatBorrowing($borrowing),
        ], 201);
    }

    #[Route('/api/return', name: 'api_return', methods: ['POST'])]
    public function returnBook(Request $request): JsonResponse
    {
        $user = $this->getUser();

        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ReturnBookDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $borrowing = $this->borrowingService->returnBook($user, $dto);

        return new JsonResponse([
            'success' => true,
            'message' => 'Book returned successfully',
            'data' => $this->formatBorrowing($borrowing),
        ]);
    }

    #[Route('/api/borrowings', name: 'api_borrowings_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $user = $this->getUser();
        $borrowings = $this->borrowingService->getUserBorrowings($user);

        return new JsonResponse([
            'success' => true,
            'data' => array_map(fn(Borrowing $b) => $this->formatBorrowing($b), $borrowings),
        ]);
    }

    private function formatBorrowing(Borrowing $borrowing): array
    {
        return [
            'id' => $borrowing->getId(),
            'user' => [
                'id' => $borrowing->getUser()->getId(),
                'name' => $borrowing->getUser()->getName(),
                'email' => $borrowing->getUser()->getEmail(),
            ],
            'book' => [
                'id' => $borrowing->getBook()->getId(),
                'title' => $borrowing->getBook()->getTitle(),
                'author' => $borrowing->getBook()->getAuthor(),
                'isbn' => $borrowing->getBook()->getIsbn(),
            ],
            'borrowedAt' => $borrowing->getBorrowedAt()->format('Y-m-d H:i:s'),
            'dueAt' => $borrowing->getDueAt()->format('Y-m-d H:i:s'),
            'returnedAt' => $borrowing->getReturnedAt() ? $borrowing->getReturnedAt()->format('Y-m-d H:i:s') : null,
            'status' => $borrowing->getStatus(),
            'isOverdue' => $borrowing->isOverdue(),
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
