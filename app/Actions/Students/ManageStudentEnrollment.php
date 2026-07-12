<?php

namespace App\Actions\Students;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

final class ManageStudentEnrollment
{
    /**
     * @param  array{student_program_id: int, started_on: string, status: string, completed_on?: string|null, notes?: string|null}  $data
     */
    public function handle(Student $student, array $data): StudentEnrollment
    {
        return DB::transaction(function () use ($student, $data): StudentEnrollment {
            return StudentEnrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'student_program_id' => $data['student_program_id'],
                    'status' => $data['status'],
                ],
                [
                    'started_on' => $data['started_on'],
                    'completed_on' => $data['completed_on'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ],
            );
        });
    }
}
