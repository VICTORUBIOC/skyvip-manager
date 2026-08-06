@php
    $dashboard = $this->dashboardData();

    $primary = $dashboard['primary_panel'] ?? [
        'title' => 'Análisis operacional',
        'type' => 'empty',
        'items' => [],
    ];

    $fleet = $dashboard['fleet'] ?? [
        'total' => 0,
        'available' => 0,
        'donut' => [],
        'aircraft' => [],
        'donut_gradient' => '#334155 0% 100%',
    ];

    $kpis = $dashboard['kpis'] ?? [];
    $upcomingFlights = $dashboard['upcoming_flights'] ?? [];
    $alerts = $dashboard['alerts'] ?? [];

    $fleetTotal = (int) ($fleet['total'] ?? 0);
    $fleetAvailable = (int) ($fleet['available'] ?? 0);

    $fleetUnavailable = max(0, $fleetTotal - $fleetAvailable);

    $fleetAvailability = $fleetTotal > 0
        ? round(($fleetAvailable / $fleetTotal) * 100)
        : 0;

    $status = $dashboard['status'] ?? null;

    $statusLabel = is_array($status)
        ? ($status['label'] ?? 'Operaciones normales')
        : ($status ?: 'Operaciones normales');

    $operationalSummary = $dashboard['operational_summary'] ?? [
        [
            'label' => 'Próximos vuelos',
            'value' => count($upcomingFlights),
            'icon' => 'heroicon-m-paper-airplane',
            'tone' => 'primary',
        ],
        [
            'label' => 'Alertas activas',
            'value' => count($alerts),
            'icon' => 'heroicon-m-exclamation-triangle',
            'tone' => count($alerts) > 0 ? 'warning' : 'success',
        ],
        [
            'label' => 'Aeronaves disponibles',
            'value' => "{$fleetAvailable} / {$fleetTotal}",
            'icon' => 'heroicon-m-rocket-launch',
            'tone' => 'success',
        ],
        [
            'label' => 'Disponibilidad',
            'value' => "{$fleetAvailability}%",
            'icon' => 'heroicon-m-chart-pie',
            'tone' => $fleetAvailability >= 70 ? 'success' : 'warning',
        ],
    ];

    $quickActions = $dashboard['quick_actions'] ?? [];
    $fuelConsumption = $dashboard['fuel_consumption'] ?? null;
    $flightVariations = $dashboard['flight_variations'] ?? null;

    $periodFilter = $dashboard['period_filter'] ?? [];
    $periodFilterState = ($periodFilter['enabled'] ?? false)
        ? $this->dashboardPeriodFilter()
        : null;

    $donutGradient = $fleet['donut_gradient']
        ?? '#334155 0% 100%';
@endphp

<div class="mx-auto max-w-[1680px]">
    <div
        class="cockpit-dashboard space-y-4 overflow-hidden rounded-2xl border border-slate-800 bg-slate-950
            p-3 shadow-2xl shadow-black/30 sm:p-4 lg:p-5"
    >
        {{-- Encabezado --}}
        <header
            class="relative overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20"
        >
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.04]"
                style="
                    background-image:
                        linear-gradient(rgba(255,255,255,.2) 1px, transparent 1px),
                        linear-gradient(90deg, rgba(255,255,255,.2) 1px, transparent 1px);
                    background-size: 24px 24px;
                "
            ></div>

            <div
                class="pointer-events-none absolute inset-x-12 top-0 h-px bg-gradient-to-r
                    from-transparent via-sky-400/40 to-transparent"
            ></div>

            <div class="relative px-4 py-4 sm:px-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="grid size-11 shrink-0 place-items-center rounded-xl border border-sky-500/20
                                bg-sky-500/10 text-sky-400 shadow-inner"
                        >
                            <x-filament::icon
                                icon="heroicon-m-paper-airplane"
                                class="size-6 -rotate-45"
                            />
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <h1 class="truncate text-xl font-bold text-white sm:text-2xl">
                                    {{ $dashboard['title'] ?? 'Panel operacional' }}
                                </h1>

                                <span
                                    class="rounded-md border border-slate-700 bg-slate-800 px-2 py-0.5
                                        font-mono text-[9px] font-semibold uppercase tracking-widest text-slate-400"
                                >
                                    Cockpit
                                </span>
                            </div>

                            <p class="mt-1 truncate text-xs text-slate-400 sm:text-sm">
                                {{ $dashboard['subtitle'] ?? 'Control de operaciones SKY VIP' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        @if ($periodFilterState)
                        <div
                            x-data="{
                                mode: @js($periodFilterState['mode']),
                                values: @js($periodFilterState['values']),
                            }"
                            class="rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <span
                                    class="text-[9px] font-semibold uppercase tracking-widest text-slate-500"
                                >
                                    Período
                                </span>

                                <div
                                    class="inline-flex rounded-md border border-slate-700 bg-slate-950 p-0.5"
                                >
                                    @foreach (['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $period => $label)
                                        <button
                                            type="button"
                                            x-on:click="mode = '{{ $period }}'"
                                            x-bind:class="mode === '{{ $period }}'
                                                ? 'bg-sky-500 text-white shadow-sm'
                                                : 'text-slate-500 hover:text-slate-200'"
                                            class="rounded px-1.5 py-1 text-[9px] font-semibold transition sm:px-2"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-2 space-y-2">
                                <input
                                    x-show="mode === 'day'"
                                    x-model="values.day"
                                    type="date"
                                    aria-label="Seleccionar día"
                                    class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200
                                        [color-scheme:dark] focus:ring-0"
                                />

                                <input
                                    x-cloak
                                    x-show="mode === 'week'"
                                    x-model="values.week"
                                    type="week"
                                    aria-label="Seleccionar semana"
                                    class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200
                                        [color-scheme:dark] focus:ring-0"
                                />

                                <input
                                    x-cloak
                                    x-show="mode === 'month'"
                                    x-model="values.month"
                                    type="month"
                                    aria-label="Seleccionar mes"
                                    class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200
                                        [color-scheme:dark] focus:ring-0"
                                />

                                <button
                                    type="button"
                                    x-on:click="$wire.applyDashboardPeriod(mode, values[mode])"
                                    wire:loading.attr="disabled"
                                    wire:target="applyDashboardPeriod"
                                    class="w-full rounded bg-sky-500 px-2 py-1 text-[9px] font-semibold text-white transition hover:bg-sky-400 disabled:cursor-wait disabled:opacity-60"
                                >
                                    <span wire:loading.remove wire:target="applyDashboardPeriod">Aplicar período</span>
                                    <span wire:loading wire:target="applyDashboardPeriod">Actualizando…</span>
                                </button>
                            </div>
                        </div>
                        @endif

                        <div
                            class="rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2 text-right"
                        >
                            <div
                                class="text-[9px] font-semibold uppercase tracking-widest text-slate-500"
                            >
                                Hora local
                            </div>

                            <div class="mt-0.5 font-mono text-sm font-semibold tabular-nums text-white">
                                {{ now()->timezone('America/Guayaquil')->format('H:i') }}
                                <span class="text-[10px] font-normal text-slate-500">UTC-5</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Barra de estado --}}
            <div
                class="relative flex flex-col gap-2 border-t border-slate-700/80 bg-slate-800/70
                    px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between sm:px-5"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="relative flex size-2.5 shrink-0"
                    >
                        <span
                            class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-40"
                        ></span>

                        <span
                            class="relative inline-flex size-2.5 rounded-full bg-emerald-400"
                        ></span>
                    </span>

                    <span class="text-xs font-medium text-slate-200">
                        {{ $statusLabel }}
                    </span>
                </div>

                <div class="flex items-center gap-1.5 text-[10px] text-slate-500">
                    <x-filament::icon
                        icon="heroicon-m-arrow-path"
                        class="size-3.5"
                    />

                    Actualizado
                    {{ now()->timezone('America/Guayaquil')->format('H:i') }}
                </div>
            </div>
        </header>

        {{-- Panel de instrumentos --}}
        <section
            class="overflow-hidden rounded-2xl border border-slate-700 bg-slate-900 p-3
                shadow-xl shadow-black/20 sm:p-4"
        >
            <div class="mb-2 flex items-center justify-between px-1">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-200">
                        Indicadores operacionales
                    </h2>

                    <p class="mt-0.5 text-[10px] text-slate-500">
                        Resumen financiero y operativo
                    </p>
                </div>

                <div class="flex items-center gap-1.5 text-[10px] text-slate-500">
                    <span class="size-1.5 rounded-full bg-sky-400"></span>
                    Tiempo real
                </div>
            </div>

            <div
                @class([
                    'grid auto-rows-fr gap-3',
                    'grid-cols-1 md:grid-cols-2 xl:grid-cols-4' => count($kpis) === 4,
                    'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3' => count($kpis) !== 4,
                ])
            >
                @forelse ($kpis as $kpi)
                    @php
                        $kpiPercentage = $kpi['percentage']
                            ?? $kpi['progress']
                            ?? null;

                        if (
                            $kpiPercentage === null
                            && isset($kpi['raw_value'], $kpi['max_value'])
                            && is_numeric($kpi['raw_value'])
                            && is_numeric($kpi['max_value'])
                            && (float) $kpi['max_value'] > 0
                        ) {
                            $kpiPercentage = min(
                                100,
                                max(
                                    0,
                                    ((float) $kpi['raw_value'] / (float) $kpi['max_value']) * 100
                                )
                            );
                        }
                    @endphp

                    <x-dashboard.gauge
                        :label="$kpi['label'] ?? 'Indicador'"
                        :value="$kpi['value'] ?? '0'"
                        :unit="$kpi['unit'] ?? null"
                        :min="$kpi['min'] ?? 0"
                        :max="$kpi['max'] ?? 100"
                        :percentage="$kpiPercentage"
                        :tone="$kpi['tone'] ?? 'primary'"
                        :meta="$kpi['meta'] ?? null"
                        :icon="$kpi['icon'] ?? null"
                    />
                @empty
                    <div
                        class="col-span-full grid min-h-48 place-items-center rounded-xl border border-dashed
                            border-slate-700 bg-slate-900/60 p-8 text-center"
                    >
                        <div>
                            <x-filament::icon
                                icon="heroicon-m-chart-bar"
                                class="mx-auto size-8 text-slate-600"
                            />

                            <p class="mt-2 text-sm text-slate-500">
                                No existen indicadores configurados.
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Franja de resumen --}}
        <section
            class="grid overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                shadow-lg shadow-black/20 sm:grid-cols-2 xl:grid-cols-4"
        >
            @foreach ($operationalSummary as $summaryIndex => $item)
                @php
                    $summaryTone = $item['tone'] ?? 'primary';

                    $summaryClasses = match ($summaryTone) {
                        'success' => [
                            'background' => 'bg-emerald-500/10',
                            'border' => 'border-emerald-500/20',
                            'text' => 'text-emerald-400',
                        ],

                        'warning' => [
                            'background' => 'bg-amber-500/10',
                            'border' => 'border-amber-500/20',
                            'text' => 'text-amber-400',
                        ],

                        'danger' => [
                            'background' => 'bg-red-500/10',
                            'border' => 'border-red-500/20',
                            'text' => 'text-red-400',
                        ],

                        default => [
                            'background' => 'bg-sky-500/10',
                            'border' => 'border-sky-500/20',
                            'text' => 'text-sky-400',
                        ],
                    };
                @endphp

                <div
                    class="flex min-w-0 items-center gap-3 border-b border-slate-700 px-4 py-3
                        sm:[&:nth-last-child(-n+2)]:border-b-0
                        sm:[&:nth-child(odd)]:border-r
                        xl:border-b-0
                        xl:border-r
                        xl:last:border-r-0"
                >
                    <div
                        class="grid size-9 shrink-0 place-items-center rounded-lg border
                            {{ $summaryClasses['background'] }}
                            {{ $summaryClasses['border'] }}
                            {{ $summaryClasses['text'] }}"
                    >
                        <x-filament::icon
                            :icon="$item['icon'] ?? 'heroicon-m-information-circle'"
                            class="size-5"
                        />
                    </div>

                    <div class="min-w-0">
                        <div
                            class="truncate text-[9px] font-semibold uppercase tracking-wider text-slate-500"
                            title="{{ $item['label'] ?? '' }}"
                        >
                            {{ $item['label'] ?? 'Indicador' }}
                        </div>

                        <div
                            class="truncate font-mono text-lg font-semibold tabular-nums
                                {{ $summaryClasses['text'] }}"
                            title="{{ $item['value'] ?? '' }}"
                        >
                            {{ $item['value'] ?? '0' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Vuelos y alertas --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            {{-- Próximos vuelos --}}
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70
                        px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-sky-500/20
                                bg-sky-500/10 text-sky-400"
                        >
                            <x-filament::icon
                                icon="heroicon-m-paper-airplane"
                                class="size-4 -rotate-45"
                            />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                Próximos vuelos
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Programación operacional
                            </p>
                        </div>
                    </div>

                    <span
                        class="rounded-full border border-slate-700 bg-slate-900 px-2.5 py-1
                            font-mono text-[10px] font-semibold text-slate-400"
                    >
                        {{ count($upcomingFlights) }}
                    </span>
                </div>

                <div class="cockpit-scrollbar max-h-[430px] space-y-2 overflow-y-auto p-3">
                    @forelse ($upcomingFlights as $flight)
                        @include(
                            'filament.pages.partials.dashboard-flight-row',
                            ['flight' => $flight]
                        )
                    @empty
                        <div class="grid min-h-44 place-items-center px-6 text-center">
                            <div>
                                <x-filament::icon
                                    icon="heroicon-m-calendar-days"
                                    class="mx-auto size-8 text-slate-600"
                                />

                                <p class="mt-2 text-sm text-slate-500">
                                    No existen vuelos próximos.
                                </p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            @if (is_array($fuelConsumption))
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70
                        px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-amber-500/20
                                bg-amber-500/10 text-amber-400"
                        >
                            <x-filament::icon icon="heroicon-m-fire" class="size-4" />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                Consumo de combustible
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Galones consumidos en el período seleccionado
                            </p>
                        </div>
                    </div>

                    <span
                        class="rounded-full border border-amber-500/20 bg-amber-500/10 px-2.5 py-1
                            font-mono text-[10px] font-semibold text-amber-300"
                    >
                        {{ $fuelConsumption['total_gallons'] ?? '0.00' }} gal
                    </span>
                </div>

                @if (!empty($fuelConsumption['items']))
                    <div class="p-3">
                        <div class="overflow-x-auto pb-2">
                            <svg
                                viewBox="0 0 1000 280"
                                preserveAspectRatio="none"
                                role="img"
                                aria-label="Evolución de galones consumidos"
                                class="h-52 min-w-[360px] w-full"
                            >
                                <path d="M 0 250 H 1000" class="stroke-slate-700" stroke-width="2" />
                                <path d="M 0 140 H 1000" class="stroke-slate-800" stroke-width="1" />
                                <path d="M 0 30 H 1000" class="stroke-slate-800" stroke-width="1" />
                                <polyline
                                    points="{{ $fuelConsumption['line_points'] }}"
                                    fill="none"
                                    class="stroke-amber-400"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="7"
                                />
                                @foreach ($fuelConsumption['items'] as $point)
                                    <circle
                                        cx="{{ $point['x'] }}"
                                        cy="{{ $point['y'] }}"
                                        r="10"
                                        class="fill-slate-950 stroke-amber-300"
                                        stroke-width="5"
                                    >
                                        <title>{{ $point['label'] }} · {{ $point['gallons'] }} galones</title>
                                    </circle>
                                @endforeach
                            </svg>
                        </div>

                        <div class="cockpit-scrollbar flex gap-3 overflow-x-auto pt-1">
                            @foreach ($fuelConsumption['items'] as $point)
                                <div class="min-w-20 rounded-md border border-slate-700 bg-slate-950/60 px-2 py-1.5">
                                    <div class="truncate text-[9px] text-slate-500">{{ $point['label'] }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] font-semibold text-amber-300">
                                        {{ $point['gallons'] }} gal
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="grid min-h-44 place-items-center px-6 text-center">
                        <div>
                            <x-filament::icon icon="heroicon-m-beaker" class="mx-auto size-8 text-slate-600" />
                            <p class="mt-2 text-sm font-medium text-slate-300">Sin consumo registrado</p>
                            <p class="mt-1 text-xs text-slate-500">
                                No existen parámetros de combustible válidos en este período.
                            </p>
                        </div>
                    </div>
                @endif
            </section>
            @else
            {{-- Alertas críticas --}}
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70
                        px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-red-500/20
                                bg-red-500/10 text-red-400"
                        >
                            <x-filament::icon
                                icon="heroicon-m-exclamation-triangle"
                                class="size-4"
                            />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                Alertas críticas
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Eventos que requieren atención
                            </p>
                        </div>
                    </div>

                    @can(\App\Enums\Access\PermissionName::ViewAlerts->value)
                        <a
                            href="{{ \App\Filament\Pages\AlertsHub::getUrl(
                                panel: 'admin',
                                isAbsolute: false
                            ) }}"
                            class="text-[10px] font-semibold text-sky-400 transition hover:text-sky-300"
                        >
                            Ver todas
                        </a>
                    @endcan
                </div>

                <div class="cockpit-scrollbar max-h-[430px] space-y-2 overflow-y-auto p-3">
                    @forelse ($alerts as $alert)
                        @php
                            $alertTone = $alert['tone'] ?? 'primary';

                            $alertConfiguration = match ($alertTone) {
                                'danger' => [
                                    'icon' => 'heroicon-m-exclamation-triangle',
                                    'border' => 'border-red-500/20',
                                    'background' => 'bg-red-500/5',
                                    'iconText' => 'text-red-400',
                                    'badge' => 'border-red-500/20 bg-red-500/10 text-red-300',
                                ],

                                'warning' => [
                                    'icon' => 'heroicon-m-exclamation-triangle',
                                    'border' => 'border-amber-500/20',
                                    'background' => 'bg-amber-500/5',
                                    'iconText' => 'text-amber-400',
                                    'badge' => 'border-amber-500/20 bg-amber-500/10 text-amber-300',
                                ],

                                default => [
                                    'icon' => 'heroicon-m-information-circle',
                                    'border' => 'border-sky-500/20',
                                    'background' => 'bg-sky-500/5',
                                    'iconText' => 'text-sky-400',
                                    'badge' => 'border-sky-500/20 bg-sky-500/10 text-sky-300',
                                ],
                            };
                        @endphp

                        <article
                            class="flex items-start gap-3 rounded-lg border p-3 transition
                                hover:border-slate-600
                                {{ $alertConfiguration['border'] }}
                                {{ $alertConfiguration['background'] }}"
                        >
                            <div
                                class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-slate-950/50
                                    {{ $alertConfiguration['iconText'] }}"
                            >
                                <x-filament::icon
                                    :icon="$alertConfiguration['icon']"
                                    class="size-5"
                                />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div
                                    class="text-sm font-medium leading-5 text-slate-100"
                                    title="{{ $alert['title'] ?? '' }}"
                                >
                                    {{ $alert['title'] ?? 'Alerta operacional' }}
                                </div>

                                @if (!empty($alert['message']))
                                    <p class="mt-1 text-xs leading-4 text-slate-400">
                                        {{ $alert['message'] }}
                                    </p>
                                @endif

                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    @if (!empty($alert['context']))
                                        <span
                                            class="inline-flex items-center gap-1 text-[10px] text-slate-500"
                                        >
                                            <x-filament::icon
                                                icon="heroicon-m-information-circle"
                                                class="size-3"
                                            />

                                            {{ $alert['context'] }}
                                        </span>
                                    @endif

                                    @if (!empty($alert['date']))
                                        <span
                                            class="inline-flex items-center gap-1 text-[10px] text-slate-500"
                                        >
                                            <x-filament::icon
                                                icon="heroicon-m-clock"
                                                class="size-3"
                                            />

                                            {{ $alert['date'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span
                                class="shrink-0 rounded-full border px-2 py-1 text-[9px] font-bold
                                    uppercase tracking-wide
                                    {{ $alertConfiguration['badge'] }}"
                            >
                                {{ $alert['severity'] ?? 'Info' }}
                            </span>
                        </article>
                    @empty
                        <div class="grid min-h-44 place-items-center px-6 text-center">
                            <div>
                                <x-filament::icon
                                    icon="heroicon-m-check-circle"
                                    class="mx-auto size-9 text-emerald-400"
                                />

                                <p class="mt-2 text-sm font-medium text-slate-300">
                                    Operación sin alertas
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    No existen eventos pendientes.
                                </p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>
            @endif

            @if (is_array($flightVariations))
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70
                        px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-violet-500/20
                                bg-violet-500/10 text-violet-300"
                        >
                            <x-filament::icon icon="heroicon-m-arrows-up-down" class="size-4" />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                Variación por vuelo
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Costo real menos costo estimado · línea central: USD 0.00
                            </p>
                        </div>
                    </div>

                    <span class="font-mono text-[10px] text-slate-500">
                        ± {{ $flightVariations['maximum'] ?? 'USD 0.00' }}
                    </span>
                </div>

                @if (!empty($flightVariations['items']))
                    <div class="p-3">
                        <div class="overflow-x-auto pb-2">
                            <svg
                                viewBox="0 0 1000 280"
                                preserveAspectRatio="none"
                                role="img"
                                aria-label="Variación de costo por vuelo"
                                class="h-52 min-w-[360px] w-full"
                            >
                                <path d="M 0 40 H 1000" class="stroke-slate-800" stroke-width="1" />
                                <path d="M 0 140 H 1000" class="stroke-slate-500" stroke-dasharray="12 10" stroke-width="2" />
                                <path d="M 0 240 H 1000" class="stroke-slate-800" stroke-width="1" />
                                <polyline
                                    points="{{ $flightVariations['line_points'] }}"
                                    fill="none"
                                    class="stroke-violet-300"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="6"
                                />
                                @foreach ($flightVariations['items'] as $point)
                                    <circle
                                        cx="{{ $point['x'] }}"
                                        cy="{{ $point['y'] }}"
                                        r="10"
                                        class="fill-slate-950 {{ $point['tone'] === 'danger' ? 'stroke-red-400' : ($point['tone'] === 'success' ? 'stroke-emerald-400' : 'stroke-slate-400') }}"
                                        stroke-width="5"
                                    >
                                        <title>{{ $point['label'] }} · {{ $point['variation'] }} · {{ $point['status'] }}</title>
                                    </circle>
                                @endforeach
                            </svg>
                        </div>

                        <div class="cockpit-scrollbar flex gap-3 overflow-x-auto pt-1">
                            @foreach ($flightVariations['items'] as $point)
                                <div class="min-w-28 rounded-md border border-slate-700 bg-slate-950/60 px-2 py-1.5">
                                    <div class="truncate text-[9px] text-slate-500">{{ $point['label'] }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] font-semibold {{ $point['tone'] === 'danger' ? 'text-red-300' : ($point['tone'] === 'success' ? 'text-emerald-300' : 'text-slate-300') }}">
                                        {{ $point['variation'] }}
                                    </div>
                                    <div class="mt-0.5 text-[9px] text-slate-500">{{ $point['status'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="grid min-h-44 place-items-center px-6 text-center">
                        <div>
                            <x-filament::icon icon="heroicon-m-chart-bar-square" class="mx-auto size-8 text-slate-600" />
                            <p class="mt-2 text-sm font-medium text-slate-300">Sin variaciones comparables</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Se requiere un costo estimado y un vuelo cerrado en el período.
                            </p>
                        </div>
                    </div>
                @endif
            </section>
            @endif
        </div>

        {{-- Flota y panel analítico --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            {{-- Resumen de flota --}}
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20 xl:col-span-5"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70
                        px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-emerald-500/20
                                bg-emerald-500/10 text-emerald-400"
                        >
                            <x-filament::icon
                                icon="heroicon-m-rocket-launch"
                                class="size-4"
                            />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                Resumen de flota
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Estado de las aeronaves
                            </p>
                        </div>
                    </div>

                    <span class="text-[10px] font-medium text-slate-500">
                        {{ $fleetTotal }} aeronaves
                    </span>
                </div>

                <div class="p-4">
                    <div class="grid items-center gap-5 sm:grid-cols-[11rem_minmax(0,1fr)]">
                        {{-- Donut --}}
                        <div class="flex justify-center">
                            <div
                                class="relative grid size-40 place-items-center rounded-full shadow-lg shadow-black/30"
                                style="background: conic-gradient({{ $donutGradient }});"
                            >
                                <div
                                    class="grid size-28 place-items-center rounded-full border border-slate-700
                                        bg-slate-950 text-center shadow-inner"
                                >
                                    <div>
                                        <div class="font-mono text-3xl font-bold tabular-nums text-white">
                                            {{ $fleetTotal }}
                                        </div>

                                        <div
                                            class="mt-0.5 text-[9px] font-semibold uppercase tracking-wider
                                                text-slate-500"
                                        >
                                            Aeronaves
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Leyenda --}}
                        <div class="space-y-2">
                            @forelse ($fleet['donut'] ?? [] as $segment)
                                @php
                                    $segmentTone = $segment['tone'] ?? 'primary';

                                    $segmentColor = match ($segmentTone) {
                                        'success' => 'bg-emerald-400',
                                        'warning' => 'bg-amber-400',
                                        'danger' => 'bg-red-400',
                                        default => 'bg-sky-400',
                                    };
                                @endphp

                                <div
                                    class="flex items-center justify-between gap-3 rounded-lg
                                        border border-slate-700/70 bg-slate-800/50 px-3 py-2"
                                >
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="size-2.5 shrink-0 rounded-full {{ $segmentColor }}"></span>

                                        <span
                                            class="truncate text-xs text-slate-400"
                                            title="{{ $segment['label'] ?? '' }}"
                                        >
                                            {{ $segment['label'] ?? 'Estado' }}
                                        </span>
                                    </div>

                                    <span class="font-mono text-xs font-semibold text-slate-200">
                                        {{ $segment['value'] ?? 0 }}
                                    </span>
                                </div>
                            @empty
                                <div
                                    class="rounded-lg border border-dashed border-slate-700 p-4
                                        text-center text-xs text-slate-500"
                                >
                                    Sin distribución de flota.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-3 gap-2">
                        <div
                            class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center"
                        >
                            <div
                                class="text-[8px] font-semibold uppercase tracking-wide text-slate-500"
                            >
                                Disponibilidad
                            </div>

                            <div class="mt-1 font-mono text-lg font-semibold text-emerald-400">
                                {{ $fleetAvailability }}%
                            </div>
                        </div>

                        <div
                            class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center"
                        >
                            <div
                                class="text-[8px] font-semibold uppercase tracking-wide text-slate-500"
                            >
                                Disponibles
                            </div>

                            <div class="mt-1 font-mono text-lg font-semibold text-sky-400">
                                {{ $fleetAvailable }}
                            </div>
                        </div>

                        <div
                            class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center"
                        >
                            <div
                                class="text-[8px] font-semibold uppercase tracking-wide text-slate-500"
                            >
                                No disponibles
                            </div>

                            <div class="mt-1 font-mono text-lg font-semibold text-amber-400">
                                {{ $fleetUnavailable }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Panel principal / gráfico --}}
            <section
                class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900
                    shadow-lg shadow-black/20 xl:col-span-7"
            >
                <div
                    class="flex flex-col gap-3 border-b border-slate-700 bg-slate-800/70
                        px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid size-8 place-items-center rounded-lg border border-sky-500/20
                                bg-sky-500/10 text-sky-400"
                        >
                            <x-filament::icon
                                icon="heroicon-m-chart-bar"
                                class="size-4"
                            />
                        </div>

                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">
                                {{ $primary['title'] ?? 'Análisis operacional' }}
                            </h2>

                            <p class="mt-0.5 text-[9px] text-slate-500">
                                Evolución del período seleccionado
                            </p>
                        </div>
                    </div>

                    @if (($primary['type'] ?? null) === 'trend' && $periodFilterState)
                        <span class="rounded-md border border-slate-700 bg-slate-950 px-2 py-1 font-mono text-[10px] text-slate-400">
                            {{ $periodFilterState['label'] }}
                        </span>
                    @endif
                </div>

                <div class="p-4">
                    @if (($primary['type'] ?? null) === 'trend')
                        @php
                            $trendDaysData = $primary['trend']['days'] ?? [];
                        @endphp

                        @if (count($trendDaysData) > 0)
                            <div
                                class="cockpit-scrollbar overflow-x-auto pb-2"
                            >
                                <div
                                    class="flex min-w-max items-end gap-3"
                                    style="min-height: 255px;"
                                >
                                    @foreach ($trendDaysData as $day)
                                        @php
                                            $revenueHeight = max(
                                                2,
                                                min(100, (float) ($day['revenue_height'] ?? 0))
                                            );

                                            $costHeight = max(
                                                2,
                                                min(100, (float) ($day['cost_height'] ?? 0))
                                            );

                                            $marginPositive = ($day['margin_cents'] ?? 0) >= 0;
                                        @endphp

                                        <div
                                            class="flex w-14 shrink-0 flex-col items-center justify-end gap-2"
                                        >
                                            <div
                                                class="flex h-44 w-full items-end justify-center gap-1.5
                                                    border-b border-slate-700"
                                            >
                                                <div
                                                    title="Ingresos: {{ $day['revenue'] ?? 0 }}"
                                                    class="w-4 rounded-t-sm bg-gradient-to-t
                                                        from-sky-600 to-sky-400 shadow-sm shadow-sky-500/20
                                                        transition hover:brightness-110"
                                                    style="height: {{ $revenueHeight }}%;"
                                                ></div>

                                                <div
                                                    title="Costos: {{ $day['costs'] ?? 0 }}"
                                                    class="w-4 rounded-t-sm bg-gradient-to-t
                                                        from-orange-600 to-orange-400 shadow-sm
                                                        shadow-orange-500/20 transition hover:brightness-110"
                                                    style="height: {{ $costHeight }}%;"
                                                ></div>
                                            </div>

                                            <div
                                                class="h-1.5 w-9 rounded-full
                                                    {{ $marginPositive ? 'bg-emerald-400' : 'bg-red-400' }}"
                                                style="opacity: {{ $day['margin_opacity'] ?? 1 }};"
                                                title="Margen"
                                            ></div>

                                            <div
                                                class="w-full truncate text-center font-mono
                                                    text-[9px] text-slate-500"
                                                title="{{ $day['label'] ?? '' }}"
                                            >
                                                {{ $day['label'] ?? '' }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div
                                class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2
                                    border-t border-slate-700 pt-3"
                            >
                                <span
                                    class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"
                                >
                                    <span class="size-2.5 rounded-sm bg-sky-400"></span>
                                    Ingresos
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"
                                >
                                    <span class="size-2.5 rounded-sm bg-orange-400"></span>
                                    Costos
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"
                                >
                                    <span class="size-2.5 rounded-full bg-emerald-400"></span>
                                    Margen positivo
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"
                                >
                                    <span class="size-2.5 rounded-full bg-red-400"></span>
                                    Margen negativo
                                </span>
                            </div>
                        @else
                            <div class="grid min-h-64 place-items-center text-center">
                                <div>
                                    <x-filament::icon
                                        icon="heroicon-m-chart-bar"
                                        class="mx-auto size-8 text-slate-600"
                                    />

                                    <p class="mt-2 text-sm text-slate-500">
                                        No existen datos para el período.
                                    </p>
                                </div>
                            </div>
                        @endif
                    @elseif (($primary['type'] ?? null) === 'maintenance')
                        <div class="cockpit-scrollbar max-h-[330px] space-y-2 overflow-y-auto">
                            @forelse ($primary['items'] ?? [] as $event)
                                <article
                                    class="grid grid-cols-1 gap-3 rounded-lg border border-slate-700
                                        bg-slate-800/60 p-3 transition hover:border-slate-600
                                        md:grid-cols-[minmax(0,1fr)_8rem_8rem] md:items-center"
                                >
                                    <div class="min-w-0">
                                        <div
                                            class="truncate text-sm font-medium text-slate-100"
                                            title="{{ $event['title'] ?? '' }}"
                                        >
                                            {{ $event['title'] ?? 'Mantenimiento' }}
                                        </div>

                                        <div class="mt-1 truncate text-xs text-slate-500">
                                            {{ $event['aircraft'] ?? 'Sin aeronave' }}

                                            @if (!empty($event['counters']))
                                                · {{ $event['counters'] }}
                                            @endif
                                        </div>
                                    </div>

                                    <span
                                        class="w-fit rounded-full border px-2.5 py-1 text-[10px] font-semibold
                                            {{ ($event['status_tone'] ?? null) === 'danger'
                                                ? 'border-red-500/20 bg-red-500/10 text-red-300'
                                                : 'border-amber-500/20 bg-amber-500/10 text-amber-300' }}"
                                    >
                                        {{ $event['status'] ?? 'Pendiente' }}
                                    </span>

                                    <div class="text-xs text-slate-500 md:text-right">
                                        {{ $event['due'] ?? '' }}
                                    </div>
                                </article>
                            @empty
                                <div class="grid min-h-64 place-items-center text-center">
                                    <p class="text-sm text-slate-500">
                                        Sin eventos de mantenimiento.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    @elseif (!empty($primary['items']))
                        <div class="cockpit-scrollbar max-h-[330px] space-y-2 overflow-y-auto">
                            @foreach ($primary['items'] as $flight)
                                @include(
                                    'filament.pages.partials.dashboard-flight-row',
                                    ['flight' => $flight]
                                )
                            @endforeach
                        </div>
                    @else
                        <div class="grid min-h-64 place-items-center text-center">
                            <div>
                                <x-filament::icon
                                    icon="heroicon-m-information-circle"
                                    class="mx-auto size-8 text-slate-600"
                                />

                                <p class="mt-2 text-sm text-slate-500">
                                    No existe información para este panel.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Accesos rápidos opcionales --}}
        @if (count($quickActions) > 0)
            <section class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($quickActions as $action)
                    <a
                        href="{{ $action['url'] ?? '#' }}"
                        class="group flex items-center gap-3 rounded-xl border border-slate-700
                            bg-slate-900 px-4 py-3 shadow-lg shadow-black/10 transition
                            hover:border-sky-500/40 hover:bg-slate-800"
                    >
                        <div
                            class="grid size-9 shrink-0 place-items-center rounded-lg border border-slate-700
                                bg-slate-950 text-slate-400 transition
                                group-hover:border-sky-500/20 group-hover:text-sky-400"
                        >
                            <x-filament::icon
                                :icon="$action['icon'] ?? 'heroicon-m-arrow-top-right-on-square'"
                                class="size-5"
                            />
                        </div>

                        <div class="min-w-0">
                            <div
                                class="truncate text-sm font-medium text-slate-200"
                                title="{{ $action['label'] ?? '' }}"
                            >
                                {{ $action['label'] ?? 'Acceso rápido' }}
                            </div>

                            @if (!empty($action['meta']))
                                <div
                                    class="mt-0.5 truncate text-[10px] text-slate-500"
                                    title="{{ $action['meta'] }}"
                                >
                                    {{ $action['meta'] }}
                                </div>
                            @endif
                        </div>

                        <x-filament::icon
                            icon="heroicon-m-chevron-right"
                            class="ml-auto size-4 shrink-0 text-slate-600 transition
                                group-hover:translate-x-0.5 group-hover:text-sky-400"
                        />
                    </a>
                @endforeach
            </section>
        @endif
    </div>
</div>

<style>
    .cockpit-dashboard {
        color-scheme: dark;
    }

    .cockpit-dashboard .cockpit-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: rgb(71 85 105) transparent;
    }

    .cockpit-dashboard .cockpit-scrollbar::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    .cockpit-dashboard .cockpit-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }

    .cockpit-dashboard .cockpit-scrollbar::-webkit-scrollbar-thumb {
        border-radius: 9999px;
        background: rgb(71 85 105);
    }

    .cockpit-dashboard .cockpit-scrollbar::-webkit-scrollbar-thumb:hover {
        background: rgb(100 116 139);
    }
</style>
