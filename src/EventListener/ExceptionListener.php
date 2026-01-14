<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $request = $event->getRequest();

        // Only handle API requests
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $statusCode = 500;
        $message = 'An error occurred';
        $errors = [];

        // Handle HTTP exceptions
        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
            $message = $exception->getMessage();
        }
        // Handle validation exceptions
        elseif ($exception instanceof ValidationFailedException) {
            $statusCode = 422;
            $message = 'Validation failed';
            $violations = $exception->getViolations();
            foreach ($violations as $violation) {
                $errors[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }
        }
        // Handle access denied
        elseif ($exception instanceof AccessDeniedException) {
            $statusCode = 403;
            $message = 'Access denied';
        }
        // Handle authentication exceptions
        elseif ($exception instanceof AuthenticationException) {
            $statusCode = 401;
            $message = $exception->getMessage();
        }
        // Handle domain exceptions
        elseif ($exception instanceof \DomainException) {
            $statusCode = 400;
            $message = $exception->getMessage();
        }
        // Generic exceptions
        else {
            $message = $exception->getMessage() ?: 'An unexpected error occurred';
        }

        $response = new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);

        $event->setResponse($response);
    }
}
