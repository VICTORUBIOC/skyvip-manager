<?php

namespace App\Actions\Students;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

final class UpdateStudent
{
    /**
     * @param  array{is_active?: bool, notes?: string|null}  $data
     */
    public function handle(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $student->loadMissing('customer');

            $student->update([
                'name' => $student->customer?->displayName() ?? $student->name,
                'email' => $student->customer?->email,
                'phone' => $student->customer?->phone,
                'is_active' => $data['is_active'] ?? true,
                'notes' => $data['notes'] ?? $student->notes,
            ]);

            return $student->refresh();
        });
    }
}
