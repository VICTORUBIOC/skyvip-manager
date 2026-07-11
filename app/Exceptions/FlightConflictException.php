<?php

namespace App\Exceptions;

use RuntimeException;

class FlightConflictException extends RuntimeException
{
    public static function aircraft(int $flightId): self
    {
        return new self("Aircraft is already assigned to overlapping flight [{$flightId}].");
    }

    public static function pilot(int $flightId): self
    {
        return new self("Pilot is already assigned to overlapping flight [{$flightId}].");
    }

    public static function instructor(int $flightId): self
    {
        return new self("Instructor is already assigned to overlapping flight [{$flightId}].");
    }
}
