<?php

declare(strict_types=1);

namespace App\Models;

class Field
{
    public function __construct(
        public ?int $id = null,
        public ?string $number = null,
        public ?string $description = null,
        public float $area = 0.0,
        public ?string $creationDate = null,
        public ?string $archivedDate = null
    ) {
    }

    /**
     * Erstellt ein Field-Objekt aus einem Datenbank-Datensatz.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['Id']) ? (int) $data['Id'] : null,
            number: $data['Number'] ?? null,
            description: $data['Description'] ?? null,
            area: (float) $data['Area'],
            creationDate: $data['CreationDate'] ?? null,
            archivedDate: $data['ArchivedDate'] ?? null
        );
    }
}