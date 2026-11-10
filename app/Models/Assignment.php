<?php

declare(strict_types=1);

namespace App\Models;

class Assignment
{
    public function __construct(
        public ?int $id = null,
        public int $fieldId = 0,
        public int $unitId = 0,
        public ?string $description = null,
        public ?string $creationDate = null,
        public ?string $startDate = null,
        public ?string $endDate = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['Id']) ? (int) $data['Id'] : null,
            fieldId: (int) $data['FieldID'],
            unitId: (int) $data['UnitID'],
            description: $data['Description'] ?? null,
            creationDate: $data['CreationDate'] ?? null,
            startDate: $data['StartDate'] ?? null,
            endDate: $data['EndDate'] ?? null
        );
    }
}