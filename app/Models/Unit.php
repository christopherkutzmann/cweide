<?php

declare(strict_types=1);

namespace App\Models;

class Unit
{
    public function __construct(
        public ?int $id = null,
        public ?string $tag = null,
        public int $kind = 0,
        public ?string $description = null,
        public ?string $birthDate = null,
        public ?string $creationDate = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['Id']) ? (int) $data['Id'] : null,
            tag: $data['Tag'] ?? null,
            kind: (int) $data['Kind'],
            description: $data['Description'] ?? null,
            birthDate: $data['BirthDate'] ?? null,
            creationDate: $data['CreationDate'] ?? null
        );
    }
}