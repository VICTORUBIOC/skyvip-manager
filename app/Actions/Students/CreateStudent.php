<?php

namespace App\Actions\Students;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

final class CreateStudent
{
    /**
     * @param  array{name: string, email?: string|null, phone?: string|null, is_active?: bool}  $data
     */
    public function handle(array $data): Student
    {
        return DB::transaction(fn (): Student => Student::query()->create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]));
    }
}
