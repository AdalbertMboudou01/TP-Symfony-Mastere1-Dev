<?php

namespace App\Controller;

use App\Dto\ContactPayload;
use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/contact', format: 'json')]
final class ContactController extends AbstractController
{
    private const RATE_LIMIT_DELAY = '-1 minute';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ContactRepository $contactRepository,
        private readonly LockFactory $lockFactory,
    ) {
    }

    #[Route('', name: 'contact_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(acceptFormat: 'json')] ContactPayload $payload,
    ): JsonResponse {
        // Verrou par email : deux requêtes simultanées avec le même email
        // passent l'une après l'autre, la seconde voit donc l'insertion de la première.
        $lock = $this->lockFactory->createLock('contact-create-'.hash('sha256', mb_strtolower($payload->email)));
        $lock->acquire(true);

        try {
            // Rate limit : un seul contact par email et par minute
            $since = new \DateTimeImmutable(self::RATE_LIMIT_DELAY);
            if ($this->contactRepository->existsByEmailSince($payload->email, $since)) {
                return $this->json(
                    ['error' => 'Un contact a déjà été enregistré avec cet email il y a moins d\'une minute. Réessayez plus tard.'],
                    Response::HTTP_TOO_MANY_REQUESTS,
                    ['Retry-After' => 60],
                );
            }

            $contact = new Contact($payload->email, $payload->object, $payload->content);
            $this->entityManager->persist($contact);
            $this->entityManager->flush();
        } finally {
            $lock->release();
        }

        return $this->json($contact, Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'contact_show', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $contact = $this->contactRepository->find($id);
        if (null === $contact) {
            return $this->contactNotFound($id);
        }

        return $this->json($contact);
    }

    #[Route('/{id}', name: 'contact_update', requirements: ['id' => Requirement::DIGITS], methods: ['PATCH'])]
    public function update(
        int $id,
        #[MapRequestPayload(acceptFormat: 'json')] ContactPayload $payload,
    ): JsonResponse {
        $contact = $this->contactRepository->find($id);
        if (null === $contact) {
            return $this->contactNotFound($id);
        }

        $contact->update($payload->email, $payload->object, $payload->content);
        $this->entityManager->flush();

        return $this->json($contact);
    }

    private function contactNotFound(int $id): JsonResponse
    {
        return $this->json(
            ['error' => \sprintf('Le contact %d est introuvable.', $id)],
            Response::HTTP_NOT_FOUND,
        );
    }
}
