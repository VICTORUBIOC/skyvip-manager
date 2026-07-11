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
                    <div class="flex justify-between gap-4"><dt>Salida</dt><dd>{{ $flight->scheduled_departure_at->timezone('America/Guayaquil')->format('Y-m-d H:i') }}</dd></div>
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

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Parametros</h2>
                <div class="mt-4 text-sm text-slate-400">Hobbs y Flight pendientes de registro.</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Historial</h2>
                <div class="mt-4 text-sm text-slate-400">{{ $flight->statusHistory->count() }} cambios de estado.</div>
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
