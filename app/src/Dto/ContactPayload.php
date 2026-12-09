<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload JSON attendu par POST /contact et PATCH /contact/{id}.
 * Les propriétés sont nullables pour qu'un champ absent ou null
 * remonte une erreur de validation (NotNull) plutôt qu'une erreur de type.
 */
final readonly class ContactPayload
{
    public function __construct(
        #[Assert\NotNull(message: "L'email est obligatoire.")]
        #[Assert\Email(message: "L'email n'est pas valide.")]
        #[Assert\Length(max: 254, maxMessage: "L'email doit faire moins de 255 caractères.")]
        public ?string $email = null,

        #[Assert\NotNull(message: "L'objet est obligatoire.")]
        #[Assert\Length(
            min: 10,
            max: 50,
            minMessage: "L'objet doit faire au moins {{ limit }} caractères.",
            maxMessage: "L'objet doit faire au plus {{ limit }} caractères.",
        )]
        public ?string $object = null,

        #[Assert\NotNull(message: 'Le contenu est obligatoire.')]
        #[Assert\Length(
            min: 10,
            max: 5000,
            minMessage: 'Le contenu doit faire au moins {{ limit }} caractères.',
            maxMessage: 'Le contenu doit faire au plus {{ limit }} caractères.',
        )]
        public ?string $content = null,
    ) {
    }
}
