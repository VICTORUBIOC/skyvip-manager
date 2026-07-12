<x-filament-panels::page>
    @php
        $recentMargins = $this->recentMargins();
    @endphp

    <div class="space-y-6">
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($this->summaryItems() as $item)
                <article @class([
                    'min-w-0 rounded-lg border bg-[var(--skyvip-surface)] p-4',
                    'border-[var(--skyvip-primary)]/50' => $item['tone'] === 'primary',
                    'border-[var(--skyvip-border)]' => $item['tone'] === 'neutral',
                    'border-[var(--skyvip-warning)]/60' => $item['tone'] === 'warning',
                    'border-[var(--skyvip-success)]/60' => $item['tone'] === 'success',
                ])>
                    <div class="text-xs font-medium uppercase text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-xl font-semibold leading-tight text-[var(--skyvip-text)] tabular-nums">{{ $item['value'] }}</div>
                </article>
            @endforeach
        </section>

        <section class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Margenes recientes</h2>
                <span class="text-xs text-[var(--skyvip-text-muted)]">Provisional</span>
            </div>

            <div class="overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                @forelse ($recentMargins as $entry)
                    <div class="grid gap-2 border-b border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_9rem] sm:items-center">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-[var(--skyvip-text)]">
                                Vuelo #{{ $entry->flight_id }}
                            </div>
                            <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">
                                {{ $entry->flight?->aircraft?->registration ?? 'Aeronave pendiente' }}
                            </div>
                        </div>
                        <div class="text-sm font-semibold text-[var(--skyvip-success)] sm:text-right">
                            USD {{ $entry->amount }}
                        </div>
                    </div>
                @empty
                    <div class="bg-[var(--skyvip-surface)] p-4 text-sm text-[var(--skyvip-text-muted)]">
                        Sin margenes directos registrados.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
