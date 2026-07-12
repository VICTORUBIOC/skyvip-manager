<?php

use App\Enums\Access\RoleName;
use App\Filament\Pages\StudentsHub;
use App\Models\Customer;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentProgram;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('students hub renders searchable list and creates students', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $existingCustomer = Customer::factory()->create(['first_name' => 'Alumno', 'last_name' => 'Existente Demo', 'name' => 'Alumno Existente Demo']);
    Student::factory()->create(['customer_id' => $existingCustomer->id, 'name' => 'Alumno Existente Demo']);
    $newCustomer = Customer::factory()->create(['first_name' => 'Nuevo', 'last_name' => 'Alumno Demo', 'name' => 'Nuevo Alumno Demo']);

    $this->actingAs($user)
        ->get(StudentsHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Nuevo estudiante')
        ->assertSee('Alumno Existente Demo');

    Livewire::actingAs($user)
        ->test(StudentsHub::class)
        ->call('openCreateForm')
        ->set('studentCustomerId', $newCustomer->id)
        ->call('saveStudent')
        ->assertSet('showStudentForm', false)
        ->assertSee('Nuevo Alumno Demo');

    expect(Student::where('customer_id', $newCustomer->id)->exists())->toBeTrue();
});

test('students hub manages enrollment after selecting a student', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);
    $student = Student::factory()->create(['name' => 'Alumno Inscripcion']);
    $program = StudentProgram::query()->create([
        'name' => 'Programa gestion demo',
        'target_flight_hours' => '12.00',
        'is_active' => true,
    ]);

    Livewire::actingAs($user)
        ->test(StudentsHub::class)
        ->call('selectStudent', $student->id)
        ->set('enrollmentProgramId', $program->id)
        ->set('enrollmentStartedOn', '2026-07-12')
        ->set('enrollmentStatus', 'active')
        ->call('saveEnrollment')
        ->assertSee('Programa gestion demo');

    expect(StudentEnrollment::where('student_id', $student->id)
        ->where('student_program_id', $program->id)
        ->where('status', 'active')
        ->exists())->toBeTrue();
});
