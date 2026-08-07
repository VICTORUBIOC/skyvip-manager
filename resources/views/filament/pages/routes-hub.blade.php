<x-filament-panels::page>
    <div class="space-y-6" x-data="{
        showModal: false,
        editingRouteId: null,
        init() {
            window.addEventListener('open-route-modal', (e) => {
                this.editingRouteId = e.detail?.id || null;
                this.showModal = true;
            });
            window.addEventListener('close-route-modal', () => {
                this.showModal = false;
                this.editingRouteId = null;
            });
        }
    }">
        {{-- Barra de herramientas + Listado (protagonista) --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <div class="flex flex-1 items-center gap-3">
                    {{-- Buscador --}}
                    <div class="relative flex-1">
                        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input wire:model.live.debounce.300ms="search" placeholder="Buscar por código, ciudad o nombre…"
                               class="w-full rounded-lg border-slate-300 py-2 pl-10 pr-4 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>
                    {{-- Filtro de estado --}}
                    <select wire:model.live="activeFilter"
                            class="rounded-lg border-slate-300 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                        <option value="">Todas</option>
                        <option value="active">Activas</option>
                        <option value="inactive">Inactivas</option>
                    </select>
                </div>
                {{-- Botón principal: Nueva ruta --}}
                <button @click="showModal = true; editingRouteId = null"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#0f2b46] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a1f33] focus:outline-none focus:ring-2 focus:ring-[#1595cf] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Nueva ruta
                </button>
            </div>

            {{-- Tabla de rutas (siempre visible) --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3">Ruta</th>
                            <th class="px-6 py-3">Origen</th>
                            <th class="px-6 py-3">Destino</th>
                            <th class="px-6 py-3">Ruta inversa</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($this->routeList() as $route)
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-6 py-3.5 font-medium text-slate-900">{{ $route->name }}</td>
                                <td class="px-6 py-3.5">{{ $route->originAirport?->code ?? '—' }} · {{ $route->originAirport?->city }}</td>
                                <td class="px-6 py-3.5">{{ $route->destinationAirport?->code ?? '—' }} · {{ $route->destinationAirport?->city }}</td>
                                <td class="px-6 py-3.5">
                                    @if($route->reverseRoute)
                                        <div class="min-w-0">
                                            <div class="truncate font-medium text-slate-700">{{ $route->reverseRoute->name }}</div>
                                            <div class="mt-0.5 text-xs text-slate-500">
                                                {{ $route->reverseRoute->originAirport?->code ?? '—' }}
                                                <span aria-hidden="true">→</span>
                                                {{ $route->reverseRoute->destinationAirport?->code ?? '—' }}
                                            </div>
                                        </div>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">Sin inversa</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5">
                                    @if($route->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Activa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Inactiva
                                        </span>
                                    @endif
                                </td>
                                {{-- Dentro del <td class="px-6 py-3.5 text-right"> de cada fila --}}
                                <td class="px-6 py-3.5 text-right">
                                    <div class="relative flex justify-end" x-data="{ open: false }">
                                        {{-- Botón engranaje --}}
                                        <button @click="open = !open"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>

                                        {{-- Dropdown --}}
                                        <div x-show="open"
                                            x-cloak
                                            @click.outside="open = false"
                                            x-transition:enter="transition ease-out duration-200"
                                            x-transition:enter-start="opacity-0 scale-95"
                                            x-transition:enter-end="opacity-100 scale-100"
                                            x-transition:leave="transition ease-in duration-75"
                                            x-transition:leave-start="opacity-100 scale-100"
                                            x-transition:leave-end="opacity-0 scale-95"
                                            class="absolute right-0 top-full z-20 mt-1 w-44 origin-top-right rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                                            {{-- Editar --}}
                                            <button wire:click="edit({{ $route->id }})"
                                                    @click="open = false"
                                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                </svg>
                                                Editar
                                            </button>

                                            {{-- Crear inversa --}}
                                            <button wire:click="prepareReverse({{ $route->id }})"
                                                    @click="open = false"
                                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                                </svg>
                                                Crear inversa
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg class="h-8 w-8 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                        <span class="text-sm text-slate-400">No se encontraron rutas con esos filtros.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Modal: Nueva / Editar ruta --}}
        <div x-show="showModal" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto pt-10 backdrop-blur-sm" x-cloak>
            <div class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl" @click.outside="showModal = false">
                {{-- Cabecera del modal --}}
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="text-lg font-semibold text-slate-900" x-text="editingRouteId ? 'Editar ruta' : 'Nueva ruta'"></h2>
                    <button @click="showModal = false" class="rounded-lg p-1 text-slate-400 hover:text-slate-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                {{-- Contenido del formulario --}}
                <form wire:submit="save" class="grid gap-4 p-6 sm:grid-cols-2">
                    @if($routeId) {{-- Si estamos editando, se mantiene el ID --}}
                        <input type="hidden" wire:model="routeId">
                    @endif

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-600">Origen</label>
                        <select wire:model="originAirportId"
                                class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Seleccionar</option>
                            @foreach($this->airports() as $airport)
                                <option value="{{ $airport->id }}">{{ $airport->code }} · {{ $airport->city }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-600">Destino</label>
                        <select wire:model="destinationAirportId"
                                class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Seleccionar</option>
                            @foreach($this->airports() as $airport)
                                <option value="{{ $airport->id }}">{{ $airport->code }} · {{ $airport->city }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-600">Nombre visible</label>
                        <input wire:model="name" placeholder="Ej: Cuenca - Quito"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-600">Observación</label>
                        <input wire:model="notes" placeholder="Notas internas"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>

                    <div class="flex items-end pb-1">
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-[#0f2b46] focus:ring-[#1595cf]">
                            Ruta activa
                        </label>
                    </div>

                    {{-- Acordeón para crear aeropuerto rápido --}}
                    <details class="sm:col-span-2 mt-2">
                        <summary class="cursor-pointer text-sm font-semibold text-[#0f2b46] hover:underline">+ Crear aeropuerto</summary>
                        <div class="mt-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                            <input wire:model="quickCode" placeholder="Código IATA"
                                   class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <input wire:model="quickName" placeholder="Nombre"
                                   class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <input wire:model="quickCity" placeholder="Ciudad"
                                   class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <select wire:model="quickTarget"
                                    class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                                <option value="origin">Origen</option>
                                <option value="destination">Destino</option>
                            </select>
                            <button type="button" wire:click="createQuickAirport"
                                    class="rounded-lg border border-[#1595cf] bg-white px-4 py-2 text-sm font-semibold text-[#0f2b46] transition hover:bg-[#1595cf] hover:text-white">
                                Crear y seleccionar
                            </button>
                        </div>
                    </details>

                    <div class="sm:col-span-2 flex justify-end gap-3 border-t border-slate-100 pt-4">
                        <button type="button" @click="showModal = false"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="rounded-lg bg-[#0f2b46] px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a1f33]">
                            {{ $routeId ? 'Actualizar' : 'Guardar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal para ruta inversa (si existe $reverseRouteId) --}}
        @if($reverseRouteId)
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto pt-10 backdrop-blur-sm">
                <div class="relative w-full max-w-md rounded-2xl border border-[#1595cf]/40 bg-white shadow-2xl" @click.outside="$wire.cancelReverse()">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <h2 class="text-lg font-semibold text-slate-900">Crear ruta inversa</h2>
                        <button type="button" wire:click="cancelReverse" class="rounded-lg p-1 text-slate-400 hover:text-slate-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form wire:submit="createReverse" class="grid gap-4 p-6">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase text-slate-600">Nombre de la ruta inversa</label>
                            <input wire:model="reverseName" placeholder="Ej: Quito - Cuenca"
                                   class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                        </div>
                        <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" wire:model="reverseIsActive" class="rounded border-slate-300 text-[#0f2b46] focus:ring-[#1595cf]">
                            Activa
                        </label>
                        <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
                            <button type="button" wire:click="cancelReverse"
                                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                    class="rounded-lg bg-[#0f2b46] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#0a1f33]">
                                Confirmar inversa
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
