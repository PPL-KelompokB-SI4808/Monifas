<?php

namespace App\DTOs\Facility;

class RoomData
{
    public function __construct(
        public readonly int $buildingId,
        public readonly string $code,
        public readonly string $name,
        public readonly int $floor,
        public readonly string $functionType,
        public readonly ?int $capacity,
        public readonly ?string $description,
        public readonly bool $isActive
    ) {}

    public static function fromRequest(mixed $request): self
    {
        return new self(
            buildingId: (int) $request->validated('building_id'),
            code: $request->validated('code'),
            name: $request->validated('name'),
            floor: (int) $request->validated('floor'),
            functionType: $request->validated('function_type'),
            capacity: $request->validated('capacity') !== null ? (int) $request->validated('capacity') : null,
            description: $request->validated('description'),
            isActive: (bool) $request->validated('is_active', true)
        );
    }

    public function toArray(): array
    {
        return [
            'building_id' => $this->buildingId,
            'code' => $this->code,
            'name' => $this->name,
            'floor' => $this->floor,
            'function_type' => $this->functionType,
            'capacity' => $this->capacity,
            'description' => $this->description,
            'is_active' => $this->isActive,
        ];
    }
}
