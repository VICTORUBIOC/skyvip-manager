<?php

namespace App\Actions\Maintenance;

use App\Enums\Access\PermissionName;
use App\Models\Aircraft;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

class UpdateAircraftOperationalSettings
{
    /**
     * @param  array{fuel_unit_cost: string, aircraft_hourly_cost: string, current_hobbs_hours: string, current_flight_hours: string}  $settings
     */
    public function handle(User $actor, Aircraft $aircraft, array $settings): Aircraft
    {
        if (! $actor->can(PermissionName::ManageAircraftOperationalSettings->value)) {
            throw new AuthorizationException;
        }

        $this->assertNonNegativeDecimal('fuel_unit_cost', $settings['fuel_unit_cost'], 4);
        $this->assertNonNegativeDecimal('aircraft_hourly_cost', $settings['aircraft_hourly_cost'], 4);
        $this->assertNonNegativeDecimal('current_hobbs_hours', $settings['current_hobbs_hours'], 2);
        $this->assertNonNegativeDecimal('current_flight_hours', $settings['current_flight_hours'], 2);

        $aircraft->update($settings);

        return $aircraft->refresh();
    }

    private function assertNonNegativeDecimal(string $label, string $value, int $scale): void
    {
        if (preg_match('/^\d{1,8}(\.\d{1,'.$scale.'})?$/', $value) !== 1) {
            throw new InvalidArgumentException("{$label} must be a non-negative decimal with up to {$scale} decimals.");
        }
    }
}
