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

        <section class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Parametros</h2>
                <div class="mt-4 text-sm text-slate-400">Hobbs y Flight pendientes de registro.</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Checklist</h2>
                <div class="mt-4 text-sm text-slate-400">{{ $flight->checklists->count() }} checklist registrados.</div>
            </div>
            <div class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
                <h2 class="text-base font-semibold text-slate-100">Historial</h2>
                <div class="mt-4 text-sm text-slate-400">{{ $flight->statusHistory->count() }} cambios de estado.</div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
