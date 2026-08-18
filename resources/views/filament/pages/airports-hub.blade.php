<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Registro y edición de aeropuerto --}}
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
                                    d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                                <circle cx="12" cy="10" r="2"></circle>
                            </svg>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">
                                SKY VIP · Red operacional
                            </p>

                            <h2 class="mt-1 text-xl font-bold tracking-tight">
                                {{ $airportId ? 'Editar aeropuerto' : 'Nuevo aeropuerto' }}
                            </h2>

                            <p class="mt-1 max-w-2xl text-sm text-slate-200">
                                Registra los aeropuertos disponibles para construir y gestionar las rutas de vuelo.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex w-fit items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20">
                        <span class="size-2 rounded-full bg-cyan-300"></span>
                        {{ $airportId ? 'Modo edición' : 'Nuevo registro' }}
                    </div>
                </div>
            </div>

            @can($airportId ? 'update' : 'create', $airportId ? \App\Models\Airport::find($airportId) :
            \App\Models\Airport::class)
            <form wire:submit="save">
                <div class="grid lg:grid-cols-[minmax(0,1fr)_19rem]">
                    {{-- Cuerpo principal del pase --}}
                    <div class="p-5 sm:p-6 lg:p-7">
                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-700 ring-1 ring-cyan-100">
                                01
                            </span>

                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Identificación del aeropuerto
                                </h3>

                                <p class="text-xs text-slate-500">
                                    Información utilizada en rutas, cotizaciones y operaciones.
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="code"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Código IATA / operativo
                                </label>

                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-cyan-700">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9"></path>
                                        </svg>
                                    </span>

                                    <input id="code" wire:model="code" placeholder="Ej.: SECU" autocomplete="off"
                                        class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-3.5 font-mono text-sm font-bold uppercase tracking-wider text-slate-900 shadow-sm transition placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                </div>

                                <p class="mt-1.5 text-xs text-slate-500">
                                    Código corto que identificará al aeropuerto en las rutas.
                                </p>

                                @error('code')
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

                            <div>
                                <label for="name"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Nombre
                                </label>

                                <input id="name" wire:model="name" placeholder="Nombre del aeropuerto"
                                    autocomplete="off"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                @error('name')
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

                            <div>
                                <label for="city"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Ciudad
                                </label>

                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4 21V8l5-3v16m0-10 6-3v13m0-8 5-2v10M2 21h20"></path>
                                        </svg>
                                    </span>

                                    <input id="city" wire:model="city" placeholder="Ciudad" autocomplete="off"
                                        class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                </div>

                                @error('city')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="country"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    País
                                </label>

                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.8" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 12h18M12 3c2.2 2.5 3.3 5.5 3.3 9S14.2 18.5 12 21c-2.2-2.5-3.3-5.5-3.3-9S9.8 5.5 12 3Z">
                                            </path>
                                        </svg>
                                    </span>

                                    <input id="country" wire:model="country" placeholder="País" autocomplete="off"
                                        class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                </div>

                                @error('country')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <label for="notes"
                                        class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Observación
                                    </label>

                                    <span class="text-[11px] font-medium text-slate-400">
                                        Opcional
                                    </span>
                                </div>

                                <input id="notes" wire:model="notes"
                                    placeholder="Información adicional para el equipo de operaciones"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                @error('notes')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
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

                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-full bg-[#0f2b46] text-sm font-bold text-white">
                                02
                            </span>

                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Disponibilidad
                                </h3>

                                <p class="text-xs text-slate-500">
                                    Controla su uso operacional.
                                </p>
                            </div>
                        </div>

                        <label
                            class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50/30">
                            <input id="isActive" type="checkbox" wire:model="isActive"
                                class="mt-0.5 size-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">

                            <span>
                                <span class="block text-sm font-semibold text-slate-800">
                                    Aeropuerto activo
                                </span>
                                <span class="mt-0.5 block text-xs leading-5 text-slate-500">
                                    Podrá seleccionarse al crear y gestionar rutas.
                                </span>
                            </span>
                        </label>

                        @error('isActive')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror

                        <div class="my-6 border-t border-dashed border-slate-300"></div>

                        <div class="rounded-xl border border-cyan-100 bg-cyan-50/70 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-cyan-700">
                                Identificador
                            </p>

                            <p class="mt-2 font-mono text-2xl font-black uppercase tracking-[0.16em] text-[#0f2b46]">
                                {{ filled($code) ? $code : '— — —' }}
                            </p>

                            <p class="mt-1 truncate text-xs text-slate-500">
                                {{ filled($city) ? $city : 'Ciudad pendiente' }}{{ filled($country) ? ' · '.$country :
                                '' }}
                            </p>
                        </div>

                        <div class="mt-6 grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
                            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70">
                                <svg wire:loading.remove wire:target="save" class="size-4" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"></path>
                                </svg>

                                <svg wire:loading wire:target="save" class="size-4 animate-spin" viewBox="0 0 24 24"
                                    fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor"
                                        stroke-width="3"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z"></path>
                                </svg>

                                <span wire:loading.remove wire:target="save">
                                    {{ $airportId ? 'Actualizar aeropuerto' : 'Guardar aeropuerto' }}
                                </span>

                                <span wire:loading wire:target="save">
                                    Guardando...
                                </span>
                            </button>

                            <button type="button" wire:click="resetForm" wire:loading.attr="disabled"
                                wire:target="resetForm"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4 7h10a6 6 0 1 1-5.2 9M4 7l3-3M4 7l3 3"></path>
                                </svg>
                                Limpiar
                            </button>
                        </div>
                    </aside>
                </div>
            </form>
            @endcan
        </section>

        {{-- Directorio de aeropuertos --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-8 items-center justify-center rounded-lg bg-[#0f2b46]/10 text-[#0f2b46]">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4 21V8l5-3v16m0-10 6-3v13m0-8 5-2v10M2 21h20"></path>
                                </svg>
                            </span>

                            <h2 class="font-semibold text-slate-900">
                                Directorio de aeropuertos
                            </h2>
                        </div>

                        <p class="mt-1.5 text-sm text-slate-500 lg:pl-10">
                            Consulta su disponibilidad y el número de rutas relacionadas.
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_11rem] lg:w-[34rem]">
                        <div class="relative">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path stroke-linecap="round" d="m20 20-4-4"></path>
                                </svg>
                            </span>

                            <input wire:model.live.debounce.300ms="search" placeholder="Código, nombre, ciudad o país"
                                aria-label="Buscar aeropuertos"
                                class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                        </div>

                        <select wire:model.live="activeFilter" aria-label="Filtrar aeropuertos por estado"
                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-9 text-sm font-medium text-slate-700 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                            <option value="">Todos</option>
                            <option value="active">Activos</option>
                            <option value="inactive">Inactivos</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Tabla para escritorio --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-200 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3.5">Código</th>
                            <th class="px-6 py-3.5">Aeropuerto</th>
                            <th class="px-6 py-3.5">Ubicación</th>
                            <th class="px-6 py-3.5">Estado</th>
                            <th class="px-6 py-3.5 text-right">Rutas</th>
                            <th class="px-6 py-3.5 text-right">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($this->airports() as $airport)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex rounded-lg bg-[#0f2b46]/10 px-2.5 py-1 font-mono text-xs font-bold uppercase tracking-wider text-[#0f2b46]">
                                    {{ $airport->code }}
                                </span>
                            </td>

                            <td class="px-6 py-4 font-semibold text-slate-900">
                                {{ $airport->name }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                                        <circle cx="12" cy="10" r="2"></circle>
                                    </svg>

                                    <span>
                                        {{ $airport->city ?: 'Sin ciudad' }}{{ $airport->country ? ' ·
                                        '.$airport->country : '' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <span
                                    @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                                    , 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'=> $airport->is_active,
                                    'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $airport->is_active,
                                    ])>
                                    <span @class([ 'size-1.5 rounded-full' , 'bg-emerald-500'=> $airport->is_active,
                                        'bg-slate-400' => ! $airport->is_active,
                                        ])></span>
                                    {{ $airport->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <span
                                    class="inline-flex min-w-9 items-center justify-center rounded-lg bg-cyan-50 px-2.5 py-1 font-mono text-xs font-bold text-cyan-700 ring-1 ring-cyan-100">
                                    {{ $airport->origin_routes_count + $airport->destination_routes_count }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                @can('update', $airport)
                                <button type="button" wire:click="edit({{ $airport->id }})" wire:loading.attr="disabled"
                                    wire:target="edit({{ $airport->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-semibold text-cyan-700 transition hover:bg-cyan-50 hover:text-cyan-800 disabled:cursor-wait disabled:opacity-60">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m14 5 5 5M4 20l3.5-.7L19 7.8a2 2 0 0 0-2.8-2.8L4.7 16.5 4 20Z"></path>
                                    </svg>
                                    Editar
                                </button>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div
                                    class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                                        <circle cx="12" cy="10" r="2"></circle>
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                    No se encontraron aeropuertos
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No hay registros que coincidan con los filtros seleccionados.
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas para móvil y tablet --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse($this->airports() as $airport)
                <article class="p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex rounded-lg bg-[#0f2b46]/10 px-2.5 py-1 font-mono text-xs font-bold uppercase tracking-wider text-[#0f2b46]">
                                    {{ $airport->code }}
                                </span>

                                <span
                                    @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                                    , 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'=> $airport->is_active,
                                    'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $airport->is_active,
                                    ])>
                                    <span @class([ 'size-1.5 rounded-full' , 'bg-emerald-500'=> $airport->is_active,
                                        'bg-slate-400' => ! $airport->is_active,
                                        ])></span>
                                    {{ $airport->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </div>

                            <h3 class="mt-3 truncate text-base font-semibold text-slate-900">
                                {{ $airport->name }}
                            </h3>

                            <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                                    <circle cx="12" cy="10" r="2"></circle>
                                </svg>
                                {{ $airport->city ?: 'Sin ciudad' }}{{ $airport->country ? ' · '.$airport->country : ''
                                }}
                            </p>
                        </div>

                        <div class="shrink-0 rounded-xl border border-cyan-100 bg-cyan-50 px-3 py-2 text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-cyan-700">
                                Rutas
                            </p>
                            <p class="mt-0.5 font-mono text-base font-bold text-[#0f2b46]">
                                {{ $airport->origin_routes_count + $airport->destination_routes_count }}
                            </p>
                        </div>
                    </div>

                    @can('update', $airport)
                    <div class="mt-4 border-t border-dashed border-slate-200 pt-4">
                        <button type="button" wire:click="edit({{ $airport->id }})" wire:loading.attr="disabled"
                            wire:target="edit({{ $airport->id }})"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-cyan-200 bg-cyan-50/60 px-4 py-2.5 text-sm font-semibold text-cyan-700 transition hover:border-cyan-300 hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m14 5 5 5M4 20l3.5-.7L19 7.8a2 2 0 0 0-2.8-2.8L4.7 16.5 4 20Z"></path>
                            </svg>
                            Editar aeropuerto
                        </button>
                    </div>
                    @endcan
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                            <circle cx="12" cy="10" r="2"></circle>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No se encontraron aeropuertos
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        No hay registros que coincidan con los filtros seleccionados.
                    </p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>