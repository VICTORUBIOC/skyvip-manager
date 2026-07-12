<?php

namespace App\Actions\Students;

use App\Enums\Customers\CustomerType;
use App\Models\Customer;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateStudent
{
    /**
     * @param  array{customer_id: int, is_active?: bool, notes?: string|null}  $data
     */
    public function handle(array $data): Student
    {
        $customer = Customer::query()->findOrFail($data['customer_id']);
        $this->assertCanBecomeStudent($customer);

        return DB::transaction(fn (): Student => Student::query()->create([
            'customer_id' => $customer->id,
            'name' => $customer->displayName(),
            'email' => $customer->email,
            'phone' => $customer->phone,
            'is_active' => $data['is_active'] ?? true,
            'notes' => $data['notes'] ?? null,
        ]));
    }

    private function assertCanBecomeStudent(Customer $customer): void
    {
        if ($customer->customer_type !== CustomerType::Person) {
            throw ValidationException::withMessages([
                'studentCustomerId' => 'Solo un cliente persona natural puede ser estudiante.',
            ]);
        }

        if ($customer->students()->exists()) {
            throw ValidationException::withMessages([
                'studentCustomerId' => 'Este cliente ya tiene un perfil de estudiante.',
            ]);
        }
    }
}
