<?php

namespace App\Filament\Pages;

use App\Actions\Students\CreateStudent;
use App\Actions\Students\ManageStudentEnrollment;
use App\Actions\Students\UpdateStudent;
use App\Enums\Access\PermissionName;
use App\Enums\Customers\CustomerType;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Customer;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentProgram;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use UnitEnum;

class StudentsHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Estudiantes';

    protected static string|UnitEnum|null $navigationGroup = 'Escuela';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.students-hub';

    public string $search = '';

    public string $statusFilter = 'active';

    public bool $showStudentForm = false;

    public ?int $editingStudentId = null;

    public ?int $selectedStudentId = null;

    public ?int $studentCustomerId = null;

    public bool $studentIsActive = true;

    public ?string $studentNotes = null;

    public ?int $enrollmentProgramId = null;

    public string $enrollmentStartedOn = '';

    public string $enrollmentStatus = 'active';

    public ?string $enrollmentCompletedOn = null;

    public ?string $enrollmentNotes = null;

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
            ['label' => 'Programas', 'value' => StudentProgram::where('is_active', true)->count()],
        ];
    }

    /**
     * @return Collection<int, Student>
     */
    public function students(): Collection
    {
        return Student::query()
            ->with(['customer', 'enrollments.program'])
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('customer', function ($customerQuery): void {
                            $customerQuery->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%')
                                ->orWhere('phone', 'like', '%'.$this->search.'%')
                                ->orWhere('identification_number', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->limit(25)
            ->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function personCustomers(): Collection
    {
        return Customer::query()
            ->where('customer_type', CustomerType::Person->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, StudentProgram>
     */
    public function programs(): Collection
    {
        return StudentProgram::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function selectedStudent(): ?Student
    {
        if ($this->selectedStudentId === null) {
            return null;
        }

        return Student::query()
            ->with(['enrollments.program', 'enrollments.flightCredits'])
            ->find($this->selectedStudentId);
    }

    public function openCreateForm(): void
    {
        $this->resetStudentForm();
        $this->showStudentForm = true;
    }

    public function editStudent(int $studentId): void
    {
        $student = Student::query()->findOrFail($studentId);

        $this->editingStudentId = $student->id;
        $this->studentCustomerId = $student->customer_id;
        $this->studentIsActive = $student->is_active;
        $this->studentNotes = $student->notes;
        $this->showStudentForm = true;
        $this->selectedStudentId = $student->id;
    }

    public function selectStudent(int $studentId): void
    {
        $this->selectedStudentId = $studentId;
        $this->showStudentForm = false;
    }

    public function saveStudent(CreateStudent $createStudent, UpdateStudent $updateStudent): void
    {
        $data = $this->validateStudentForm();

        if ($this->editingStudentId === null) {
            $student = $createStudent->handle($data);
            $message = 'Estudiante creado.';
        } else {
            $student = $updateStudent->handle(Student::query()->findOrFail($this->editingStudentId), $data);
            $message = 'Estudiante actualizado.';
        }

        $this->selectedStudentId = $student->id;
        $this->resetStudentForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function saveEnrollment(ManageStudentEnrollment $manageEnrollment): void
    {
        $student = $this->selectedStudent();

        if (! $student instanceof Student) {
            return;
        }

        $data = $this->validate([
            'enrollmentProgramId' => ['required', 'integer', Rule::exists('student_programs', 'id')],
            'enrollmentStartedOn' => ['required', 'date'],
            'enrollmentStatus' => ['required', 'string', Rule::in(['active', 'completed', 'paused'])],
            'enrollmentCompletedOn' => ['nullable', 'date'],
            'enrollmentNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $manageEnrollment->handle($student, [
            'student_program_id' => (int) $data['enrollmentProgramId'],
            'started_on' => $data['enrollmentStartedOn'],
            'status' => $data['enrollmentStatus'],
            'completed_on' => $data['enrollmentCompletedOn'],
            'notes' => $data['enrollmentNotes'],
        ]);

        $this->resetEnrollmentForm();

        Notification::make()
            ->title('Inscripcion actualizada.')
            ->success()
            ->send();
    }

    /**
     * @return array{customer_id: int, is_active: bool, notes?: string|null}
     */
    private function validateStudentForm(): array
    {
        $data = $this->validate([
            'studentCustomerId' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('customer_type', CustomerType::Person->value),
            ],
            'studentIsActive' => ['boolean'],
            'studentNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'customer_id' => (int) $data['studentCustomerId'],
            'is_active' => (bool) $data['studentIsActive'],
            'notes' => $data['studentNotes'],
        ];
    }

    private function resetStudentForm(): void
    {
        $this->editingStudentId = null;
        $this->studentCustomerId = null;
        $this->studentIsActive = true;
        $this->studentNotes = null;
        $this->showStudentForm = false;
    }

    private function resetEnrollmentForm(): void
    {
        $this->enrollmentProgramId = null;
        $this->enrollmentStartedOn = '';
        $this->enrollmentStatus = 'active';
        $this->enrollmentCompletedOn = null;
        $this->enrollmentNotes = null;
    }

    public function remainingHours(?string $targetHours, ?string $creditedHours): string
    {
        if ($targetHours === null) {
            return 'No definido';
        }

        $remaining = max(0, $this->decimalCents($targetHours) - $this->decimalCents($creditedHours ?? '0.00'));

        return intdiv($remaining, 100).'.'.str_pad((string) ($remaining % 100), 2, '0');
    }

    private function decimalCents(string $amount): int
    {
        if (preg_match('/^\d+(\.\d{1,2})?$/', $amount) !== 1) {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
