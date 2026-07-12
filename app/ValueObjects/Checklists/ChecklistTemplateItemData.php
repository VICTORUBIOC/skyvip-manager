<?php

namespace App\ValueObjects\Checklists;

use App\Enums\Checklists\ChecklistDataType;

final readonly class ChecklistTemplateItemData
{
    public function __construct(
        public string $label,
        public ?string $section = null,
        public ?string $description = null,
        public ?string $responsibleRole = null,
        public ChecklistDataType $dataType = ChecklistDataType::Confirmation,
        public bool $isRequired = true,
        public bool $isCritical = false,
        public ?int $sortOrder = null,
    ) {}
}
