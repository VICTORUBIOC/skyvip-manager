@php
$dashboard = $this->dashboardData();
$primary = $dashboard['primary_panel'];
$fleet = $dashboard['fleet'];
@endphp

<div class="space-y-5 wrap-anywhere">
    <!-- Cockpit Header -->
    <div
        class="relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-2xl">
        <div class="absolute inset-0 opacity-10"
            style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 16px 16px;">
        </div>
        <div class="absolute inset-0 overflow-hidden">
            <div
                class="absolute w-full h-px bg-gradient-to-r from-transparent via-indigo-400/20 to-transparent animate-scan">
            </div>
        </div>
        <div class="relative px-6 py-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Cockpit</span>
                            <span class="h-3 w-px bg-indigo-500/30"></span>
                            <span class="text-xs font-mono text-indigo-400">Panel</span>
                        </div>
                    </div>
                    <h1 class="mt-1 text-2xl font-bold text-white">{{ $dashboard['title'] }}</h1>
                    <p class="text-xs text-indigo-300/80 mt-0.5">{{ $dashboard['subtitle'] }}</p>
                </div>
                <div class="text-right bg-white/10 rounded-lg px-4 py-2 backdrop-blur-sm">
                    <div class="text-xs font-mono text-indigo-300 uppercase">SKY VIP</div>
                    <div class="text-lg font-bold text-white">{{ now()->timezone('America/Guayaquil')->format('H:i') }}
                        UTC-5</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Primary Flight Instruments -->
    <div class="grid grid-cols-2 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach ($dashboard['kpis'] as $kpi)
        <div
            class="relative overflow-hidden rounded-xl border-2 bg-white shadow-lg hover:shadow-xl transition-all duration-300 group
                {{ $kpi['tone'] === 'primary' ? 'border-indigo-200' : '' }}
                {{ $kpi['tone'] === 'success' ? 'border-emerald-200' : '' }}
                {{ $kpi['tone'] === 'warning' ? 'border-amber-200' : '' }}
                {{ $kpi['tone'] === 'danger' ? 'border-red-200' : '' }}
                {{ !in_array($kpi['tone'], ['primary', 'success', 'warning', 'danger'], true) ? 'border-slate-200' : '' }}">

            <!-- Background gauge effect -->
            <div class="absolute top-0 right-0 w-20 h-20 opacity-5 group-hover:opacity-10 transition-opacity">
                <svg viewBox="0 0 100 100" class="w-full h-full">
                    <circle cx="50" cy="50" r="45" fill="none" stroke="currentColor" stroke-width="2" class="
                            {{ $kpi['tone'] === 'primary' ? 'text-indigo-500' : '' }}
                            {{ $kpi['tone'] === 'success' ? 'text-emerald-500' : '' }}
                            {{ $kpi['tone'] === 'warning' ? 'text-amber-500' : '' }}
                            {{ $kpi['tone'] === 'danger' ? 'text-red-500' : '' }}
                            {{ !in_array($kpi['tone'], ['primary', 'success', 'warning', 'danger'], true) ? 'text-slate-400' : '' }}
                        " />
                </svg>
            </div>

            <div class="relative p-4">
                <!-- Indicator light -->
                <div class="flex items-center justify-between mb-3">
                    <span
                        class="w-2 h-2 rounded-full animate-pulse
                            {{ $kpi['tone'] === 'primary' ? 'bg-indigo-400' : '' }}
                            {{ $kpi['tone'] === 'success' ? 'bg-emerald-400' : '' }}
                            {{ $kpi['tone'] === 'warning' ? 'bg-amber-400' : '' }}
                            {{ $kpi['tone'] === 'danger' ? 'bg-red-400' : '' }}
                            {{ !in_array($kpi['tone'], ['primary', 'success', 'warning', 'danger'], true) ? 'bg-slate-300' : '' }}">
                    </span>
                    <div
                        class="p-1.5 rounded-lg
                            {{ $kpi['tone'] === 'primary' ? 'bg-indigo-100 text-indigo-600' : '' }}
                            {{ $kpi['tone'] === 'success' ? 'bg-emerald-100 text-emerald-600' : '' }}
                            {{ $kpi['tone'] === 'warning' ? 'bg-amber-100 text-amber-600' : '' }}
                            {{ $kpi['tone'] === 'danger' ? 'bg-red-100 text-red-600' : '' }}
                            {{ !in_array($kpi['tone'], ['primary', 'success', 'warning', 'danger'], true) ? 'bg-slate-100 text-slate-600' : '' }}">
                        <x-filament::icon :icon="$kpi['icon']" class="size-4" />
                    </div>
                </div>

                <!-- Main value -->
                <div class="text-xs font-mono text-slate-500 uppercase tracking-wider mb-1">{{ $kpi['label'] }}</div>
                <div class="text-2xl font-bold text-slate-900 tabular-nums font-mono">{{ $kpi['value'] }}</div>

                <!-- Trend indicator -->
                <div class="mt-3 flex items-center justify-between">
                    <span class="text-[11px] text-slate-500">{{ $kpi['meta'] }}</span>
                    @isset($kpi['trend_icon'])
                    <span class="
                                {{ $kpi['trend_tone'] === 'success' ? 'text-emerald-500' : '' }}
                                {{ $kpi['trend_tone'] === 'danger' ? 'text-red-500' : '' }}">
                        <x-filament::icon :icon="$kpi['trend_icon']" class="size-4" />
                    </span>
                    @endisset
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Main Panel + Upcoming Flights -->
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(19rem,1fr)]">
        <!-- Primary Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-chart-bar" class="size-5" />
                        </div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $primary['title'] }}</h2>
                    </div>

                    @if ($primary['type'] === 'trend')
                    <div class="inline-flex rounded-lg border border-slate-300 bg-slate-50 p-1">
                        <button type="button" wire:click="$set('trendDays', 7)"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition-all duration-200
                                    {{ $primary['range'] === 7 ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                            7 días
                        </button>
                        <button type="button" wire:click="$set('trendDays', 30)"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition-all duration-200
                                    {{ $primary['range'] === 30 ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                            30 días
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <div class="p-5">
                @if ($primary['type'] === 'trend')
                <div class="grid min-h-72 grid-cols-7 items-end gap-3 md:gap-4">
                    @foreach ($primary['trend']['days'] as $day)
                    <div class="flex min-w-0 flex-col items-center gap-2">
                        <div class="flex h-40 w-full max-w-14 items-end justify-center gap-1.5">
                            <span title="Ingresos {{ $day['revenue'] }}"
                                class="w-4 rounded-t bg-gradient-to-t from-indigo-500 to-indigo-400 transition-all duration-300 hover:from-indigo-600 hover:to-indigo-500"
                                style="height: {{ $day['revenue_height'] }}%"></span>
                            <span title="Costos {{ $day['costs'] }}"
                                class="w-4 rounded-t bg-gradient-to-t from-amber-500 to-amber-400 transition-all duration-300 hover:from-amber-600 hover:to-amber-500"
                                style="height: {{ $day['cost_height'] }}%"></span>
                        </div>
                        <div class="h-1.5 w-10 rounded-full
                                    {{ $day['margin_cents'] >= 0 ? 'bg-emerald-400' : 'bg-red-400' }}"
                            style="opacity: {{ $day['margin_opacity'] }}"></div>
                        <div class="truncate text-[11px] font-mono text-slate-500">{{ $day['label'] }}</div>
                    </div>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-4 text-[11px] font-medium text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-indigo-500"></span>Ingresos
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-amber-500"></span>Costos
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-emerald-500"></span>Margen
                    </span>
                </div>
                @elseif ($primary['type'] === 'maintenance')
                <div class="divide-y divide-slate-100">
                    @forelse ($primary['items'] as $event)
                    <div
                        class="grid grid-cols-1 gap-3 p-4 md:grid-cols-[minmax(0,1fr)_8rem_9rem] md:items-center hover:bg-slate-50 transition-colors">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-slate-900">{{ $event['title'] }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $event['aircraft'] }} · {{ $event['counters'] }}
                            </div>
                        </div>
                        <span
                            class="w-fit rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $event['status_tone'] === 'danger' ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
                            {{ $event['status'] }}
                        </span>
                        <div class="text-sm text-slate-500 md:text-right">{{ $event['due'] }}</div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-sm text-slate-500">Sin eventos de mantenimiento.</div>
                    @endforelse
                </div>
                @else
                <div class="divide-y divide-slate-100">
                    @forelse ($primary['items'] as $flight)
                    @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                    @empty
                    <div class="p-8 text-center text-sm text-slate-500">Sin vuelos en este bloque.</div>
                    @endforelse
                </div>
                @endif
            </div>
        </div>

        <!-- Upcoming Flights -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-sky-100 text-sky-600">
                            <x-filament::icon icon="heroicon-m-rocket-launch" class="size-5" />
                        </div>
                        <h2 class="text-base font-semibold text-slate-900">Próximos vuelos</h2>
                    </div>
                    <span class="text-xs font-medium text-slate-500 bg-slate-100 rounded-full px-2.5 py-1">
                        {{ count($dashboard['upcoming_flights']) }}
                    </span>
                </div>
            </div>

            <div class="divide-y divide-slate-100 max-h-[500px] overflow-y-auto">
                @forelse ($dashboard['upcoming_flights'] as $flight)
                @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                @empty
                <div class="p-8 text-center text-sm text-slate-500">Sin vuelos próximos.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Bottom Section: Alerts + Fleet -->
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <!-- Alerts Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-red-100 text-red-600">
                            <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-5" />
                        </div>
                        <h2 class="text-base font-semibold text-slate-900">Alertas críticas</h2>
                    </div>
                    @can(\App\Enums\Access\PermissionName::ViewAlerts->value)
                    <a href="{{ \App\Filament\Pages\AlertsHub::getUrl(panel: 'admin', isAbsolute: false) }}"
                        class="text-sm font-medium text-indigo-600 hover:text-indigo-700 transition-colors">
                        Ver todas →
                    </a>
                    @endcan
                </div>
            </div>

            <div class="p-5 space-y-3 max-h-[400px] overflow-y-auto">
                @forelse ($dashboard['alerts'] as $alert)
                <div class="rounded-xl border-l-4 bg-white shadow-sm overflow-hidden transition-all hover:shadow-md
                        {{ $alert['tone'] === 'danger' ? 'border-l-red-500 bg-red-50/30' : '' }}
                        {{ $alert['tone'] === 'warning' ? 'border-l-amber-500 bg-amber-50/30' : '' }}
                        {{ $alert['tone'] === 'primary' ? 'border-l-indigo-500 bg-indigo-50/30' : '' }}">
                    <div class="p-4">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900">{{ $alert['title'] }}</div>
                                <div class="mt-1 text-xs text-slate-600">{{ $alert['message'] }}</div>
                            </div>
                            <span
                                class="w-fit rounded-full px-2.5 py-1 text-[11px] font-bold uppercase
                                    {{ $alert['tone'] === 'danger' ? 'bg-red-100 text-red-700 ring-1 ring-red-200' : '' }}
                                    {{ $alert['tone'] === 'warning' ? 'bg-amber-100 text-amber-700 ring-1 ring-amber-200' : '' }}
                                    {{ $alert['tone'] === 'primary' ? 'bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200' : '' }}">
                                {{ $alert['severity'] }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-3 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <x-filament::icon icon="heroicon-m-information-circle" class="size-3" />
                                {{ $alert['context'] }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <x-filament::icon icon="heroicon-m-clock" class="size-3" />
                                {{ $alert['date'] }}
                            </span>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-8">
                    <x-filament::icon icon="heroicon-m-check-circle" class="size-8 text-emerald-400 mx-auto" />
                    <p class="mt-2 text-sm text-slate-500">Sin alertas activas</p>
                </div>
                @endforelse
            </div>
        </div>

        <!-- Fleet Summary -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-purple-100 text-purple-600">
                            <x-filament::icon icon="heroicon-m-cube" class="size-5" />
                        </div>
                        <h2 class="text-base font-semibold text-slate-900">Resumen de flota</h2>
                    </div>
                    <span class="text-xs font-medium text-slate-500 bg-slate-100 rounded-full px-2.5 py-1">
                        {{ $fleet['total'] }} aeronaves
                    </span>
                </div>
            </div>

            <div class="p-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-[11rem_minmax(0,1fr)]">
                    <!-- Donut Chart -->
                    <div class="flex flex-col items-center justify-center gap-3">
                        <div class="grid size-36 place-items-center rounded-full relative"
                            style="background: conic-gradient({{ $fleet['donut_gradient'] }});">
                            <div class="grid size-24 place-items-center rounded-full bg-white text-center shadow-inner">
                                <div>
                                    <div class="text-2xl font-bold text-slate-900 tabular-nums">{{ $fleet['available']
                                        }}</div>
                                    <div class="text-[10px] text-slate-500 font-medium uppercase">Disponibles</div>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px] font-medium">
                            @foreach ($fleet['donut'] as $segment)
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full
                                        {{ $segment['tone'] === 'success' ? 'bg-emerald-500' : '' }}
                                        {{ $segment['tone'] === 'primary' ? 'bg-indigo-500' : '' }}
                                        {{ $segment['tone'] === 'warning' ? 'bg-amber-500' : '' }}
                                        {{ $segment['tone'] === 'danger' ? 'bg-red-500' : '' }}">
                                </span>
                                {{ $segment['label'] }} {{ $segment['value'] }}
                            </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Aircraft List -->
                    <div class="divide-y divide-slate-100 max-h-[300px] overflow-y-auto">
                        @forelse ($fleet['aircraft'] as $aircraft)
                        <div
                            class="grid grid-cols-1 gap-2 p-3 md:grid-cols-[minmax(0,1fr)_7rem_8rem] md:items-center hover:bg-slate-50 transition-colors">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-slate-900">
                                    <span class="font-mono">{{ $aircraft['registration'] }}</span> · {{
                                    $aircraft['model'] }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500 font-mono">
                                    Hobbs {{ $aircraft['hobbs'] }} / Flight {{ $aircraft['flight'] }}
                                </div>
                            </div>
                            <span
                                class="w-fit rounded-full px-2.5 py-1 text-[11px] font-semibold
                                    {{ $aircraft['status_tone'] === 'success' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : '' }}
                                    {{ $aircraft['status_tone'] === 'primary' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200' : '' }}
                                    {{ $aircraft['status_tone'] === 'warning' ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : '' }}
                                    {{ $aircraft['status_tone'] === 'danger' ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : '' }}">
                                {{ $aircraft['status'] }}
                            </span>
                            <div class="truncate text-xs text-slate-500 md:text-right">{{ $aircraft['next_maintenance']
                                }}</div>
                        </div>
                        @empty
                        <div class="p-8 text-center text-sm text-slate-500">Sin aeronaves registradas.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes scan {
        0% {
            transform: translateY(-100%);
        }

        100% {
            transform: translateY(100vh);
        }
    }

    .animate-scan {
        animation: scan 4s linear infinite;
    }
</style>
