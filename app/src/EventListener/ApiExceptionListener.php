<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Transforme toute exception levée sur l'API /contact en réponse JSON
 * (payload invalide, validation, méthode non autorisée, erreur serveur...).
 * Priorité négative : le ErrorListener de Symfony a déjà loggé l'exception.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
final class ApiExceptionListener
{
    private const MESSAGES = [
        Response::HTTP_BAD_REQUEST => 'Le corps de la requête n\'est pas un JSON valide.',
        Response::HTTP_NOT_FOUND => 'Ressource introuvable.',
        Response::HTTP_METHOD_NOT_ALLOWED => 'Méthode HTTP non autorisée sur cette route.',
        Response::HTTP_UNSUPPORTED_MEDIA_TYPE => 'Le Content-Type doit être application/json.',
        Response::HTTP_UNPROCESSABLE_ENTITY => 'Le payload JSON est vide ou invalide.',
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/contact')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = Response::HTTP_INTERNAL_SERVER_ERROR;
        $headers = [];

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $headers = $exception->getHeaders();
        }

        $body = ['error' => self::MESSAGES[$status] ?? 'Une erreur interne est survenue.'];

        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $body['error'] = 'Les données envoyées sont invalides.';
            foreach ($previous->getViolations() as $violation) {
                $body['violations'][$violation->getPropertyPath()][] = $violation->getMessage();
            }
        }

        $event->setResponse(new JsonResponse($body, $status, $headers));
    }
}
