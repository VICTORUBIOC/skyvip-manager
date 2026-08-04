@props([
    'label',
    'value',
    'unit' => null,
    'min' => 0,
    'max' => 100,
    'percentage' => null,
    'tone' => 'primary',
    'meta' => null,
    'icon' => null,
])

@php
    $displayPercentage = is_numeric($percentage)
        ? max(0, min(100, (float) $percentage))
        : 68;

    $toneConfiguration = match ($tone) {
        'success' => [
            'stroke' => 'stroke-emerald-400',
            'text' => 'text-emerald-400',
            'iconBackground' => 'bg-emerald-500/10',
            'iconBorder' => 'border-emerald-500/20',
            'iconText' => 'text-emerald-400',
            'shadow' => 'drop-shadow-[0_0_8px_rgba(52,211,153,0.40)]',
        ],
        'warning' => [
            'stroke' => 'stroke-amber-400',
            'text' => 'text-amber-400',
            'iconBackground' => 'bg-amber-500/10',
            'iconBorder' => 'border-amber-500/20',
            'iconText' => 'text-amber-400',
            'shadow' => 'drop-shadow-[0_0_8px_rgba(251,191,36,0.40)]',
        ],
        'danger' => [
            'stroke' => 'stroke-orange-500',
            'text' => 'text-orange-400',
            'iconBackground' => 'bg-orange-500/10',
            'iconBorder' => 'border-orange-500/20',
            'iconText' => 'text-orange-400',
            'shadow' => 'drop-shadow-[0_0_8px_rgba(249,115,22,0.40)]',
        ],
        default => [
            'stroke' => 'stroke-sky-400',
            'text' => 'text-sky-400',
            'iconBackground' => 'bg-sky-500/10',
            'iconBorder' => 'border-sky-500/20',
            'iconText' => 'text-sky-400',
            'shadow' => 'drop-shadow-[0_0_8px_rgba(56,189,248,0.40)]',
        ],
    };
@endphp

<article
    {{ $attributes->class([
        'group relative flex h-full min-h-[250px] flex-col overflow-hidden rounded-xl',
        'border border-slate-700/90',
        'bg-gradient-to-b from-slate-800 to-slate-950',
        'shadow-lg shadow-black/20',
        'transition duration-200',
        'hover:border-slate-600 hover:shadow-xl hover:shadow-black/30',
    ]) }}
>
    {{-- Tornillos --}}
    <span class="absolute left-2 top-2 z-10 size-2.5 rounded-full border border-slate-600 bg-slate-950 shadow-inner"></span>
    <span class="absolute right-2 top-2 z-10 size-2.5 rounded-full border border-slate-600 bg-slate-950 shadow-inner"></span>
    <span class="absolute bottom-2 left-2 z-10 size-2.5 rounded-full border border-slate-600 bg-slate-950 shadow-inner"></span>
    <span class="absolute bottom-2 right-2 z-10 size-2.5 rounded-full border border-slate-600 bg-slate-950 shadow-inner"></span>

    {{-- Reflejo superior --}}
    <div class="pointer-events-none absolute inset-x-6 top-0 h-px bg-gradient-to-r from-transparent via-white/20 to-transparent"></div>

    <div class="relative flex-1 px-3 pt-3 pb-2">
        @if ($icon)
            <div
                class="absolute right-4 top-4 z-10 grid size-8 place-items-center rounded-lg border
                    {{ $toneConfiguration['iconBackground'] }}
                    {{ $toneConfiguration['iconBorder'] }}
                    {{ $toneConfiguration['iconText'] }}"
            >
                <x-filament::icon :icon="$icon" class="size-4" />
            </div>
        @endif

        {{-- Zona del tacómetro --}}
        <div class="relative mx-auto h-[185px] w-full max-w-[360px] sm:h-[195px]">
            <svg
                viewBox="0 0 220 150"
                class="h-full w-full overflow-visible"
                role="img"
                aria-label="{{ $label }}: {{ $value }} {{ $unit }}"
            >
                {{-- Base del aro --}}
                <path
                    d="M 30 118 A 80 80 0 0 1 190 118"
                    fill="none"
                    stroke="#020617"
                    stroke-width="18"
                    stroke-linecap="round"
                    opacity="0.75"
                />

                {{-- Pista --}}
                <path
                    d="M 30 118 A 80 80 0 0 1 190 118"
                    fill="none"
                    stroke-width="10"
                    stroke-linecap="round"
                    class="stroke-slate-700"
                />

                {{-- Progreso --}}
                <path
                    d="M 30 118 A 80 80 0 0 1 190 118"
                    fill="none"
                    stroke-width="10"
                    stroke-linecap="round"
                    pathLength="100"
                    stroke-dasharray="{{ $displayPercentage }} 100"
                    class="{{ $toneConfiguration['stroke'] }} {{ $toneConfiguration['shadow'] }}"
                />

                {{-- Marcas --}}
                @for ($index = 0; $index <= 12; $index++)
                    @php
                        $angle = 180 + ($index * 15);

                        $innerRadius = $index % 3 === 0 ? 64 : 69;
                        $outerRadius = 79;

                        $cx = 110;
                        $cy = 118;

                        $x1 = $cx + ($innerRadius * cos(deg2rad($angle)));
                        $y1 = $cy + ($innerRadius * sin(deg2rad($angle)));

                        $x2 = $cx + ($outerRadius * cos(deg2rad($angle)));
                        $y2 = $cy + ($outerRadius * sin(deg2rad($angle)));
                    @endphp

                    <line
                        x1="{{ $x1 }}"
                        y1="{{ $y1 }}"
                        x2="{{ $x2 }}"
                        y2="{{ $y2 }}"
                        stroke="{{ $index % 3 === 0 ? '#cbd5e1' : '#64748b' }}"
                        stroke-width="{{ $index % 3 === 0 ? 2 : 1 }}"
                        stroke-linecap="round"
                    />
                @endfor
            </svg>

            {{-- Texto central --}}
            <div class="absolute inset-x-0 top-[102px] -translate-y-1/2 px-6 text-center">
                <div
                    class="mx-auto max-w-[78%] truncate text-[10px] font-semibold uppercase tracking-[0.08em] text-slate-300 sm:text-xs"
                    title="{{ $label }}"
                >
                    {{ $label }}
                </div>

                <div
                    class="mt-1 truncate font-mono text-2xl font-semibold leading-none tabular-nums
                        {{ $toneConfiguration['text'] }} sm:text-3xl"
                    title="{{ $value }}"
                >
                    {{ $value }}
                </div>

                @if ($unit)
                    <div class="mt-1 text-[10px] font-medium uppercase tracking-wide text-slate-400 sm:text-xs">
                        {{ $unit }}
                    </div>
                @endif
            </div>

            {{-- Mínimo / Máximo --}}
            <div class="absolute bottom-1 left-3 font-mono text-[10px] text-slate-400">
                {{ $min }}
            </div>

            <div class="absolute bottom-1 right-3 font-mono text-[10px] text-slate-400">
                {{ $max }}
            </div>
        </div>
    </div>

    {{-- Meta inferior --}}
    @if ($meta)
        <div
            class="border-t border-slate-700/70 px-4 py-2 text-center text-[10px] leading-4 text-slate-500"
            title="{{ $meta }}"
        >
            {{ $meta }}
        </div>
    @endif
</article>