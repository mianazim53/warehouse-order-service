<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Doctrine\ORM\EntityNotFoundException;

class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $statusCode = 500;
        $message = 'An unexpected error occurred.';

        if ($exception instanceof EntityNotFoundException) {
            $statusCode = 404;
            $message = 'Resource not found.';
        } elseif ($exception instanceof AccessDeniedException) {
            $statusCode = 403;
            $message = 'Access denied.';
        } elseif ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
            $message = $exception->getMessage() ?: 'HTTP error occurred.';
        } else {
            // In dev mode, expose exception message for debugging
            if ($_ENV['APP_ENV'] === 'dev') {
                $message = $exception->getMessage();
            }
        }

        $response = new JsonResponse([
            'error' => [
                'code' => $statusCode,
                'message' => $message,
            ]
        ], $statusCode);

        $event->setResponse($response);
    }
}
