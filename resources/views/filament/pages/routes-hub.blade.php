<x-filament-panels::page>
    @php
    $routes = $this->routeList();
    $airports = $this->airports();
    @endphp

    <div class="space-y-6" x-data="{
            showModal: false,
            editingRouteId: null,
            init() {
                window.addEventListener('open-route-modal', (event) => {
                    this.editingRouteId = event.detail?.id || null;
                    this.showModal = true;
                });

                window.addEventListener('close-route-modal', () => {
                    this.showModal = false;
                    this.editingRouteId = null;
                });
            }
        }" @keydown.escape.window="showModal = false">
        {{-- Directorio de rutas --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {{-- Cabecera tipo pase a bordo --}}
            <div class="relative overflow-hidden bg-[#0f2b46] px-5 py-6 text-white sm:px-7">
                <div
                    class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full border-[34px] border-white/5">
                </div>
                <div
                    class="pointer-events-none absolute bottom-0 right-28 h-px w-44 bg-gradient-to-r from-transparent via-[#1595cf]/80 to-transparent">
                </div>

                <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-cyan-100 ring-1 ring-inset ring-white/15">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 16l18-8-7 13-2-7-9 2Zm9-2L8 9" />
                                </svg>
                                SKY VIP · Operaciones
                            </span>

                            <span class="text-xs font-medium text-slate-300">Directorio operacional</span>
                        </div>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Gestión de rutas</h1>
                        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-300">
                            Administra trayectos dirigidos, aeropuertos de origen y destino, y su ruta inversa asociada.
                        </p>
                    </div>

                    <button type="button" @click="showModal = true; editingRouteId = null"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1595cf] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-cyan-950/20 transition hover:bg-[#1085bb] focus:outline-none focus:ring-2 focus:ring-white/80 focus:ring-offset-2 focus:ring-offset-[#0f2b46] sm:w-auto">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Nueva ruta
                    </button>
                </div>
            </div>

            {{-- Filtros --}}
            <div class="border-b border-dashed border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-7">
                <div class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="routeSearch"
                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                            Buscar ruta
                        </label>

                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
                            </svg>

                            <input id="routeSearch" wire:model.live.debounce.300ms="search" type="search"
                                placeholder="Código, ciudad o nombre de la ruta"
                                class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                        </div>
                    </div>

                    <div class="md:w-52">
                        <label for="routeStatus"
                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                            Estado
                        </label>

                        <select id="routeStatus" wire:model.live="activeFilter"
                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todas las rutas</option>
                            <option value="active">Solo activas</option>
                            <option value="inactive">Solo inactivas</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Escritorio --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-200 bg-white text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-7 py-3.5">Trayecto</th>
                            <th class="px-5 py-3.5">Ruta</th>
                            <th class="px-5 py-3.5">Ruta inversa</th>
                            <th class="px-5 py-3.5">Estado</th>
                            <th class="px-7 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($routes as $route)
                        <tr wire:key="route-desktop-{{ $route->id }}" class="group transition hover:bg-cyan-50/30">
                            <td class="px-7 py-4">
                                <div class="flex min-w-[245px] items-center gap-3">
                                    <div
                                        class="min-w-[72px] rounded-xl bg-[#0f2b46] px-3 py-2 text-center text-white shadow-sm">
                                        <span class="block font-mono text-lg font-black tracking-wider">
                                            {{ $route->originAirport?->code ?? '—' }}
                                        </span>
                                        <span
                                            class="block text-[9px] font-bold uppercase tracking-widest text-cyan-200">Origen</span>
                                    </div>

                                    <div class="flex min-w-[38px] flex-1 items-center text-[#1595cf]">
                                        <span class="h-px flex-1 border-t border-dashed border-cyan-300"></span>
                                        <svg class="mx-1 h-4 w-4 shrink-0 rotate-90" viewBox="0 0 24 24"
                                            fill="currentColor" aria-hidden="true">
                                            <path
                                                d="M21.72 16.21 13.4 3.72a1.67 1.67 0 0 0-2.78 0L2.28 16.21A1.67 1.67 0 0 0 3.67 18.8h6.66v1.53a1.67 1.67 0 0 0 3.34 0V18.8h6.66a1.67 1.67 0 0 0 1.39-2.59Z" />
                                        </svg>
                                        <span class="h-px flex-1 border-t border-dashed border-cyan-300"></span>
                                    </div>

                                    <div
                                        class="min-w-[72px] rounded-xl border border-cyan-200 bg-cyan-50 px-3 py-2 text-center text-[#0f2b46]">
                                        <span class="block font-mono text-lg font-black tracking-wider">
                                            {{ $route->destinationAirport?->code ?? '—' }}
                                        </span>
                                        <span
                                            class="block text-[9px] font-bold uppercase tracking-widest text-cyan-700">Destino</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <p class="max-w-[240px] truncate font-semibold text-slate-900">{{ $route->name }}</p>
                                <p class="mt-1 max-w-[240px] truncate text-xs text-slate-500">
                                    {{ $route->originAirport?->city ?: 'Origen pendiente' }}
                                    <span class="px-1 text-slate-300">/</span>
                                    {{ $route->destinationAirport?->city ?: 'Destino pendiente' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                @if($route->reverseRoute)
                                <div class="min-w-[180px]">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                                        <svg class="h-3.5 w-3.5 text-[#1595cf]" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m15 15 6-6m0 0-6-6m6 6H3m6 6-6 6m0 0 6 6m-6-6h18" />
                                        </svg>
                                        {{ $route->reverseRoute->originAirport?->code ?? '—' }}
                                        →
                                        {{ $route->reverseRoute->destinationAirport?->code ?? '—' }}
                                    </span>
                                    <p class="mt-1.5 max-w-[220px] truncate text-xs text-slate-500">
                                        {{ $route->reverseRoute->name }}
                                    </p>
                                </div>
                                @else
                                <span
                                    class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/15">
                                    Sin ruta inversa
                                </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if($route->is_active)
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Activa
                                </span>
                                @else
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                    Inactiva
                                </span>
                                @endif
                            </td>

                            <td class="px-7 py-4">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $route->id }})"
                                        wire:loading.attr="disabled" wire:target="edit({{ $route->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-[#1595cf] hover:text-[#0f2b46] disabled:cursor-wait disabled:opacity-60">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                        </svg>
                                        Editar
                                    </button>

                                    <button type="button" wire:click="prepareReverse({{ $route->id }})"
                                        wire:loading.attr="disabled" wire:target="prepareReverse({{ $route->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#0f2b46] px-3 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#0a1f33] disabled:cursor-wait disabled:opacity-60">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                        </svg>
                                        Inversa
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-7 py-14 text-center">
                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
                                    </svg>
                                </div>
                                <h3 class="mt-3 text-sm font-bold text-slate-900">No se encontraron rutas</h3>
                                <p class="mt-1 text-sm text-slate-500">Prueba con otros términos o cambia el filtro de
                                    estado.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Móvil y tablet --}}
            <div class="divide-y divide-slate-100 xl:hidden">
                @forelse($routes as $route)
                <article wire:key="route-mobile-{{ $route->id }}" class="p-5 sm:p-6">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="relative bg-[#0f2b46] px-4 py-4 text-white">
                            <div class="absolute -left-2 top-1/2 h-4 w-4 -translate-y-1/2 rounded-full bg-white"></div>
                            <div class="absolute -right-2 top-1/2 h-4 w-4 -translate-y-1/2 rounded-full bg-white"></div>

                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-cyan-200">Ruta
                                        operacional</p>
                                    <h3 class="mt-1 truncate text-base font-bold">{{ $route->name }}</h3>
                                </div>

                                @if($route->is_active)
                                <span
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[11px] font-bold text-emerald-200 ring-1 ring-inset ring-emerald-300/25">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                    Activa
                                </span>
                                @else
                                <span
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-bold text-slate-200 ring-1 ring-inset ring-white/15">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>
                                    Inactiva
                                </span>
                                @endif
                            </div>

                            <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                                <div>
                                    <p class="font-mono text-2xl font-black tracking-wider">{{
                                        $route->originAirport?->code ?? '—' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-300">{{ $route->originAirport?->city ?:
                                        'Origen' }}</p>
                                </div>

                                <div class="flex items-center text-cyan-300">
                                    <span class="w-4 border-t border-dashed border-cyan-300/60 sm:w-8"></span>
                                    <svg class="mx-1 h-5 w-5 rotate-90" viewBox="0 0 24 24" fill="currentColor"
                                        aria-hidden="true">
                                        <path
                                            d="M21.72 16.21 13.4 3.72a1.67 1.67 0 0 0-2.78 0L2.28 16.21A1.67 1.67 0 0 0 3.67 18.8h6.66v1.53a1.67 1.67 0 0 0 3.34 0V18.8h6.66a1.67 1.67 0 0 0 1.39-2.59Z" />
                                    </svg>
                                    <span class="w-4 border-t border-dashed border-cyan-300/60 sm:w-8"></span>
                                </div>

                                <div class="text-right">
                                    <p class="font-mono text-2xl font-black tracking-wider">{{
                                        $route->destinationAirport?->code ?? '—' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-300">{{
                                        $route->destinationAirport?->city ?: 'Destino' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-slate-300 px-4 py-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Ruta
                                        inversa</p>
                                    @if($route->reverseRoute)
                                    <p class="mt-1 truncate text-sm font-semibold text-slate-800">
                                        {{ $route->reverseRoute->originAirport?->code ?? '—' }}
                                        →
                                        {{ $route->reverseRoute->destinationAirport?->code ?? '—' }}
                                        <span class="font-normal text-slate-500">· {{ $route->reverseRoute->name
                                            }}</span>
                                    </p>
                                    @else
                                    <p class="mt-1 text-sm font-semibold text-amber-700">Sin ruta inversa asociada</p>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0">
                                    <button type="button" wire:click="edit({{ $route->id }})"
                                        wire:loading.attr="disabled" wire:target="edit({{ $route->id }})"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:border-[#1595cf] disabled:opacity-60">
                                        Editar
                                    </button>

                                    <button type="button" wire:click="prepareReverse({{ $route->id }})"
                                        wire:loading.attr="disabled" wire:target="prepareReverse({{ $route->id }})"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#0f2b46] px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#0a1f33] disabled:opacity-60">
                                        Crear inversa
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m21 21-4.35-4.35m1.35-5.4a6.75 6.75 0 1 1-13.5 0 6.75 6.75 0 0 1 13.5 0Z" />
                        </svg>
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">No se encontraron rutas</h3>
                    <p class="mt-1 text-sm text-slate-500">Prueba con otros términos o cambia el filtro.</p>
                </div>
                @endforelse
            </div>
        </section>

        {{-- Modal para crear o editar ruta --}}
        <div x-show="showModal" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/55 px-4 py-6 backdrop-blur-sm sm:py-10" role="dialog"
            aria-modal="true" aria-labelledby="route-modal-title">
            <div class="flex min-h-full items-start justify-center">
                <div x-show="showModal" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                    x-transition:leave-end="translate-y-3 scale-95 opacity-0" @click.outside="showModal = false"
                    class="w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/10">
                    <div class="relative overflow-hidden bg-[#0f2b46] px-5 py-5 text-white sm:px-7">
                        <div class="absolute -right-12 -top-16 h-40 w-40 rounded-full border-[26px] border-white/5">
                        </div>

                        <div class="relative flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-200">Configuración
                                    de trayecto</p>
                                <h2 id="route-modal-title" class="mt-1 text-xl font-bold"
                                    x-text="editingRouteId ? 'Editar ruta' : 'Nueva ruta'"></h2>
                                <p class="mt-1 text-sm text-slate-300">La ruta es dirigida; el trayecto inverso se
                                    gestiona por separado.</p>
                            </div>

                            <button type="button" @click="showModal = false"
                                class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70"
                                aria-label="Cerrar">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <form wire:submit="save">
                        <div class="space-y-6 p-5 sm:p-7">
                            @if($routeId)
                            <input type="hidden" wire:model="routeId" />
                            @endif

                            {{-- Trayecto principal --}}
                            <section class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5">
                                <div class="mb-4 flex items-center gap-3">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-100 font-mono text-xs font-black text-cyan-800">01</span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Trayecto principal</h3>
                                        <p class="text-xs text-slate-500">Selecciona el punto de partida y el destino.
                                        </p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-[1fr_auto_1fr] sm:items-start">
                                    <div>
                                        <label for="originAirportId"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Origen</label>
                                        <select id="originAirportId" wire:model="originAirportId"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                                            <option value="">Seleccione el origen</option>
                                            @foreach($airports as $airport)
                                            <option value="{{ $airport->id }}">{{ $airport->code }} · {{ $airport->city
                                                }}</option>
                                            @endforeach
                                        </select>
                                        @error('originAirportId')
                                        <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">{{
                                            $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="hidden pt-8 text-[#1595cf] sm:block">
                                        <svg class="h-5 w-5 rotate-90" viewBox="0 0 24 24" fill="currentColor"
                                            aria-hidden="true">
                                            <path
                                                d="M21.72 16.21 13.4 3.72a1.67 1.67 0 0 0-2.78 0L2.28 16.21A1.67 1.67 0 0 0 3.67 18.8h6.66v1.53a1.67 1.67 0 0 0 3.34 0V18.8h6.66a1.67 1.67 0 0 0 1.39-2.59Z" />
                                        </svg>
                                    </div>

                                    <div>
                                        <label for="destinationAirportId"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Destino</label>
                                        <select id="destinationAirportId" wire:model="destinationAirportId"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                                            <option value="">Seleccione el destino</option>
                                            @foreach($airports as $airport)
                                            <option value="{{ $airport->id }}">{{ $airport->code }} · {{ $airport->city
                                                }}</option>
                                            @endforeach
                                        </select>
                                        @error('destinationAirportId')
                                        <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">{{
                                            $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- Identificación --}}
                            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                                <div class="mb-4 flex items-center gap-3">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 font-mono text-xs font-black text-[#0f2b46]">02</span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Identificación y estado</h3>
                                        <p class="text-xs text-slate-500">Define cómo se mostrará la ruta dentro del
                                            sistema.</p>
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label for="routeName"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nombre
                                            visible</label>
                                        <input id="routeName" wire:model="name" type="text"
                                            placeholder="Ej.: Cuenca – Quito"
                                            class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                        @error('name')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="routeNotes"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Observación</label>
                                        <input id="routeNotes" wire:model="notes" type="text"
                                            placeholder="Notas internas opcionales"
                                            class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                        @error('notes')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <label
                                        class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 transition hover:border-cyan-200 hover:bg-cyan-50/40">
                                        <span>
                                            <span class="block text-sm font-bold text-slate-800">Ruta activa</span>
                                            <span class="mt-0.5 block text-xs text-slate-500">Disponible para nuevas
                                                operaciones.</span>
                                        </span>

                                        <input type="checkbox" wire:model="isActive"
                                            class="h-5 w-5 rounded border-slate-300 text-[#1595cf] focus:ring-[#1595cf]" />
                                    </label>
                                </div>
                            </section>

                            {{-- Creación rápida de aeropuerto --}}
                            <details
                                class="group overflow-hidden rounded-2xl border border-dashed border-cyan-300 bg-cyan-50/35">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3.5 text-sm font-bold text-[#0f2b46] transition hover:bg-cyan-50 sm:px-5">
                                    <span class="flex items-center gap-2">
                                        <span
                                            class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-[#1595cf] shadow-sm ring-1 ring-cyan-200">+</span>
                                        Crear aeropuerto sin salir del formulario
                                    </span>

                                    <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </summary>

                                <div
                                    class="grid gap-4 border-t border-dashed border-cyan-200 bg-white p-4 sm:grid-cols-2 sm:p-5">
                                    <div>
                                        <label for="quickCode"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Código</label>
                                        <input id="quickCode" wire:model="quickCode" type="text"
                                            placeholder="IATA / operativo"
                                            class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm uppercase shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                        @error('quickCode')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="quickName"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nombre</label>
                                        <input id="quickName" wire:model="quickName" type="text"
                                            placeholder="Nombre del aeropuerto"
                                            class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                        @error('quickName')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="quickCity"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Ciudad</label>
                                        <input id="quickCity" wire:model="quickCity" type="text" placeholder="Ciudad"
                                            class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                        @error('quickCity')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="quickTarget"
                                            class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Asignar
                                            a</label>
                                        <select id="quickTarget" wire:model="quickTarget"
                                            class="w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                                            <option value="origin">Origen</option>
                                            <option value="destination">Destino</option>
                                        </select>
                                    </div>

                                    <div class="sm:col-span-2 sm:flex sm:justify-end">
                                        <button type="button" wire:click="createQuickAirport"
                                            wire:loading.attr="disabled" wire:target="createQuickAirport"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[#1595cf] bg-white px-4 py-2.5 text-sm font-bold text-[#0f2b46] shadow-sm transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                                            <svg wire:loading.remove wire:target="createQuickAirport" class="h-4 w-4"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M12 5v14M5 12h14" />
                                            </svg>
                                            <svg wire:loading wire:target="createQuickAirport"
                                                class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"
                                                aria-hidden="true">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                    stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                                            </svg>
                                            Crear y seleccionar
                                        </button>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <div
                            class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-7">
                            <button type="button" @click="showModal = false"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50">
                                Cancelar
                            </button>

                            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0f2b46] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#0a1f33] disabled:cursor-wait disabled:opacity-60">
                                <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" viewBox="0 0 24 24"
                                    fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                                </svg>
                                {{ $routeId ? 'Actualizar ruta' : 'Guardar ruta' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Confirmación de ruta inversa --}}
        @if($reverseRouteId)
        <div class="fixed inset-0 z-[60] overflow-y-auto bg-slate-950/55 px-4 py-6 backdrop-blur-sm sm:py-10"
            role="dialog" aria-modal="true" aria-labelledby="reverse-modal-title"
            @keydown.escape.window="$wire.cancelReverse()">
            <div class="flex min-h-full items-start justify-center">
                <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/10"
                    @click.outside="$wire.cancelReverse()">
                    <div class="relative overflow-hidden bg-[#0f2b46] px-5 py-5 text-white sm:px-6">
                        <div class="absolute -right-10 -top-14 h-36 w-36 rounded-full border-[24px] border-white/5">
                        </div>

                        <div class="relative flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-200">Trayecto de
                                    regreso</p>
                                <h2 id="reverse-modal-title" class="mt-1 text-xl font-bold">Crear ruta inversa</h2>
                                <p class="mt-1 text-sm text-slate-300">Confirma la ruta complementaria antes de
                                    registrarla.</p>
                            </div>

                            <button type="button" wire:click="cancelReverse"
                                class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white"
                                aria-label="Cerrar">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <form wire:submit="createReverse">
                        <div class="space-y-5 p-5 sm:p-6">
                            <div class="rounded-2xl border border-dashed border-cyan-300 bg-cyan-50/50 p-4 text-center">
                                <div class="flex items-center justify-center gap-3 text-[#0f2b46]">
                                    <span
                                        class="rounded-lg bg-white px-3 py-2 font-mono text-lg font-black shadow-sm ring-1 ring-cyan-200">DESTINO</span>
                                    <svg class="h-5 w-5 text-[#1595cf]" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6-6-6 6 6 6" />
                                    </svg>
                                    <span
                                        class="rounded-lg bg-white px-3 py-2 font-mono text-lg font-black shadow-sm ring-1 ring-cyan-200">ORIGEN</span>
                                </div>
                                <p class="mt-2 text-xs text-slate-500">Los aeropuertos se invertirán automáticamente.
                                </p>
                            </div>

                            <div>
                                <label for="reverseName"
                                    class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nombre
                                    de la ruta inversa</label>
                                <input id="reverseName" wire:model="reverseName" type="text"
                                    placeholder="Ej.: Quito – Cuenca"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20" />
                                @error('reverseName')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <label
                                class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <span>
                                    <span class="block text-sm font-bold text-slate-800">Activar ruta inversa</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">Disponible inmediatamente para
                                        operaciones.</span>
                                </span>

                                <input type="checkbox" wire:model="reverseIsActive"
                                    class="h-5 w-5 rounded border-slate-300 text-[#1595cf] focus:ring-[#1595cf]" />
                            </label>
                        </div>

                        <div
                            class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button type="button" wire:click="cancelReverse"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50">
                                Cancelar
                            </button>

                            <button type="submit" wire:loading.attr="disabled" wire:target="createReverse"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0f2b46] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#0a1f33] disabled:cursor-wait disabled:opacity-60">
                                <svg wire:loading wire:target="createReverse" class="h-4 w-4 animate-spin"
                                    viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                                </svg>
                                Confirmar inversa
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-filament-panels::page>