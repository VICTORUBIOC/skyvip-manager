<a
    href="{{ $flight['url'] }}"
    class="grid grid-cols-1 gap-3 bg-[var(--skyvip-surface)] p-4 transition hover:bg-[var(--skyvip-surface-muted)] md:grid-cols-[minmax(0,1.4fr)_8rem_8rem] md:items-center"
>
    <div class="min-w-0">
        <div class="truncate text-sm font-semibold text-[var(--skyvip-text)]">
            {{ $flight['origin'] }} -> {{ $flight['destination'] }}
        </div>
        <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-[var(--skyvip-text-muted)]">
            <span>{{ $flight['aircraft'] }}</span>
            <span>{{ $flight['model'] }}</span>
            <span>{{ $flight['pilot'] }}</span>
        </div>
    </div>
    <div class="text-sm text-[var(--skyvip-text)] md:text-right">
        <div>{{ $flight['date'] }}</div>
        <div class="text-xs text-[var(--skyvip-text-muted)]">{{ $flight['time'] }}</div>
    </div>
    <span @class([
        'w-fit rounded-md px-2 py-1 text-xs font-semibold md:justify-self-end',
        'bg-cyan-50 text-[var(--skyvip-primary)]' => $flight['status_tone'] === 'primary',
        'bg-green-50 text-[var(--skyvip-success)]' => $flight['status_tone'] === 'success',
        'bg-amber-50 text-[var(--skyvip-warning)]' => $flight['status_tone'] === 'warning',
        'bg-red-50 text-[var(--skyvip-danger)]' => $flight['status_tone'] === 'danger',
    ])>{{ $flight['status'] }}</span>
</a>
