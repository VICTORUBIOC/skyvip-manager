<?php

namespace App\ValueObjects\Checklists;

final readonly class ChecklistTemplateData
{
    /**
     * @param  list<ChecklistTemplateItemData>  $items
     */
    public function __construct(
        public string $name,
        public string $phase,
        public int $version,
        public array $items,
        public ?int $aircraftModelId = null,
        public ?int $flightTypeId = null,
        public ?string $responsibleRole = null,
        public bool $isActive = true,
        public ?string $notes = null,
    ) {}
}
