<?php

namespace App\DTOs\Facility;

class FacilityData
{
    public function __construct(
        public readonly int $locationId,
        public readonly int $buildingId,
        public readonly ?int $roomId,
        public readonly int $facilityCategoryId,
        public readonly string $code,
        public readonly string $name,
        public readonly ?string $specifications,
        public readonly string $condition,
        public readonly bool $isActive,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Data yang sudah lolos validasi Form Request.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            locationId: (int) $data['location_id'],
            buildingId: (int) $data['building_id'],
            roomId: isset($data['room_id']) ? (int) $data['room_id'] : null,
            facilityCategoryId: (int) $data['facility_category_id'],
            code: $data['code'],
            name: $data['name'],
            specifications: $data['specifications'] ?? null,
            condition: $data['condition'],
            isActive: (bool) ($data['is_active'] ?? true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'location_id' => $this->locationId,
            'building_id' => $this->buildingId,
            'room_id' => $this->roomId,
            'facility_category_id' => $this->facilityCategoryId,
            'code' => $this->code,
            'name' => $this->name,
            'specifications' => $this->specifications,
            'condition' => $this->condition,
            'is_active' => $this->isActive,
        ];
    }
}
