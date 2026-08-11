<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class UsersHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.users-hub';

    public string $search = '';

    public string $roleFilter = 'all';

    public ?int $selectedUserId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('viewAny', User::class), 403);
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewUsers->value;
    }

    public function getTitle(): string
    {
        return 'Usuarios';
    }

    /** @return Collection<int, User> */
    public function users(): Collection
    {
        return User::query()
            ->with('roles:id,name')
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->when(
                $this->roleFilter !== 'all',
                fn ($query) => $query->role($this->roleFilter),
            )
            ->orderBy('name')
            ->limit(100)
            ->get();
    }

    /** @return list<string> */
    public function roleOptions(): array
    {
        return RoleName::values();
    }

    public function selectUser(int $userId): void
    {
        $user = User::query()->with('roles:id,name')->findOrFail($userId);

        abort_unless(auth()->user()?->can('view', $user), 403);

        $this->selectedUserId = $user->id;
    }

    public function selectedUser(): ?User
    {
        if ($this->selectedUserId === null) {
            return null;
        }

        $user = User::query()->with('roles:id,name')->findOrFail($this->selectedUserId);

        abort_unless(auth()->user()?->can('view', $user), 403);

        return $user;
    }
}
