<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-950">Plantillas operacionales</h2>
                <p class="text-sm text-gray-500">Plantillas demo configurables por tipo de vuelo y modelo de aeronave.</p>
            </div>

            <x-filament::button type="button" wire:click="openCreateForm" icon="heroicon-o-plus">
                Nueva plantilla
            </x-filament::button>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_420px]">
            <section class="space-y-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_180px]">
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Buscar por nombre, etapa o responsable"
                            />
                        </x-filament::input.wrapper>

                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="statusFilter">
                                <option value="active">Activas</option>
                                <option value="inactive">Inactivas</option>
                                <option value="all">Todas</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div class="divide-y divide-gray-100">
                        @forelse ($this->templates() as $template)
                            <button
                                type="button"
                                wire:click="selectTemplate({{ $template->id }})"
                                class="block w-full p-4 text-left transition hover:bg-gray-50"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="font-medium text-gray-950">{{ $template->name }}</div>
                                        <div class="mt-1 text-sm text-gray-500">
                                            {{ $template->phase }} · v{{ $template->version }} · {{ $template->items->count() }} items
                                        </div>
                                        <div class="mt-2 flex flex-wrap gap-2 text-xs text-gray-500">
                                            <span class="rounded-md bg-gray-100 px-2 py-1">
                                                {{ $template->aircraftModel?->name ?? 'Todos los modelos' }}
                                            </span>
                                            <span class="rounded-md bg-gray-100 px-2 py-1">
                                                {{ $template->flightType?->name ?? 'Todos los tipos' }}
                                            </span>
                                            <span class="rounded-md bg-gray-100 px-2 py-1">
                                                {{ $template->responsible_role ?? 'Responsable no definido' }}
                                            </span>
                                        </div>
                                    </div>

                                    <span @class([
                                        'rounded-md px-2 py-1 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => $template->is_active,
                                        'bg-gray-100 text-gray-600' => ! $template->is_active,
                                    ])>
                                        {{ $template->is_active ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </div>
                            </button>
                        @empty
                            <div class="p-8 text-center text-sm text-gray-500">
                                No hay plantillas con los filtros actuales.
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            <aside class="space-y-4">
                @if ($showForm)
                    <form wire:submit="saveTemplate" class="space-y-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <div>
                            <h3 class="font-semibold text-gray-950">
                                {{ $editingTemplateId === null ? 'Nueva plantilla' : 'Editar plantilla' }}
                            </h3>
                            <p class="text-sm text-gray-500">Usa datos demo y evita parámetros técnicos no confirmados.</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Nombre</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model="name" />
                                </x-filament::input.wrapper>
                                @error('name') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                            </label>

                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Etapa</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input wire:model="phase" />
                                </x-filament::input.wrapper>
                                @error('phase') <span class="text-xs text-danger-600">{{ $message }}</span> @enderror
                            </label>

                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Modelo</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model="aircraftModelId">
                                        <option value="">Todos</option>
                                        @foreach ($this->aircraftModels() as $model)
                                            <option value="{{ $model->id }}">{{ $model->manufacturer }} {{ $model->name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </label>

                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Tipo de vuelo</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model="flightTypeId">
                                        <option value="">Todos</option>
                                        @foreach ($this->flightTypes() as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </label>

                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Responsable</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model="responsibleRole">
                                        <option value="">Sin definir</option>
                                        @foreach ($this->responsibleRoleOptions() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </label>

                            <label class="space-y-1 text-sm">
                                <span class="font-medium text-gray-700">Version</span>
                                <x-filament::input.wrapper>
                                    <x-filament::input type="number" min="1" wire:model="version" />
                                </x-filament::input.wrapper>
                            </label>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <x-filament::input.checkbox wire:model="isActive" />
                            Activa
                        </label>

                        <label class="space-y-1 text-sm">
                            <span class="font-medium text-gray-700">Notas</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="notes" />
                            </x-filament::input.wrapper>
                        </label>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-semibold text-gray-950">Items</h4>
                                <x-filament::button type="button" size="sm" color="gray" wire:click="addItem" icon="heroicon-o-plus">
                                    Item
                                </x-filament::button>
                            </div>

                            @foreach ($items as $index => $item)
                                <div class="space-y-3 rounded-lg border border-gray-200 p-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-medium uppercase text-gray-500">Item {{ $index + 1 }}</span>
                                        @if (count($items) > 1)
                                            <x-filament::button type="button" size="sm" color="gray" wire:click="removeItem({{ $index }})">
                                                Quitar
                                            </x-filament::button>
                                        @endif
                                    </div>

                                    <x-filament::input.wrapper>
                                        <x-filament::input wire:model="items.{{ $index }}.label" placeholder="Etiqueta" />
                                    </x-filament::input.wrapper>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <x-filament::input.wrapper>
                                            <x-filament::input wire:model="items.{{ $index }}.section" placeholder="Etapa o seccion" />
                                        </x-filament::input.wrapper>

                                        <x-filament::input.wrapper>
                                            <x-filament::input.select wire:model="items.{{ $index }}.data_type">
                                                @foreach ($this->dataTypeOptions() as $value => $label)
                                                    <option value="{{ $value }}">{{ $label }}</option>
                                                @endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                    </div>

                                    <x-filament::input.wrapper>
                                        <x-filament::input wire:model="items.{{ $index }}.description" placeholder="Descripcion demo opcional" />
                                    </x-filament::input.wrapper>

                                    <div class="flex flex-wrap gap-4 text-sm text-gray-700">
                                        <label class="flex items-center gap-2">
                                            <x-filament::input.checkbox wire:model="items.{{ $index }}.is_required" />
                                            Obligatorio
                                        </label>
                                        <label class="flex items-center gap-2">
                                            <x-filament::input.checkbox wire:model="items.{{ $index }}.is_critical" />
                                            Critico
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end gap-2">
                            <x-filament::button type="button" color="gray" wire:click="$set('showForm', false)">
                                Cancelar
                            </x-filament::button>
                            <x-filament::button type="submit">
                                Guardar
                            </x-filament::button>
                        </div>
                    </form>
                @elseif ($template = $this->selectedTemplate())
                    <div class="space-y-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-gray-950">{{ $template->name }}</h3>
                                <p class="text-sm text-gray-500">{{ $template->notes ?? 'Sin notas.' }}</p>
                            </div>
                            <x-filament::button type="button" size="sm" wire:click="editTemplate({{ $template->id }})">
                                Editar
                            </x-filament::button>
                        </div>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-gray-500">Etapa</dt>
                                <dd class="font-medium text-gray-950">{{ $template->phase }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Version</dt>
                                <dd class="font-medium text-gray-950">{{ $template->version }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Modelo</dt>
                                <dd class="font-medium text-gray-950">{{ $template->aircraftModel?->name ?? 'Todos' }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Tipo</dt>
                                <dd class="font-medium text-gray-950">{{ $template->flightType?->name ?? 'Todos' }}</dd>
                            </div>
                        </dl>

                        <x-filament::button
                            type="button"
                            color="{{ $template->is_active ? 'gray' : 'success' }}"
                            wire:click="toggleActive({{ $template->id }})"
                        >
                            {{ $template->is_active ? 'Desactivar' : 'Activar' }}
                        </x-filament::button>

                        <div class="space-y-2">
                            @foreach ($template->items as $item)
                                <div class="rounded-lg border border-gray-200 p-3 text-sm">
                                    <div class="font-medium text-gray-950">{{ $item->label }}</div>
                                    <div class="mt-1 text-gray-500">
                                        {{ $item->section ?? 'Sin seccion' }} · {{ $item->data_type->value }} ·
                                        {{ $item->is_required ? 'Obligatorio' : 'Opcional' }} ·
                                        {{ $item->is_critical ? 'Critico' : 'No critico' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-gray-300 bg-white p-6 text-sm text-gray-500">
                        Selecciona una plantilla o crea una nueva.
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-filament-panels::page>
