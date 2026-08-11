<x-filament-panels::page>
    @php
    $totals = $this->totals();
    @endphp

    <div x-data="{ filtersOpen: true }" class="space-y-6">
        {{-- Encabezado y filtros --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">
                        Reporte de combustible
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Consulta acreditaciones y abastecimientos por fecha, ubicación, aeronave, vuelo y tipo de
                        movimiento.
                    </p>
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

            <div x-cloak x-show="filtersOpen" x-collapse class="p-5 sm:p-6">
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Desde
                        </label>

                        <input type="date" wire:model.live="dateFrom"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Hasta
                        </label>

                        <input type="date" wire:model.live="dateTo"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Ubicación
                        </label>

                        <select wire:model.live="locationId"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todas las ubicaciones</option>

                            @foreach($this->locations() as $location)
                            <option value="{{ $location->id }}">
                                {{ $location->name }}
                            </option>
                            @endforeach
                        </select>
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

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Vuelo
                        </label>

                        <select wire:model.live="flightId"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todos los vuelos</option>

                            @foreach($this->flights() as $flight)
                            <option value="{{ $flight->id }}">
                                #{{ $flight->id }} · {{ $flight->aircraft?->registration ?? 'Sin aeronave' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Tipo
                        </label>

                        <select wire:model.live="type"
                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todos los movimientos</option>
                            <option value="accreditation">Acreditación</option>
                            <option value="supply">Abastecimiento</option>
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
                    Totales calculados de acuerdo con los filtros seleccionados.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                {{-- Acreditaciones en galones --}}
                <article
                    class="rounded-2xl border border-cyan-200 bg-gradient-to-br from-cyan-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-100 text-cyan-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                            </svg>
                        </div>

                        <span
                            class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                            GAL
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Acreditaciones
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-cyan-700">
                        {{ number_format((float) $totals['accreditation_gallons'], 2) }}
                    </p>
                </article>

                {{-- Abastecimientos en galones --}}
                <article
                    class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 21V9m0 0 4 4m-4-4-4 4M5 3h14" />
                            </svg>
                        </div>

                        <span
                            class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            GAL
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Abastecimientos
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-emerald-700">
                        {{ number_format((float) $totals['supply_gallons'], 2) }}
                    </p>
                </article>

                {{-- USD acreditaciones --}}
                <article
                    class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0f2b46]/10 text-[#0f2b46]">
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            USD
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Valor acreditado
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-slate-900">
                        $ {{ number_format((float) $totals['accreditation_total'], 2) }}
                    </p>
                </article>

                {{-- USD abastecimientos --}}
                <article
                    class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0f2b46]/10 text-[#0f2b46]">
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            USD
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Valor abastecido
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-slate-900">
                        $ {{ number_format((float) $totals['supply_total'], 2) }}
                    </p>
                </article>

                {{-- Total general --}}
                <article
                    class="rounded-2xl border border-[#1595cf]/30 bg-gradient-to-br from-[#1595cf]/10 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0f2b46] text-white">
                            <span class="font-mono text-lg font-bold">$</span>
                        </div>

                        <span class="rounded-full bg-[#0f2b46]/10 px-2.5 py-1 text-xs font-semibold text-[#0f2b46]">
                            TOTAL
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Valor total
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-[#0f2b46]">
                        $ {{ number_format((float) $totals['grand_total'], 2) }}
                    </p>
                </article>

                {{-- Cantidad de movimientos --}}
                <article
                    class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50/70 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7h8M8 12h8M8 17h5M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" />
                            </svg>
                        </div>

                        <span
                            class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                            REGISTROS
                        </span>
                    </div>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Movimientos
                    </p>

                    <p class="mt-1 font-mono text-xl font-bold text-amber-700">
                        {{ number_format((int) $totals['movements_count']) }}
                    </p>
                </article>
            </div>
        </section>

        {{-- Detalle de movimientos --}}
        <section wire:loading.class="opacity-60" wire:target="dateFrom,dateTo,locationId,aircraftId,flightId,type"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-opacity">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">
                        Detalle de movimientos
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Libro de acreditaciones y abastecimientos registrados.
                    </p>
                </div>

                <div wire:loading.flex wire:target="dateFrom,dateTo,locationId,aircraftId,flightId,type"
                    class="hidden items-center gap-2 text-xs font-semibold text-[#1595cf]">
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
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="whitespace-nowrap px-5 py-3.5">Fecha</th>
                            <th class="whitespace-nowrap px-5 py-3.5">Ubicación</th>
                            <th class="whitespace-nowrap px-5 py-3.5">Aeronave</th>
                            <th class="whitespace-nowrap px-5 py-3.5">Vuelo</th>
                            <th class="whitespace-nowrap px-5 py-3.5 text-right">Acreditaciones</th>
                            <th class="whitespace-nowrap px-5 py-3.5 text-right">Abastecimientos</th>
                            <th class="whitespace-nowrap px-5 py-3.5 text-right">USD/gal</th>
                            <th class="whitespace-nowrap px-5 py-3.5 text-right">Total USD</th>
                            <th class="whitespace-nowrap px-5 py-3.5">Usuario</th>
                            <th class="min-w-64 px-5 py-3.5">Observación</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($this->movements() as $movement)
                        @php
                        $isAccreditation = $movement->type->value === 'accreditation';
                        $isSupply = $movement->type->value === 'supply';
                        @endphp

                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">
                                {{ $movement->movement_date?->format('d/m/Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $movement->location?->name ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($movement->aircraft)
                                <span
                                    class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    {{ $movement->aircraft->registration }}
                                </span>
                                @else
                                <span class="text-slate-400">No aplica</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($movement->flight)
                                <span class="font-semibold text-[#0f2b46]">
                                    #{{ $movement->flight->id }}
                                </span>
                                @else
                                <span class="text-slate-400">No aplica</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                @if($isAccreditation)
                                <span class="font-mono font-bold text-cyan-700">
                                    {{ number_format((float) $movement->quantity, 2) }}
                                </span>
                                @else
                                <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                @if($isSupply)
                                <span class="font-mono font-bold text-emerald-700">
                                    {{ number_format((float) $movement->quantity, 2) }}
                                </span>
                                @else
                                <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono font-semibold text-slate-700">
                                @if($movement->unit_cost !== null)
                                $ {{ number_format((float) $movement->unit_cost, 2) }}
                                @else
                                <span class="font-sans font-normal text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono font-bold text-slate-900">
                                @if($movement->total_cost !== null)
                                $ {{ number_format((float) $movement->total_cost, 2) }}
                                @else
                                <span class="font-sans font-normal text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->createdBy?->name ?? '—' }}
                            </td>

                            <td class="max-w-xs px-5 py-4 text-slate-500">
                                <p class="line-clamp-2" title="{{ $movement->notes }}">
                                    {{ $movement->notes ?: 'Sin observación' }}
                                </p>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-6 py-14 text-center">
                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 7h8M8 12h8M8 17h5M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" />
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                    No hay movimientos
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No se encontraron registros para los filtros seleccionados.
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas para móvil y tablet --}}
            <div class="divide-y divide-slate-100 xl:hidden">
                @forelse($this->movements() as $movement)
                @php
                $isAccreditation = $movement->type->value === 'accreditation';
                @endphp

                <article class="p-5 transition hover:bg-slate-50/70">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $movement->movement_date?->format('d/m/Y') ?? 'Sin fecha' }}
                            </p>

                            <h3 class="mt-1 font-semibold text-slate-900">
                                {{ $movement->location?->name ?? 'Sin ubicación' }}
                            </h3>
                        </div>

                        <span
                            @class([ 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                            , 'bg-cyan-50 text-cyan-700 ring-cyan-600/20'=> $isAccreditation,
                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => ! $isAccreditation,
                            ])>
                            <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-cyan-500'=> $isAccreditation,
                                'bg-emerald-500' => ! $isAccreditation,
                                ])></span>

                            {{ $movement->type->label() }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Galones
                            </dt>

                            <dd @class([ 'mt-1 font-mono text-sm font-bold' , 'text-cyan-700'=> $isAccreditation,
                                'text-emerald-700' => ! $isAccreditation,
                                ])>
                                {{ number_format((float) $movement->quantity, 2) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Total
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $movement->total_cost !== null
                                ? '$ '.number_format((float) $movement->total_cost, 2)
                                : '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                USD por galón
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-semibold text-slate-700">
                                {{ $movement->unit_cost !== null
                                ? '$ '.number_format((float) $movement->unit_cost, 2)
                                : '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Aeronave
                            </dt>

                            <dd class="mt-1 text-sm font-semibold text-slate-700">
                                {{ $movement->aircraft?->registration ?? 'No aplica' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Vuelo
                            </dt>

                            <dd class="mt-1 text-sm font-semibold text-[#0f2b46]">
                                {{ $movement->flight ? '#'.$movement->flight->id : 'No aplica' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Usuario
                            </dt>

                            <dd class="mt-1 text-sm font-semibold text-slate-700">
                                {{ $movement->createdBy?->name ?? '—' }}
                            </dd>
                        </div>
                    </dl>

                    @if($movement->notes)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Observación
                        </p>

                        <p class="mt-1 text-sm leading-6 text-slate-600">
                            {{ $movement->notes }}
                        </p>
                    </div>
                    @endif
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 7h8M8 12h8M8 17h5M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No hay movimientos
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        No se encontraron registros para los filtros seleccionados.
                    </p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>