<?php

namespace App\Exceptions;

use RuntimeException;

class FlightConflictException extends RuntimeException
{
    public function __construct(
        public readonly string $conflictType,
        public readonly int $conflictingFlightId,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function aircraft(int $flightId): self
    {
        return new self('aircraft', $flightId, "Aircraft is already assigned to overlapping flight [{$flightId}].");
    }

    public static function pilot(int $flightId): self
    {
        return new self('pilot', $flightId, "Pilot is already assigned to overlapping flight [{$flightId}].");
    }

    public static function instructor(int $flightId): self
    {
        return new self('instructor', $flightId, "Instructor is already assigned to overlapping flight [{$flightId}].");
    }
}
