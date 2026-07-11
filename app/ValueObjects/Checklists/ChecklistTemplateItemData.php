<?php

namespace App\ValueObjects\Checklists;

final readonly class ChecklistTemplateItemData
{
    public function __construct(
        public string $label,
        public ?string $section = null,
        public ?string $description = null,
        public bool $isRequired = true,
        public bool $isCritical = false,
    ) {}
}
