<x-filament-panels::page>
    @php
    $rows = collect($this->rows());

    /*
    * Convierte valores como "$ 1,250.50", "10.25 GAL" o "15%"
    * en números para calcular los indicadores del resumen.
    */
    $toNumber = static function ($value): float {
    if (is_numeric($value)) {
    return (float) $value;
    }

    $normalized = preg_replace(
    '/[^0-9.\-]/',
    '',
    str_replace(',', '', (string) $value)
    );

    return is_numeric($normalized) ? (float) $normalized : 0;
    };

    $summary = [
    'flights' => $rows->count(),
    'fuel_consumed' => $rows->sum(
    fn ($row) => $toNumber($row['fuel_consumed'] ?? 0)
    ),
    'estimated_cost' => $rows->sum(
    fn ($row) => $toNumber($row['estimated_cost'] ?? 0)
    ),
    'real_cost' => $rows->sum(
    fn ($row) => $toNumber($row['real_cost'] ?? 0)
    ),
    'collected' => $rows->sum(
    fn ($row) => $toNumber($row['collected_amount'] ?? 0)
    ),
    'operating_margin' => $rows->sum(
    fn ($row) => $toNumber($row['operating_margin'] ?? 0)
    ),
    'danger_count' => $rows->where('cost_deviation_status', 'danger')->count(),
    'success_count' => $rows->where('cost_deviation_status', 'success')->count(),
    ];

    $summary['deviation'] =
    $summary['real_cost'] - $summary['estimated_cost'];

    $summary['deviation_percentage'] =
    $summary['estimated_cost'] > 0
    ? ($summary['deviation'] / $summary['estimated_cost']) * 100
    : null;

    $summaryDeviationIsDanger = $summary['deviation'] > 0;
    $summaryMarginIsPositive = $summary['operating_margin'] >= 0;
    @endphp

    <div x-data="{ filtersOpen: true }" class="space-y-6">
        {{-- Encabezado y filtros --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#0f2b46]/10 text-[#0f2b46]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V9m5 10V5m6 14v-7m5 7V3" />
                            </svg>
                        </div>

                        <div>
                            <h1 class="text-lg font-semibold text-slate-900">
                                Reporte de costos operacionales
                            </h1>

                            <p class="mt-0.5 text-sm text-slate-500">
                                Análisis de costos, consumo, desviaciones y rentabilidad de vuelos cerrados.
                            </p>
                        </div>
                    </div>
                </div>

                <button type="button" @click="filtersOpen = ! filtersOpen"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                    <svg class="h-4 w-4 text-[#1595cf]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4" />
                    </svg>

                    <span x-text="filtersOpen ? 'Ocultar filtros' : 'Mostrar filtros'"></span>

                    <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </button>
            </div>

            <div x-cloak x-show="filtersOpen" x-transition.opacity class="p-5 sm:p-6">
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Fecha desde
                        </label>

                        <input type="date" wire:model.live="dateFrom"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Fecha hasta
                        </label>

                        <input type="date" wire:model.live="dateTo"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Aeronave
                        </label>

                        <select wire:model.live="aircraftId"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todas las aeronaves</option>

                            @foreach($this->aircraft() as $aircraft)
                            <option value="{{ $aircraft->id }}">
                                {{ $aircraft->registration }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </section>

        {{-- Resumen --}}
        <section>
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900">
                    Resumen del periodo
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Resultados calculados de acuerdo con los filtros seleccionados.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                {{-- Vuelos cerrados --}}
                <article
                    class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0f2b46]/10 text-[#0f2b46]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9" />
                            </svg>
                        </div>

                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            VUELOS
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Cierres operacionales
                    </p>

                    <p class="mt-1 font-mono text-2xl font-bold text-slate-900">
                        {{ number_format($summary['flights']) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        {{ number_format($summary['fuel_consumed'], 2) }} galones consumidos
                    </p>
                </article>

                {{-- Costo estimado --}}
                <article
                    class="rounded-2xl border border-cyan-200 bg-gradient-to-br from-cyan-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-100 text-cyan-700">
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span
                            class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                            ESTIMADO
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Costo planificado
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-cyan-700">
                        $ {{ number_format($summary['estimated_cost'], 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Base de comparación operacional
                    </p>
                </article>

                {{-- Costo real --}}
                <article
                    class="rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span
                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                            REAL
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Costo ejecutado
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-indigo-700">
                        $ {{ number_format($summary['real_cost'], 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Combustible, aeronave y operación
                    </p>
                </article>

                {{-- Desviación --}}
                <article @class([ 'rounded-2xl border bg-gradient-to-br to-white p-5 shadow-sm'
                    , 'border-red-200 from-red-50/70'=> $summaryDeviationIsDanger,
                    'border-emerald-200 from-emerald-50/70' => ! $summaryDeviationIsDanger,
                    ])>
                    <div class="flex items-start justify-between gap-3">
                        <div @class([ 'flex h-10 w-10 items-center justify-center rounded-xl'
                            , 'bg-red-100 text-red-700'=> $summaryDeviationIsDanger,
                            'bg-emerald-100 text-emerald-700' => ! $summaryDeviationIsDanger,
                            ])>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 17l5-5 4 4 7-9M15 7h5v5" />
                            </svg>
                        </div>

                        <span @class([ 'rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                            , 'bg-red-50 text-red-700 ring-red-600/20'=> $summaryDeviationIsDanger,
                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => ! $summaryDeviationIsDanger,
                            ])>
                            {{ $summaryDeviationIsDanger ? 'SOBRECOSTO' : 'AHORRO' }}
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Desviación acumulada
                    </p>

                    <p @class([ 'mt-1 font-mono text-xl font-bold' , 'text-red-700'=> $summaryDeviationIsDanger,
                        'text-emerald-700' => ! $summaryDeviationIsDanger,
                        ])>
                        {{ $summary['deviation'] > 0 ? '+' : '' }}
                        $ {{ number_format($summary['deviation'], 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        @if($summary['deviation_percentage'] !== null)
                        {{ $summary['deviation_percentage'] > 0 ? '+' : '' }}
                        {{ number_format($summary['deviation_percentage'], 2) }}%
                        · {{ $summary['danger_count'] }} con alerta
                        @else
                        Sin base estimada para comparar
                        @endif
                    </p>
                </article>

                {{-- Cobrado --}}
                <article
                    class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 7h16v12H4V7Zm3-3h10v3H7V4Zm9 9h.01" />
                            </svg>
                        </div>

                        <span
                            class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                            INGRESO
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Total cobrado
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-amber-700">
                        $ {{ number_format($summary['collected'], 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Valor asociado a los vuelos filtrados
                    </p>
                </article>

                {{-- Margen operativo --}}
                <article @class([ 'rounded-2xl border bg-gradient-to-br to-white p-5 shadow-sm'
                    , 'border-emerald-200 from-emerald-50/70'=> $summaryMarginIsPositive,
                    'border-red-200 from-red-50/70' => ! $summaryMarginIsPositive,
                    ])>
                    <div class="flex items-start justify-between gap-3">
                        <div @class([ 'flex h-10 w-10 items-center justify-center rounded-xl'
                            , 'bg-emerald-100 text-emerald-700'=> $summaryMarginIsPositive,
                            'bg-red-100 text-red-700' => ! $summaryMarginIsPositive,
                            ])>
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span @class([ 'rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                            , 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'=> $summaryMarginIsPositive,
                            'bg-red-50 text-red-700 ring-red-600/20' => ! $summaryMarginIsPositive,
                            ])>
                            MARGEN
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Margen operativo
                    </p>

                    <p @class([ 'mt-1 font-mono text-xl font-bold' , 'text-emerald-700'=> $summaryMarginIsPositive,
                        'text-red-700' => ! $summaryMarginIsPositive,
                        ])>
                        $ {{ number_format($summary['operating_margin'], 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        {{ $summary['success_count'] }} vuelos dentro de lo estimado
                    </p>
                </article>
            </div>
        </section>

        {{-- Detalle --}}
        <section wire:loading.class="opacity-60" wire:target="dateFrom,dateTo,aircraftId"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-opacity">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">
                        Vuelos con cierre operacional
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Costos y rendimiento basados en los parámetros registrados y valores configurados.
                    </p>
                </div>

                <div wire:loading.flex wire:target="dateFrom,dateTo,aircraftId"
                    class="hidden shrink-0 items-center gap-2 text-xs font-semibold text-[#1595cf]">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>

                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>

                    Actualizando
                </div>
            </div>

            {{-- Tabla de escritorio --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full min-w-max text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr class="border-b border-slate-200">
                            <th colspan="4" class="bg-slate-100 px-4 py-3 text-slate-600">
                                Operación
                            </th>

                            <th colspan="2" class="border-l border-slate-200 bg-amber-50 px-4 py-3 text-amber-700">
                                Costos unitarios
                            </th>

                            <th class="border-l border-slate-200 bg-slate-100 px-4 py-3 text-slate-600">
                                Vuelo
                            </th>

                            <th colspan="2" class="border-l border-slate-200 bg-cyan-50 px-4 py-3 text-cyan-700">
                                Departure
                            </th>

                            <th colspan="2" class="border-l border-slate-200 bg-teal-50 px-4 py-3 text-teal-700">
                                Arrival
                            </th>

                            <th colspan="2" class="border-l border-slate-200 bg-violet-50 px-4 py-3 text-violet-700">
                                Horas voladas
                            </th>

                            <th colspan="3" class="border-l border-slate-200 bg-emerald-50 px-4 py-3 text-emerald-700">
                                Combustible
                            </th>

                            <th colspan="3" class="border-l border-slate-200 bg-orange-50 px-4 py-3 text-orange-700">
                                Costo operación
                            </th>

                            <th colspan="7" class="border-l border-slate-200 bg-indigo-50 px-4 py-3 text-indigo-700">
                                Costeo real
                            </th>
                        </tr>

                        <tr class="border-b border-slate-200 bg-slate-50">
                            <th class="sticky left-0 z-20 min-w-52 bg-slate-50 px-4 py-3">
                                Cliente / Alumno
                            </th>
                            <th class="min-w-40 px-4 py-3">Ruta</th>
                            <th class="whitespace-nowrap px-4 py-3">Tipo</th>
                            <th class="whitespace-nowrap px-4 py-3">Aeronave</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Costo galón</th>
                            <th class="whitespace-nowrap px-4 py-3">Costo avión/h</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Fecha</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Hobbs inicial</th>
                            <th class="whitespace-nowrap px-4 py-3">Flight inicial</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Hobbs final</th>
                            <th class="whitespace-nowrap px-4 py-3">Flight final</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Hobbs volado</th>
                            <th class="whitespace-nowrap px-4 py-3">Flight volado</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Fuel salida</th>
                            <th class="whitespace-nowrap px-4 py-3">Fuel llegada</th>
                            <th class="whitespace-nowrap px-4 py-3">Fuel consumido</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Costo fuel</th>
                            <th class="whitespace-nowrap px-4 py-3">Costo avión</th>
                            <th class="whitespace-nowrap px-4 py-3">Costo total</th>

                            <th class="whitespace-nowrap border-l border-slate-200 px-4 py-3">Costo estimado</th>
                            <th class="whitespace-nowrap px-4 py-3">Costo real</th>
                            <th class="whitespace-nowrap px-4 py-3">Desviación</th>
                            <th class="whitespace-nowrap px-4 py-3">Desviación %</th>
                            <th class="whitespace-nowrap px-4 py-3">Costo real/h</th>
                            <th class="whitespace-nowrap px-4 py-3">Cobrado</th>
                            <th class="whitespace-nowrap px-4 py-3">Margen operativo</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse($rows as $row)
                        @php
                        $deviationStatus = $row['cost_deviation_status'] ?? null;
                        $isDanger = $deviationStatus === 'danger';
                        $isSuccess = $deviationStatus === 'success';

                        $operatingMargin = $toNumber($row['operating_margin'] ?? 0);
                        @endphp

                        <tr class="transition hover:bg-slate-50/80">
                            <td
                                class="sticky left-0 z-10 min-w-52 bg-white px-4 py-3 font-semibold text-slate-900 group-hover:bg-slate-50">
                                {{ $row['client'] ?? 'Pendiente' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 font-medium text-[#0f2b46]">
                                {{ $row['route'] ?? 'Pendiente' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    {{ $row['flight_type'] ?? 'Pendiente' }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    class="inline-flex rounded-lg bg-[#0f2b46]/10 px-2.5 py-1 text-xs font-semibold text-[#0f2b46]">
                                    {{ $row['aircraft'] ?? 'Pendiente' }}
                                </span>
                            </td>

                            @foreach([
                            'fuel_unit_cost',
                            'aircraft_hourly_cost',
                            'date',
                            'hobbs_start',
                            'flight_start',
                            'hobbs_end',
                            'flight_end',
                            'hobbs_flight',
                            'flight_flight',
                            'fuel_departure',
                            'fuel_arrival',
                            'fuel_consumed',
                            'fuel_cost',
                            'aircraft_cost',
                            'total_cost',
                            ] as $field)
                            <td @class([ 'whitespace-nowrap px-4 py-3' , 'border-l border-slate-200'=> in_array($field,
                                [
                                'fuel_unit_cost',
                                'date',
                                'hobbs_start',
                                'hobbs_end',
                                'hobbs_flight',
                                'fuel_departure',
                                'fuel_cost',
                                ], true),
                                'font-mono font-semibold text-slate-900' => in_array($field, [
                                'fuel_unit_cost',
                                'aircraft_hourly_cost',
                                'fuel_cost',
                                'aircraft_cost',
                                'total_cost',
                                ], true),
                                ])>
                                {{ filled($row[$field] ?? null) ? $row[$field] : 'Pendiente' }}
                            </td>
                            @endforeach

                            <td @class([ 'whitespace-nowrap border-l border-slate-200 px-4 py-3 font-mono font-bold'
                                , 'text-red-700'=> $isDanger,
                                'text-emerald-700' => $isSuccess,
                                'text-slate-900' => ! $isDanger && ! $isSuccess,
                                ])>
                                {{ $row['estimated_cost'] ?? '—' }}
                            </td>

                            <td @class([ 'whitespace-nowrap px-4 py-3 font-mono font-bold' , 'text-red-700'=> $isDanger,
                                'text-emerald-700' => $isSuccess,
                                'text-slate-900' => ! $isDanger && ! $isSuccess,
                                ])>
                                {{ $row['real_cost'] ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                                    , 'bg-red-50 text-red-700 ring-red-600/20'=> $isDanger,
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $isSuccess,
                                    'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $isDanger && ! $isSuccess,
                                    ])>
                                    <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-red-500'=> $isDanger,
                                        'bg-emerald-500' => $isSuccess,
                                        'bg-slate-400' => ! $isDanger && ! $isSuccess,
                                        ])></span>

                                    {{ $row['cost_deviation_label'] ?? 'Sin estado' }}
                                    ·
                                    {{ $row['cost_deviation'] ?? '—' }}
                                </span>
                            </td>

                            <td @class([ 'whitespace-nowrap px-4 py-3 font-mono font-semibold' , 'text-red-700'=>
                                $isDanger,
                                'text-emerald-700' => $isSuccess,
                                'text-slate-700' => ! $isDanger && ! $isSuccess,
                                ])>
                                @if(($row['cost_deviation_percentage'] ?? null) !== null)
                                {{ $row['cost_deviation_percentage'] }}%
                                @else
                                —
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-slate-900">
                                {{ $row['real_hourly_cost'] ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-amber-700">
                                {{ $row['collected_amount'] ?? '—' }}
                            </td>

                            <td @class([ 'whitespace-nowrap px-4 py-3 font-mono font-bold' , 'text-emerald-700'=>
                                $operatingMargin >= 0,
                                'text-red-700' => $operatingMargin < 0, ])>
                                    {{ $row['operating_margin'] ?? '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="26" class="px-6 py-14 text-center">
                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9" />
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                    No hay vuelos cerrados
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No se encontraron vuelos con cierre operacional para los filtros seleccionados.
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Vista móvil y tablet --}}
            <div class="divide-y divide-slate-100 xl:hidden">
                @forelse($rows as $row)
                @php
                $deviationStatus = $row['cost_deviation_status'] ?? null;
                $isDanger = $deviationStatus === 'danger';
                $isSuccess = $deviationStatus === 'success';
                $operatingMargin = $toNumber($row['operating_margin'] ?? 0);
                @endphp

                <article class="p-5 sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex rounded-lg bg-[#0f2b46]/10 px-2.5 py-1 text-xs font-semibold text-[#0f2b46]">
                                    {{ $row['aircraft'] ?? 'Sin aeronave' }}
                                </span>

                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    {{ $row['flight_type'] ?? 'Sin tipo' }}
                                </span>
                            </div>

                            <h3 class="mt-3 text-base font-semibold text-slate-900">
                                {{ $row['client'] ?? 'Cliente pendiente' }}
                            </h3>

                            <p class="mt-1 text-sm font-medium text-[#1595cf]">
                                {{ $row['route'] ?? 'Ruta pendiente' }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ $row['date'] ?? 'Fecha pendiente' }}
                            </p>
                        </div>

                        <span
                            @class([ 'inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset'
                            , 'bg-red-50 text-red-700 ring-red-600/20'=> $isDanger,
                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $isSuccess,
                            'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $isDanger && ! $isSuccess,
                            ])>
                            <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-red-500'=> $isDanger,
                                'bg-emerald-500' => $isSuccess,
                                'bg-slate-400' => ! $isDanger && ! $isSuccess,
                                ])></span>

                            {{ $row['cost_deviation_label'] ?? 'Sin desviación' }}
                        </span>
                    </div>

                    {{-- Información principal --}}
                    <dl
                        class="mt-5 grid grid-cols-2 gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-4">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Hobbs volado
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $row['hobbs_flight'] ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Flight volado
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $row['flight_flight'] ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Fuel consumido
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-emerald-700">
                                {{ $row['fuel_consumed'] ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Costo total
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $row['total_cost'] ?? '—' }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Comparación estimado vs. real --}}
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-cyan-200 bg-cyan-50/60 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-cyan-700">
                                Costo estimado
                            </p>

                            <p class="mt-1 font-mono text-base font-bold text-cyan-800">
                                {{ $row['estimated_cost'] ?? '—' }}
                            </p>
                        </div>

                        <div @class([ 'rounded-xl border p-4' , 'border-red-200 bg-red-50/60'=> $isDanger,
                            'border-emerald-200 bg-emerald-50/60' => $isSuccess,
                            'border-slate-200 bg-slate-50' => ! $isDanger && ! $isSuccess,
                            ])>
                            <p @class([ 'text-xs font-semibold uppercase tracking-wide' , 'text-red-700'=> $isDanger,
                                'text-emerald-700' => $isSuccess,
                                'text-slate-600' => ! $isDanger && ! $isSuccess,
                                ])>
                                Costo real
                            </p>

                            <p @class([ 'mt-1 font-mono text-base font-bold' , 'text-red-800'=> $isDanger,
                                'text-emerald-800' => $isSuccess,
                                'text-slate-900' => ! $isDanger && ! $isSuccess,
                                ])>
                                {{ $row['real_cost'] ?? '—' }}
                            </p>
                        </div>

                        <div @class([ 'rounded-xl border p-4' , 'border-red-200 bg-red-50/60'=> $isDanger,
                            'border-emerald-200 bg-emerald-50/60' => $isSuccess,
                            'border-slate-200 bg-slate-50' => ! $isDanger && ! $isSuccess,
                            ])>
                            <p @class([ 'text-xs font-semibold uppercase tracking-wide' , 'text-red-700'=> $isDanger,
                                'text-emerald-700' => $isSuccess,
                                'text-slate-600' => ! $isDanger && ! $isSuccess,
                                ])>
                                Desviación
                            </p>

                            <p @class([ 'mt-1 font-mono text-base font-bold' , 'text-red-800'=> $isDanger,
                                'text-emerald-800' => $isSuccess,
                                'text-slate-900' => ! $isDanger && ! $isSuccess,
                                ])>
                                {{ $row['cost_deviation'] ?? '—' }}

                                @if(($row['cost_deviation_percentage'] ?? null) !== null)
                                <span class="text-xs">
                                    ({{ $row['cost_deviation_percentage'] }}%)
                                </span>
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Resultado financiero --}}
                    <dl
                        class="mt-4 grid grid-cols-2 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Costo real/h
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $row['real_hourly_cost'] ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Cobrado
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-amber-700">
                                {{ $row['collected_amount'] ?? '—' }}
                            </dd>
                        </div>

                        <div class="col-span-2 sm:col-span-1">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Margen operativo
                            </dt>

                            <dd @class([ 'mt-1 font-mono text-sm font-bold' , 'text-emerald-700'=> $operatingMargin >=
                                0,
                                'text-red-700' => $operatingMargin < 0, ])>
                                    {{ $row['operating_margin'] ?? '—' }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Detalle expandible --}}
                    <details class="group mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Ver parámetros y costos detallados

                            <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>

                        <div class="border-t border-slate-100 p-4">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-cyan-700">
                                        Departure
                                    </h4>

                                    <dl class="mt-2 space-y-2 text-sm">
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Hobbs inicial</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['hobbs_start'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Flight inicial</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['flight_start'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Fuel salida</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['fuel_departure'] ?? '—' }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-teal-700">
                                        Arrival
                                    </h4>

                                    <dl class="mt-2 space-y-2 text-sm">
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Hobbs final</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['hobbs_end'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Flight final</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['flight_end'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Fuel llegada</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['fuel_arrival'] ?? '—' }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-amber-700">
                                        Costos unitarios
                                    </h4>

                                    <dl class="mt-2 space-y-2 text-sm">
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Costo galón</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['fuel_unit_cost'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Costo avión/h</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['aircraft_hourly_cost'] ?? '—' }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div>
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-orange-700">
                                        Costos de operación
                                    </h4>

                                    <dl class="mt-2 space-y-2 text-sm">
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Costo combustible</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['fuel_cost'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4">
                                            <dt class="text-slate-500">Costo aeronave</dt>
                                            <dd class="font-mono font-semibold text-slate-900">
                                                {{ $row['aircraft_cost'] ?? '—' }}
                                            </dd>
                                        </div>

                                        <div class="flex justify-between gap-4 border-t border-slate-100 pt-2">
                                            <dt class="font-semibold text-slate-700">Costo total</dt>
                                            <dd class="font-mono font-bold text-slate-900">
                                                {{ $row['total_cost'] ?? '—' }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </details>
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No hay vuelos cerrados
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        No se encontraron vuelos con cierre operacional para los filtros seleccionados.
                    </p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>