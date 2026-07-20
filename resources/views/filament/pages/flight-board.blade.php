<x-filament-panels::page>
    <div class="space-y-5">
        <!-- Header -->
        <div
            class="relative overflow-hidden rounded-xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 shadow-lg">
            <div class="absolute inset-0 opacity-10"
                style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 16px 16px;">
            </div>
            <div class="absolute inset-0 overflow-hidden">
                <div
                    class="absolute w-full h-px bg-gradient-to-r from-transparent via-indigo-400/20 to-transparent animate-scan">
                </div>
            </div>
            <div class="relative px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Operations</span>
                            <span class="h-3 w-px bg-indigo-500/30"></span>
                            <span class="text-xs font-mono text-indigo-400">Agenda</span>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Agenda de Vuelos</h1>
                        <p class="text-xs text-indigo-300/80 mt-0.5">Programación diaria y semanal</p>
                    </div>
                    <div class="text-right bg-white/10 rounded-lg px-4 py-2 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase tracking-wider">
                            {{ \Carbon\Carbon::parse($selectedDate)->timezone('America/Guayaquil')->format('d M Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPIs Row -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            @php
            $summaryItems = $this->summaryItems();
            $kpiIcons = ['heroicon-m-rocket-launch', 'heroicon-m-check-circle', 'heroicon-m-clock'];
            $kpiIconColors = ['text-indigo-600', 'text-emerald-600', 'text-amber-600'];
            $kpiBgColors = ['bg-indigo-100', 'bg-emerald-100', 'bg-amber-100'];
            @endphp

            @foreach ($summaryItems as $index => $item)
            <div
                class="relative overflow-hidden rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:shadow-md transition-all duration-200 group">
                <div class="relative">
                    <div class="flex items-center gap-2 mb-2">
                        <div
                            class="p-1.5 rounded-lg {{ $kpiBgColors[$index] ?? 'bg-slate-100' }} {{ $kpiIconColors[$index] ?? 'text-slate-600' }}">
                            <x-filament::icon icon="{{ $kpiIcons[$index] ?? 'heroicon-m-document-text' }}"
                                class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider truncate">
                            {{ $item['label'] }}
                        </span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 tabular-nums">
                        {{ $item['value'] }}
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Controls Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-3.5">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-slate-100 text-slate-600">
                        <x-filament::icon icon="heroicon-m-calendar-days" class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Filtros de agenda</h2>
                        <p class="text-xs text-slate-500">Selecciona fecha y vista</p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <!-- Selector de Fecha -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-4 text-slate-400" />
                            Fecha
                        </label>
                        <input wire:model.live="selectedDate" type="date"
                            class="w-full sm:w-56 rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm" />
                    </div>

                    <!-- Selector de Vista -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-view-columns" class="size-4 text-slate-400" />
                            Modo de vista
                        </label>
                        <div class="inline-flex rounded-lg border border-slate-300 bg-slate-50 p-1 shadow-sm">
                            <button wire:click="setViewMode('day')"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-2 text-sm font-medium transition-all duration-200
                                    {{ $viewMode === 'day' ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-700 hover:bg-white hover:shadow-sm' }}">
                                <x-filament::icon icon="heroicon-m-sun" class="size-4" />
                                Día
                            </button>
                            <button wire:click="setViewMode('week')"
                                class="inline-flex items-center gap-1.5 rounded-md px-4 py-2 text-sm font-medium transition-all duration-200
                                    {{ $viewMode === 'week' ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-700 hover:bg-white hover:shadow-sm' }}">
                                <x-filament::icon icon="heroicon-m-calendar-days" class="size-4" />
                                Semana
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Agenda Table -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <!-- Table Header - Desktop -->
            <div
                class="hidden grid-cols-[0.6fr_0.8fr_1.2fr_1.2fr_0.8fr_0.6fr] gap-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 px-5 py-3 md:grid">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <x-filament::icon icon="heroicon-m-clock" class="size-3.5 inline mr-1" />
                    Hora
                </div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <x-filament::icon icon="heroicon-m-rocket-launch" class="size-3.5 inline mr-1" />
                    Aeronave
                </div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <x-filament::icon icon="heroicon-m-user" class="size-3.5 inline mr-1" />
                    Cliente
                </div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <x-filament::icon icon="heroicon-m-map-pin" class="size-3.5 inline mr-1" />
                    Ruta
                </div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <x-filament::icon icon="heroicon-m-flag" class="size-3.5 inline mr-1" />
                    Estado
                </div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">
                    Acción
                </div>
            </div>

            <!-- Table Body -->
            <div class="divide-y divide-slate-100">
                @forelse ($this->agendaFlights() as $flight)
                <div
                    class="group grid grid-cols-1 gap-3 px-5 py-4 md:grid-cols-[0.6fr_0.8fr_1.2fr_1.2fr_0.8fr_0.6fr] md:items-center hover:bg-gradient-to-r hover:from-slate-50 hover:to-transparent transition-all duration-200">
                    <!-- Hora -->
                    <div class="flex items-center gap-2">
                        <span class="md:hidden text-xs font-medium text-slate-500">Hora:</span>
                        <span class="font-mono text-sm font-bold text-indigo-600">
                            {{ $flight->scheduled_departure_at->timezone('America/Guayaquil')->format('H:i') }}
                        </span>
                    </div>

                    <!-- Aeronave -->
                    <div>
                        <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Aeronave:</span>
                        @if($flight->aircraft)
                        <span class="font-mono text-xs font-semibold text-slate-900">{{ $flight->aircraft->registration
                            }}</span>
                        @else
                        <span class="text-slate-400 text-xs">—</span>
                        @endif
                    </div>

                    <!-- Cliente -->
                    <div class="min-w-0 truncate wrap-anywhere text-sm font-medium text-slate-900">
                        <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Cliente:</span>
                        {{ $flight->customer?->name ?? '—' }}
                    </div>

                    <!-- Ruta -->
                    <div class="min-w-0 truncate wrap-anywhere text-sm text-slate-600">
                        <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Ruta:</span>
                        @if($flight->route)
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono text-xs font-semibold">{{ $flight->route->originAirport?->icao_code
                                ?? '???' }}</span>
                            <x-filament::icon icon="heroicon-m-arrow-long-right" class="size-3 text-slate-400" />
                            <span class="font-mono text-xs font-semibold">{{
                                $flight->route->destinationAirport?->icao_code ?? '???' }}</span>
                        </div>
                        @else
                        <span class="text-slate-400 text-xs">Sin ruta</span>
                        @endif
                    </div>

                    <!-- Estado -->
                    <div>
                        @php
                        $statusValue = $flight->status->value;
                        @endphp
                        @if ($statusValue === 'scheduled')
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 ring-1 ring-sky-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                            Programado
                        </span>
                        @elseif ($statusValue === 'in_flight')
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            En vuelo
                        </span>
                        @elseif (in_array($statusValue, ['landed', 'post_flight', 'operationally_closed', 'closed'], true))
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            {{ $flight->status->label() }}
                        </span>
                        @elseif ($statusValue === 'cancelled')
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                            Cancelado
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            {{ $flight->status->label() }}
                        </span>
                        @endif
                    </div>

                    <!-- Acción -->
                    <div class="flex justify-start md:justify-end">
                        <a href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $flight->id], panel: 'admin') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all group-hover:shadow-md">
                            <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="size-3.5" />
                            Abrir vuelo
                        </a>
                    </div>
                </div>
                @empty
                <div class="px-5 py-16 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-slate-100 mb-5">
                        <x-filament::icon icon="heroicon-m-calendar-days" class="size-10 text-slate-400" />
                    </div>
                    <p class="text-base font-medium text-slate-600">No hay vuelos programados</p>
                    <p class="mt-2 text-sm text-slate-400 max-w-md mx-auto">
                        No se encontraron vuelos en el rango seleccionado. Cambia la fecha o el modo de vista.
                    </p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <style>
        @keyframes scan {
            0% {
                transform: translateY(-100%);
            }

            100% {
                transform: translateY(100vh);
            }
        }

        .animate-scan {
            animation: scan 4s linear infinite;
        }
    </style>
</x-filament-panels::page>
