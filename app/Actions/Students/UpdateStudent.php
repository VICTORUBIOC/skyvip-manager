<?php

namespace App\Actions\Students;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

final class UpdateStudent
{
    /**
     * @param  array{name: string, email?: string|null, phone?: string|null, is_active?: bool}  $data
     */
    public function handle(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $student->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            return $student->refresh();
        });
    }
}
