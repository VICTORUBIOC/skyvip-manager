<?php

namespace App\Actions\Students;

use App\Models\Flight;
use App\Models\StudentEnrollment;
use App\Models\StudentFlightCredit;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditStudentFlightHours
{
    public function handle(Flight $flight): ?StudentFlightCredit
    {
        $flight->loadMissing(['flightType', 'parameters', 'student.enrollments']);

        if ($flight->student_id === null || $flight->flightType?->is_training !== true) {
            return null;
        }

        if ($flight->parameters?->flight_minutes === null) {
            throw new InvalidArgumentException('Calculated flight minutes are required before student credit.');
        }

        return DB::transaction(function () use ($flight): StudentFlightCredit {
            $enrollment = StudentEnrollment::query()
                ->where('student_id', $flight->student_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $enrollment instanceof StudentEnrollment) {
                throw new InvalidArgumentException('Active student enrollment is required before flight credit.');
            }

            $existing = StudentFlightCredit::query()
                ->where('student_enrollment_id', $enrollment->id)
                ->where('flight_id', $flight->id)
                ->first();

            if ($existing instanceof StudentFlightCredit) {
                return $existing->refresh();
            }

            $creditedHours = DecimalQuantity::fromMinorUnits(
                $this->minutesToHourHundredths((int) $flight->parameters->flight_minutes),
            );

            $credit = $enrollment->flightCredits()->create([
                'flight_id' => $flight->id,
                'credited_flight_hours' => $creditedHours->value,
                'credited_at' => now(),
                'notes' => 'Credito demo generado automaticamente al cierre operacional.',
            ]);

            $currentHours = DecimalQuantity::fromString((string) $enrollment->credited_flight_hours, 'Enrollment credited hours');
            $enrollment->forceFill([
                'credited_flight_hours' => $currentHours->plus($creditedHours)->value,
            ])->save();

            return $credit->refresh();
        });
    }

    private function minutesToHourHundredths(int $minutes): int
    {
        if ($minutes < 0) {
            throw new InvalidArgumentException('Student credit minutes cannot be negative.');
        }

        $numerator = $minutes * 100;

        return match (config('skyvip.students.credit_hour_rounding', 'round')) {
            'floor' => intdiv($numerator, 60),
            'ceil' => intdiv($numerator + 59, 60),
            'round' => intdiv($numerator + 30, 60),
            default => throw new InvalidArgumentException('Invalid student credit rounding mode.'),
        };
    }
}
