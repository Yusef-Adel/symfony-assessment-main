<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Exception\CountryNotFoundException;
use App\Exception\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        
        $response = match (true) {
            $exception instanceof CountryNotFoundException => new JsonResponse([
                'error' => $exception->getMessage(),
            ], Response::HTTP_NOT_FOUND),
            
            $exception instanceof ValidationException => new JsonResponse([
                'error' => $exception->getMessage(),
                'violations' => $exception->violations,
            ], Response::HTTP_BAD_REQUEST),
            
            $exception instanceof AccessDeniedHttpException => new JsonResponse([
                'error' => 'Access denied. Authentication required.',
            ], Response::HTTP_UNAUTHORIZED),
            
            $exception instanceof HttpExceptionInterface => new JsonResponse([
                'error' => $exception->getMessage(),
            ], $exception->getStatusCode()),
            
            default => new JsonResponse([
                'error' => 'Internal server error',
            ], Response::HTTP_INTERNAL_SERVER_ERROR),
        };
        
        $event->setResponse($response);
    }
}
