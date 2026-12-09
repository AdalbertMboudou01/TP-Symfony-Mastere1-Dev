<?php

namespace App\Tests\Controller;

use App\Entity\Contact;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ContactControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // On repart d'une table vide à chaque test
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.Contact::class)->execute();
    }

    public function testCreateContact(): void
    {
        $data = $this->postJson('/contact', $this->validPayload());

        self::assertResponseStatusCodeSame(201);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertIsInt($data['id']);
        self::assertSame('john@example.com', $data['email']);
        self::assertSame('Question sur ma commande', $data['object']);
        self::assertSame('Bonjour, où en est ma commande ?', $data['content']);
        self::assertNotEmpty($data['dateOfCreation']);
        self::assertSame($data['dateOfCreation'], $data['dateOfUpdate']);
    }

    public function testCreateIsRateLimitedBySameEmail(): void
    {
        $this->postJson('/contact', $this->validPayload());
        self::assertResponseStatusCodeSame(201);

        $data = $this->postJson('/contact', $this->validPayload());
        self::assertResponseStatusCodeSame(429);
        self::assertArrayHasKey('error', $data);

        // Un autre email n'est pas bloqué
        $this->postJson('/contact', $this->validPayload(['email' => 'jane@example.com']));
        self::assertResponseStatusCodeSame(201);

        self::assertSame(2, $this->countContacts());
    }

    public function testCreateWithInvalidData(): void
    {
        $data = $this->postJson('/contact', [
            'email' => 'pas-un-email',
            'object' => 'court',
            'content' => str_repeat('a', 5001),
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('email', $data['violations']);
        self::assertArrayHasKey('object', $data['violations']);
        self::assertArrayHasKey('content', $data['violations']);
        self::assertSame(0, $this->countContacts());
    }

    public function testCreateWithMissingOrNullFields(): void
    {
        $data = $this->postJson('/contact', ['email' => null]);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('email', $data['violations']);
        self::assertArrayHasKey('object', $data['violations']);
        self::assertArrayHasKey('content', $data['violations']);
    }

    public function testCreateWithTooLongEmail(): void
    {
        $email = str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 59).'.fr';
        self::assertSame(255, \strlen($email));

        $data = $this->postJson('/contact', $this->validPayload(['email' => $email]));

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('email', $data['violations']);
    }

    public function testCreateWithMalformedJson(): void
    {
        $this->client->request('POST', '/contact', server: ['CONTENT_TYPE' => 'application/json'], content: '{"email": ');

        self::assertResponseStatusCodeSame(400);
        self::assertArrayHasKey('error', $this->decode());
    }

    public function testContactRouteRefusesGet(): void
    {
        $this->client->request('GET', '/contact');

        self::assertResponseStatusCodeSame(405);
        self::assertArrayHasKey('error', $this->decode());
    }

    public function testShowContact(): void
    {
        $created = $this->postJson('/contact', $this->validPayload());

        $this->client->request('GET', '/contact/'.$created['id']);
        $data = $this->decode();

        self::assertResponseStatusCodeSame(200);
        self::assertSame($created, $data);
    }

    public function testShowUnknownContact(): void
    {
        $this->client->request('GET', '/contact/999999');

        self::assertResponseStatusCodeSame(404);
        self::assertArrayHasKey('error', $this->decode());
    }

    public function testUpdateContact(): void
    {
        $created = $this->postJson('/contact', $this->validPayload());
        sleep(1); // pour que dateOfUpdate soit différente de dateOfCreation

        $data = $this->patchJson('/contact/'.$created['id'], [
            'email' => 'nouveau@example.com',
            'object' => 'Nouvel objet du message',
            'content' => 'Nouveau contenu du message.',
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($created['id'], $data['id']);
        self::assertSame('nouveau@example.com', $data['email']);
        self::assertSame('Nouvel objet du message', $data['object']);
        self::assertSame('Nouveau contenu du message.', $data['content']);
        self::assertSame($created['dateOfCreation'], $data['dateOfCreation']);
        self::assertNotSame($created['dateOfUpdate'], $data['dateOfUpdate']);

        // La modification est bien persistée en base
        $this->client->request('GET', '/contact/'.$created['id']);
        self::assertSame($data, $this->decode());
    }

    public function testUpdateUnknownContact(): void
    {
        $this->patchJson('/contact/999999', $this->validPayload());

        self::assertResponseStatusCodeSame(404);
    }

    public function testUpdateWithInvalidData(): void
    {
        $created = $this->postJson('/contact', $this->validPayload());

        $data = $this->patchJson('/contact/'.$created['id'], ['email' => 'pas-un-email']);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('email', $data['violations']);

        $this->client->request('GET', '/contact/'.$created['id']);
        self::assertSame('john@example.com', $this->decode()['email']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'john@example.com',
            'object' => 'Question sur ma commande',
            'content' => 'Bonjour, où en est ma commande ?',
        ], $overrides);
    }

    private function postJson(string $uri, array $payload): array
    {
        return $this->sendJson('POST', $uri, $payload);
    }

    private function patchJson(string $uri, array $payload): array
    {
        return $this->sendJson('PATCH', $uri, $payload);
    }

    private function sendJson(string $method, string $uri, array $payload): array
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($payload));

        return $this->decode();
    }

    private function decode(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function countContacts(): int
    {
        return static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Contact::class)
            ->count();
    }
}
