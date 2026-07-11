<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($this->summaryItems() as $item)
            <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4">
                <div class="text-sm text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                <div class="mt-2 text-2xl font-semibold text-[var(--skyvip-text)]">{{ $item['value'] }}</div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
