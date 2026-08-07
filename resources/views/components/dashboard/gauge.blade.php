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
    'target' => null,
])

@php
    $numericValue = is_numeric($value) ? (float) $value : 0;
    $numericMax = is_numeric($max) ? (float) $max : 100;

    $displayPercentage = is_numeric($percentage)
        ? max(0, min(100, (float) $percentage))
        : ($numericMax > 0
            ? max(0, min(100, round(($numericValue / $numericMax) * 100)))
            : 0);

    if ($tone === 'primary') {
        if ($displayPercentage >= 80) {
            $tone = 'success';
        } elseif ($displayPercentage >= 50) {
            $tone = 'warning';
        } else {
            $tone = 'danger';
        }
    }

    $toneConfiguration = match ($tone) {
        'success' => [
            'color' => '#20d9a2',
            'soft' => 'rgba(32,217,162,.10)',
            'border' => 'rgba(32,217,162,.38)',
            'glow' => 'rgba(32,217,162,.20)',
        ],
        'warning' => [
            'color' => '#fbbf24',
            'soft' => 'rgba(251,191,36,.10)',
            'border' => 'rgba(251,191,36,.38)',
            'glow' => 'rgba(251,191,36,.20)',
        ],
        'danger' => [
            'color' => '#ff7900',
            'soft' => 'rgba(255,121,0,.10)',
            'border' => 'rgba(255,121,0,.42)',
            'glow' => 'rgba(255,121,0,.20)',
        ],
        default => [
            'color' => '#38bdf8',
            'soft' => 'rgba(56,189,248,.10)',
            'border' => 'rgba(56,189,248,.38)',
            'glow' => 'rgba(56,189,248,.20)',
        ],
    };
@endphp

<div
    {{ $attributes->class([
        'gauge-card relative flex h-full min-w-0 flex-col overflow-hidden rounded-xl sm:rounded-2xl',
    ]) }}
    style="
        background:
            radial-gradient(circle at 50% 28%, rgba(30,58,89,.12) 0%, rgba(14,27,47,0) 48%),
            #0e1a2d;
        border: 1px solid rgba(79,105,137,.50);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.025), 0 10px 30px rgba(0,0,0,.08);
    "
>
    <div
        class="pointer-events-none absolute inset-x-6 top-0 h-px"
        style="background: linear-gradient(90deg, transparent, rgba(255,255,255,.12), transparent);"
    ></div>

    {{-- Cabecera --}}
    <div class="flex min-w-0 items-start justify-between gap-3 px-4 pt-4 sm:px-5 sm:pt-5">
        <div class="min-w-0 flex-1">
            <div
                class="break-words text-[11px] font-bold uppercase leading-[1.35] tracking-[0.01em] sm:text-[12px]"
                style="color:#e2e8f0;"
            >
                {{ $label }}
            </div>

            <div class="mt-3 flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-2 sm:mt-4 sm:gap-x-3">
                <span
                    class="inline-flex min-w-[48px] items-center justify-center rounded-full border px-2.5 py-1 text-[11px] font-extrabold tabular-nums sm:min-w-[52px] sm:px-3 sm:py-1.5 sm:text-[12px]"
                    style="
                        color: {{ $toneConfiguration['color'] }};
                        background: {{ $toneConfiguration['soft'] }};
                        border-color: {{ $toneConfiguration['border'] }};
                    "
                >
                    {{ round($displayPercentage) }}%
                </span>

                @if ($target)
                    <span
                        class="min-w-0 break-words text-[10px] font-medium leading-4 sm:text-[11px] sm:leading-5"
                        style="color:#8295b2;"
                    >
                        Objetivo {{ $target }}
                    </span>
                @endif
            </div>
        </div>

        @if ($icon)
            <div
                class="flex size-9 shrink-0 items-center justify-center rounded-xl border sm:size-10"
                style="
                    color: {{ $toneConfiguration['color'] }};
                    background: {{ $toneConfiguration['soft'] }};
                    border-color: {{ $toneConfiguration['border'] }};
                    box-shadow: 0 0 16px {{ $toneConfiguration['glow'] }};
                "
            >
                <x-filament::icon
                    :icon="$icon"
                    class="size-[18px] sm:size-5"
                    style="color: {{ $toneConfiguration['color'] }};"
                />
            </div>
        @endif
    </div>

    {{-- Tacómetro --}}
    <div class="min-w-0 px-3 pt-4 sm:px-5 sm:pt-6">
        <div class="relative mx-auto h-[122px] w-full max-w-[230px] sm:h-[155px] sm:max-w-[300px]">
            <svg
                viewBox="0 0 220 130"
                preserveAspectRatio="xMidYMid meet"
                class="block h-full w-full max-w-full overflow-visible"
                role="img"
                aria-label="{{ $label }}: {{ $value }} {{ $unit }} - {{ round($displayPercentage) }}%"
            >
                <path
                    d="M 30 112 A 80 80 0 0 1 190 112"
                    fill="none"
                    stroke="#0b1422"
                    stroke-width="20"
                    stroke-linecap="round"
                    opacity="0.70"
                />

                <path
                    d="M 30 112 A 80 80 0 0 1 190 112"
                    fill="none"
                    stroke="#43536a"
                    stroke-width="11"
                    stroke-linecap="round"
                    opacity="0.82"
                />

                <path
                    d="M 30 112 A 80 80 0 0 1 190 112"
                    fill="none"
                    stroke="{{ $toneConfiguration['color'] }}"
                    stroke-width="11"
                    stroke-linecap="round"
                    pathLength="100"
                    stroke-dasharray="{{ $displayPercentage }} 100"
                    style="
                        filter: drop-shadow(0 0 5px {{ $toneConfiguration['glow'] }});
                        transition: stroke-dasharray 1s ease;
                    "
                />

                @for ($index = 0; $index <= 12; $index++)
                    @php
                        $angle = 180 + ($index * 15);
                        $isMainMark = $index % 3 === 0;
                        $innerRadius = $isMainMark ? 63 : 69;
                        $outerRadius = 80;
                        $cx = 110;
                        $cy = 112;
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
                        stroke="{{ $isMainMark ? '#dce6f4' : '#657791' }}"
                        stroke-width="{{ $isMainMark ? 2.5 : 1.4 }}"
                        stroke-linecap="round"
                        opacity="{{ $isMainMark ? '0.95' : '0.70' }}"
                    />
                @endfor

                <circle cx="110" cy="112" r="3" fill="{{ $toneConfiguration['color'] }}" />
            </svg>

            <div
                class="absolute bottom-0 left-0 font-mono text-[9px] font-medium tabular-nums sm:text-[10px]"
                style="color:#71839f;"
            >
                {{ $min }}
            </div>

            <div
                class="absolute bottom-0 right-0 font-mono text-[9px] font-medium tabular-nums sm:text-[10px]"
                style="color:#71839f;"
            >
                {{ $max }}
            </div>
        </div>
    </div>

    {{-- Valor --}}
    <div class="px-4 pt-2 text-center sm:px-5 sm:pt-1">
        <div
            class="break-words font-mono text-[24px] font-black leading-none tracking-tight tabular-nums sm:text-[30px]"
            style="
                color: {{ $toneConfiguration['color'] }};
                text-shadow: 0 0 16px {{ $toneConfiguration['glow'] }};
            "
        >
            {{ $value }}
        </div>

        @if ($unit)
            <div
                class="mt-2 text-[10px] font-bold uppercase tracking-[0.04em] sm:mt-3 sm:text-[11px]"
                style="color:#a8b5c8;"
            >
                {{ $unit }}
            </div>
        @endif
    </div>

    {{-- Progreso --}}
    <div class="px-4 pb-4 pt-5 sm:px-5 sm:pb-5 sm:pt-7">
        <div class="mb-2 flex items-center justify-between sm:mb-3">
            <span
                class="text-[9px] font-semibold uppercase tracking-[0.08em] sm:text-[10px]"
                style="color:#7690b2;"
            >
                Progreso
            </span>

            <span
                class="font-mono text-[9px] font-semibold tabular-nums sm:text-[10px]"
                style="color:#a7b6ca;"
            >
                {{ round($displayPercentage) }}%
            </span>
        </div>

        <div class="h-[5px] w-full overflow-hidden rounded-full sm:h-[6px]" style="background:#17283e;">
            <div
                class="h-full rounded-full"
                style="
                    width: {{ $displayPercentage }}%;
                    min-width: {{ $displayPercentage > 0 ? '5px' : '0px' }};
                    background: {{ $toneConfiguration['color'] }};
                    box-shadow: 0 0 10px {{ $toneConfiguration['glow'] }};
                    transition: width 1s ease;
                "
            ></div>
        </div>
    </div>

    {{-- Meta --}}
    @if ($meta)
        <div
            class="mt-auto flex min-h-[64px] items-start justify-center gap-2 border-t px-4 py-3 sm:min-h-[80px] sm:gap-2.5 sm:px-5 sm:py-4"
            style="
                border-color:rgba(77,104,136,.35);
                background:rgba(7,18,33,.15);
            "
        >
            <div class="mt-[1px] flex size-4 shrink-0 items-center justify-center sm:size-5" style="color:#5ca7ff;">
                <x-filament::icon
                    icon="heroicon-o-information-circle"
                    class="size-4 sm:size-5"
                    style="color:#5ca7ff;"
                />
            </div>

            <p
                class="m-0 min-w-0 break-words text-left text-[10px] font-medium leading-[1.45] sm:max-w-[260px] sm:text-center sm:text-[11px] sm:leading-[1.6]"
                style="color:#91a4c0;"
                title="{{ $meta }}"
            >
                {{ $meta }}
            </p>
        </div>
    @endif
</div>

<style>
    .gauge-card {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .gauge-card *,
    .gauge-card *::before,
    .gauge-card *::after {
        box-sizing: border-box;
    }

    @media (max-width: 640px) {
        .gauge-card {
            min-height: 345px;
        }
    }

    @media (min-width: 641px) {
        .gauge-card {
            min-height: 430px;
        }
    }
</style>