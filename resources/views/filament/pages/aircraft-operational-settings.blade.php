<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Configuración por aeronave --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {{-- Cabecera del pase --}}
            <div
                class="border-b border-slate-100 bg-gradient-to-r from-[#0f2b46] via-[#123b5c] to-[#1595cf] px-5 py-5 text-white sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                            </svg>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">
                                SKY VIP · Configuración operacional
                            </p>

                            <h2 class="mt-1 text-xl font-bold tracking-tight">
                                Parámetros por aeronave
                            </h2>

                            <p class="mt-1 max-w-2xl text-sm text-slate-200">
                                Define costos unitarios y contadores independientes para cada matrícula.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex w-fit items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20">
                        <span class="size-2 rounded-full bg-cyan-300"></span>
                        Configuración individual
                    </div>
                </div>
            </div>

            <form wire:submit="save">
                <div class="grid lg:grid-cols-[minmax(0,1fr)_19rem]">
                    {{-- Cuerpo principal del pase --}}
                    <div class="p-5 sm:p-6 lg:p-7">
                        {{-- Selección de aeronave --}}
                        <div class="mb-6">
                            <div class="mb-4 flex items-center gap-3">
                                <span
                                    class="flex size-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-700 ring-1 ring-cyan-100">
                                    01
                                </span>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">
                                        Identificación
                                    </h3>

                                    <p class="text-xs text-slate-500">
                                        Selecciona la matrícula que deseas configurar.
                                    </p>
                                </div>
                            </div>

                            <label for="aircraftId"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Aeronave
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                                    </svg>
                                </span>

                                <select id="aircraftId" wire:model.live="aircraftId"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-10 text-sm font-semibold text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                    <option value="">Seleccione una aeronave</option>

                                    @foreach($this->aircraft() as $aircraft)
                                    <option value="{{ $aircraft->id }}">
                                        {{ $aircraft->registration }} · {{ $aircraft->aircraftModel?->manufacturer }} {{
                                        $aircraft->aircraftModel?->name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            @error('aircraftId')
                            <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                </svg>
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <div class="border-t border-dashed border-slate-200 pt-6">
                            <div class="mb-4 flex items-center gap-3">
                                <span
                                    class="flex size-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-700 ring-1 ring-cyan-100">
                                    02
                                </span>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">
                                        Costos operativos
                                    </h3>

                                    <p class="text-xs text-slate-500">
                                        Valores unitarios utilizados para calcular el costo real del vuelo.
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="fuelUnitCost"
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Costo por galón
                                    </label>

                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">
                                            $
                                        </span>

                                        <input id="fuelUnitCost" wire:model="fuelUnitCost" inputmode="decimal"
                                            placeholder="0.00"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-16 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">
                                            USD/gal
                                        </span>
                                    </div>

                                    @error('fuelUnitCost')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                        </svg>
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="aircraftHourlyCost"
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Costo de aeronave por hora
                                    </label>

                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">
                                            $
                                        </span>

                                        <input id="aircraftHourlyCost" wire:model="aircraftHourlyCost"
                                            inputmode="decimal" placeholder="0.00"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">
                                            USD/h
                                        </span>
                                    </div>

                                    @error('aircraftHourlyCost')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                        </svg>
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 border-t border-dashed border-slate-200 pt-6">
                            <div class="mb-4 flex items-center gap-3">
                                <span
                                    class="flex size-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-700 ring-1 ring-cyan-100">
                                    03
                                </span>

                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">
                                        Contadores actuales
                                    </h3>

                                    <p class="text-xs text-slate-500">
                                        Registra las lecturas vigentes de Hobbs y Flight de forma independiente.
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="currentHobbsHours"
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Hobbs actual
                                    </label>

                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-cyan-700">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2">
                                                </path>
                                            </svg>
                                        </span>

                                        <input id="currentHobbsHours" wire:model="currentHobbsHours" inputmode="decimal"
                                            placeholder="0.0"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">
                                            horas
                                        </span>
                                    </div>

                                    <p class="mt-1.5 text-xs text-slate-500">
                                        Lectura acumulada del horómetro Hobbs.
                                    </p>

                                    @error('currentHobbsHours')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                        </svg>
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="currentFlightHours"
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Flight actual
                                    </label>

                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-indigo-700">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M12 12l4-2M12 3v2M3 12h2m14 0h2"></path>
                                            </svg>
                                        </span>

                                        <input id="currentFlightHours" wire:model="currentFlightHours"
                                            inputmode="decimal" placeholder="0.0"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">
                                            horas
                                        </span>
                                    </div>

                                    <p class="mt-1.5 text-xs text-slate-500">
                                        Lectura acumulada del contador Flight.
                                    </p>

                                    @error('currentFlightHours')
                                    <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                        </svg>
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Talón desprendible --}}
                    <aside
                        class="relative border-t border-dashed border-slate-300 bg-slate-50/80 p-5 sm:p-6 lg:border-l lg:border-t-0 lg:p-7">
                        <span
                            class="absolute -left-3 -top-3 hidden size-6 rounded-full border border-slate-200 bg-slate-100 lg:block"></span>
                        <span
                            class="absolute -bottom-3 -left-3 hidden size-6 rounded-full border border-slate-200 bg-slate-100 lg:block"></span>

                        <div
                            class="flex size-10 items-center justify-center rounded-xl bg-[#0f2b46] text-white shadow-sm">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 7h16M6 3v4m12-4v4M5 11h6v6H5v-6Zm10 1h4m-4 4h4M4 21h16V5H4v16Z"></path>
                            </svg>
                        </div>

                        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">
                            Ficha técnica
                        </p>

                        <h3 class="mt-1 text-lg font-bold text-slate-900">
                            Datos de operación
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Estos valores se aplicarán a la aeronave seleccionada en los cálculos de costos y horas
                            voladas.
                        </p>

                        <div class="mt-5 space-y-3">
                            <div
                                class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <span class="font-mono text-sm font-bold">$</span>
                                </span>

                                <div>
                                    <p class="text-sm font-semibold text-slate-800">Costos unitarios</p>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-500">Combustible y uso de aeronave por
                                        hora.</p>
                                </div>
                            </div>

                            <div
                                class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                                    </svg>
                                </span>

                                <div>
                                    <p class="text-sm font-semibold text-slate-800">Lecturas actuales</p>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-500">Hobbs y Flight permanecen
                                        independientes.</p>
                                </div>
                            </div>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1595cf] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0f82b6] focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                            <svg wire:loading.remove wire:target="save" class="size-4" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"></path>
                            </svg>

                            <svg wire:loading wire:target="save" class="size-4 animate-spin" viewBox="0 0 24 24"
                                fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>

                            <span wire:loading.remove wire:target="save">Guardar parámetros</span>
                            <span wire:loading wire:target="save">Guardando...</span>
                        </button>

                        <p class="mt-3 text-center text-xs leading-5 text-slate-400">
                            Verifica la matrícula antes de guardar.
                        </p>
                    </aside>
                </div>
            </form>
        </section>

        {{-- Aeronaves configuradas --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-[#0f2b46]/10 text-[#0f2b46]">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                            </svg>
                        </div>

                        <h2 class="text-base font-semibold text-slate-900">
                            Aeronaves configuradas
                        </h2>
                    </div>

                    <p class="mt-1 pl-10 text-sm text-slate-500">
                        Costos operativos y lecturas vigentes por matrícula.
                    </p>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    Parámetros actuales
                </span>
            </div>

            {{-- Tabla para escritorio --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Aeronave</th>
                            <th class="px-6 py-3.5 text-right">Costo galón</th>
                            <th class="px-6 py-3.5 text-right">Costo avión/h</th>
                            <th class="px-6 py-3.5 text-right">Hobbs</th>
                            <th class="px-6 py-3.5 text-right">Flight</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                        @forelse($this->aircraft() as $aircraft)
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#0f2b46] text-white shadow-sm">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                                        </svg>
                                    </div>

                                    <div class="min-w-0">
                                        <p class="font-mono text-base font-bold tracking-wide text-slate-900">
                                            {{ $aircraft->registration }}
                                        </p>

                                        <p class="mt-0.5 truncate text-xs text-slate-500">
                                            {{ $aircraft->aircraftModel?->manufacturer }} {{
                                            $aircraft->aircraftModel?->name }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if(filled($aircraft->fuel_unit_cost))
                                <span class="font-mono font-bold text-amber-700">
                                    $ {{ number_format((float) $aircraft->fuel_unit_cost, 2) }}
                                </span>
                                @else
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">
                                    Pendiente
                                </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if(filled($aircraft->aircraft_hourly_cost))
                                <span class="font-mono font-bold text-[#0f2b46]">
                                    $ {{ number_format((float) $aircraft->aircraft_hourly_cost, 2) }}
                                </span>
                                @else
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">
                                    Pendiente
                                </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-cyan-50 px-2.5 py-1.5 font-mono text-xs font-bold text-cyan-800 ring-1 ring-inset ring-cyan-600/10">
                                    {{ $aircraft->current_hobbs_hours }} h
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 font-mono text-xs font-bold text-indigo-800 ring-1 ring-inset ring-indigo-600/10">
                                    {{ $aircraft->current_flight_hours }} h
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div
                                    class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                                    </svg>
                                </div>

                                <h3 class="mt-3 text-sm font-semibold text-slate-900">
                                    No hay aeronaves registradas
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Las aeronaves disponibles aparecerán aquí.
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas para móvil --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse($this->aircraft() as $aircraft)
                <article class="p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#0f2b46] text-white shadow-sm">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                                </svg>
                            </div>

                            <div class="min-w-0">
                                <p class="font-mono text-lg font-bold tracking-wide text-slate-900">
                                    {{ $aircraft->registration }}
                                </p>

                                <p class="mt-0.5 truncate text-xs text-slate-500">
                                    {{ $aircraft->aircraftModel?->manufacturer }} {{ $aircraft->aircraftModel?->name }}
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            Registrada
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">
                                Costo por galón
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-amber-700">
                                @if(filled($aircraft->fuel_unit_cost))
                                $ {{ number_format((float) $aircraft->fuel_unit_cost, 2) }}
                                @else
                                <span class="font-sans text-xs font-semibold text-slate-400">Pendiente</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-slate-500">
                                Costo avión/h
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-[#0f2b46]">
                                @if(filled($aircraft->aircraft_hourly_cost))
                                $ {{ number_format((float) $aircraft->aircraft_hourly_cost, 2) }}
                                @else
                                <span class="font-sans text-xs font-semibold text-slate-400">Pendiente</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <dl class="mt-3 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-cyan-200 bg-cyan-50/60 p-3.5">
                            <dt
                                class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-cyan-700">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                                </svg>
                                Hobbs
                            </dt>

                            <dd class="mt-1.5 font-mono text-base font-bold text-cyan-900">
                                {{ $aircraft->current_hobbs_hours }} h
                            </dd>
                        </div>

                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-3.5">
                            <dt
                                class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-indigo-700">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 12l4-2M12 3v2M3 12h2m14 0h2"></path>
                                </svg>
                                Flight
                            </dt>

                            <dd class="mt-1.5 font-mono text-base font-bold text-indigo-900">
                                {{ $aircraft->current_flight_hours }} h
                            </dd>
                        </div>
                    </dl>
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9">
                            </path>
                        </svg>
                    </div>

                    <h3 class="mt-3 text-sm font-semibold text-slate-900">
                        No hay aeronaves registradas
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Las aeronaves disponibles aparecerán aquí.
                    </p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>