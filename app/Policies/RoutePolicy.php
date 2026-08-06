<?php
namespace App\Policies;
use App\Enums\Access\PermissionName;
use App\Models\Route;
use App\Models\User;
class RoutePolicy { public function viewAny(User $user): bool { return $user->can(PermissionName::ViewRoutes->value); } public function view(User $user, Route $route): bool { return $this->viewAny($user); } public function create(User $user): bool { return $user->can(PermissionName::CreateRoutes->value); } public function update(User $user, Route $route): bool { return $user->can(PermissionName::UpdateRoutes->value); } public function createReverse(User $user, Route $route): bool { return $user->can(PermissionName::CreateReverseRoutes->value) && $this->view($user, $route); } }
