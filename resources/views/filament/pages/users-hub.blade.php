<x-filament-panels::page>
    @php($selectedUser = $this->selectedUser())

    <div class="space-y-4">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <header class="border-b border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                        <x-filament::icon icon="heroicon-o-users" class="size-5" />
                    </span>
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Acceso</p>
                        <h2 class="text-sm font-black text-[#0f2b46]">Usuarios</h2>
                    </div>
                </div>
            </header>

            <div class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[minmax(0,1fr)_240px] sm:px-5">
                <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                    Buscar
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Nombre o correo"
                        class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500" />
                </label>
                <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                    Rol
                    <select wire:model.live="roleFilter"
                        class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500">
                        <option value="all">Todos</option>
                        @foreach ($this->roleOptions() as $role)
                            <option value="{{ $role }}">{{ $role }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="hidden max-h-[560px] overflow-auto md:block">
                <table class="min-w-full text-sm">
                    <thead class="sticky top-0 bg-slate-50 text-left text-[10px] font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Usuario</th>
                            <th class="px-5 py-3">Correo</th>
                            <th class="px-5 py-3">Roles</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($this->users() as $user)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-bold text-slate-900">{{ $user->name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $user->email }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($user->roles as $role)
                                            <span class="rounded-full bg-cyan-50 px-2 py-1 text-[10px] font-bold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">{{ $role->name }}</span>
                                        @empty
                                            <span class="text-xs text-slate-400">Sin rol</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $user->email_verified_at ? 'Verificado' : 'Pendiente' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" wire:click="selectUser({{ $user->id }})"
                                        class="text-xs font-bold text-cyan-700 hover:text-cyan-900">Ver</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">No se encontraron usuarios.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="max-h-[560px] divide-y divide-slate-100 overflow-y-auto md:hidden">
                @forelse ($this->users() as $user)
                    <button type="button" wire:click="selectUser({{ $user->id }})"
                        class="flex w-full items-center justify-between gap-3 p-4 text-left hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-bold text-slate-900">{{ $user->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $user->email }}</span>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="size-4 shrink-0 text-slate-400" />
                    </button>
                @empty
                    <p class="p-8 text-center text-sm text-slate-500">No se encontraron usuarios.</p>
                @endforelse
            </div>
        </section>

        @if ($selectedUser)
            <section class="rounded-xl border border-cyan-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Detalle</p>
                        <h2 class="mt-1 text-base font-black text-[#0f2b46]">{{ $selectedUser->name }}</h2>
                        <p class="text-sm text-slate-600">{{ $selectedUser->email }}</p>
                    </div>
                    <button type="button" wire:click="$set('selectedUserId', null)" title="Cerrar"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800">
                        <x-filament::icon icon="heroicon-m-x-mark" class="size-5" />
                    </button>
                </div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs font-bold text-slate-500">Roles</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedUser->roles->pluck('name')->join(', ') ?: 'Sin rol' }}</dd></div>
                    <div><dt class="text-xs font-bold text-slate-500">Verificación</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedUser->email_verified_at?->format('d/m/Y H:i') ?? 'Pendiente' }}</dd></div>
                    <div><dt class="text-xs font-bold text-slate-500">Creado</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedUser->created_at?->format('d/m/Y H:i') }}</dd></div>
                </dl>
            </section>
        @endif
    </div>
</x-filament-panels::page>
