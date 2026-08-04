@php
    $origin = $flight['origin']
        ?? $flight['departure']
        ?? null;

    $destination = $flight['destination']
        ?? $flight['arrival']
        ?? null;

    $route = $flight['route']
        ?? ($origin && $destination ? "{$origin} → {$destination}" : null)
        ?? $flight['title']
        ?? 'Ruta pendiente';

    $aircraft = $flight['aircraft']
        ?? $flight['registration']
        ?? $flight['aircraft_registration']
        ?? 'Sin aeronave';

    $aircraftModel = $flight['model']
        ?? $flight['aircraft_model']
        ?? null;

    $pilot = $flight['pilot']
        ?? $flight['captain']
        ?? $flight['instructor']
        ?? $flight['crew']
        ?? 'Tripulación pendiente';

    $time = $flight['time']
        ?? $flight['departure_time']
        ?? $flight['scheduled_time']
        ?? $flight['hour']
        ?? '--:--';

    $status = $flight['status']
        ?? 'Programado';

    $statusTone = $flight['status_tone']
        ?? $flight['tone']
        ?? 'primary';

    $url = $flight['url']
        ?? $flight['detail_url']
        ?? null;

    $statusClasses = match ($statusTone) {
        'success' => 'border-emerald-500/20 bg-emerald-500/10 text-emerald-300',
        'warning' => 'border-amber-500/20 bg-amber-500/10 text-amber-300',
        'danger' => 'border-red-500/20 bg-red-500/10 text-red-300',
        default => 'border-sky-500/20 bg-sky-500/10 text-sky-300',
    };

    $planeClasses = match ($statusTone) {
        'success' => 'border-emerald-500/20 bg-emerald-500/10 text-emerald-400',
        'warning' => 'border-amber-500/20 bg-amber-500/10 text-amber-400',
        'danger' => 'border-red-500/20 bg-red-500/10 text-red-400',
        default => 'border-sky-500/20 bg-sky-500/10 text-sky-400',
    };
@endphp

@if ($url)
    <a
        href="{{ $url }}"
        class="group flex items-center gap-3 rounded-lg border border-slate-700/80 bg-slate-800/60 p-3
            transition duration-200 hover:border-slate-600 hover:bg-slate-800"
    >
@else
    <div
        class="group flex items-center gap-3 rounded-lg border border-slate-700/80 bg-slate-800/60 p-3
            transition duration-200 hover:border-slate-600 hover:bg-slate-800"
    >
@endif

    <div
        class="grid size-10 shrink-0 place-items-center rounded-full border {{ $planeClasses }}"
    >
        <x-filament::icon
            icon="heroicon-m-paper-airplane"
            class="size-5 -rotate-45"
        />
    </div>

    <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-3">
            <div
                class="truncate text-sm font-semibold text-slate-100"
                title="{{ $route }}"
            >
                {{ $route }}
            </div>

            <div class="shrink-0 font-mono text-sm font-semibold tabular-nums text-white">
                {{ $time }}
            </div>
        </div>

        <div class="mt-1 flex min-w-0 items-center gap-1.5 text-xs text-slate-400">
            <span class="truncate font-mono">
                {{ $aircraft }}
            </span>

            @if ($aircraftModel)
                <span class="text-slate-600">·</span>

                <span class="truncate">
                    {{ $aircraftModel }}
                </span>
            @endif
        </div>

        <div class="mt-2 flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-1.5 text-xs text-slate-500">
                <x-filament::icon
                    icon="heroicon-m-user"
                    class="size-3.5 shrink-0"
                />

                <span class="truncate" title="{{ $pilot }}">
                    {{ $pilot }}
                </span>
            </div>

            <span
                class="shrink-0 rounded-full border px-2 py-1 text-[9px] font-bold uppercase tracking-wide
                    {{ $statusClasses }}"
            >
                {{ $status }}
            </span>
        </div>
    </div>

    @if ($url)
        <x-filament::icon
            icon="heroicon-m-chevron-right"
            class="size-4 shrink-0 text-slate-500 transition group-hover:translate-x-0.5 group-hover:text-sky-400"
        />
    @endif

@if ($url)
    </a>
@else
    </div>
@endif