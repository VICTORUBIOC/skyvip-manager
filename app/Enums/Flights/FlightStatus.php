<?php

namespace App\Enums\Flights;

enum FlightStatus: string
{
    case PendingAssignment = 'pending_assignment';
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case OperationallyClosed = 'operationally_closed';
    case AdministrativelyClosed = 'administratively_closed';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
