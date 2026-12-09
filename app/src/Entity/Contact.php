<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\Table(name: 'contact')]
#[ORM\HasLifecycleCallbacks]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfCreation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfUpdate = null;

    #[ORM\Column(length: 255)]
    private string $email;

    #[ORM\Column(length: 50)]
    private string $object;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    public function __construct(string $email, string $object, string $content)
    {
        $this->email = $email;
        $this->object = $object;
        $this->content = $content;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->dateOfUpdate = new \DateTimeImmutable();
    }

    public function update(string $email, string $object, string $content): void
    {
        $this->email = $email;
        $this->object = $object;
        $this->content = $content;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateOfCreation(): ?\DateTimeImmutable
    {
        return $this->dateOfCreation;
    }

    public function getDateOfUpdate(): ?\DateTimeImmutable
    {
        return $this->dateOfUpdate;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getObject(): string
    {
        return $this->object;
    }

    public function getContent(): string
    {
        return $this->content;
    }
}
