<x-filament-panels::page>
    @php
    $statusValue = $quote->status->value;
    $statusLabel = ucfirst(str_replace('_', ' ', $statusValue));
    $originCode = $quote->route?->originAirport?->icao_code
    ?? $quote->route?->originAirport?->code
    ?? 'ORG';
    $destinationCode = $quote->route?->destinationAirport?->icao_code
    ?? $quote->route?->destinationAirport?->code
    ?? 'DST';

    $statusClasses = match ($statusValue) {
    'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'confirmed' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
    default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };

    $statusDotClasses = match ($statusValue) {
    'completed' => 'bg-emerald-500',
    'pending' => 'bg-amber-500',
    'confirmed' => 'bg-cyan-500',
    default => 'bg-slate-400',
    };

    $financialItems = [
    [
    'label' => 'Tarifa base',
    'value' => $quote->base_amount,
    'prefix' => '',
    'text' => 'text-cyan-800',
    ],
    [
    'label' => 'Descuento',
    'value' => $quote->discount_amount,
    'prefix' => '-',
    'text' => 'text-rose-700',
    ],
    [
    'label' => 'Recargos',
    'value' => $quote->surcharge_amount,
    'prefix' => '',
    'text' => 'text-amber-800',
    ],
    [
    'label' => 'IVA',
    'value' => $quote->tax_amount,
    'prefix' => '',
    'text' => 'text-violet-800',
    ],
    ];
    @endphp

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <div x-data="{ tab: window.location.hash === '#reprogramacion' ? 'schedule' : 'overview' }" class="space-y-4">
        {{-- Cabecera compacta tipo pase de abordar --}}
        <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <span
                class="absolute -left-3 top-1/2 z-20 h-6 w-6 -translate-y-1/2 rounded-full border border-slate-200 bg-gray-50"
                aria-hidden="true"></span>
            <span
                class="absolute -right-3 top-1/2 z-20 h-6 w-6 -translate-y-1/2 rounded-full border border-slate-200 bg-gray-50"
                aria-hidden="true"></span>

            <div class="grid xl:grid-cols-[minmax(0,1fr)_360px]">
                <div class="relative overflow-hidden bg-[#0f2b46] px-5 py-5 sm:px-6">
                    <div class="pointer-events-none absolute inset-0 opacity-[0.06]"
                        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;">
                    </div>

                    <div class="relative grid gap-5 lg:grid-cols-[220px_minmax(0,1fr)] lg:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-[10px] font-black uppercase tracking-[0.2em] text-cyan-300">Sky VIP ·
                                    Cotización</p>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide ring-1 ring-inset {{ $statusClasses }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusDotClasses }}"></span>
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <h1 class="mt-2 text-xl font-black tracking-tight text-white sm:text-2xl">
                                Cotización #{{ $quote->id }}
                            </h1>
                            <p class="mt-1 truncate text-xs text-slate-400">
                                {{ $quote->route?->name ?? 'Ruta pendiente de asignación' }}
                            </p>
                        </div>

                        <div>
                            <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3">
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">Origen
                                    </p>
                                    <p class="font-mono text-3xl font-black tracking-wider text-white">{{ $originCode }}
                                    </p>
                                    <p class="truncate text-[11px] text-slate-400">{{
                                        $quote->route?->originAirport?->name ?? 'Origen pendiente' }}</p>
                                </div>

                                <div class="flex items-center text-cyan-300" aria-hidden="true">
                                    <span
                                        class="hidden h-px w-8 border-t border-dashed border-cyan-300/50 sm:block"></span>
                                    <span
                                        class="mx-2 flex h-8 w-8 items-center justify-center rounded-full bg-cyan-400 text-[#0f2b46]">
                                        <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4 rotate-90" />
                                    </span>
                                    <span
                                        class="hidden h-px w-8 border-t border-dashed border-cyan-300/50 sm:block"></span>
                                </div>

                                <div class="min-w-0 text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">Destino
                                    </p>
                                    <p class="font-mono text-3xl font-black tracking-wider text-white">{{
                                        $destinationCode }}</p>
                                    <p class="truncate text-[11px] text-slate-400">{{
                                        $quote->route?->destinationAirport?->name ?? 'Destino pendiente' }}</p>
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-3 gap-3 border-t border-white/10 pt-3">
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Cliente</p>
                                    <p class="truncate text-xs font-bold text-white">{{ $quote->customer?->name ?? 'Sin
                                        asignar' }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Servicio</p>
                                    <p class="truncate text-xs font-bold text-white">{{ $quote->flightType?->name ??
                                        'Pendiente' }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Aeronave</p>
                                    <p class="truncate font-mono text-xs font-bold text-white">{{
                                        $quote->aircraft?->registration ?? 'Sin asignar' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <aside class="border-t border-dashed border-slate-300 bg-slate-50 px-5 py-4 xl:border-l xl:border-t-0">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-500">Total cotizado
                            </p>
                            <p class="mt-0.5 font-mono text-2xl font-black tabular-nums text-[#0f2b46]">
                                {{ $quote->currency }} {{ number_format($quote->total_amount, 2) }}
                            </p>
                        </div>
                        <span
                            class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-slate-600 ring-1 ring-inset ring-slate-300">
                            {{ $quote->is_round_trip ? 'Ida y regreso' : 'Solo ida' }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3 border-t border-dashed border-slate-300 pt-3 text-xs">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Emisión</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{
                                $quote->created_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Referencia</p>
                            <p class="mt-0.5 font-mono font-bold text-slate-700">Q-{{ str_pad((string) $quote->id, 6,
                                '0', STR_PAD_LEFT) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                        @if ($this->canEditQuote())
                        <a href="{{ $this->editQuoteUrl() }}"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-cyan-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-cyan-700">
                            <x-filament::icon icon="heroicon-m-pencil-square" class="size-4" />
                            Editar
                        </a>
                        @endif

                        @if ($this->canReprogram())
                        <button type="button"
                            x-on:click="tab = 'schedule'; window.history.replaceState(null, '', '#reprogramacion')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-4" />
                            Reprogramar
                        </button>
                        @endif
                    </div>
                </aside>
            </div>
        </section>

        {{-- Navegación: evita mostrar todas las secciones simultáneamente --}}
        <nav class="sticky top-2 z-30 overflow-x-auto rounded-xl border border-slate-200 bg-white/95 p-1.5 shadow-sm backdrop-blur"
            aria-label="Secciones de la cotización">
            <div class="flex min-w-max gap-1">
                <button type="button" x-on:click="tab = 'overview'"
                    x-bind:class="tab === 'overview' ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition">
                    <x-filament::icon icon="heroicon-m-squares-2x2" class="size-4" />
                    Resumen
                </button>

                <button type="button" x-on:click="tab = 'schedule'"
                    x-bind:class="tab === 'schedule' ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition">
                    <x-filament::icon icon="heroicon-m-calendar-days" class="size-4" />
                    Programación
                    @if ($this->latestReschedule())
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    @endif
                </button>

                <button type="button" x-on:click="tab = 'costs'"
                    x-bind:class="tab === 'costs' ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition">
                    <x-filament::icon icon="heroicon-m-currency-dollar" class="size-4" />
                    Costos
                    <span class="rounded-full bg-slate-200/80 px-1.5 py-0.5 text-[9px] text-slate-700">{{
                        $quote->associatedCosts->count() }}</span>
                </button>

                <button type="button" x-on:click="tab = 'documents'"
                    x-bind:class="tab === 'documents' ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition">
                    <x-filament::icon icon="heroicon-m-document-text" class="size-4" />
                    Documentos
                    <span class="rounded-full bg-slate-200/80 px-1.5 py-0.5 text-[9px] text-slate-700">{{
                        $quote->documents->count() }}</span>
                </button>

                @if ($quote->flights->isNotEmpty())
                <button type="button" x-on:click="tab = 'operation'"
                    x-bind:class="tab === 'operation' ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition">
                    <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4 -rotate-45" />
                    Operación
                    <span class="rounded-full bg-cyan-100 px-1.5 py-0.5 text-[9px] text-cyan-800">{{
                        $quote->flights->count() }}</span>
                </button>
                @endif
            </div>
        </nav>

        {{-- Resumen --}}
        <div x-cloak x-show="tab === 'overview'" class="grid gap-4 xl:grid-cols-[minmax(0,1.25fr)_minmax(360px,.75fr)]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#0f2b46] text-cyan-300">
                            <x-filament::icon icon="heroicon-m-identification" class="size-4" />
                        </span>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Información
                                comercial</p>
                            <h2 class="text-sm font-black text-[#0f2b46]">Cliente y servicio</h2>
                        </div>
                    </div>
                </header>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4">
                    <div class="border-b border-slate-100 p-4 sm:border-r lg:border-b-0">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Cliente</p>
                        <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $quote->customer?->name ?? 'Sin
                            asignar' }}</p>
                    </div>
                    <div class="border-b border-slate-100 p-4 lg:border-b-0 lg:border-r">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Estudiante</p>
                        <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $quote->student?->name ?? 'No
                            aplica' }}</p>
                    </div>
                    <div class="border-b border-slate-100 p-4 sm:border-b-0 sm:border-r">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Tipo de servicio</p>
                        <p class="mt-1 truncate text-sm font-bold text-slate-900">{{ $quote->flightType?->name ??
                            'Pendiente' }}</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Conversión</p>
                        <p
                            class="mt-1 truncate text-sm font-bold {{ $quote->converted_at ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $quote->converted_at?->timezone('America/Guayaquil')->format('d/m/Y H:i') ?? 'Pendiente'
                            }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-dashed border-slate-200 p-4">
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 rounded-xl border border-cyan-100 bg-cyan-50/50 p-4">
                        <div class="min-w-0">
                            <p class="font-mono text-xl font-black text-[#0f2b46]">{{ $originCode }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $quote->route?->originAirport?->name ??
                                'Origen pendiente' }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-cyan-600" aria-hidden="true">
                            <span class="hidden h-px w-8 border-t border-dashed border-cyan-300 sm:block"></span>
                            <x-filament::icon icon="heroicon-m-paper-airplane" class="size-5 rotate-90" />
                            <span class="hidden h-px w-8 border-t border-dashed border-cyan-300 sm:block"></span>
                        </div>
                        <div class="min-w-0 text-right">
                            <p class="font-mono text-xl font-black text-[#0f2b46]">{{ $destinationCode }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $quote->route?->destinationAirport?->name ??
                                'Destino pendiente' }}</p>
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-3 gap-3">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Ruta</p>
                            <p class="mt-1 truncate text-xs font-bold text-slate-800">{{ $quote->route?->name ??
                                'Pendiente' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Aeronave</p>
                            <p class="mt-1 truncate font-mono text-xs font-bold text-slate-800">{{
                                $quote->aircraft?->registration ?? 'Pendiente' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Modelo</p>
                            <p class="mt-1 truncate text-xs font-bold text-slate-800">{{
                                $quote->aircraft?->aircraftModel?->name ?? 'Pendiente' }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Estado general</p>
                    <h2 class="text-sm font-black text-[#0f2b46]">Resumen operativo y financiero</h2>
                </header>

                <div class="grid grid-cols-2">
                    <div class="border-b border-r border-slate-100 p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Programación</p>
                        <p class="mt-1 text-xs font-bold text-slate-800">{{ $this->currentDepartureLabel() ?? 'Sin
                            programación' }}</p>
                    </div>
                    <div class="border-b border-slate-100 p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Operación</p>
                        <p
                            class="mt-1 flex items-center gap-1.5 text-xs font-bold {{ $quote->flight ? 'text-emerald-700' : 'text-slate-500' }}">
                            <span
                                class="h-2 w-2 rounded-full {{ $quote->flight ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            {{ $quote->flight ? 'Vuelo activo' : 'No iniciado' }}
                        </p>
                    </div>
                    <div class="border-b border-r border-slate-100 p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Costo estimado</p>
                        <p class="mt-1 font-mono text-sm font-black text-slate-900">{{ $quote->currency }} {{
                            data_get($quote->pricing_snapshot, 'summary.estimated_cost', '0.00') }}</p>
                    </div>
                    <div class="border-b border-slate-100 p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Margen estimado</p>
                        <p class="mt-1 font-mono text-sm font-black text-emerald-700">{{ $quote->currency }} {{
                            data_get($quote->pricing_snapshot, 'summary.estimated_margin', '0.00') }}</p>
                    </div>
                </div>

                <div class="bg-[#0f2b46] p-4 text-white">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-300">Total comercial
                            </p>
                            <p class="mt-1 font-mono text-xl font-black">{{ $quote->currency }} {{
                                number_format($quote->total_amount, 2) }}</p>
                        </div>
                        <button type="button" x-on:click="tab = 'costs'"
                            class="text-xs font-bold text-cyan-300 hover:text-white">
                            Ver desglose →
                        </button>
                    </div>
                </div>
            </section>
        </div>

        {{-- Programación --}}
        <div id="reprogramacion" x-cloak x-show="tab === 'schedule'"
            class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_400px]">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Itinerario comercial
                        </p>
                        <h2 class="text-sm font-black text-[#0f2b46]">Programación vigente</h2>
                    </div>
                    @if ($this->latestReschedule())
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Reprogramado
                    </span>
                    @endif
                </header>

                <div class="p-4 sm:p-5">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-cyan-100 bg-cyan-50/50 p-4">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-500">{{
                                $quote->is_round_trip ? 'Ida actual' : 'Salida actual' }}</p>
                            <p class="mt-1 font-mono text-base font-black text-[#0f2b46]">{{
                                $this->currentDepartureLabel() ?? 'Sin programación' }}</p>
                        </div>
                        @if ($quote->is_round_trip)
                        <div class="rounded-xl border border-cyan-100 bg-cyan-50/50 p-4">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-slate-500">Regreso actual</p>
                            <p class="mt-1 font-mono text-base font-black text-[#0f2b46]">{{ $this->currentReturnLabel()
                                ?? 'Sin programación' }}</p>
                        </div>
                        @endif
                    </div>

                    @if ($this->latestReschedule())
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-black text-amber-900">Última reprogramación</p>
                                <p class="mt-0.5 text-xs text-amber-800">
                                    {{
                                    $this->latestReschedule()->rescheduled_at->timezone('America/Guayaquil')->format('d/m/Y
                                    H:i') }}
                                    · {{ $this->latestReschedule()->changedByUser?->name ?? 'Usuario no disponible' }}
                                </p>
                            </div>
                            <button type="button" wire:click="$toggle('showRescheduleHistory')"
                                class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-50">
                                {{ $showRescheduleHistory ? 'Ocultar historial' : 'Ver historial' }}
                            </button>
                        </div>

                        <dl class="mt-3 grid gap-2 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="text-amber-700">Salida original</dt>
                                <dd class="font-mono font-bold text-amber-950">{{ $this->originalDepartureLabel() ?? 'No
                                    registrada' }}</dd>
                            </div>
                            <div>
                                <dt class="text-amber-700">Salida actual</dt>
                                <dd class="font-mono font-bold text-amber-950">{{ $this->currentDepartureLabel() ?? 'No
                                    registrada' }}</dd>
                            </div>
                            @if ($quote->is_round_trip)
                            <div>
                                <dt class="text-amber-700">Regreso original</dt>
                                <dd class="font-mono font-bold text-amber-950">{{ $this->originalReturnLabel() ?? 'No
                                    registrado' }}</dd>
                            </div>
                            <div>
                                <dt class="text-amber-700">Regreso actual</dt>
                                <dd class="font-mono font-bold text-amber-950">{{ $this->currentReturnLabel() ?? 'No
                                    registrado' }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>

                    @if ($showRescheduleHistory)
                    <div class="mt-3 max-h-72 overflow-y-auto rounded-xl border border-slate-200">
                        <div class="divide-y divide-slate-100">
                            @foreach ($quote->reschedules as $reschedule)
                            <article class="p-4">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                    <p class="text-xs font-black text-slate-900">{{ $reschedule->reason }}</p>
                                    <p class="text-[10px] font-medium text-slate-500">{{
                                        $reschedule->rescheduled_at->timezone('America/Guayaquil')->format('d/m/Y H:i')
                                        }} · {{ $reschedule->changedByUser?->name ?? 'Usuario no disponible' }}</p>
                                </div>
                                <div class="mt-2 grid gap-2 text-xs sm:grid-cols-2">
                                    <p class="text-slate-500">Antes: <span class="font-mono font-bold text-slate-800">{{
                                            $this->formatRescheduleSnapshotDate($reschedule, 'previous_schedule',
                                            'quote.commercial_departure_at') ?? 'Sin registro' }}</span></p>
                                    <p class="text-slate-500">Nuevo: <span class="font-mono font-bold text-slate-800">{{
                                            $this->formatRescheduleSnapshotDate($reschedule, 'new_schedule',
                                            'quote.commercial_departure_at') ?? 'Sin registro' }}</span></p>
                                    @if ($quote->is_round_trip)
                                    <p class="text-slate-500">Regreso anterior: <span
                                            class="font-mono font-bold text-slate-800">{{
                                            $this->formatRescheduleSnapshotDate($reschedule, 'previous_schedule',
                                            'quote.commercial_return_at') ?? 'Sin registro' }}</span></p>
                                    <p class="text-slate-500">Regreso nuevo: <span
                                            class="font-mono font-bold text-slate-800">{{
                                            $this->formatRescheduleSnapshotDate($reschedule, 'new_schedule',
                                            'quote.commercial_return_at') ?? 'Sin registro' }}</span></p>
                                    @endif
                                </div>
                                @if ($reschedule->notes)
                                <p class="mt-2 text-xs text-slate-500">{{ $reschedule->notes }}</p>
                                @endif
                            </article>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @endif
                </div>
            </section>

            @if ($this->canReprogram())
            <section class="overflow-hidden rounded-2xl border border-cyan-200 bg-white shadow-sm">
                <header class="border-b border-cyan-100 bg-cyan-50/60 px-5 py-3.5">
                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Cambiar itinerario</p>
                    <h2 class="text-sm font-black text-[#0f2b46]">Nueva programación</h2>
                </header>

                <form wire:submit="reprogramQuote" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-1">
                    <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                        Fecha y hora de salida
                        <input wire:model="reprogramDepartureAt" type="datetime-local"
                            class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500" />
                        @error('reprogramDepartureAt') <span class="text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    @if ($quote->is_round_trip)
                    <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                        Fecha y hora de regreso
                        <input wire:model="reprogramReturnAt" type="datetime-local"
                            class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500" />
                        @error('reprogramReturnAt') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                    @endif

                    <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                        Motivo
                        <input wire:model="reprogramReason" placeholder="Ej. solicitud del cliente"
                            class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500" />
                        @error('reprogramReason') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="grid gap-1.5 text-xs font-bold text-slate-700">
                        Observación
                        <textarea wire:model="reprogramNotes" rows="2"
                            class="rounded-lg border-slate-300 bg-white text-sm focus:border-cyan-500 focus:ring-cyan-500"></textarea>
                        @error('reprogramNotes') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <button type="submit" wire:loading.attr="disabled" wire:target="reprogramQuote"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-cyan-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-cyan-700 disabled:cursor-wait disabled:opacity-60 sm:col-span-2 xl:col-span-1">
                        <x-filament::icon icon="heroicon-m-check" class="size-4" />
                        <span wire:loading.remove wire:target="reprogramQuote">Guardar reprogramación</span>
                        <span wire:loading wire:target="reprogramQuote">Guardando...</span>
                    </button>
                </form>
            </section>
            @endif
        </div>

        {{-- Costos --}}
        <div x-cloak x-show="tab === 'costs'" class="space-y-4">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header
                    class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Resumen financiero</p>
                        <h2 class="text-sm font-black text-[#0f2b46]">Desglose de la cotización</h2>
                    </div>
                    <p class="font-mono text-lg font-black text-[#0f2b46]">{{ $quote->currency }} {{
                        number_format($quote->total_amount, 2) }}</p>
                </header>

                <div class="grid grid-cols-2 lg:grid-cols-5">
                    @foreach ($financialItems as $item)
                    <div class="border-b border-r border-slate-100 p-4 lg:border-b-0">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">{{ $item['label'] }}</p>
                        <p class="mt-1 font-mono text-sm font-black tabular-nums {{ $item['text'] }}">
                            {{ $item['prefix'] }}{{ $quote->currency }} {{ number_format($item['value'], 2) }}
                        </p>
                    </div>
                    @endforeach
                    <div class="col-span-2 bg-[#0f2b46] p-4 text-white lg:col-span-1">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-cyan-300">Total</p>
                        <p class="mt-1 font-mono text-base font-black">{{ $quote->currency }} {{
                            number_format($quote->total_amount, 2) }}</p>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Control interno</p>
                        <h2 class="text-sm font-black text-[#0f2b46]">Costos asociados</h2>
                    </div>
                    <span
                        class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-slate-600 ring-1 ring-inset ring-slate-300">{{
                        $quote->associatedCosts->count() }} conceptos</span>
                </header>

                <div class="hidden max-h-[420px] overflow-auto lg:block">
                    <table class="min-w-full text-sm">
                        <thead
                            class="sticky top-0 z-10 bg-slate-50 text-left text-[9px] font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Concepto</th>
                                <th class="px-5 py-3">Descripción</th>
                                <th class="px-5 py-3 text-right">Cantidad</th>
                                <th class="px-5 py-3 text-right">V. unitario</th>
                                <th class="px-5 py-3 text-right">Total</th>
                                <th class="px-5 py-3">Clasificación</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($quote->associatedCosts as $cost)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3 font-bold text-slate-900">{{ $cost->name }}</td>
                                <td class="max-w-xs px-5 py-3 text-slate-600">{{ $cost->description ?: '—' }}</td>
                                <td class="px-5 py-3 text-right font-mono text-slate-700">{{ $cost->quantity }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-mono text-slate-700">{{
                                    $quote->currency }} {{ $cost->unit_amount }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-mono font-black text-[#0f2b46]">
                                    {{ $quote->currency }} {{ $cost->total_amount }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            class="rounded-full px-2 py-1 text-[9px] font-bold ring-1 ring-inset {{ $cost->is_billable ? 'bg-cyan-50 text-cyan-700 ring-cyan-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
                                            {{ $cost->is_billable ? 'Cobrable' : 'Solo interno' }}
                                        </span>
                                        @if ($cost->is_taxable)
                                        <span
                                            class="rounded-full bg-violet-50 px-2 py-1 text-[9px] font-bold text-violet-700 ring-1 ring-inset ring-violet-600/20">IVA</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">No hay costos
                                    asociados.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="max-h-[480px] divide-y divide-slate-100 overflow-y-auto lg:hidden">
                    @forelse ($quote->associatedCosts as $cost)
                    <article class="p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-black text-slate-900">{{ $cost->name }}</h3>
                                <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ $cost->description ?: 'Sin
                                    descripción' }}</p>
                            </div>
                            <p class="shrink-0 font-mono text-sm font-black text-[#0f2b46]">{{ $quote->currency }} {{
                                $cost->total_amount }}</p>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[10px] text-slate-600">
                            <span class="rounded-md bg-slate-100 px-2 py-1">Cant. <b>{{ $cost->quantity }}</b></span>
                            <span class="rounded-md bg-slate-100 px-2 py-1">Unit. <b>{{ $quote->currency }} {{
                                    $cost->unit_amount }}</b></span>
                            <span
                                class="rounded-full px-2 py-1 font-bold {{ $cost->is_billable ? 'bg-cyan-50 text-cyan-700' : 'bg-slate-100 text-slate-600' }}">{{
                                $cost->is_billable ? 'Cobrable' : 'Solo interno' }}</span>
                            @if ($cost->is_taxable)
                            <span class="rounded-full bg-violet-50 px-2 py-1 font-bold text-violet-700">IVA</span>
                            @endif
                        </div>
                    </article>
                    @empty
                    <div class="px-6 py-10 text-center text-sm text-slate-500">No hay costos asociados.</div>
                    @endforelse
                </div>

                <div class="grid border-t border-dashed border-slate-300 bg-slate-50 sm:grid-cols-3">
                    <div class="border-b border-slate-200 p-4 sm:border-b-0 sm:border-r">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-500">Costos internos</p>
                        <p class="mt-1 font-mono text-sm font-black text-slate-900">{{ $quote->currency }} {{
                            data_get($quote->pricing_snapshot, 'summary.internal_costs', '0.00') }}</p>
                    </div>
                    <div class="border-b border-slate-200 p-4 sm:border-b-0 sm:border-r">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-500">Costo estimado</p>
                        <p class="mt-1 font-mono text-sm font-black text-slate-900">{{ $quote->currency }} {{
                            data_get($quote->pricing_snapshot, 'summary.estimated_cost', '0.00') }}</p>
                    </div>
                    <div class="p-4">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-slate-500">Margen estimado</p>
                        <p class="mt-1 font-mono text-sm font-black text-emerald-700">{{ $quote->currency }} {{
                            data_get($quote->pricing_snapshot, 'summary.estimated_margin', '0.00') }}</p>
                    </div>
                </div>
            </section>
        </div>

        {{-- Documentos --}}
        <section x-cloak x-show="tab === 'documents'"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header
                class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Archivo de viaje</p>
                    <h2 class="text-sm font-black text-[#0f2b46]">Documentos de cotización</h2>
                    <p class="mt-0.5 text-xs text-slate-500">PDF privados versionados con el snapshot vigente.</p>
                </div>

                @if ($this->canGenerateDocuments())
                <div class="flex gap-2">
                    <button type="button" wire:click="generatePdf('commercial')" wire:loading.attr="disabled"
                        wire:target="generatePdf"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0f2b46] px-3 py-2 text-xs font-bold text-white hover:bg-[#173d5f] disabled:opacity-60">
                        <x-filament::icon icon="heroicon-m-document-arrow-down" class="size-4" />
                        Comercial
                    </button>
                    <button type="button" wire:click="generatePdf('internal')" wire:loading.attr="disabled"
                        wire:target="generatePdf"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-60">
                        <x-filament::icon icon="heroicon-m-lock-closed" class="size-4" />
                        Interno
                    </button>
                </div>
                @endif
            </header>

            <div class="hidden max-h-[520px] overflow-auto lg:block">
                <table class="min-w-full text-sm">
                    <thead
                        class="sticky top-0 z-10 bg-slate-50 text-left text-[9px] font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">Versión</th>
                            <th class="px-5 py-3">Archivo</th>
                            <th class="px-5 py-3">Generado</th>
                            <th class="px-5 py-3">Usuario</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($quote->documents as $document)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3 font-bold text-slate-900">{{
                                \App\Enums\Quotes\QuoteDocumentType::from($document->type)->label() }}</td>
                            <td class="px-5 py-3 font-mono font-bold text-slate-700">v{{ $document->version }}</td>
                            <td class="max-w-xs truncate px-5 py-3 text-slate-600">{{ $document->filename }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{
                                $document->generated_at?->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $document->generatedBy?->name ?? 'Sistema' }}</td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-full px-2 py-1 text-[9px] font-bold ring-1 ring-inset {{ $document->is_current ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
                                    {{ $document->is_current ? 'Vigente' : 'Histórico' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <a href="{{ route('quotes.documents.show', $document) }}" target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs font-bold text-cyan-700 hover:text-cyan-900">Ver</a>
                                <a href="{{ route('quotes.documents.download', $document) }}"
                                    class="ml-3 text-xs font-bold text-cyan-700 hover:text-cyan-900">Descargar</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">Todavía no se han
                                generado documentos.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="max-h-[560px] divide-y divide-slate-100 overflow-y-auto lg:hidden">
                @forelse ($quote->documents as $document)
                <article class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="truncate text-sm font-black text-slate-900">{{
                                    \App\Enums\Quotes\QuoteDocumentType::from($document->type)->label() }}</h3>
                                <span class="font-mono text-[10px] font-bold text-slate-500">v{{ $document->version
                                    }}</span>
                            </div>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $document->filename }}</p>
                            <p class="mt-2 text-[10px] text-slate-500">{{
                                $document->generated_at?->timezone('America/Guayaquil')->format('d/m/Y H:i') }} · {{
                                $document->generatedBy?->name ?? 'Sistema' }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2 py-1 text-[9px] font-bold {{ $document->is_current ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{
                            $document->is_current ? 'Vigente' : 'Histórico' }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <a href="{{ route('quotes.documents.show', $document) }}" target="_blank"
                            rel="noopener noreferrer"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-center text-xs font-bold text-slate-700">Ver</a>
                        <a href="{{ route('quotes.documents.download', $document) }}"
                            class="rounded-lg bg-[#0f2b46] px-3 py-2 text-center text-xs font-bold text-white">Descargar</a>
                    </div>
                </article>
                @empty
                <div class="px-6 py-12 text-center text-sm text-slate-500">Todavía no se han generado documentos.</div>
                @endforelse
            </div>
        </section>

        {{-- Operación --}}
        @if ($quote->flights->isNotEmpty())
        <section x-cloak x-show="tab === 'operation'"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-cyan-700">Itinerario operativo</p>
                <h2 class="text-sm font-black text-[#0f2b46]">Operación y tramos</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $quote->is_round_trip ? 'Servicio de ida y regreso' :
                    'Servicio de un solo tramo' }}</p>
            </header>

            <div class="max-h-[560px] divide-y divide-slate-100 overflow-y-auto">
                @foreach ($quote->flights as $flight)
                <a href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false) }}"
                    class="group block p-4 transition hover:bg-cyan-50/40 sm:px-5">
                    <div class="flex items-center gap-4">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 font-mono text-xs font-black text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                            {{ str_pad((string) ($flight->leg_number ?? 1), 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="truncate text-sm font-black text-slate-900">Tramo {{ $flight->leg_number ?? 1
                                    }} · {{ $flight->route?->name ?? 'Ruta pendiente' }}</h3>
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-cyan-700">
                                    Gestionar
                                    <x-filament::icon icon="heroicon-m-chevron-right"
                                        class="size-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[10px] text-slate-500">
                                <span class="font-mono font-bold text-[#0f2b46]">{{
                                    $flight->route?->originAirport?->code ?? '—' }} → {{
                                    $flight->route?->destinationAirport?->code ?? '—' }}</span>
                                <span>·</span>
                                <span>{{ $flight->aircraft?->registration ?? 'Aeronave pendiente' }}</span>
                            </div>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</x-filament-panels::page>
