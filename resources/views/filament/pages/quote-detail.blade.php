<x-filament-panels::page>
    <div class="space-y-6">
        <section class="grid gap-3 md:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-normal text-slate-600">Estado</div>
                <div class="mt-2 text-xl font-semibold text-cyan-700">{{ $quote->status->value }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-normal text-slate-600">Cliente</div>
                <div class="mt-2 min-w-0 truncate text-xl font-semibold text-slate-950">{{ $quote->customer?->name }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-normal text-slate-600">Aeronave</div>
                <div class="mt-2 text-xl font-semibold text-slate-950">{{ $quote->aircraft?->registration }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-normal text-slate-600">Total</div>
                <div class="mt-2 text-xl font-semibold tabular-nums text-slate-950">{{ $quote->currency }} {{ $quote->total_amount }}</div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="text-base font-semibold text-slate-900">Servicio</h2>
                <dl class="mt-4 grid gap-3 text-sm text-slate-700">
                    <div class="flex justify-between gap-4"><dt>Tipo</dt><dd>{{ $quote->flightType?->name ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Estudiante</dt><dd>{{ $quote->student?->name ?? 'No aplica' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Creada</dt><dd>{{ $quote->created_at->timezone('America/Guayaquil')->format('Y-m-d H:i') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Convertida</dt><dd>{{ $quote->converted_at?->timezone('America/Guayaquil')->format('Y-m-d H:i') ?? 'Pendiente' }}</dd></div>
                </dl>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="text-base font-semibold text-slate-900">Ruta y aeronave</h2>
                <dl class="mt-4 grid gap-3 text-sm text-slate-700">
                    <div class="flex justify-between gap-4"><dt>Ruta</dt><dd>{{ $quote->route?->name ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Origen</dt><dd>{{ $quote->route?->originAirport?->name ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Destino</dt><dd>{{ $quote->route?->destinationAirport?->name ?? 'Pendiente' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Modelo</dt><dd>{{ $quote->aircraft?->aircraftModel?->name ?? 'Pendiente' }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-base font-semibold text-slate-900">Desglose</h2>
            <dl class="mt-4 grid gap-3 text-sm text-slate-700 sm:grid-cols-2 lg:grid-cols-5">
                <div><dt class="text-xs uppercase tracking-normal text-slate-9500">Base</dt><dd class="mt-1 tabular-nums">{{ $quote->base_amount }}</dd></div>
                <div><dt class="text-xs uppercase tracking-normal text-slate-9500">Descuento</dt><dd class="mt-1 tabular-nums">{{ $quote->discount_amount }}</dd></div>
                <div><dt class="text-xs uppercase tracking-normal text-slate-9500">Recargos</dt><dd class="mt-1 tabular-nums">{{ $quote->surcharge_amount }}</dd></div>
                <div><dt class="text-xs uppercase tracking-normal text-slate-9500">IVA</dt><dd class="mt-1 tabular-nums">{{ $quote->tax_amount }}</dd></div>
                <div><dt class="text-xs uppercase tracking-normal text-slate-9500">Total</dt><dd class="mt-1 tabular-nums">{{ $quote->total_amount }}</dd></div>
            </dl>
        </section>

        @if ($quote->flight)
            <a href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $quote->flight->id], panel: 'admin', isAbsolute: false) }}" class="inline-flex min-h-10 items-center rounded-md border border-cyan-500/60 px-4 py-2 text-sm font-semibold text-cyan-700">
                Gestionar vuelo
            </a>
        @endif
    </div>
</x-filament-panels::page>
