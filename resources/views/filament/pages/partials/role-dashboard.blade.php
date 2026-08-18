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
    $fleetAvailability = $fleetTotal > 0 ? round(($fleetAvailable / $fleetTotal) * 100) : 0;

    $operationalSummary = $dashboard['operational_summary'] ?? [
        ['label' => 'Próximos vuelos', 'value' => count($upcomingFlights), 'icon' => 'heroicon-m-paper-airplane', 'tone' => 'primary'],
        ['label' => 'Alertas activas', 'value' => count($alerts), 'icon' => 'heroicon-m-exclamation-triangle', 'tone' => count($alerts) > 0 ? 'warning' : 'success'],
        ['label' => 'Aeronaves disponibles', 'value' => "{$fleetAvailable} / {$fleetTotal}", 'icon' => 'heroicon-m-rocket-launch', 'tone' => 'success'],
        ['label' => 'Disponibilidad', 'value' => "{$fleetAvailability}%", 'icon' => 'heroicon-m-chart-pie', 'tone' => $fleetAvailability >= 70 ? 'success' : 'warning'],
    ];

    $quickActions = $dashboard['quick_actions'] ?? [];
    $fuelConsumption = $dashboard['fuel_consumption'] ?? null;
    $flightVariations = $dashboard['flight_variations'] ?? null;
    $flightVariationAircraft = $dashboard['flight_variation_aircraft'] ?? [];
    $selectedFlightVariation = collect(is_array($flightVariations) ? ($flightVariations['items'] ?? []) : [])
        ->first(fn (array $point): bool => $point['flight_id'] === $this->flightVariationFlightId);

    $periodFilter = $dashboard['period_filter'] ?? [];
    $periodFilterState = ($periodFilter['enabled'] ?? false) ? $this->dashboardPeriodFilter() : null;

    $donutGradient = $fleet['donut_gradient'] ?? '#334155 0% 100%';
@endphp

<div class="mx-auto w-full min-w-0 max-w-[1680px]">
    <div class="cockpit-dashboard w-full min-w-0 space-y-3 overflow-hidden rounded-xl border border-slate-800 bg-slate-950 p-2 shadow-2xl shadow-black/30 sm:space-y-4 sm:rounded-2xl sm:p-4 lg:p-5">

        {{-- ========== ENCABEZADO ========== --}}
        <header class="relative overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20">
            <div class="pointer-events-none absolute inset-0 opacity-[0.04]" style="background-image: linear-gradient(rgba(255,255,255,.2) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.2) 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="pointer-events-none absolute inset-x-12 top-0 h-px bg-gradient-to-r from-transparent via-sky-400/40 to-transparent"></div>

            <div class="relative px-3 py-3 sm:px-5 sm:py-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    {{-- Marca --}}
                    <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                        <div class="grid size-10 shrink-0 place-items-center rounded-xl border border-sky-500/20 bg-sky-500/10 text-sky-400 shadow-inner sm:size-11">
                            <x-filament::icon icon="heroicon-m-paper-airplane" class="size-5 -rotate-45 sm:size-6" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <h1 class="text-lg font-bold leading-tight text-white sm:truncate sm:text-2xl">{{ $dashboard['title'] ?? 'Panel operacional' }}</h1>
                                <span class="rounded-md border border-slate-700 bg-slate-800 px-2 py-0.5 font-mono text-[9px] font-semibold uppercase tracking-widest text-slate-400">Cockpit</span>
                            </div>
                            <p class="mt-1 text-[11px] leading-4 text-slate-400 sm:truncate sm:text-sm">{{ $dashboard['subtitle'] ?? 'Control de operaciones SKY VIP' }}</p>
                        </div>
                    </div>

                    {{-- Controles de período y reloj --}}
                    <div class="w-full min-w-0 lg:w-auto">
                        @if ($periodFilterState)
                            <div
                                wire:key="dashboard-period-{{ $periodFilterState['mode'] }}-{{ $periodFilterState['value'] }}"
                                x-data="{
                                    mode: @js($periodFilterState['mode']),
                                    values: @js($periodFilterState['values']),
                                    weekDate(value) {
                                        const [year, week] = value.match(/^(\d{4})-W(\d{2})$/).slice(1).map(Number)
                                        const date = new Date(Date.UTC(year, 0, 4))
                                        const day = date.getUTCDay() || 7

                                        date.setUTCDate(date.getUTCDate() - day + 1 + ((week - 1) * 7))

                                        return date.toISOString().slice(0, 10)
                                    },
                                    isoWeek(value) {
                                        const date = new Date(`${value}T00:00:00`)
                                        const day = date.getDay() || 7

                                        date.setDate(date.getDate() + 4 - day)

                                        const yearStart = new Date(date.getFullYear(), 0, 1)
                                        const week = Math.ceil((((date - yearStart) / 86400000) + 1) / 7)

                                        return `${date.getFullYear()}-W${String(week).padStart(2, '0')}`
                                    },
                                    apply(mode, value) {
                                        if (mode === @js($periodFilterState['mode']) && value === @js($periodFilterState['value'])) {
                                            return
                                        }

                                        this.mode = mode
                                        this.$wire.applyDashboardPeriod(mode, value)
                                    },
                                }"
                                class="min-w-0 rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2"
                            >
                                <div class="flex items-center justify-between gap-2 sm:gap-4">
                                    <span class="text-[9px] font-semibold uppercase tracking-widest text-slate-500">Período</span>
                                    <div class="inline-flex rounded-md border border-slate-700 bg-slate-950 p-0.5">
                                        @foreach (['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $period => $label)
                                            <button type="button" x-on:click="apply('{{ $period }}', values['{{ $period }}'])" x-bind:class="mode === '{{ $period }}' ? 'bg-sky-500 text-white shadow-sm' : 'text-slate-500 hover:text-slate-200'" class="rounded px-1.5 py-1 text-[9px] font-semibold transition sm:px-2">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="mt-2 space-y-2">
                                    <input x-show="mode === 'day'" x-model="values.day" x-on:change="apply('day', $event.target.value)" type="date" aria-label="Seleccionar día" class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200 [color-scheme:dark] focus:ring-0" />
                                    <input x-cloak x-show="mode === 'week'" x-bind:value="weekDate(values.week)" x-on:change="apply('week', isoWeek($event.target.value))" type="date" aria-label="Seleccionar fecha de la semana" class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200 [color-scheme:dark] focus:ring-0" />
                                    <input x-cloak x-show="mode === 'month'" x-model="values.month" x-on:change="apply('month', $event.target.value)" type="month" aria-label="Seleccionar mes" class="w-full border-0 bg-transparent p-0 text-xs font-medium text-slate-200 [color-scheme:dark] focus:ring-0" />
                                    <p class="text-[10px] font-medium tabular-nums text-slate-300">{{ $periodFilterState['label'] }}</p>
                                    <span wire:loading wire:target="applyDashboardPeriod" class="block text-[9px] font-medium text-sky-300">Actualizando…</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </header>

        {{-- ========== INDICADORES (GAUGES) ========== --}}
        <section class="min-w-0 overflow-hidden rounded-xl border border-slate-700 bg-slate-900 p-2.5 shadow-xl shadow-black/20 sm:rounded-2xl sm:p-4">
            <div class="mb-3 flex min-w-0 items-start justify-between gap-3 px-1 sm:items-center">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-200">Indicadores operacionales</h2>
                    <p class="mt-0.5 text-[10px] text-slate-500">Resumen financiero y operativo</p>
                </div>
                <div class="hidden shrink-0 items-center gap-1.5 text-[10px] text-slate-500 sm:flex">
                    <span class="size-1.5 rounded-full bg-sky-400"></span>Tiempo real
                </div>
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-2.5 sm:gap-3 md:grid-cols-2 xl:grid-cols-4">
                @forelse ($kpis as $kpi)
                    @php
                        // Calculamos el porcentaje a partir del valor actual y un objetivo (max_value o meta)
                        $percentage = $kpi['percentage'] ?? $kpi['progress'] ?? null;
                        if ($percentage === null && isset($kpi['raw_value'], $kpi['max_value']) && is_numeric($kpi['raw_value']) && is_numeric($kpi['max_value']) && (float) $kpi['max_value'] > 0) {
                            $percentage = min(100, max(0, ((float) $kpi['raw_value'] / (float) $kpi['max_value']) * 100));
                        }
                        // Si no hay max_value, usamos un porcentaje fijo para mostrar el valor actual (ej. 75% de un objetivo implícito)
                        if ($percentage === null) {
                            $percentage = 75; // valor por defecto para visualización, idealmente se pasa desde el controlador
                        }
                    @endphp
                    <x-dashboard.gauge
                        :label="$kpi['label'] ?? 'Indicador'"
                        :value="$kpi['value'] ?? '0'"
                        :unit="$kpi['unit'] ?? null"
                        :min="$kpi['min'] ?? 0"
                        :max="$kpi['max'] ?? 100"
                        :percentage="$percentage"
                        :tone="$kpi['tone'] ?? 'primary'"
                        :meta="$kpi['meta'] ?? null"
                        :icon="$kpi['icon'] ?? null"
                        :target="$kpi['target'] ?? null"
                    />
                @empty
                    <div class="col-span-full grid min-h-48 place-items-center rounded-xl border border-dashed border-slate-700 bg-slate-900/60 p-8 text-center">
                        <div>
                            <x-filament::icon icon="heroicon-m-chart-bar" class="mx-auto size-8 text-slate-600" />
                            <p class="mt-2 text-sm text-slate-500">No existen indicadores configurados.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- ========== RESUMEN OPERATIVO (4 cajas) ========== --}}
        <section class="grid overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($operationalSummary as $item)
                @php
                    $tone = $item['tone'] ?? 'primary';
                    $classes = match ($tone) {
                        'success' => ['bg-emerald-500/10', 'border-emerald-500/20', 'text-emerald-400'],
                        'warning' => ['bg-amber-500/10', 'border-amber-500/20', 'text-amber-400'],
                        'danger'  => ['bg-red-500/10', 'border-red-500/20', 'text-red-400'],
                        default   => ['bg-sky-500/10', 'border-sky-500/20', 'text-sky-400'],
                    };
                @endphp
                <div class="flex min-w-0 items-center gap-3 border-b border-slate-700 px-4 py-3 sm:[&:nth-last-child(-n+2)]:border-b-0 sm:[&:nth-child(odd)]:border-r xl:border-b-0 xl:border-r xl:last:border-r-0">
                    <div class="grid size-9 shrink-0 place-items-center rounded-lg border {{ $classes[0] }} {{ $classes[1] }} {{ $classes[2] }}">
                        <x-filament::icon :icon="$item['icon'] ?? 'heroicon-m-information-circle'" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-[9px] font-semibold uppercase tracking-wider text-slate-500" title="{{ $item['label'] ?? '' }}">{{ $item['label'] ?? 'Indicador' }}</div>
                        <div class="truncate font-mono text-lg font-semibold tabular-nums {{ $classes[2] }}" title="{{ $item['value'] ?? '' }}">{{ $item['value'] ?? '0' }}</div>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- ========== VUELOS Y ALERTAS / CONSUMO ========== --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            {{-- Próximos vuelos --}}
            <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20">
                <div class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <div class="grid size-8 place-items-center rounded-lg border border-sky-500/20 bg-sky-500/10 text-sky-400">
                            <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4 -rotate-45" />
                        </div>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">Próximos vuelos</h2>
                            <p class="mt-0.5 text-[9px] text-slate-500">Programación operacional</p>
                        </div>
                    </div>
                    <span class="rounded-full border border-slate-700 bg-slate-900 px-2.5 py-1 font-mono text-[10px] font-semibold text-slate-400">{{ count($upcomingFlights) }}</span>
                </div>
                <div class="cockpit-scrollbar max-h-[430px] space-y-2 overflow-y-auto p-3">
                    @forelse ($upcomingFlights as $flight)
                        @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                    @empty
                        <div class="grid min-h-44 place-items-center px-6 text-center">
                            <div>
                                <x-filament::icon icon="heroicon-m-calendar-days" class="mx-auto size-8 text-slate-600" />
                                <p class="mt-2 text-sm text-slate-500">No existen vuelos próximos.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Consumo de combustible O Alertas (según disponibilidad) --}}
            @if (is_array($fuelConsumption))
                <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20">
                    <div class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70 px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="grid size-8 place-items-center rounded-lg border border-amber-500/20 bg-amber-500/10 text-amber-400">
                                <x-filament::icon icon="heroicon-m-fire" class="size-4" />
                            </div>
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">Consumo de combustible</h2>
                                <p class="mt-0.5 text-[9px] text-slate-500">Galones consumidos en el período</p>
                            </div>
                        </div>
                        <span class="rounded-full border border-amber-500/20 bg-amber-500/10 px-2.5 py-1 font-mono text-[10px] font-semibold text-amber-300">{{ $fuelConsumption['total_gallons'] ?? '0.00' }} gal</span>
                    </div>
                    @if (!empty($fuelConsumption['items']))
                        <div class="p-3">
                            <div class="overflow-x-auto pb-2">
                                <svg viewBox="0 0 1000 280" preserveAspectRatio="none" role="img" aria-label="Evolución de galones consumidos" class="h-52 min-w-[360px] w-full">
                                    <path d="M 0 250 H 1000" class="stroke-slate-700" stroke-width="2" />
                                    <path d="M 0 140 H 1000" class="stroke-slate-800" stroke-width="1" />
                                    <path d="M 0 30 H 1000" class="stroke-slate-800" stroke-width="1" />
                                    <polyline points="{{ $fuelConsumption['line_points'] }}" fill="none" class="stroke-amber-400" stroke-linecap="round" stroke-linejoin="round" stroke-width="7" />
                                    @foreach ($fuelConsumption['items'] as $point)
                                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="10" class="fill-slate-950 stroke-amber-300" stroke-width="5">
                                            <title>{{ $point['label'] }} · {{ $point['gallons'] }} galones</title>
                                        </circle>
                                    @endforeach
                                </svg>
                            </div>
                            <div class="cockpit-scrollbar flex gap-3 overflow-x-auto pt-1">
                                @foreach ($fuelConsumption['items'] as $point)
                                    <div class="min-w-20 rounded-md border border-slate-700 bg-slate-950/60 px-2 py-1.5">
                                        <div class="truncate text-[9px] text-slate-500">{{ $point['label'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] font-semibold text-amber-300">{{ $point['gallons'] }} gal</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="grid min-h-44 place-items-center px-6 text-center">
                            <div>
                                <x-filament::icon icon="heroicon-m-beaker" class="mx-auto size-8 text-slate-600" />
                                <p class="mt-2 text-sm font-medium text-slate-300">Sin consumo registrado</p>
                                <p class="mt-1 text-xs text-slate-500">No existen parámetros de combustible válidos en este período.</p>
                            </div>
                        </div>
                    @endif
                </section>
            @else
                {{-- Alertas críticas --}}
                <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20">
                    <div class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70 px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="grid size-8 place-items-center rounded-lg border border-red-500/20 bg-red-500/10 text-red-400">
                                <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-4" />
                            </div>
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">Alertas críticas</h2>
                                <p class="mt-0.5 text-[9px] text-slate-500">Eventos que requieren atención</p>
                            </div>
                        </div>
                        @can(\App\Enums\Access\PermissionName::ViewAlerts->value)
                            <a href="{{ \App\Filament\Pages\AlertsHub::getUrl(panel: 'admin', isAbsolute: false) }}" class="text-[10px] font-semibold text-sky-400 transition hover:text-sky-300">Ver todas</a>
                        @endcan
                    </div>
                    <div class="cockpit-scrollbar max-h-[430px] space-y-2 overflow-y-auto p-3">
                        @forelse ($alerts as $alert)
                            @php
                                $tone = $alert['tone'] ?? 'primary';
                                $cfg = match ($tone) {
                                    'danger'  => ['icon' => 'heroicon-m-exclamation-triangle', 'border' => 'border-red-500/20', 'bg' => 'bg-red-500/5', 'iconText' => 'text-red-400', 'badge' => 'border-red-500/20 bg-red-500/10 text-red-300'],
                                    'warning' => ['icon' => 'heroicon-m-exclamation-triangle', 'border' => 'border-amber-500/20', 'bg' => 'bg-amber-500/5', 'iconText' => 'text-amber-400', 'badge' => 'border-amber-500/20 bg-amber-500/10 text-amber-300'],
                                    default   => ['icon' => 'heroicon-m-information-circle', 'border' => 'border-sky-500/20', 'bg' => 'bg-sky-500/5', 'iconText' => 'text-sky-400', 'badge' => 'border-sky-500/20 bg-sky-500/10 text-sky-300'],
                                };
                            @endphp
                            <article class="flex items-start gap-3 rounded-lg border p-3 transition hover:border-slate-600 {{ $cfg['border'] }} {{ $cfg['bg'] }}">
                                <div class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-slate-950/50 {{ $cfg['iconText'] }}">
                                    <x-filament::icon :icon="$cfg['icon']" class="size-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-medium leading-5 text-slate-100" title="{{ $alert['title'] ?? '' }}">{{ $alert['title'] ?? 'Alerta operacional' }}</div>
                                    @if (!empty($alert['message']))
                                        <p class="mt-1 text-xs leading-4 text-slate-400">{{ $alert['message'] }}</p>
                                    @endif
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                                        @if (!empty($alert['context']))
                                            <span class="inline-flex items-center gap-1 text-[10px] text-slate-500"><x-filament::icon icon="heroicon-m-information-circle" class="size-3" /> {{ $alert['context'] }}</span>
                                        @endif
                                        @if (!empty($alert['date']))
                                            <span class="inline-flex items-center gap-1 text-[10px] text-slate-500"><x-filament::icon icon="heroicon-m-clock" class="size-3" /> {{ $alert['date'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full border px-2 py-1 text-[9px] font-bold uppercase tracking-wide {{ $cfg['badge'] }}">{{ $alert['severity'] ?? 'Info' }}</span>
                            </article>
                        @empty
                            <div class="grid min-h-44 place-items-center px-6 text-center">
                                <div>
                                    <x-filament::icon icon="heroicon-m-check-circle" class="mx-auto size-9 text-emerald-400" />
                                    <p class="mt-2 text-sm font-medium text-slate-300">Operación sin alertas</p>
                                    <p class="mt-1 text-xs text-slate-500">No existen eventos pendientes.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endif

            {{-- Variación por vuelo --}}
            @if (is_array($flightVariations))
                <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20 xl:col-span-2">
                    <div class="flex flex-col gap-3 border-b border-slate-700 bg-slate-800/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2">
                            <div class="grid size-8 place-items-center rounded-lg border border-violet-500/20 bg-violet-500/10 text-violet-300">
                                <x-filament::icon icon="heroicon-m-arrows-up-down" class="size-4" />
                            </div>
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">Variación por vuelo</h2>
                                <p class="mt-0.5 text-[9px] text-slate-500">Costo real menos costo estimado · línea central: USD 0.00</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex max-w-full overflow-x-auto rounded-md border border-slate-700 bg-slate-950 p-0.5">
                                <button type="button" wire:click="filterFlightVariations" wire:loading.attr="disabled" wire:target="filterFlightVariations" @class(['shrink-0 rounded px-2 py-1 text-[9px] font-semibold transition', 'bg-violet-500 text-white shadow-sm' => $this->flightVariationAircraftId === null, 'text-slate-500 hover:text-slate-200' => $this->flightVariationAircraftId !== null])>Todos</button>
                                @foreach ($flightVariationAircraft as $aircraft)
                                    <button type="button" wire:key="flight-variation-aircraft-{{ $aircraft['id'] }}" wire:click="filterFlightVariations({{ $aircraft['id'] }})" wire:loading.attr="disabled" wire:target="filterFlightVariations" @class(['shrink-0 rounded px-2 py-1 text-[9px] font-semibold transition', 'bg-violet-500 text-white shadow-sm' => $this->flightVariationAircraftId === $aircraft['id'], 'text-slate-500 hover:text-slate-200' => $this->flightVariationAircraftId !== $aircraft['id']])>{{ $aircraft['registration'] }}</button>
                                @endforeach
                            </div>
                            <span class="font-mono text-[10px] text-slate-500">± {{ $flightVariations['maximum'] ?? 'USD 0.00' }}</span>
                        </div>
                    </div>
                    @if (!empty($flightVariations['items']))
                        <div class="p-3">
                            <div class="overflow-x-auto pb-2">
                                <svg viewBox="0 0 1000 280" preserveAspectRatio="none" role="img" aria-label="Variación de costo por vuelo" class="h-52 min-w-[360px] w-full">
                                    <path d="M 0 40 H 1000" class="stroke-slate-800" stroke-width="1" />
                                    <path d="M 0 140 H 1000" class="stroke-slate-500" stroke-dasharray="12 10" stroke-width="2" />
                                    <path d="M 0 240 H 1000" class="stroke-slate-800" stroke-width="1" />
                                    <polyline points="{{ $flightVariations['line_points'] }}" fill="none" class="stroke-violet-300" stroke-linecap="round" stroke-linejoin="round" stroke-width="6" />
                                    @foreach ($flightVariations['items'] as $point)
                                        <circle wire:key="flight-variation-point-{{ $point['flight_id'] }}" wire:click="selectFlightVariation({{ $point['flight_id'] }})" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="10" class="cursor-pointer fill-slate-950 {{ $point['tone'] === 'danger' ? 'stroke-red-400' : ($point['tone'] === 'success' ? 'stroke-emerald-400' : 'stroke-slate-400') }}" stroke-width="5">
                                            <title>{{ $point['label'] }} · {{ $point['variation'] }} · {{ $point['status'] }} · Ver detalle</title>
                                        </circle>
                                    @endforeach
                                </svg>
                            </div>
                            <div class="cockpit-scrollbar flex gap-3 overflow-x-auto pt-1">
                                @foreach ($flightVariations['items'] as $point)
                                    <div class="min-w-28 rounded-md border border-slate-700 bg-slate-950/60 px-2 py-1.5">
                                        <div class="truncate text-[9px] text-slate-500">{{ $point['label'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] font-semibold {{ $point['tone'] === 'danger' ? 'text-red-300' : ($point['tone'] === 'success' ? 'text-emerald-300' : 'text-slate-300') }}">{{ $point['variation'] }}</div>
                                        <div class="mt-0.5 text-[9px] text-slate-500">{{ $point['status'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                            @if ($selectedFlightVariation)
                                @php
                                    $selectedFlight = $selectedFlightVariation['detail'];
                                @endphp
                                <div wire:key="flight-variation-detail-{{ $selectedFlightVariation['flight_id'] }}" class="mt-3 grid gap-3 rounded-md border border-slate-700 bg-slate-950/60 p-3 lg:grid-cols-[1.4fr_1fr]">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-mono text-[10px] font-semibold text-violet-300">Vuelo #{{ $selectedFlightVariation['flight_id'] }}</span>
                                            <span class="font-mono text-[10px] text-slate-400">{{ $selectedFlight['date'] }} · {{ $selectedFlight['time'] }}</span>
                                        </div>
                                        <dl class="mt-2 grid gap-x-4 gap-y-2 text-[10px] sm:grid-cols-2">
                                            <div><dt class="text-slate-500">Piloto</dt><dd class="mt-0.5 truncate font-medium text-slate-200">{{ $selectedFlight['pilot'] }}</dd></div>
                                            <div><dt class="text-slate-500">Ruta</dt><dd class="mt-0.5 truncate font-medium text-slate-200">{{ $selectedFlight['route'] }}</dd></div>
                                            <div><dt class="text-slate-500">Salida</dt><dd class="mt-0.5 font-mono font-medium text-slate-200">{{ $selectedFlight['departure_time'] }}</dd></div>
                                            <div><dt class="text-slate-500">Llegada</dt><dd class="mt-0.5 font-mono font-medium text-slate-200">{{ $selectedFlight['arrival_time'] }}</dd></div>
                                        </dl>
                                    </div>
                                    <div class="border-t border-slate-700 pt-3 lg:border-l lg:border-t-0 lg:pl-3 lg:pt-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Costos</div>
                                        <dl class="mt-2 grid grid-cols-3 gap-2 text-[10px]">
                                            <div><dt class="text-slate-500">Estimado</dt><dd class="mt-0.5 font-mono font-semibold text-slate-200">{{ $selectedFlight['estimated_cost'] }}</dd></div>
                                            <div><dt class="text-slate-500">Real</dt><dd class="mt-0.5 font-mono font-semibold text-slate-200">{{ $selectedFlight['real_cost'] }}</dd></div>
                                            <div><dt class="text-slate-500">Desviación</dt><dd class="mt-0.5 font-mono font-semibold {{ $selectedFlightVariation['tone'] === 'danger' ? 'text-red-300' : ($selectedFlightVariation['tone'] === 'success' ? 'text-emerald-300' : 'text-slate-300') }}">{{ $selectedFlight['variation'] }}</dd></div>
                                        </dl>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="grid min-h-44 place-items-center px-6 text-center">
                            <div>
                                <x-filament::icon icon="heroicon-m-chart-bar-square" class="mx-auto size-8 text-slate-600" />
                                <p class="mt-2 text-sm font-medium text-slate-300">Sin variaciones comparables</p>
                                <p class="mt-1 text-xs text-slate-500">Se requiere un costo estimado y un vuelo cerrado en el período.</p>
                            </div>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        {{-- ========== FLOTA + PANEL PRINCIPAL (GRÁFICO) ========== --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            {{-- Resumen de flota --}}
            <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20 xl:col-span-5">
                <div class="flex items-center justify-between border-b border-slate-700 bg-slate-800/70 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <div class="grid size-8 place-items-center rounded-lg border border-emerald-500/20 bg-emerald-500/10 text-emerald-400">
                            <x-filament::icon icon="heroicon-m-rocket-launch" class="size-4" />
                        </div>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">Resumen de flota</h2>
                            <p class="mt-0.5 text-[9px] text-slate-500">Estado de las aeronaves</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-medium text-slate-500">{{ $fleetTotal }} aeronaves</span>
                </div>
                <div class="p-4">
                    <div class="grid items-center gap-5 sm:grid-cols-[11rem_minmax(0,1fr)]">
                        {{-- Donut --}}
                        <div class="flex justify-center">
                            <div class="relative grid size-40 place-items-center rounded-full shadow-lg shadow-black/30" style="background: conic-gradient({{ $donutGradient }});">
                                <div class="grid size-28 place-items-center rounded-full border border-slate-700 bg-slate-950 text-center shadow-inner">
                                    <div>
                                        <div class="font-mono text-3xl font-bold tabular-nums text-white">{{ $fleetTotal }}</div>
                                        <div class="mt-0.5 text-[9px] font-semibold uppercase tracking-wider text-slate-500">Aeronaves</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- Leyenda --}}
                        <div class="space-y-2">
                            @forelse ($fleet['donut'] ?? [] as $segment)
                                @php
                                    $tone = $segment['tone'] ?? 'primary';
                                    $color = match ($tone) {
                                        'success' => 'bg-emerald-400',
                                        'warning' => 'bg-amber-400',
                                        'danger'  => 'bg-red-400',
                                        default   => 'bg-sky-400',
                                    };
                                @endphp
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-700/70 bg-slate-800/50 px-3 py-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="size-2.5 shrink-0 rounded-full {{ $color }}"></span>
                                        <span class="truncate text-xs text-slate-400" title="{{ $segment['label'] ?? '' }}">{{ $segment['label'] ?? 'Estado' }}</span>
                                    </div>
                                    <span class="font-mono text-xs font-semibold text-slate-200">{{ $segment['value'] ?? 0 }}</span>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-slate-700 p-4 text-center text-xs text-slate-500">Sin distribución de flota.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="mt-5 grid grid-cols-3 gap-2">
                        <div class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center">
                            <div class="text-[8px] font-semibold uppercase tracking-wide text-slate-500">Disponibilidad</div>
                            <div class="mt-1 font-mono text-lg font-semibold text-emerald-400">{{ $fleetAvailability }}%</div>
                        </div>
                        <div class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center">
                            <div class="text-[8px] font-semibold uppercase tracking-wide text-slate-500">Disponibles</div>
                            <div class="mt-1 font-mono text-lg font-semibold text-sky-400">{{ $fleetAvailable }}</div>
                        </div>
                        <div class="rounded-lg border border-slate-700 bg-slate-800/50 px-2 py-3 text-center">
                            <div class="text-[8px] font-semibold uppercase tracking-wide text-slate-500">No disponibles</div>
                            <div class="mt-1 font-mono text-lg font-semibold text-amber-400">{{ $fleetUnavailable }}</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- PANEL PRINCIPAL: Gráfico de Cotizaciones, Cobros y Cartera --}}
            <section class="overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-lg shadow-black/20 xl:col-span-7">
                <div class="flex flex-col gap-3 border-b border-slate-700 bg-slate-800/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <div class="grid size-8 place-items-center rounded-lg border border-sky-500/20 bg-sky-500/10 text-sky-400">
                            <x-filament::icon icon="heroicon-m-chart-bar" class="size-4" />
                        </div>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-100">{{ $primary['title'] ?? 'Análisis operacional' }}</h2>
                            <p class="mt-0.5 text-[9px] text-slate-500">Evolución del período seleccionado</p>
                        </div>
                    </div>
                    @if (in_array($primary['type'] ?? null, ['trend', 'quote_collection_trend'], true) && $periodFilterState)
                        <span class="rounded-md border border-slate-700 bg-slate-950 px-2 py-1 font-mono text-[10px] text-slate-400">{{ $periodFilterState['label'] }}</span>
                    @endif
                </div>

                <div class="p-4">
                    @if (($primary['type'] ?? null) === 'quote_collection_trend')
                        @php
                            $days = $primary['trend']['days'] ?? [];
                            $hasData = $primary['trend']['has_data'] ?? false;
                        @endphp

                        @if ($hasData && count($days) > 0)
                            <div class="space-y-4">
                                {{-- Gráfico de barras agrupadas --}}
                                <div class="overflow-x-auto">
                                    <div class="min-w-[640px]">
                                        <div class="flex items-end justify-between gap-2 h-56 border-b border-slate-700">
                                            @foreach ($days as $day)
                                                <div class="flex flex-col items-center gap-1 w-14">
                                                <div class="flex items-end gap-1.5 h-48">
                                                    {{-- Cotización facturada --}}
                                                        <div class="group relative w-4 rounded-t-sm bg-gradient-to-t from-sky-600 to-sky-400 transition hover:brightness-110" style="height: {{ max(4, $day['invoiced_height'] ?? 0) }}px;">
                                                            <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[8px] font-medium text-sky-200 opacity-0 group-hover:opacity-100 transition">{{ $day['invoiced'] ?? 0 }}</span>
                                                        </div>
                                                        {{-- Cobrado --}}
                                                        <div class="group relative w-4 rounded-t-sm bg-gradient-to-t from-emerald-600 to-emerald-400 transition hover:brightness-110" style="height: {{ max(4, $day['collected_height'] ?? 0) }}px;">
                                                            <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[8px] font-medium text-emerald-200 opacity-0 group-hover:opacity-100 transition">{{ $day['collected'] ?? 0 }}</span>
                                                        </div>
                                                        {{-- Por cobrar --}}
                                                        <div class="group relative w-4 rounded-t-sm bg-gradient-to-t from-amber-600 to-amber-400 transition hover:brightness-110" style="height: {{ max(4, $day['receivable_height'] ?? 0) }}px;">
                                                            <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[8px] font-medium text-amber-200 opacity-0 group-hover:opacity-100 transition">{{ $day['receivable'] ?? 0 }}</span>
                                                        </div>
                                                    </div>
                                                    <span class="text-[8px] text-slate-400 truncate w-full text-center">{{ $day['label'] ?? '' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Leyenda y resumen --}}
                                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-700 pt-3">
                                    <div class="flex flex-wrap gap-4">
                                        <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-300"><span class="size-2.5 rounded-sm bg-sky-400"></span>Cotizaciones facturadas</span>
                                        <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-300"><span class="size-2.5 rounded-sm bg-emerald-400"></span>Valores cobrados</span>
                                        <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-300"><span class="size-2.5 rounded-sm bg-amber-400"></span>Saldo por cobrar</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        <span class="text-sky-400">Total facturado: {{ $primary['trend']['total_invoiced'] ?? 0 }}</span> ·
                                        <span class="text-emerald-400">Cobrado: {{ $primary['trend']['total_collected'] ?? 0 }}</span> ·
                                        <span class="text-amber-400">Por cobrar: {{ $primary['trend']['total_receivable'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="grid min-h-64 place-items-center text-center">
                                <div>
                                    <x-filament::icon icon="heroicon-m-chart-bar" class="mx-auto size-8 text-slate-600" />
                                    <p class="mt-2 text-sm text-slate-500">No existen cotizaciones convertidas ni cobros válidos para el período.</p>
                                </div>
                            </div>
                        @endif

                    @elseif (($primary['type'] ?? null) === 'trend')
                        {{-- Gráfico de barras de ingresos/costos (existente) --}}
                        @php $trendDays = $primary['trend']['days'] ?? []; @endphp
                        @if (count($trendDays) > 0)
                            <div class="cockpit-scrollbar overflow-x-auto pb-2">
                                <div class="flex min-w-max items-end gap-3" style="min-height: 255px;">
                                    @foreach ($trendDays as $day)
                                        @php
                                            $revenueHeight = max(2, min(100, (float) ($day['revenue_height'] ?? 0)));
                                            $costHeight = max(2, min(100, (float) ($day['cost_height'] ?? 0)));
                                            $marginPositive = ($day['margin_cents'] ?? 0) >= 0;
                                        @endphp
                                        <div class="flex w-14 shrink-0 flex-col items-center justify-end gap-2">
                                            <div class="flex h-44 w-full items-end justify-center gap-1.5 border-b border-slate-700">
                                                <div title="Ingresos: {{ $day['revenue'] ?? 0 }}" class="w-4 rounded-t-sm bg-gradient-to-t from-sky-600 to-sky-400 shadow-sm shadow-sky-500/20 transition hover:brightness-110" style="height: {{ $revenueHeight }}%;"></div>
                                                <div title="Costos: {{ $day['costs'] ?? 0 }}" class="w-4 rounded-t-sm bg-gradient-to-t from-orange-600 to-orange-400 shadow-sm shadow-orange-500/20 transition hover:brightness-110" style="height: {{ $costHeight }}%;"></div>
                                            </div>
                                            <div class="h-1.5 w-9 rounded-full {{ $marginPositive ? 'bg-emerald-400' : 'bg-red-400' }}" style="opacity: {{ $day['margin_opacity'] ?? 1 }};" title="Margen"></div>
                                            <div class="w-full truncate text-center font-mono text-[9px] text-slate-500" title="{{ $day['label'] ?? '' }}">{{ $day['label'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-slate-700 pt-3">
                                <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"><span class="size-2.5 rounded-sm bg-sky-400"></span>Ingresos</span>
                                <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"><span class="size-2.5 rounded-sm bg-orange-400"></span>Costos</span>
                                <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"><span class="size-2.5 rounded-full bg-emerald-400"></span>Margen positivo</span>
                                <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-400"><span class="size-2.5 rounded-full bg-red-400"></span>Margen negativo</span>
                            </div>
                        @else
                            <div class="grid min-h-64 place-items-center text-center">
                                <div>
                                    <x-filament::icon icon="heroicon-m-chart-bar" class="mx-auto size-8 text-slate-600" />
                                    <p class="mt-2 text-sm text-slate-500">No existen datos para el período.</p>
                                </div>
                            </div>
                        @endif

                    @elseif (($primary['type'] ?? null) === 'maintenance')
                        <div class="cockpit-scrollbar max-h-[330px] space-y-2 overflow-y-auto">
                            @forelse ($primary['items'] ?? [] as $event)
                                <article class="grid grid-cols-1 gap-3 rounded-lg border border-slate-700 bg-slate-800/60 p-3 transition hover:border-slate-600 md:grid-cols-[minmax(0,1fr)_8rem_8rem] md:items-center">
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-slate-100" title="{{ $event['title'] ?? '' }}">{{ $event['title'] ?? 'Mantenimiento' }}</div>
                                        <div class="mt-1 truncate text-xs text-slate-500">{{ $event['aircraft'] ?? 'Sin aeronave' }} @if (!empty($event['counters'])) · {{ $event['counters'] }} @endif</div>
                                    </div>
                                    <span class="w-fit rounded-full border px-2.5 py-1 text-[10px] font-semibold {{ ($event['status_tone'] ?? null) === 'danger' ? 'border-red-500/20 bg-red-500/10 text-red-300' : 'border-amber-500/20 bg-amber-500/10 text-amber-300' }}">{{ $event['status'] ?? 'Pendiente' }}</span>
                                    <div class="text-xs text-slate-500 md:text-right">{{ $event['due'] ?? '' }}</div>
                                </article>
                            @empty
                                <div class="grid min-h-64 place-items-center text-center"><p class="text-sm text-slate-500">Sin eventos de mantenimiento.</p></div>
                            @endforelse
                        </div>
                    @elseif (!empty($primary['items']))
                        <div class="cockpit-scrollbar max-h-[330px] space-y-2 overflow-y-auto">
                            @foreach ($primary['items'] as $flight)
                                @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                            @endforeach
                        </div>
                    @else
                        <div class="grid min-h-64 place-items-center text-center">
                            <div>
                                <x-filament::icon icon="heroicon-m-information-circle" class="mx-auto size-8 text-slate-600" />
                                <p class="mt-2 text-sm text-slate-500">No existe información para este panel.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- ========== ACCESOS RÁPIDOS ========== --}}
        @if (count($quickActions) > 0)
            <section class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($quickActions as $action)
                    <a href="{{ $action['url'] ?? '#' }}" class="group flex items-center gap-3 rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 shadow-lg shadow-black/10 transition hover:border-sky-500/40 hover:bg-slate-800">
                        <div class="grid size-9 shrink-0 place-items-center rounded-lg border border-slate-700 bg-slate-950 text-slate-400 transition group-hover:border-sky-500/20 group-hover:text-sky-400">
                            <x-filament::icon :icon="$action['icon'] ?? 'heroicon-m-arrow-top-right-on-square'" class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-slate-200" title="{{ $action['label'] ?? '' }}">{{ $action['label'] ?? 'Acceso rápido' }}</div>
                            @if (!empty($action['meta']))
                                <div class="mt-0.5 truncate text-[10px] text-slate-500" title="{{ $action['meta'] }}">{{ $action['meta'] }}</div>
                            @endif
                        </div>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="ml-auto size-4 shrink-0 text-slate-600 transition group-hover:translate-x-0.5 group-hover:text-sky-400" />
                    </a>
                @endforeach
            </section>
        @endif
    </div>
</div>

<style>
    .cockpit-dashboard {
        width: 100%;
        min-width: 0;
        color-scheme: dark;
        box-sizing: border-box;
    }

    .cockpit-dashboard *,
    .cockpit-dashboard *::before,
    .cockpit-dashboard *::after {
        box-sizing: border-box;
    }

    .cockpit-dashboard section,
    .cockpit-dashboard header,
    .cockpit-dashboard article,
    .cockpit-dashboard div {
        min-width: 0;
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

    [x-cloak] {
        display: none !important;
    }

    /*
     * Mobile: ajustes específicos, sin sobrescribir utilidades genéricas
     * como .grid, .p-4, .w-14, etc. Esto evita romper componentes internos.
     */
    @media (max-width: 640px) {
        .cockpit-dashboard {
            border-radius: 0.875rem;
        }

        .cockpit-dashboard input[type="date"],
        .cockpit-dashboard input[type="week"],
        .cockpit-dashboard input[type="month"] {
            min-height: 2rem;
            font-size: 0.75rem;
        }

        .cockpit-dashboard svg {
            max-width: 100%;
        }

        /* Los gráficos grandes conservan scroll horizontal en vez de comprimirse. */
        .cockpit-dashboard .min-w-\[640px\] {
            min-width: 640px;
        }
    }
</style>
