<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Student;
use App\Models\StudentEnrollment;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class StudentsHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Estudiantes';

    protected static string|UnitEnum|null $navigationGroup = 'Escuela';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.section-shell';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewStudents->value;
    }

    public function getTitle(): string
    {
        return 'Estudiantes';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Activos', 'value' => Student::where('is_active', true)->count()],
            ['label' => 'Inscripciones', 'value' => StudentEnrollment::count()],
        ];
    }
}
