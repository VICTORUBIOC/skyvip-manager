<x-filament-panels::page>
    <div class="space-y-6">
        <section class="grid gap-3 md:grid-cols-4">
            <div class="rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                <div class="text-xs uppercase tracking-normal text-slate-400">Estado</div>
                <div class="mt-2 text-xl font-semibold text-cyan-200">{{ $flight->status->value }}</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                <div class="text-xs uppercase tracking-normal text-slate-400">Aeronave</div>
                <div class="mt-2 text-xl font-semibold text-slate-50">{{ $flight->aircraft?->registration }}</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                <div class="text-xs uppercase tracking-normal text-slate-400">Cliente</div>
                <div class="mt-2 text-xl font-semibold text-slate-50">{{ $flight->customer?->name }}</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                <div class="text-xs uppercase tracking-normal text-slate-400">Tipo</div>
                <div class="mt-2 text-xl font-semibold text-slate-50">{{ $flight->flightType?->name }}</div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Programacion</h2>
                <dl class="mt-4 grid gap-3 text-sm text-slate-300">
                    <div class="flex justify-between gap-4"><dt>Salida</dt><dd>{{ $flight->scheduled_departure_at?->timezone('America/Guayaquil')->format('Y-m-d H:i') ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Llegada</dt><dd>{{ $flight->scheduled_arrival_at?->timezone('America/Guayaquil')->format('Y-m-d H:i') ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Ruta</dt><dd>{{ $flight->route?->name ?? 'Sin ruta' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Pasajeros</dt><dd>{{ $flight->passenger_count }}</dd></div>
                </dl>
            </div>

            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Tripulacion</h2>
                <dl class="mt-4 grid gap-3 text-sm text-slate-300">
                    <div class="flex justify-between gap-4"><dt>Piloto</dt><dd>{{ $flight->pilot?->name ?? 'Sin piloto' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Instructor</dt><dd>{{ $flight->instructor?->name ?? 'No aplica' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Estudiante</dt><dd>{{ $flight->student?->name ?? 'No aplica' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Cotizacion</dt><dd>{{ $flight->quote_id ? '#'.$flight->quote_id : 'Sin cotizacion' }}</dd></div>
                </dl>
            </div>
        </section>

        @if ($this->canManageFlightAssignment())
            <section class="rounded-lg border border-cyan-500/25 bg-slate-950/70 p-4">
                <div class="grid gap-2 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                    <div>
                        <h2 class="text-base font-semibold text-slate-100">Gestion inicial del vuelo</h2>
                        <p class="mt-1 text-sm text-slate-400">Aeronave heredada: {{ $flight->aircraft?->registration }}. La aeronave no se vuelve a seleccionar en este flujo.</p>
                    </div>
                    <span class="rounded-md border border-cyan-500/40 px-2 py-1 text-xs text-cyan-200">{{ $flight->status->value }}</span>
                </div>

                <form wire:submit="manageFlight" class="mt-5 grid gap-3 md:grid-cols-3">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Salida programada</span>
                        <input wire:model="manageScheduledDepartureAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('manageScheduledDepartureAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Llegada programada</span>
                        <input wire:model="manageScheduledArrivalAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('manageScheduledArrivalAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Pasajeros</span>
                        <input wire:model="managePassengerCount" type="number" min="0" max="20" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('managePassengerCount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Piloto</span>
                        <select wire:model="managePilotId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Pendiente</option>
                            @foreach ($this->pilotOptions() as $pilot)
                                <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                            @endforeach
                        </select>
                        @error('managePilotId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Instructor</span>
                        <select wire:model="manageInstructorId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">No aplica</option>
                            @foreach ($this->pilotOptions() as $pilot)
                                <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                            @endforeach
                        </select>
                        @error('manageInstructorId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm md:col-span-3">
                        <span class="text-slate-300">Notas despacho</span>
                        <input wire:model="manageDispatchNotes" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('manageDispatchNotes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <div class="md:col-span-3">
                        <button type="submit" wire:loading.attr="disabled" class="min-h-10 rounded-md bg-cyan-500 px-3 py-2 text-sm font-semibold text-slate-950 disabled:opacity-60">
                            Guardar gestion
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Parametros</h2>
                @if ($flight->parameters)
                    <dl class="mt-4 grid gap-3 text-sm text-slate-300">
                        <div class="flex justify-between gap-4"><dt>Hobbs</dt><dd>{{ $flight->parameters->hobbs_start ?? 'Pendiente' }} / {{ $flight->parameters->hobbs_end ?? 'Pendiente' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Hobbs min</dt><dd>{{ $flight->parameters->hobbs_minutes ?? 'Pendiente' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Flight</dt><dd>{{ $flight->parameters->flight_start ?? 'Pendiente' }} / {{ $flight->parameters->flight_end ?? 'Pendiente' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Flight min</dt><dd>{{ $flight->parameters->flight_minutes ?? 'Pendiente' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Combustible</dt><dd>{{ $flight->parameters->fuel_before ?? 'Pendiente' }} / {{ $flight->parameters->fuel_after ?? 'Pendiente' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Consumo</dt><dd>{{ $flight->parameters->fuel_consumed ?? 'Pendiente' }}</dd></div>
                    </dl>
                @else
                    <div class="mt-4 text-sm text-slate-400">Hobbs y Flight pendientes de registro.</div>
                @endif

                @if ($this->canRecordParameters())
                    <form wire:submit="recordParameters" class="mt-5 grid gap-3 sm:grid-cols-2">
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Salida real</span>
                            <input wire:model="actualDepartureAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('actualDepartureAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Llegada real</span>
                            <input wire:model="actualArrivalAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('actualArrivalAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Hobbs inicial</span>
                            <input wire:model="hobbsStart" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('hobbsStart') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Hobbs final</span>
                            <input wire:model="hobbsEnd" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('hobbsEnd') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Flight inicial</span>
                            <input wire:model="flightStart" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('flightStart') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Flight final</span>
                            <input wire:model="flightEnd" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('flightEnd') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Combustible antes</span>
                            <input wire:model="fuelBefore" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('fuelBefore') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Combustible despues</span>
                            <input wire:model="fuelAfter" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('fuelAfter') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="space-y-1 text-sm sm:col-span-2">
                            <span class="text-slate-300">Notas parametros</span>
                            <input wire:model="parameterNotes" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                            @error('parameterNotes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <div class="sm:col-span-2">
                            <button type="submit" class="min-h-10 rounded-md border border-cyan-500/60 px-3 py-2 text-sm font-semibold text-cyan-100">
                                Registrar parametros
                            </button>
                        </div>
                    </form>
                @endif
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Historial</h2>
                <div class="mt-4 text-sm text-slate-400">{{ $flight->statusHistory->count() }} cambios de estado.</div>
            </div>
        </section>

        <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-slate-100">Cierre</h2>
                        <span class="rounded-md border px-2 py-1 text-xs {{ $this->flightStatusClass($flight->status) }}">{{ $flight->status->value }}</span>
                    </div>
                    <dl class="mt-4 grid gap-3 text-sm text-slate-300 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Parametros</dt>
                            <dd class="mt-1">{{ $this->calculatedParametersReady() ? 'Calculados' : 'Pendientes' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Checklist</dt>
                            <dd class="mt-1">{{ $this->completedChecklistsCount() }}/{{ $flight->checklists->count() }} completos</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Bloqueos</dt>
                            <dd class="mt-1">{{ $this->blockedChecklistsCount() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Operacional</dt>
                            <dd class="mt-1">{{ $flight->operationally_closed_at?->timezone('America/Guayaquil')->format('Y-m-d H:i') ?? 'Pendiente' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Administrativo</dt>
                            <dd class="mt-1">{{ $flight->administratively_closed_at?->timezone('America/Guayaquil')->format('Y-m-d H:i') ?? 'Pendiente' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-normal text-slate-500">Historial</dt>
                            <dd class="mt-1">{{ $flight->statusHistory->count() }} eventos</dd>
                        </div>
                    </dl>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
                    @if ($this->canCloseOperationally())
                        <button type="button" wire:click="closeOperationally" wire:confirm="Confirmar cierre operacional del vuelo?" class="min-h-10 rounded-md border border-cyan-500/60 px-3 py-2 text-sm font-semibold text-cyan-100">
                            Cierre operacional
                        </button>
                    @endif
                    @if ($this->canCloseAdministratively())
                        <button type="button" wire:click="closeAdministratively" wire:confirm="Confirmar cierre administrativo del vuelo?" class="min-h-10 rounded-md border border-emerald-500/60 px-3 py-2 text-sm font-semibold text-emerald-100">
                            Cierre administrativo
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-700/70 bg-slate-950/70">
            <div class="flex flex-col gap-2 border-b border-slate-800 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-100">Checklist</h2>
                    <div class="mt-1 text-sm text-slate-400">{{ $flight->checklists->count() }} checklist registrados.</div>
                </div>
            </div>

            <div class="divide-y divide-slate-800">
                @forelse ($flight->checklists as $checklist)
                    @php
                        $completedItems = $this->completedItemsCount($checklist);
                        $totalItems = $checklist->items->count();
                        $canReceiveActions = $this->checklistCanReceiveActions($checklist);
                    @endphp

                    <article class="px-4 py-4">
                        <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-slate-100">{{ $checklist->name_snapshot }}</h3>
                                    <span class="rounded-md border px-2 py-1 text-xs {{ $this->checklistStatusClass($checklist->status) }}">{{ $checklist->status->value }}</span>
                                </div>
                                <div class="mt-2 grid gap-2 text-xs text-slate-400 sm:grid-cols-3">
                                    <div>Fase: {{ $checklist->phase_snapshot }}</div>
                                    <div>Version: {{ $checklist->version_snapshot }}</div>
                                    <div>Avance: {{ $completedItems }}/{{ $totalItems }}</div>
                                </div>
                            </div>

                            @if ($this->canExecuteChecklist($checklist) && $checklist->status === \App\Enums\Checklists\ChecklistStatus::Pending)
                                <button type="button" wire:click="startChecklist({{ $checklist->id }})" class="inline-flex min-h-10 items-center justify-center rounded-md border border-cyan-500/60 px-3 py-2 text-sm font-semibold text-cyan-100">
                                    Iniciar
                                </button>
                            @endif
                        </div>

                        <div class="mt-4 grid gap-2">
                            @foreach ($checklist->items as $item)
                                <div wire:key="flight-checklist-item-{{ $item->id }}" class="grid gap-3 rounded-md border border-slate-800 bg-slate-900/60 p-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <div class="text-sm font-medium text-slate-100">{{ $item->label_snapshot }}</div>
                                            <span class="rounded-md border px-2 py-1 text-xs {{ $this->checklistStatusClass($item->status) }}">{{ $item->status->value }}</span>
                                            @if ($item->is_critical_snapshot)
                                                <span class="rounded-md border border-amber-500/40 bg-amber-500/10 px-2 py-1 text-xs text-amber-200">Critico</span>
                                            @endif
                                        </div>
                                        @if ($item->section_snapshot || $item->description_snapshot || $item->notes)
                                            <div class="mt-2 space-y-1 text-xs text-slate-400">
                                                @if ($item->section_snapshot)
                                                    <div>{{ $item->section_snapshot }}</div>
                                                @endif
                                                @if ($item->description_snapshot)
                                                    <div>{{ $item->description_snapshot }}</div>
                                                @endif
                                                @if ($item->notes)
                                                    <div class="text-slate-300">{{ $item->notes }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    @if ($canReceiveActions && ! in_array($item->status, [\App\Enums\Checklists\ChecklistStatus::Completed, \App\Enums\Checklists\ChecklistStatus::Blocked], true))
                                        <div class="flex flex-col gap-2 sm:flex-row">
                                            <button type="button" wire:click="completeChecklistItem({{ $item->id }})" class="min-h-10 rounded-md border border-emerald-500/60 px-3 py-2 text-sm font-semibold text-emerald-100">
                                                Completar
                                            </button>
                                            @if ($item->is_critical_snapshot)
                                                <button type="button" wire:click="blockChecklistItem({{ $item->id }})" class="min-h-10 rounded-md border border-red-500/60 px-3 py-2 text-sm font-semibold text-red-100">
                                                    Bloquear
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-sm text-slate-400">No hay checklists registrados.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
