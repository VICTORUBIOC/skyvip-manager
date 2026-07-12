@php
    $dashboard = $this->dashboardData();
    $primary = $dashboard['primary_panel'];
    $fleet = $dashboard['fleet'];
@endphp

<div class="space-y-6">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-medium text-[var(--skyvip-primary)]">SKY VIP</p>
            <h1 class="wrap-anywhere text-2xl font-semibold tracking-normal text-[var(--skyvip-text)]">{{ $dashboard['title'] }}</h1>
            <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">{{ $dashboard['subtitle'] }}</p>
        </div>
    </header>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($dashboard['kpis'] as $kpi)
            <article
                title="{{ $kpi['tooltip'] }}"
                @class([
                    'min-w-0 rounded-lg border bg-[var(--skyvip-surface)] p-4 shadow-sm',
                    'border-[var(--skyvip-primary)]/35' => $kpi['tone'] === 'primary',
                    'border-[var(--skyvip-success)]/35' => $kpi['tone'] === 'success',
                    'border-[var(--skyvip-warning)]/45' => $kpi['tone'] === 'warning',
                    'border-[var(--skyvip-danger)]/45' => $kpi['tone'] === 'danger',
                    'border-[var(--skyvip-border)]' => ! in_array($kpi['tone'], ['primary', 'success', 'warning', 'danger'], true),
                ])
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="wrap-anywhere text-xs font-semibold uppercase tracking-normal text-[var(--skyvip-text-muted)]">{{ $kpi['label'] }}</div>
                        <div class="wrap-anywhere mt-3 text-2xl font-semibold leading-tight text-[var(--skyvip-text)] tabular-nums">{{ $kpi['value'] }}</div>
                    </div>
                    <div @class([
                        'grid size-10 shrink-0 place-items-center rounded-lg',
                        'bg-cyan-50 text-[var(--skyvip-primary)]' => $kpi['tone'] === 'primary',
                        'bg-green-50 text-[var(--skyvip-success)]' => $kpi['tone'] === 'success',
                        'bg-amber-50 text-[var(--skyvip-warning)]' => $kpi['tone'] === 'warning',
                        'bg-red-50 text-[var(--skyvip-danger)]' => $kpi['tone'] === 'danger',
                    ])>
                        <x-filament::icon :icon="$kpi['icon']" class="size-5" />
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <p class="wrap-anywhere text-xs text-[var(--skyvip-text-muted)]">{{ $kpi['meta'] }}</p>
                    @isset($kpi['trend_icon'])
                        <x-filament::icon
                            :icon="$kpi['trend_icon']"
                            @class([
                                'size-5 shrink-0',
                                'text-[var(--skyvip-success)]' => $kpi['trend_tone'] === 'success',
                                'text-[var(--skyvip-danger)]' => $kpi['trend_tone'] === 'danger',
                            ])
                        />
                    @endisset
                </div>
            </article>
        @endforeach
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(19rem,1fr)]">
        <article class="min-w-0 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">{{ $primary['title'] }}</h2>

                @if ($primary['type'] === 'trend')
                    <div class="inline-flex rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface-muted)] p-1">
                        <button
                            type="button"
                            wire:click="$set('trendDays', 7)"
                            @class([
                                'rounded-md px-3 py-1 text-xs font-medium',
                                'bg-[var(--skyvip-surface)] text-[var(--skyvip-primary)] shadow-sm' => $primary['range'] === 7,
                                'text-[var(--skyvip-text-muted)]' => $primary['range'] !== 7,
                            ])
                        >
                            Ultimos 7 dias
                        </button>
                        <button
                            type="button"
                            wire:click="$set('trendDays', 30)"
                            @class([
                                'rounded-md px-3 py-1 text-xs font-medium',
                                'bg-[var(--skyvip-surface)] text-[var(--skyvip-primary)] shadow-sm' => $primary['range'] === 30,
                                'text-[var(--skyvip-text-muted)]' => $primary['range'] !== 30,
                            ])
                        >
                            Ultimos 30 dias
                        </button>
                    </div>
                @endif
            </div>

            @if ($primary['type'] === 'trend')
                <div class="grid min-h-80 grid-cols-7 items-end gap-3 md:gap-4">
                    @foreach ($primary['trend']['days'] as $day)
                        <div class="flex min-w-0 flex-col items-center gap-2">
                            <div class="flex h-44 w-full max-w-16 items-end justify-center gap-1">
                                <span title="Ingresos {{ $day['revenue'] }}" class="w-4 rounded-t bg-[var(--skyvip-primary)]" style="height: {{ $day['revenue_height'] }}%"></span>
                                <span title="Costos {{ $day['costs'] }}" class="w-4 rounded-t bg-[var(--skyvip-warning)]" style="height: {{ $day['cost_height'] }}%"></span>
                            </div>
                            <div @class([
                                'h-1.5 w-12 rounded-full',
                                'bg-[var(--skyvip-success)]' => $day['margin_cents'] >= 0,
                                'bg-[var(--skyvip-danger)]' => $day['margin_cents'] < 0,
                            ]) style="opacity: {{ $day['margin_opacity'] }}"></div>
                            <div class="truncate text-xs text-[var(--skyvip-text-muted)]">{{ $day['label'] }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex flex-wrap gap-3 text-xs text-[var(--skyvip-text-muted)]">
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-[var(--skyvip-primary)]"></span>Ingresos</span>
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-[var(--skyvip-warning)]"></span>Costos directos</span>
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-[var(--skyvip-success)]"></span>Margen</span>
                </div>
            @elseif ($primary['type'] === 'maintenance')
                <div class="divide-y divide-[var(--skyvip-border)] overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                    @forelse ($primary['items'] as $event)
                        <div class="grid grid-cols-1 gap-3 bg-[var(--skyvip-surface)] p-4 md:grid-cols-[minmax(0,1fr)_8rem_9rem] md:items-center">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-[var(--skyvip-text)]">{{ $event['title'] }}</div>
                                <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $event['aircraft'] }} · {{ $event['counters'] }}</div>
                            </div>
                            <span @class([
                                'w-fit rounded-md px-2 py-1 text-xs font-semibold',
                                'bg-red-50 text-[var(--skyvip-danger)]' => $event['status_tone'] === 'danger',
                                'bg-amber-50 text-[var(--skyvip-warning)]' => $event['status_tone'] !== 'danger',
                            ])>{{ $event['status'] }}</span>
                            <div class="text-sm text-[var(--skyvip-text-muted)] md:text-right">{{ $event['due'] }}</div>
                        </div>
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">Sin eventos abiertos de mantenimiento.</div>
                    @endforelse
                </div>
            @else
                <div class="divide-y divide-[var(--skyvip-border)] overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                    @forelse ($primary['items'] as $flight)
                        @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">Sin vuelos para mostrar en este bloque.</div>
                    @endforelse
                </div>
            @endif
        </article>

        <aside class="min-w-0 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Proximos vuelos</h2>
                <span class="text-xs text-[var(--skyvip-text-muted)]">{{ count($dashboard['upcoming_flights']) }} visibles</span>
            </div>

            <div class="divide-y divide-[var(--skyvip-border)] overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                @forelse ($dashboard['upcoming_flights'] as $flight)
                    @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                @empty
                    <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">Sin vuelos programados proximos.</div>
                @endforelse
            </div>
        </aside>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <article class="min-w-0 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Alertas criticas</h2>
                @can(\App\Enums\Access\PermissionName::ViewAlerts->value)
                    <a href="{{ \App\Filament\Pages\AlertsHub::getUrl(panel: 'admin', isAbsolute: false) }}" class="text-sm font-medium text-[var(--skyvip-primary)]">Ver todas</a>
                @endcan
            </div>

            <div class="space-y-3">
                @forelse ($dashboard['alerts'] as $alert)
                    <article @class([
                        'rounded-lg border p-4',
                        'border-[var(--skyvip-danger)]/45 bg-red-50/60' => $alert['tone'] === 'danger',
                        'border-[var(--skyvip-warning)]/45 bg-amber-50/60' => $alert['tone'] === 'warning',
                        'border-[var(--skyvip-primary)]/35 bg-cyan-50/60' => $alert['tone'] === 'primary',
                    ])>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="wrap-anywhere text-sm font-semibold text-[var(--skyvip-text)]">{{ $alert['title'] }}</div>
                                <div class="mt-1 wrap-anywhere text-xs text-[var(--skyvip-text-muted)]">{{ $alert['message'] }}</div>
                            </div>
                            <span @class([
                                'w-fit rounded-md px-2 py-1 text-xs font-semibold',
                                'bg-red-100 text-[var(--skyvip-danger)]' => $alert['tone'] === 'danger',
                                'bg-amber-100 text-[var(--skyvip-warning)]' => $alert['tone'] === 'warning',
                                'bg-cyan-100 text-[var(--skyvip-primary)]' => $alert['tone'] === 'primary',
                            ])>{{ $alert['severity'] }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-3 text-xs text-[var(--skyvip-text-muted)]">
                            <span>{{ $alert['context'] }}</span>
                            <span>{{ $alert['date'] }}</span>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-[var(--skyvip-border)] p-6 text-sm text-[var(--skyvip-text-muted)]">
                        Sin alertas abiertas para este rol.
                    </div>
                @endforelse
            </div>
        </article>

        <article class="min-w-0 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Resumen de flota</h2>
                <span class="text-xs text-[var(--skyvip-text-muted)]">{{ $fleet['total'] }} aeronaves</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-[11rem_minmax(0,1fr)]">
                <div class="flex flex-col items-center justify-center gap-3">
                    <div
                        class="grid size-36 place-items-center rounded-full"
                        style="background: conic-gradient({{ $fleet['donut_gradient'] }});"
                        aria-label="Distribucion de flota"
                    >
                        <div class="grid size-24 place-items-center rounded-full bg-[var(--skyvip-surface)] text-center">
                            <div>
                                <div class="text-2xl font-semibold text-[var(--skyvip-text)] tabular-nums">{{ $fleet['available'] }}</div>
                                <div class="text-xs text-[var(--skyvip-text-muted)]">Disponibles</div>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs text-[var(--skyvip-text-muted)]">
                        @foreach ($fleet['donut'] as $segment)
                            <span class="inline-flex items-center gap-1">
                                <span @class([
                                    'size-2 rounded-full',
                                    'bg-[var(--skyvip-success)]' => $segment['tone'] === 'success',
                                    'bg-[var(--skyvip-primary)]' => $segment['tone'] === 'primary',
                                    'bg-[var(--skyvip-warning)]' => $segment['tone'] === 'warning',
                                    'bg-[var(--skyvip-danger)]' => $segment['tone'] === 'danger',
                                ])></span>
                                {{ $segment['label'] }} {{ $segment['value'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="min-w-0 divide-y divide-[var(--skyvip-border)] overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                    @forelse ($fleet['aircraft'] as $aircraft)
                        <div class="grid grid-cols-1 gap-2 p-3 md:grid-cols-[minmax(0,1fr)_7rem_8rem] md:items-center">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-[var(--skyvip-text)]">{{ $aircraft['registration'] }} · {{ $aircraft['model'] }}</div>
                                <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">Hobbs {{ $aircraft['hobbs'] }} / Flight {{ $aircraft['flight'] }}</div>
                            </div>
                            <span @class([
                                'w-fit rounded-md px-2 py-1 text-xs font-semibold',
                                'bg-green-50 text-[var(--skyvip-success)]' => $aircraft['status_tone'] === 'success',
                                'bg-cyan-50 text-[var(--skyvip-primary)]' => $aircraft['status_tone'] === 'primary',
                                'bg-amber-50 text-[var(--skyvip-warning)]' => $aircraft['status_tone'] === 'warning',
                                'bg-red-50 text-[var(--skyvip-danger)]' => $aircraft['status_tone'] === 'danger',
                            ])>{{ $aircraft['status'] }}</span>
                            <div class="truncate text-xs text-[var(--skyvip-text-muted)] md:text-right">{{ $aircraft['next_maintenance'] }}</div>
                        </div>
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">Sin aeronaves registradas.</div>
                    @endforelse
                </div>
            </div>
        </article>
    </section>
</div>
