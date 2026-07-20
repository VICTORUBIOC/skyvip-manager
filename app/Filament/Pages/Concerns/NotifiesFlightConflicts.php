<?php

namespace App\Filament\Pages\Concerns;

use App\Exceptions\FlightConflictException;
use App\Filament\Pages\FlightDetail;
use App\Models\Flight;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

trait NotifiesFlightConflicts
{
    private function notifyFlightConflict(FlightConflictException $exception): void
    {
        $conflictingFlight = Flight::query()
            ->with(['aircraft', 'pilot', 'instructor'])
            ->find($exception->conflictingFlightId);

        $notification = Notification::make()
            ->title('Conflicto de programación')
            ->body($this->flightConflictMessage($exception, $conflictingFlight))
            ->danger()
            ->persistent();

        if ($conflictingFlight instanceof Flight) {
            $notification->actions([
                Action::make('view_conflicting_flight')
                    ->label('Ver vuelo')
                    ->url(FlightDetail::getUrl(['record' => $conflictingFlight->id], panel: 'admin', isAbsolute: false)),
            ]);
        }

        $notification->send();
    }

    private function flightConflictMessage(FlightConflictException $exception, ?Flight $conflictingFlight): string
    {
        $flightCode = $conflictingFlight instanceof Flight
            ? 'vuelo #'.$conflictingFlight->id
            : 'vuelo #'.$exception->conflictingFlightId;

        return match ($exception->conflictType) {
            'pilot' => 'El piloto '.$this->conflictResourceLabel($conflictingFlight?->pilot?->name)
                .' ya está asignado al '.$flightCode.'. Ajusta el horario o selecciona otro piloto.',
            'instructor' => 'El instructor '.$this->conflictResourceLabel($conflictingFlight?->instructor?->name)
                .' ya está asignado al '.$flightCode.'. Ajusta el horario o selecciona otro instructor.',
            default => 'La aeronave '.$this->conflictResourceLabel($conflictingFlight?->aircraft?->registration)
                .' ya está asignada al '.$flightCode.'. Ajusta el horario o selecciona otra aeronave.',
        };
    }

    private function conflictResourceLabel(?string $label): string
    {
        return filled($label) ? $label : 'seleccionada';
    }
}
