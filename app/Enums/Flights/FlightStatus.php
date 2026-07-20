<?php

namespace App\Enums\Flights;

enum FlightStatus: string
{
    case PendingAssignment = 'pending_assignment';
    case Scheduled = 'scheduled';
    case PreFlight = 'pre_flight';
    case Authorized = 'authorized';
    case InFlight = 'in_flight';
    case Landed = 'landed';
    case PostFlight = 'post_flight';
    case OperationallyClosed = 'operationally_closed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case Rescheduled = 'rescheduled';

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

    public function label(): string
    {
        return match ($this) {
            self::PendingAssignment => 'Pendiente de asignación',
            self::Scheduled => 'Programado',
            self::PreFlight => 'Pre-vuelo',
            self::Authorized => 'Autorizado',
            self::InFlight => 'En vuelo',
            self::Landed => 'Aterrizado',
            self::PostFlight => 'Post-vuelo',
            self::OperationallyClosed => 'Cierre operacional',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
            self::Rescheduled => 'Reprogramado',
        };
    }
}
