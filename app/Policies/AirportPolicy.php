<?php
namespace App\Policies;
use App\Enums\Access\PermissionName;
use App\Models\Airport;
use App\Models\User;
class AirportPolicy { public function viewAny(User $user): bool { return $user->can(PermissionName::ViewAirports->value); } public function view(User $user, Airport $airport): bool { return $this->viewAny($user); } public function create(User $user): bool { return $user->can(PermissionName::CreateAirports->value); } public function update(User $user, Airport $airport): bool { return $user->can(PermissionName::UpdateAirports->value); } }
