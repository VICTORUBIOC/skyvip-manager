@php
$dashboard = $this->dashboardData();
$primary = $dashboard['primary_panel'];
$fleet = $dashboard['fleet'];

$now = now()->timezone('America/Guayaquil');
$userName = auth()->user()?->name ?? 'Victor Rubio';
$userRole = 'Despacho';

$userInitials = collect(preg_split('/\s+/', trim($userName)))
->filter()
->take(2)
->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
->implode('');

$kpis = collect($dashboard['kpis'] ?? [])->values();
$upcomingFlights = collect($dashboard['upcoming_flights'] ?? [])->take(4);
$alerts = collect($dashboard['alerts'] ?? [])->take(4);
@endphp

<div class="skyvip-dashboard">
    <div class="skyvip-dashboard__shell">

        {{-- CABECERA --}}
        <header class="skyvip-topbar">
            <div class="skyvip-topbar__brand">
                <div class="skyvip-topbar__logo" aria-hidden="true">
                    <x-filament::icon icon="heroicon-m-paper-airplane" class="size-7" />
                </div>

                <div class="skyvip-topbar__brand-copy">
                    <span class="skyvip-topbar__brand-name">SKY VIP</span>
                    <span class="skyvip-topbar__brand-subtitle">
                        {{ $dashboard['subtitle'] ?? 'Centro de control operacional' }}
                    </span>
                </div>
            </div>

            <div class="skyvip-topbar__right">
                <div class="skyvip-topbar__datetime">
                    <strong>{{ $now->format('H:i') }}</strong>
                    <span>{{ $now->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</span>
                    <small>UTC-5</small>
                </div>

                <button type="button" class="skyvip-topbar__notification" aria-label="Notificaciones">
                    <x-filament::icon icon="heroicon-m-bell" class="size-5" />
                    @if ($alerts->isNotEmpty())
                    <span>{{ min($alerts->count(), 9) }}</span>
                    @endif
                </button>

                <div class="skyvip-topbar__user">
                    <div class="skyvip-topbar__avatar">{{ $userInitials ?: 'VR' }}</div>
                    <div>
                        <strong>{{ $userName }}</strong>
                        <span>{{ $userRole }}</span>
                    </div>
                </div>
            </div>
        </header>

        {{-- BARRA DE ESTADO --}}
        <section class="skyvip-statusbar" aria-label="Estado operacional">
            <div class="skyvip-statusbar__item">
                <span class="skyvip-statusbar__dot"></span>
                <strong>Operaciones normales</strong>
            </div>

            <div class="skyvip-statusbar__item">
                <x-filament::icon icon="heroicon-m-map-pin" class="size-4" />
                <span>Ecuador</span>
            </div>

            <div class="skyvip-statusbar__item skyvip-statusbar__item--desktop">
                <x-filament::icon icon="heroicon-m-shield-check" class="size-4" />
                <span>Sistema en línea</span>
            </div>
        </section>

        {{-- INSTRUMENTOS / KPIS --}}
        <section class="skyvip-instruments" aria-label="Indicadores principales">
            @foreach ($kpis as $kpi)
            @php
            $tone = $kpi['tone'] ?? 'primary';

            [$accent, $accentRgb] = match ($tone) {
            'success' => ['#52db7f', '82, 219, 127'],
            'warning' => ['#f5b83d', '245, 184, 61'],
            'danger' => ['#ff6845', '255, 104, 69'],
            default => ['#2aa9ff', '42, 169, 255'],
            };

            $progress = max(0, min(100, (float) ($kpi['progress'] ?? 72)));
            $arcDegrees = round($progress * 1.8, 2);
            $needleDegrees = round(-90 + $arcDegrees, 2);
            @endphp

            <article class="skyvip-instrument" style="
                        --instrument-accent: {{ $accent }};
                        --instrument-rgb: {{ $accentRgb }};
                        --instrument-progress: {{ $arcDegrees }}deg;
                        --instrument-needle: {{ $needleDegrees }}deg;
                    ">
                <div class="skyvip-instrument__heading">
                    <x-filament::icon :icon="$kpi['icon']" class="size-4" />
                    <span>{{ $kpi['label'] }}</span>
                </div>

                <div class="skyvip-instrument__dial">
                    <div class="skyvip-instrument__ring"></div>
                    <div class="skyvip-instrument__ticks"></div>
                    <div class="skyvip-instrument__needle"></div>
                    <div class="skyvip-instrument__hub"></div>

                    <div class="skyvip-instrument__readout">
                        <strong>{{ $kpi['value'] }}</strong>
                        <span>{{ $kpi['meta'] ?? '' }}</span>
                    </div>
                </div>

                <footer class="skyvip-instrument__footer">
                    <span>0</span>

                    @isset($kpi['trend_label'])
                    <span class="skyvip-instrument__trend">
                        @isset($kpi['trend_icon'])
                        <x-filament::icon :icon="$kpi['trend_icon']" class="size-3.5" />
                        @endisset
                        {{ $kpi['trend_label'] }}
                    </span>
                    @else
                    <span class="skyvip-instrument__trend">{{ number_format($progress, 0) }}%</span>
                    @endisset

                    <span>100</span>
                </footer>
            </article>
            @endforeach
        </section>

        {{-- OPERACIÓN INMEDIATA --}}
        <section class="skyvip-operation-grid">
            {{-- PRÓXIMOS VUELOS --}}
            <article class="skyvip-card">
                <header class="skyvip-card__header">
                    <div>
                        <span class="skyvip-card__eyebrow">Operación</span>
                        <h2>Próximos vuelos</h2>
                    </div>

                    <span class="skyvip-counter">{{ $upcomingFlights->count() }}</span>
                </header>

                <div class="skyvip-card__body">
                    <div class="skyvip-flight-list skyvip-flight-list--reference">
                        @forelse ($upcomingFlights as $flight)
                        @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                        @empty
                        <div class="skyvip-empty">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-7" />
                            <span>No hay vuelos programados.</span>
                        </div>
                        @endforelse
                    </div>
                </div>
            </article>

            {{-- ALERTAS --}}
            <article class="skyvip-card">
                <header class="skyvip-card__header">
                    <div>
                        <span class="skyvip-card__eyebrow">Atención requerida</span>
                        <h2>Alertas críticas</h2>
                    </div>

                    @can(\App\Enums\Access\PermissionName::ViewAlerts->value)
                    <a href="{{ \App\Filament\Pages\AlertsHub::getUrl(panel: 'admin', isAbsolute: false) }}"
                        class="skyvip-card__link">
                        Ver todas
                    </a>
                    @endcan
                </header>

                <div class="skyvip-card__body">
                    <div class="skyvip-alert-list">
                        @forelse ($alerts as $alert)
                        <article class="skyvip-alert skyvip-alert--{{ $alert['tone'] }}">
                            <div class="skyvip-alert__icon">
                                <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-5" />
                            </div>

                            <div class="skyvip-alert__copy">
                                <strong>{{ $alert['title'] }}</strong>
                                <span>{{ $alert['message'] }}</span>
                                <small>{{ $alert['context'] }} · {{ $alert['date'] }}</small>
                            </div>

                            <span class="skyvip-pill skyvip-pill--{{ $alert['tone'] }}">
                                {{ $alert['severity'] }}
                            </span>
                        </article>
                        @empty
                        <div class="skyvip-empty">
                            <x-filament::icon icon="heroicon-m-check-circle" class="size-7" />
                            <span>Sin alertas activas.</span>
                        </div>
                        @endforelse
                    </div>
                </div>
            </article>
        </section>

        {{-- ANALÍTICA Y FLOTA --}}
        <section class="skyvip-analysis-grid">
            {{-- RESUMEN DE FLOTA --}}
            <article class="skyvip-card">
                <header class="skyvip-card__header">
                    <div>
                        <span class="skyvip-card__eyebrow">Disponibilidad</span>
                        <h2>Resumen de flota</h2>
                    </div>

                    <span class="skyvip-counter">{{ $fleet['total'] }}</span>
                </header>

                <div class="skyvip-card__body">
                    <div class="skyvip-fleet">
                        <div class="skyvip-fleet__overview">
                            <div class="skyvip-fleet__donut"
                                style="background: conic-gradient({{ $fleet['donut_gradient'] }});">
                                <div>
                                    <strong>{{ $fleet['total'] }}</strong>
                                    <span>Aeronaves</span>
                                </div>
                            </div>

                            <div class="skyvip-fleet__legend">
                                @foreach ($fleet['donut'] as $segment)
                                <div>
                                    <span
                                        class="skyvip-fleet__legend-dot skyvip-fleet__legend-dot--{{ $segment['tone'] }}"></span>
                                    <strong>{{ $segment['value'] }}</strong>
                                    <span>{{ $segment['label'] }}</span>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="skyvip-fleet__metrics">
                            <div>
                                <span>Disponibles</span>
                                <strong>{{ $fleet['available'] }}</strong>
                            </div>
                            <div>
                                <span>Total</span>
                                <strong>{{ $fleet['total'] }}</strong>
                            </div>
                            <div>
                                <span>Disponibilidad</span>
                                <strong>
                                    {{ $fleet['total'] > 0 ? round(($fleet['available'] / $fleet['total']) * 100) : 0
                                    }}%
                                </strong>
                            </div>
                        </div>

                        <div class="skyvip-fleet__aircraft">
                            @forelse (collect($fleet['aircraft'])->take(4) as $aircraft)
                            <article class="skyvip-aircraft-row">
                                <div class="skyvip-aircraft-row__icon">
                                    <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4" />
                                </div>

                                <div class="skyvip-aircraft-row__copy">
                                    <strong>{{ $aircraft['registration'] }}</strong>
                                    <span>{{ $aircraft['model'] }}</span>
                                    <small>Hobbs {{ $aircraft['hobbs'] }} · Flight {{ $aircraft['flight'] }}</small>
                                </div>

                                <div class="skyvip-aircraft-row__status">
                                    <span class="skyvip-pill skyvip-pill--{{ $aircraft['status_tone'] }}">
                                        {{ $aircraft['status'] }}
                                    </span>
                                    <small>{{ $aircraft['next_maintenance'] }}</small>
                                </div>
                            </article>
                            @empty
                            <div class="skyvip-empty">No hay aeronaves registradas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </article>

            {{-- PANEL DINÁMICO --}}
            <article class="skyvip-card skyvip-card--analytics">
                <header class="skyvip-card__header">
                    <div>
                        <span class="skyvip-card__eyebrow">Análisis</span>
                        <h2>{{ $primary['title'] }}</h2>
                    </div>

                    @if ($primary['type'] === 'trend')
                    <div class="skyvip-segmented">
                        <button type="button" wire:click="$set('trendDays', 7)" @class(['is-active'=> $primary['range']
                            === 7])
                            >
                            7 días
                        </button>

                        <button type="button" wire:click="$set('trendDays', 30)" @class(['is-active'=> $primary['range']
                            === 30])
                            >
                            30 días
                        </button>
                    </div>
                    @endif
                </header>

                <div class="skyvip-card__body">
                    @if ($primary['type'] === 'trend')
                    @php
                    $trendDays = collect($primary['trend']['days'] ?? []);
                    $trendCount = max(1, $trendDays->count());
                    @endphp

                    <div class="skyvip-finance-chart" aria-label="Ingresos versus costos">
                        <div class="skyvip-finance-chart__legend">
                            <span>
                                <i class="is-revenue"></i>
                                Ingresos
                            </span>
                            <span>
                                <i class="is-cost"></i>
                                Costos
                            </span>
                            <span>
                                <i class="is-margin"></i>
                                Margen
                            </span>
                        </div>

                        <div class="skyvip-finance-chart__plot"
                            style="grid-template-columns: repeat({{ $trendCount }}, minmax(1.7rem, 1fr));">
                            @foreach ($trendDays as $day)
                            <div class="skyvip-finance-chart__group">
                                <div class="skyvip-finance-chart__bars">
                                    <div class="skyvip-finance-chart__bar is-revenue"
                                        style="height: {{ max(3, $day['revenue_height']) }}%;">
                                        <span>{{ $day['revenue'] }}</span>
                                    </div>

                                    <div class="skyvip-finance-chart__bar is-cost"
                                        style="height: {{ max(3, $day['cost_height']) }}%;">
                                        <span>{{ $day['costs'] }}</span>
                                    </div>
                                </div>

                                <div class="skyvip-finance-chart__margin {{ $day['margin_cents'] >= 0 ? 'is-positive' : 'is-negative' }}"
                                    style="opacity: {{ $day['margin_opacity'] }}"></div>

                                <small>{{ $day['label'] }}</small>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @elseif ($primary['type'] === 'maintenance')
                    <div class="skyvip-event-list">
                        @forelse ($primary['items'] as $event)
                        <article class="skyvip-event">
                            <div class="skyvip-event__icon">
                                <x-filament::icon icon="heroicon-m-wrench-screwdriver" class="size-5" />
                            </div>

                            <div class="skyvip-event__copy">
                                <strong>{{ $event['title'] }}</strong>
                                <span>{{ $event['aircraft'] }} · {{ $event['counters'] }}</span>
                            </div>

                            <div class="skyvip-event__status">
                                <span class="skyvip-pill skyvip-pill--{{ $event['status_tone'] }}">
                                    {{ $event['status'] }}
                                </span>
                                <small>{{ $event['due'] }}</small>
                            </div>
                        </article>
                        @empty
                        <div class="skyvip-empty">Sin eventos de mantenimiento programados.</div>
                        @endforelse
                    </div>
                    @else
                    <div class="skyvip-flight-list">
                        @forelse ($primary['items'] as $flight)
                        @include('filament.pages.partials.dashboard-flight-row', ['flight' => $flight])
                        @empty
                        <div class="skyvip-empty">No hay vuelos en este bloque.</div>
                        @endforelse
                    </div>
                    @endif
                </div>
            </article>
        </section>

        {{-- NAVEGACIÓN INFERIOR MÓVIL --}}
        <nav class="skyvip-mobile-nav" aria-label="Navegación principal">
            <a href="#" class="is-active">
                <x-filament::icon icon="heroicon-m-home" class="size-5" />
                <span>Inicio</span>
            </a>
            <a href="#">
                <x-filament::icon icon="heroicon-m-paper-airplane" class="size-5" />
                <span>Vuelos</span>
            </a>
            <a href="#">
                <x-filament::icon icon="heroicon-m-cube" class="size-5" />
                <span>Flota</span>
            </a>
            <a href="#">
                <x-filament::icon icon="heroicon-m-banknotes" class="size-5" />
                <span>Finanzas</span>
            </a>
            <a href="#">
                <x-filament::icon icon="heroicon-m-ellipsis-horizontal" class="size-5" />
                <span>Más</span>
            </a>
        </nav>
    </div>
</div>

<style>
    :root {
        --skyvip-bg: #030b14;
        --skyvip-bg-soft: #071523;
        --skyvip-panel: rgba(8, 26, 44, .88);
        --skyvip-panel-strong: rgba(7, 22, 37, .96);
        --skyvip-border: rgba(133, 174, 207, .16);
        --skyvip-border-strong: rgba(133, 174, 207, .26);
        --skyvip-text: #f4f9ff;
        --skyvip-muted: #91a8bc;
        --skyvip-blue: #2aa9ff;
        --skyvip-green: #52db7f;
        --skyvip-amber: #f5b83d;
        --skyvip-red: #ff6845;
    }

    .skyvip-dashboard {
        margin: -1rem;
        min-height: calc(100vh - 2rem);
        color: var(--skyvip-text);
        background:
            radial-gradient(circle at 20% 0%, rgba(42, 169, 255, .14), transparent 30rem),
            radial-gradient(circle at 90% 100%, rgba(82, 219, 127, .06), transparent 30rem),
            linear-gradient(145deg, #020811, #061524 48%, #020a13);
        border-radius: 1.25rem;
        overflow: hidden;
        font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    .skyvip-dashboard *,
    .skyvip-dashboard *::before,
    .skyvip-dashboard *::after {
        box-sizing: border-box;
    }

    .skyvip-dashboard__shell {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: .9rem;
        width: min(100%, 96rem);
        min-height: 100vh;
        margin-inline: auto;
        padding: 1rem 1rem 5.8rem;
    }

    .skyvip-dashboard__shell::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        opacity: .17;
        background-image:
            linear-gradient(rgba(131, 173, 207, .045) 1px, transparent 1px),
            linear-gradient(90deg, rgba(131, 173, 207, .035) 1px, transparent 1px);
        background-size: 38px 38px;
        mask-image: linear-gradient(to bottom, #000, transparent 88%);
    }

    .skyvip-dashboard__shell>* {
        position: relative;
        z-index: 1;
    }

    /* Topbar */
    .skyvip-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        min-height: 4.3rem;
    }

    .skyvip-topbar__brand,
    .skyvip-topbar__right,
    .skyvip-topbar__user,
    .skyvip-topbar__datetime {
        display: flex;
        align-items: center;
    }

    .skyvip-topbar__brand {
        gap: .8rem;
        min-width: 0;
    }

    .skyvip-topbar__logo {
        display: grid;
        place-items: center;
        width: 2.85rem;
        height: 2.85rem;
        color: #63c5ff;
        background:
            linear-gradient(145deg, rgba(42, 169, 255, .22), rgba(42, 169, 255, .04));
        border: 1px solid rgba(83, 190, 255, .22);
        border-radius: .9rem;
        box-shadow: inset 0 0 1.4rem rgba(42, 169, 255, .08);
        flex: 0 0 auto;
    }

    .skyvip-topbar__brand-copy {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .skyvip-topbar__brand-name {
        color: #fff;
        font-size: clamp(1.35rem, 4vw, 2rem);
        font-weight: 800;
        line-height: 1;
        letter-spacing: .055em;
    }

    .skyvip-topbar__brand-subtitle {
        margin-top: .28rem;
        color: var(--skyvip-muted);
        font-size: .72rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .skyvip-topbar__right {
        justify-content: flex-end;
        gap: .7rem;
        flex: 0 0 auto;
    }

    .skyvip-topbar__datetime {
        flex-direction: column;
        align-items: flex-end;
        padding-right: .75rem;
        border-right: 1px solid var(--skyvip-border);
    }

    .skyvip-topbar__datetime strong {
        color: #fff;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1rem;
        line-height: 1;
    }

    .skyvip-topbar__datetime span,
    .skyvip-topbar__datetime small {
        color: var(--skyvip-muted);
        font-size: .62rem;
        line-height: 1.35;
    }

    .skyvip-topbar__notification {
        position: relative;
        display: grid;
        place-items: center;
        width: 2.4rem;
        height: 2.4rem;
        color: #c9d9e8;
        background: rgba(10, 31, 51, .68);
        border: 1px solid var(--skyvip-border);
        border-radius: .75rem;
        cursor: pointer;
    }

    .skyvip-topbar__notification span {
        position: absolute;
        top: -.25rem;
        right: -.2rem;
        display: grid;
        place-items: center;
        min-width: 1rem;
        height: 1rem;
        padding-inline: .2rem;
        color: #fff;
        background: var(--skyvip-red);
        border: 2px solid #071523;
        border-radius: 999px;
        font-size: .55rem;
        font-weight: 800;
    }

    .skyvip-topbar__user {
        gap: .55rem;
        min-width: 0;
    }

    .skyvip-topbar__avatar {
        display: grid;
        place-items: center;
        width: 2.35rem;
        height: 2.35rem;
        color: #fff;
        background: linear-gradient(145deg, #1b86c7, #0d3d63);
        border: 1px solid rgba(115, 206, 255, .35);
        border-radius: 50%;
        font-size: .7rem;
        font-weight: 800;
        box-shadow: 0 0 1rem rgba(42, 169, 255, .14);
    }

    .skyvip-topbar__user>div:last-child {
        display: flex;
        flex-direction: column;
        max-width: 9rem;
    }

    .skyvip-topbar__user strong,
    .skyvip-topbar__user span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .skyvip-topbar__user strong {
        color: #fff;
        font-size: .76rem;
    }

    .skyvip-topbar__user span {
        color: var(--skyvip-muted);
        font-size: .64rem;
    }

    /* Status */
    .skyvip-statusbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .8rem;
        min-height: 2.65rem;
        padding: .55rem .85rem;
        background: linear-gradient(180deg, rgba(12, 35, 56, .8), rgba(6, 22, 38, .8));
        border: 1px solid var(--skyvip-border);
        border-radius: .8rem;
        box-shadow: inset 0 0 1rem rgba(104, 173, 220, .035);
    }

    .skyvip-statusbar__item {
        display: flex;
        align-items: center;
        gap: .45rem;
        color: #c6d6e4;
        font-size: .7rem;
    }

    .skyvip-statusbar__item strong {
        font-weight: 700;
    }

    .skyvip-statusbar__dot {
        width: .55rem;
        height: .55rem;
        background: var(--skyvip-green);
        border-radius: 50%;
        box-shadow: 0 0 .85rem rgba(82, 219, 127, .65);
        animation: skyvip-pulse 2.2s ease-in-out infinite;
    }

    @keyframes skyvip-pulse {
        50% {
            opacity: .5;
            transform: scale(.82);
        }
    }

    /* Instruments */
    .skyvip-instruments {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .55rem;
        padding: .55rem;
        background: rgba(1, 8, 15, .36);
        border: 1px solid rgba(137, 177, 208, .1);
        border-radius: 1rem;
    }

    .skyvip-instrument {
        position: relative;
        min-width: 0;
        padding: .7rem .55rem .55rem;
        background:
            radial-gradient(circle at 9px 9px, #637384 0 1px, #152230 2px 4px, transparent 5px),
            radial-gradient(circle at calc(100% - 9px) 9px, #637384 0 1px, #152230 2px 4px, transparent 5px),
            radial-gradient(circle at 9px calc(100% - 9px), #637384 0 1px, #152230 2px 4px, transparent 5px),
            radial-gradient(circle at calc(100% - 9px) calc(100% - 9px), #637384 0 1px, #152230 2px 4px, transparent 5px),
            linear-gradient(145deg, rgba(17, 39, 60, .96), rgba(4, 15, 27, .98));
        border: 1px solid rgba(142, 180, 211, .16);
        border-radius: .72rem;
        box-shadow:
            inset 0 0 1.35rem rgba(73, 133, 178, .035),
            0 .45rem 1rem rgba(0, 0, 0, .16);
        overflow: hidden;
    }

    .skyvip-instrument::after {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(130deg, rgba(255, 255, 255, .035), transparent 32%);
    }

    .skyvip-instrument__heading {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .3rem;
        min-height: 2rem;
        color: #d6e4ef;
        font-size: clamp(.54rem, 1.7vw, .67rem);
        font-weight: 750;
        line-height: 1.15;
        text-align: center;
        text-transform: uppercase;
        letter-spacing: .025em;
    }

    .skyvip-instrument__heading svg {
        color: var(--instrument-accent);
        flex: 0 0 auto;
    }

    .skyvip-instrument__dial {
        position: relative;
        height: clamp(5.5rem, 20vw, 8rem);
        overflow: hidden;
    }

    .skyvip-instrument__ring {
        position: absolute;
        top: .2rem;
        left: 50%;
        width: clamp(8rem, 28vw, 12rem);
        aspect-ratio: 1;
        transform: translateX(-50%);
        border-radius: 50%;
        background:
            conic-gradient(from 270deg,
                var(--instrument-accent) 0deg var(--instrument-progress),
                rgba(111, 144, 172, .18) var(--instrument-progress) 180deg,
                transparent 180deg 360deg);
        -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - .62rem), #000 0);
        mask: radial-gradient(farthest-side, transparent calc(100% - .62rem), #000 0);
        filter: drop-shadow(0 0 .5rem rgba(var(--instrument-rgb), .22));
    }

    .skyvip-instrument__ticks {
        position: absolute;
        top: .2rem;
        left: 50%;
        width: clamp(8rem, 28vw, 12rem);
        aspect-ratio: 1;
        transform: translateX(-50%);
        border-radius: 50%;
        background: repeating-conic-gradient(from 270deg,
                rgba(215, 233, 246, .65) 0deg 1deg,
                transparent 1deg 9deg);
        -webkit-mask:
            radial-gradient(farthest-side, transparent calc(100% - .3rem), #000 0) top / 100% 100%,
            linear-gradient(#000 0 0) top / 100% 50% no-repeat;
        mask:
            radial-gradient(farthest-side, transparent calc(100% - .3rem), #000 0) top / 100% 100%,
            linear-gradient(#000 0 0) top / 100% 50% no-repeat;
        opacity: .5;
    }

    .skyvip-instrument__needle {
        position: absolute;
        left: 50%;
        bottom: .35rem;
        width: 38%;
        height: 2px;
        transform: rotate(var(--instrument-needle));
        transform-origin: left center;
        background: linear-gradient(to right, #f5fbff, rgba(245, 251, 255, .12));
        border-radius: 999px;
        box-shadow: 0 0 .35rem rgba(255, 255, 255, .18);
    }

    .skyvip-instrument__hub {
        position: absolute;
        left: 50%;
        bottom: .05rem;
        width: .6rem;
        height: .6rem;
        transform: translateX(-50%);
        background: radial-gradient(circle at 35% 30%, #f4f8fb, #718293 35%, #172331 70%);
        border: 1px solid #8294a6;
        border-radius: 50%;
        box-shadow: 0 0 .5rem rgba(0, 0, 0, .65);
    }

    .skyvip-instrument__readout {
        position: absolute;
        inset: 42% .25rem auto;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        pointer-events: none;
    }

    .skyvip-instrument__readout strong {
        max-width: 100%;
        color: var(--instrument-accent);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: clamp(1rem, 4.2vw, 1.9rem);
        font-weight: 600;
        line-height: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        text-shadow: 0 0 1rem rgba(var(--instrument-rgb), .34);
    }

    .skyvip-instrument__readout span {
        margin-top: .24rem;
        color: #a5b8c9;
        font-size: clamp(.48rem, 1.5vw, .65rem);
        line-height: 1.1;
    }

    .skyvip-instrument__footer {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: .25rem;
        margin-top: -.1rem;
        color: #8198ab;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .52rem;
    }

    .skyvip-instrument__footer> :last-child {
        text-align: right;
    }

    .skyvip-instrument__trend {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .15rem;
        color: var(--instrument-accent);
        font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        font-size: .55rem;
        font-weight: 700;
    }

    /* General cards */
    .skyvip-operation-grid,
    .skyvip-analysis-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: .8rem;
    }

    .skyvip-card {
        min-width: 0;
        background:
            linear-gradient(145deg, rgba(10, 31, 51, .9), rgba(5, 19, 33, .94));
        border: 1px solid var(--skyvip-border);
        border-radius: .9rem;
        box-shadow: inset 0 0 1.5rem rgba(91, 149, 192, .025);
        overflow: hidden;
    }

    .skyvip-card__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        min-height: 3.35rem;
        padding: .72rem .85rem;
        border-bottom: 1px solid rgba(132, 173, 207, .09);
    }

    .skyvip-card__eyebrow {
        display: block;
        margin-bottom: .12rem;
        color: #7690a5;
        font-size: .55rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .08em;
    }

    .skyvip-card__header h2 {
        margin: 0;
        color: #f5f9fd;
        font-size: .92rem;
        font-weight: 750;
    }

    .skyvip-card__body {
        padding: .65rem;
    }

    .skyvip-card__link {
        color: #35b0ff;
        font-size: .68rem;
        font-weight: 700;
        text-decoration: none;
    }

    .skyvip-counter {
        display: grid;
        place-items: center;
        min-width: 2rem;
        height: 2rem;
        padding-inline: .45rem;
        color: #54bcff;
        background: rgba(42, 169, 255, .08);
        border: 1px solid rgba(42, 169, 255, .18);
        border-radius: .55rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .74rem;
        font-weight: 800;
    }

    /* Flight rows: style existing partial without replacing its logic */
    .skyvip-flight-list {
        display: flex;
        flex-direction: column;
        gap: .42rem;
    }

    .skyvip-flight-list>* {
        min-width: 0;
        padding: .62rem .7rem !important;
        color: #dce8f2 !important;
        background:
            linear-gradient(145deg, rgba(17, 42, 66, .72), rgba(8, 25, 42, .8)) !important;
        border: 1px solid rgba(135, 176, 207, .1) !important;
        border-radius: .66rem !important;
        box-shadow: none !important;
        transition: border-color .2s ease, background .2s ease, transform .2s ease !important;
    }

    .skyvip-flight-list>*:hover {
        background:
            linear-gradient(145deg, rgba(20, 50, 79, .8), rgba(9, 29, 49, .9)) !important;
        border-color: rgba(48, 169, 255, .26) !important;
        transform: translateY(-1px);
    }

    .skyvip-flight-list :is(h1, h2, h3, h4, strong, .font-medium, .font-semibold, .font-bold) {
        color: #f5f9fd !important;
    }

    .skyvip-flight-list :is(p, small, span, .text-gray-500, .text-gray-600, .text-slate-500, .text-slate-600) {
        color: #92a8ba;
    }

    /* Alerts */
    .skyvip-alert-list,
    .skyvip-event-list {
        display: flex;
        flex-direction: column;
        gap: .42rem;
    }

    .skyvip-alert,
    .skyvip-event {
        display: grid;
        grid-template-columns: 2.15rem minmax(0, 1fr) auto;
        align-items: center;
        gap: .55rem;
        padding: .62rem .7rem;
        background: rgba(16, 38, 60, .62);
        border: 1px solid rgba(131, 172, 204, .09);
        border-radius: .66rem;
    }

    .skyvip-alert--danger {
        border-color: rgba(255, 104, 69, .18);
    }

    .skyvip-alert--warning {
        border-color: rgba(245, 184, 61, .16);
    }

    .skyvip-alert--primary {
        border-color: rgba(42, 169, 255, .16);
    }

    .skyvip-alert__icon,
    .skyvip-event__icon {
        display: grid;
        place-items: center;
        width: 2.15rem;
        height: 2.15rem;
        color: var(--skyvip-blue);
        background: rgba(42, 169, 255, .08);
        border-radius: .55rem;
    }

    .skyvip-alert--danger .skyvip-alert__icon {
        color: var(--skyvip-red);
        background: rgba(255, 104, 69, .08);
    }

    .skyvip-alert--warning .skyvip-alert__icon {
        color: var(--skyvip-amber);
        background: rgba(245, 184, 61, .08);
    }

    .skyvip-alert__copy,
    .skyvip-event__copy {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .skyvip-alert__copy strong,
    .skyvip-event__copy strong {
        color: #f5f9fd;
        font-size: .72rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .skyvip-alert__copy span,
    .skyvip-event__copy span {
        margin-top: .12rem;
        color: #a1b3c2;
        font-size: .64rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .skyvip-alert__copy small,
    .skyvip-event__status small {
        margin-top: .1rem;
        color: #788fa4;
        font-size: .56rem;
    }

    .skyvip-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 1.35rem;
        padding: .16rem .48rem;
        border-radius: 999px;
        font-size: .55rem;
        font-weight: 800;
        line-height: 1;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .skyvip-pill--success {
        color: #9af2b8;
        background: rgba(82, 219, 127, .13);
        border: 1px solid rgba(82, 219, 127, .16);
    }

    .skyvip-pill--primary {
        color: #9bdcff;
        background: rgba(42, 169, 255, .13);
        border: 1px solid rgba(42, 169, 255, .16);
    }

    .skyvip-pill--warning {
        color: #ffdc91;
        background: rgba(245, 184, 61, .13);
        border: 1px solid rgba(245, 184, 61, .16);
    }

    .skyvip-pill--danger {
        color: #ffb29f;
        background: rgba(255, 104, 69, .13);
        border: 1px solid rgba(255, 104, 69, .16);
    }

    .skyvip-pill--neutral {
        color: #c4d1dc;
        background: rgba(137, 164, 187, .12);
        border: 1px solid rgba(137, 164, 187, .15);
    }

    /* Fleet */
    .skyvip-fleet {
        display: flex;
        flex-direction: column;
        gap: .7rem;
    }

    .skyvip-fleet__overview {
        display: grid;
        grid-template-columns: minmax(6.5rem, 8rem) minmax(0, 1fr);
        align-items: center;
        gap: .8rem;
    }

    .skyvip-fleet__donut {
        display: grid;
        place-items: center;
        width: min(100%, 8rem);
        aspect-ratio: 1;
        margin-inline: auto;
        border-radius: 50%;
        box-shadow: inset 0 0 1rem rgba(0, 0, 0, .35);
    }

    .skyvip-fleet__donut>div {
        display: grid;
        place-items: center;
        width: 69%;
        aspect-ratio: 1;
        text-align: center;
        background: radial-gradient(circle at 45% 30%, #17324d, #071522 72%);
        border: 1px solid rgba(137, 176, 207, .11);
        border-radius: 50%;
    }

    .skyvip-fleet__donut strong {
        color: #fff;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1.55rem;
        line-height: 1;
    }

    .skyvip-fleet__donut span {
        color: #91a5b7;
        font-size: .52rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .skyvip-fleet__legend {
        display: flex;
        flex-direction: column;
        gap: .36rem;
    }

    .skyvip-fleet__legend>div {
        display: grid;
        grid-template-columns: .55rem 1.3rem minmax(0, 1fr);
        align-items: center;
        gap: .3rem;
        color: #a9bac8;
        font-size: .64rem;
    }

    .skyvip-fleet__legend strong {
        color: #f3f8fc;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .7rem;
    }

    .skyvip-fleet__legend-dot {
        width: .48rem;
        height: .48rem;
        border-radius: 50%;
    }

    .skyvip-fleet__legend-dot--success {
        background: var(--skyvip-green);
    }

    .skyvip-fleet__legend-dot--primary {
        background: var(--skyvip-blue);
    }

    .skyvip-fleet__legend-dot--warning {
        background: var(--skyvip-amber);
    }

    .skyvip-fleet__legend-dot--danger {
        background: var(--skyvip-red);
    }

    .skyvip-fleet__metrics {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        border-top: 1px solid rgba(132, 173, 207, .09);
        border-bottom: 1px solid rgba(132, 173, 207, .09);
    }

    .skyvip-fleet__metrics>div {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .18rem;
        padding: .65rem .3rem;
        text-align: center;
    }

    .skyvip-fleet__metrics>div+div {
        border-left: 1px solid rgba(132, 173, 207, .09);
    }

    .skyvip-fleet__metrics span {
        color: #8399ac;
        font-size: .57rem;
    }

    .skyvip-fleet__metrics strong {
        color: #f4f8fc;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1rem;
    }

    .skyvip-fleet__aircraft {
        display: flex;
        flex-direction: column;
        gap: .38rem;
    }

    .skyvip-aircraft-row {
        display: grid;
        grid-template-columns: 1.85rem minmax(0, 1fr) auto;
        align-items: center;
        gap: .48rem;
        padding: .5rem .6rem;
        background: rgba(16, 38, 60, .5);
        border: 1px solid rgba(131, 172, 204, .075);
        border-radius: .58rem;
    }

    .skyvip-aircraft-row__icon {
        display: grid;
        place-items: center;
        width: 1.85rem;
        height: 1.85rem;
        color: #65c7ff;
        background: rgba(42, 169, 255, .08);
        border-radius: 50%;
    }

    .skyvip-aircraft-row__copy,
    .skyvip-aircraft-row__status {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .skyvip-aircraft-row__copy strong {
        color: #f5f9fd;
        font-size: .67rem;
    }

    .skyvip-aircraft-row__copy span,
    .skyvip-aircraft-row__copy small,
    .skyvip-aircraft-row__status small {
        color: #879db0;
        font-size: .55rem;
    }

    .skyvip-aircraft-row__status {
        align-items: flex-end;
        gap: .12rem;
    }

    /* Financial chart */
    .skyvip-finance-chart {
        min-width: 0;
    }

    .skyvip-finance-chart__legend {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem;
        margin-bottom: .55rem;
    }

    .skyvip-finance-chart__legend span {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        color: #a6b6c4;
        font-size: .62rem;
        font-weight: 700;
    }

    .skyvip-finance-chart__legend i {
        width: .5rem;
        height: .5rem;
        border-radius: .12rem;
    }

    .skyvip-finance-chart__legend .is-revenue {
        background: var(--skyvip-blue);
    }

    .skyvip-finance-chart__legend .is-cost {
        background: var(--skyvip-red);
    }

    .skyvip-finance-chart__legend .is-margin {
        background: var(--skyvip-green);
    }

    .skyvip-finance-chart__plot {
        display: grid;
        align-items: end;
        gap: .34rem;
        min-height: 13rem;
        padding: .65rem .4rem .2rem;
        overflow-x: auto;
        background:
            repeating-linear-gradient(to top,
                rgba(131, 172, 204, .055) 0 1px,
                transparent 1px 20%);
        border-radius: .55rem;
    }

    .skyvip-finance-chart__group {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        gap: .24rem;
        height: 100%;
    }

    .skyvip-finance-chart__bars {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: .12rem;
        width: 100%;
        height: 10.5rem;
    }

    .skyvip-finance-chart__bar {
        position: relative;
        width: min(1rem, 42%);
        min-height: .2rem;
        border-radius: .16rem .16rem 0 0;
        cursor: default;
    }

    .skyvip-finance-chart__bar.is-revenue {
        background: linear-gradient(180deg, #45bdff, #1267d1);
        box-shadow: 0 0 .55rem rgba(42, 169, 255, .12);
    }

    .skyvip-finance-chart__bar.is-cost {
        background: linear-gradient(180deg, #ff8c66, #e64626);
        box-shadow: 0 0 .55rem rgba(255, 104, 69, .1);
    }

    .skyvip-finance-chart__bar span {
        position: absolute;
        left: 50%;
        top: -.95rem;
        transform: translateX(-50%);
        color: #cad8e4;
        font-size: .47rem;
        white-space: nowrap;
        opacity: 0;
        transition: opacity .15s ease;
    }

    .skyvip-finance-chart__bar:hover span {
        opacity: 1;
    }

    .skyvip-finance-chart__margin {
        width: 1.45rem;
        height: .18rem;
        border-radius: 999px;
    }

    .skyvip-finance-chart__margin.is-positive {
        background: var(--skyvip-green);
    }

    .skyvip-finance-chart__margin.is-negative {
        background: var(--skyvip-red);
    }

    .skyvip-finance-chart__group small {
        color: #8095a8;
        font-size: .5rem;
        white-space: nowrap;
    }

    .skyvip-segmented {
        display: inline-flex;
        gap: .18rem;
        padding: .18rem;
        background: rgba(1, 8, 15, .48);
        border: 1px solid rgba(132, 173, 207, .1);
        border-radius: .55rem;
    }

    .skyvip-segmented button {
        padding: .28rem .55rem;
        color: #8299ac;
        background: transparent;
        border: 0;
        border-radius: .38rem;
        font-size: .58rem;
        font-weight: 800;
        cursor: pointer;
    }

    .skyvip-segmented button.is-active {
        color: #fff;
        background: linear-gradient(180deg, #1c9df1, #0e6eae);
        box-shadow: 0 .2rem .65rem rgba(42, 169, 255, .2);
    }

    .skyvip-event__status {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: .12rem;
    }

    .skyvip-empty {
        display: grid;
        place-items: center;
        gap: .45rem;
        min-height: 6rem;
        padding: 1rem;
        color: #8ca1b3;
        background: rgba(5, 18, 31, .35);
        border: 1px dashed rgba(132, 173, 207, .13);
        border-radius: .6rem;
        font-size: .7rem;
        text-align: center;
    }

    /* Bottom nav */
    .skyvip-mobile-nav {
        position: fixed;
        right: .75rem;
        bottom: .6rem;
        left: .75rem;
        z-index: 30;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: .12rem;
        padding: .38rem;
        background: rgba(2, 11, 20, .93);
        border: 1px solid rgba(133, 174, 207, .16);
        border-radius: .9rem;
        box-shadow: 0 .7rem 2rem rgba(0, 0, 0, .42);
        backdrop-filter: blur(18px);
    }

    .skyvip-mobile-nav a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .15rem;
        padding: .45rem .15rem;
        color: #73899c;
        border-radius: .55rem;
        font-size: .55rem;
        font-weight: 700;
        text-decoration: none;
    }

    .skyvip-mobile-nav a.is-active {
        color: #44b5ff;
        background: rgba(42, 169, 255, .07);
    }

    /* Responsive */
    @media (max-width: 359px) {
        .skyvip-instruments {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .skyvip-topbar__datetime {
            display: none;
        }

        .skyvip-topbar__user>div:last-child {
            display: none;
        }
    }

    @media (max-width: 540px) {
        .skyvip-dashboard {
            margin: -1.25rem;
            border-radius: 0;
        }

        .skyvip-dashboard__shell {
            padding: .75rem .72rem 5.6rem;
            gap: .72rem;
        }

        .skyvip-topbar__brand-subtitle,
        .skyvip-statusbar__item--desktop {
            display: none;
        }

        .skyvip-topbar__right {
            gap: .45rem;
        }

        .skyvip-topbar__user>div:last-child {
            max-width: 5.5rem;
        }

        .skyvip-topbar__datetime span {
            display: none;
        }

        .skyvip-instruments {
            gap: .42rem;
            padding: .42rem;
        }

        .skyvip-instrument {
            padding-inline: .42rem;
        }

        .skyvip-alert {
            grid-template-columns: 2rem minmax(0, 1fr);
        }

        .skyvip-alert>.skyvip-pill {
            grid-column: 2;
            justify-self: flex-start;
        }

        .skyvip-event {
            grid-template-columns: 2rem minmax(0, 1fr);
        }

        .skyvip-event__status {
            grid-column: 2;
            align-items: flex-start;
        }

        .skyvip-fleet__overview {
            grid-template-columns: 6.8rem minmax(0, 1fr);
        }

        .skyvip-aircraft-row {
            grid-template-columns: 1.75rem minmax(0, 1fr);
        }

        .skyvip-aircraft-row__status {
            grid-column: 2;
            align-items: flex-start;
        }
    }

    @media (min-width: 640px) {
        .skyvip-dashboard {
            margin: 0;
        }

        .skyvip-dashboard__shell {
            min-height: auto;
            padding: 1.15rem 1.25rem;
        }

        .skyvip-operation-grid,
        .skyvip-analysis-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .skyvip-instruments {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .skyvip-mobile-nav {
            display: none;
        }
    }

    @media (min-width: 1024px) {
        .skyvip-dashboard__shell {
            padding: 1.35rem 1.5rem;
        }

        .skyvip-instruments {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .skyvip-operation-grid {
            grid-template-columns: 1.12fr .88fr;
        }

        .skyvip-analysis-grid {
            grid-template-columns: .82fr 1.18fr;
        }
    }
</style>