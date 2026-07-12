<x-filament-panels::page>
    @php
        $upcomingFlights = $this->upcomingFlights();
        $assignedAlerts = $this->assignedAlerts();
    @endphp

    <div class="space-y-6">
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->summaryItems() as $item)
                <article @class([
                    'min-w-0 rounded-lg border bg-[var(--skyvip-surface)] p-4',
                    'border-[var(--skyvip-primary)]/50' => $item['tone'] === 'primary',
                    'border-[var(--skyvip-warning)]/60' => $item['tone'] === 'warning',
                    'border-[var(--skyvip-success)]/60' => $item['tone'] === 'success',
                    'border-[var(--skyvip-danger)]/70' => $item['tone'] === 'danger',
                ])>
                    <div class="text-xs font-medium uppercase text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-2xl font-semibold leading-tight text-[var(--skyvip-text)] tabular-nums">{{ $item['value'] }}</div>
                </article>
            @endforeach
        </section>

        <section class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <div class="space-y-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Proximos vuelos</h2>

                <div class="overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                    @forelse ($upcomingFlights as $flight)
                        <a
                            href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false) }}"
                            class="grid gap-2 border-b border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 last:border-b-0 sm:grid-cols-[5rem_minmax(0,1fr)_8rem] sm:items-center"
                        >
                            <div class="text-sm font-semibold text-[var(--skyvip-primary)]">
                                {{ $flight->scheduled_departure_at?->format('H:i') ?? '--:--' }}
                            </div>
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-[var(--skyvip-text)]">
                                    {{ $flight->route?->name ?? 'Ruta pendiente' }}
                                </div>
                                <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">
                                    {{ $flight->aircraft?->registration ?? 'Aeronave pendiente' }}
                                </div>
                            </div>
                            <div class="text-xs font-medium uppercase text-[var(--skyvip-text-muted)] sm:text-right">
                                {{ $flight->status->value }}
                            </div>
                        </a>
                    @empty
                        <div class="bg-[var(--skyvip-surface)] p-4 text-sm text-[var(--skyvip-text-muted)]">
                            Sin vuelos asignados proximos.
                        </div>
                    @endforelse
                </div>
            </div>

            <aside class="space-y-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Alertas asignadas</h2>

                <div class="space-y-3">
                    @forelse ($assignedAlerts as $alert)
                        <article class="rounded-lg border border-[var(--skyvip-danger)]/70 bg-[var(--skyvip-surface)] p-4">
                            <div class="text-sm font-semibold text-[var(--skyvip-text)]">{{ $alert->title }}</div>
                            <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $alert->message }}</div>
                        </article>
                    @empty
                        <div class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 text-sm text-[var(--skyvip-text-muted)]">
                            Sin alertas asignadas abiertas.
                        </div>
                    @endforelse
                </div>
            </aside>
        </section>
    </div>
</x-filament-panels::page>
