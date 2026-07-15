<x-filament-panels::page>
    <div class="space-y-8">
        <!-- Boarding Pass Header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 shadow-xl">
            <!-- Background Pattern -->
            <div class="absolute inset-0 opacity-10">
                <div class="absolute inset-0" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 20px 20px;"></div>
            </div>
            
            <!-- Dashed Line Effect -->
            <div class="absolute left-8 right-8 top-1/2 border-t-2 border-dashed border-white/20"></div>
            
            <div class="relative p-6 sm:p-8">
                <!-- Top Section: Flight Info -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <div class="text-xs font-medium text-cyan-400 uppercase tracking-widest">Boarding Pass</div>
                        <h1 class="mt-2 text-2xl sm:text-3xl font-bold text-white">Vuelo {{ $quote->route?->name ?? '#' . $quote->id }}</h1>
                    </div>
                    <div class="flex items-center gap-3">
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-semibold uppercase tracking-wider',
                            'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-500/30' => $quote->status->value === 'completed',
                            'bg-amber-500/20 text-amber-300 ring-1 ring-amber-500/30' => $quote->status->value === 'pending',
                            'bg-sky-500/20 text-sky-300 ring-1 ring-sky-500/30' => $quote->status->value === 'confirmed',
                            'bg-slate-500/20 text-slate-300 ring-1 ring-slate-500/30' => !in_array($quote->status->value, ['completed', 'pending', 'confirmed']),
                        ])>
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75" 
                                    @class([
                                        'bg-emerald-400' => $quote->status->value === 'completed',
                                        'bg-amber-400' => $quote->status->value === 'pending',
                                        'bg-sky-400' => $quote->status->value === 'confirmed',
                                        'bg-slate-400' => !in_array($quote->status->value, ['completed', 'pending', 'confirmed']),
                                    ])>
                                </span>
                                <span class="relative inline-flex rounded-full h-2 w-2"
                                    @class([
                                        'bg-emerald-400' => $quote->status->value === 'completed',
                                        'bg-amber-400' => $quote->status->value === 'pending',
                                        'bg-sky-400' => $quote->status->value === 'confirmed',
                                        'bg-slate-400' => !in_array($quote->status->value, ['completed', 'pending', 'confirmed']),
                                    ])>
                                </span>
                            </span>
                            {{ $quote->status->value }}
                        </span>
                    </div>
                </div>

                <!-- Main Flight Route Display -->
                <div class="grid gap-6 sm:grid-cols-3 items-center mb-6">
                    <!-- Origin -->
                    <div class="text-center sm:text-left">
                        <div class="text-3xl sm:text-4xl font-bold text-white tracking-tight">
                            {{ $quote->route?->originAirport?->icao_code ?? '???' }}
                        </div>
                        <div class="mt-1 text-sm text-slate-400 truncate max-w-[200px]">
                            {{ $quote->route?->originAirport?->name ?? 'Origen pendiente' }}
                        </div>
                    </div>

                    <!-- Flight Path -->
                    <div class="flex items-center justify-center gap-3 py-4">
                        <div class="h-px flex-1 bg-gradient-to-r from-transparent via-slate-400 to-transparent"></div>
                        <div class="flex flex-col items-center">
                            <x-heroicon-m-paper-airplane class="h-8 w-8 text-cyan-400 -rotate-45" />
                            <div class="mt-1 text-xs text-slate-400 font-mono">
                                {{ $quote->created_at->timezone('America/Guayaquil')->format('H:i') }}
                            </div>
                        </div>
                        <div class="h-px flex-1 bg-gradient-to-r from-transparent via-slate-400 to-transparent"></div>
                    </div>

                    <!-- Destination -->
                    <div class="text-center sm:text-right">
                        <div class="text-3xl sm:text-4xl font-bold text-white tracking-tight">
                            {{ $quote->route?->destinationAirport?->icao_code ?? '???' }}
                        </div>
                        <div class="mt-1 text-sm text-slate-400 truncate max-w-[200px] ml-auto">
                            {{ $quote->route?->destinationAirport?->name ?? 'Destino pendiente' }}
                        </div>
                    </div>
                </div>

                <!-- Bottom Section: Passenger & Flight Details -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Pasajero</div>
                        <div class="text-sm font-semibold text-white truncate">{{ $quote->customer?->name ?? 'Sin asignar' }}</div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Aeronave</div>
                        <div class="text-sm font-semibold text-white">{{ $quote->aircraft?->registration ?? 'Sin asignar' }}</div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Fecha</div>
                        <div class="text-sm font-semibold text-white">{{ $quote->created_at->timezone('America/Guayaquil')->format('d M Y') }}</div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Total</div>
                        <div class="text-lg font-bold text-cyan-400 tabular-nums">{{ $quote->currency }} {{ number_format($quote->total_amount, 2) }}</div>
                    </div>
                </div>
            </div>

            <!-- Bottom Tear-off Effect -->
            <div class="relative h-6 bg-slate-100">
                <div class="absolute -top-3 left-4 w-6 h-6 bg-white rounded-full"></div>
                <div class="absolute -top-3 right-4 w-6 h-6 bg-white rounded-full"></div>
                <div class="absolute inset-x-8 top-0 border-t-2 border-dashed border-slate-300"></div>
            </div>
        </div>

        <!-- Flight Information Grid -->
        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Service Details Card -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-cyan-100 text-cyan-600">
                            <x-heroicon-m-user-circle class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Detalles del Servicio</h2>
                            <p class="text-sm text-slate-500">Información del pasajero y tipo de vuelo</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6">
                    <dl class="grid gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-tag class="h-4 w-4 text-slate-400" />
                                Tipo de Servicio
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">{{ $quote->flightType?->name ?? 'Pendiente' }}</dd>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-academic-cap class="h-4 w-4 text-slate-400" />
                                Estudiante
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">{{ $quote->student?->name ?? 'No aplica' }}</dd>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-calendar-days class="h-4 w-4 text-slate-400" />
                                Fecha de Creación
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900 tabular-nums">
                                {{ $quote->created_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}
                            </dd>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-check-badge class="h-4 w-4 text-slate-400" />
                                Fecha de Conversión
                            </dt>
                            <dd @class([
                                'text-sm font-semibold tabular-nums',
                                'text-emerald-600' => $quote->converted_at,
                                'text-amber-600' => !$quote->converted_at,
                            ])>
                                {{ $quote->converted_at?->timezone('America/Guayaquil')->format('d/m/Y H:i') ?? 'Pendiente' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Route & Aircraft Card -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-purple-100 text-purple-600">
                            <x-heroicon-m-globe-alt class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Ruta y Aeronave</h2>
                            <p class="text-sm text-slate-500">Información de vuelo y equipo</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6">
                    <!-- Route Visualization -->
                    <div class="mb-6 p-4 rounded-xl bg-gradient-to-r from-blue-50 to-purple-50 border border-blue-100">
                        <div class="flex items-center justify-between gap-4">
                            <div class="text-center flex-1">
                                <div class="text-lg font-bold text-blue-700 font-mono">
                                    {{ $quote->route?->originAirport?->icao_code ?? '???' }}
                                </div>
                                <div class="text-xs text-blue-600 mt-1 truncate">
                                    {{ $quote->route?->originAirport?->name ?? 'Origen' }}
                                </div>
                            </div>
                            
                            <div class="flex flex-col items-center gap-1">
                                <x-heroicon-m-arrow-long-right class="h-6 w-6 text-purple-400" />
                                <span class="text-xs text-purple-500 font-medium">RUTA</span>
                            </div>
                            
                            <div class="text-center flex-1">
                                <div class="text-lg font-bold text-purple-700 font-mono">
                                    {{ $quote->route?->destinationAirport?->icao_code ?? '???' }}
                                </div>
                                <div class="text-xs text-purple-600 mt-1 truncate">
                                    {{ $quote->route?->destinationAirport?->name ?? 'Destino' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <dl class="grid gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-map-pin class="h-4 w-4 text-slate-400" />
                                Ruta
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">{{ $quote->route?->name ?? 'Pendiente' }}</dd>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-rocket-launch class="h-4 w-4 text-slate-400" />
                                Aeronave
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">
                                {{ $quote->aircraft?->registration ?? 'Pendiente' }}
                            </dd>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-cube class="h-4 w-4 text-slate-400" />
                                Modelo
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">
                                {{ $quote->aircraft?->aircraftModel?->name ?? 'Pendiente' }}
                            </dd>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <dt class="text-sm font-medium text-slate-500 flex items-center gap-2">
                                <x-heroicon-m-clock class="h-4 w-4 text-slate-400" />
                                Estado del Vuelo
                            </dt>
                            <dd class="text-sm font-semibold text-slate-900">
                                @if ($quote->flight)
                                    <span class="inline-flex items-center gap-1 text-emerald-600">
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                        Activo
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-slate-400">
                                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                        No iniciado
                                    </span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Financial Breakdown -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-emerald-100 text-emerald-600">
                        <x-heroicon-m-currency-dollar class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Desglose Financiero</h2>
                        <p class="text-sm text-slate-500">Detalle de costos y totales</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <!-- Base Amount -->
                    <div class="rounded-xl border border-slate-200 p-4 hover:shadow-md transition-all duration-300 group">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600 group-hover:scale-110 transition-transform">
                                <x-heroicon-m-credit-card class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Base</span>
                        </div>
                        <div class="text-xl font-bold text-slate-900 tabular-nums">
                            {{ $quote->currency }} {{ number_format($quote->base_amount, 2) }}
                        </div>
                    </div>

                    <!-- Discount -->
                    <div class="rounded-xl border border-slate-200 p-4 hover:shadow-md transition-all duration-300 group">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="p-1.5 rounded-lg bg-red-100 text-red-600 group-hover:scale-110 transition-transform">
                                <x-heroicon-m-receipt-percent class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Descuento</span>
                        </div>
                        <div class="text-xl font-bold text-red-600 tabular-nums">
                            -{{ $quote->currency }} {{ number_format($quote->discount_amount, 2) }}
                        </div>
                    </div>

                    <!-- Surcharges -->
                    <div class="rounded-xl border border-slate-200 p-4 hover:shadow-md transition-all duration-300 group">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="p-1.5 rounded-lg bg-amber-100 text-amber-600 group-hover:scale-110 transition-transform">
                                <x-heroicon-m-plus-circle class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Recargos</span>
                        </div>
                        <div class="text-xl font-bold text-slate-900 tabular-nums">
                            {{ $quote->currency }} {{ number_format($quote->surcharge_amount, 2) }}
                        </div>
                    </div>

                    <!-- Tax -->
                    <div class="rounded-xl border border-slate-200 p-4 hover:shadow-md transition-all duration-300 group">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="p-1.5 rounded-lg bg-purple-100 text-purple-600 group-hover:scale-110 transition-transform">
                                <x-heroicon-m-calculator class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">IVA</span>
                        </div>
                        <div class="text-xl font-bold text-slate-900 tabular-nums">
                            {{ $quote->currency }} {{ number_format($quote->tax_amount, 2) }}
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="rounded-xl border-2 border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4 hover:shadow-lg transition-all duration-300 group">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="p-1.5 rounded-lg bg-emerald-100 text-emerald-600 group-hover:scale-110 transition-transform">
                                <x-heroicon-m-star class="h-4 w-4" />
                            </div>
                            <span class="text-xs font-semibold text-emerald-600 uppercase tracking-wider">Total</span>
                        </div>
                        <div class="text-2xl font-bold text-emerald-700 tabular-nums">
                            {{ $quote->currency }} {{ number_format($quote->total_amount, 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Action Button -->
        @if ($quote->flight)
            <div class="flex justify-end">
                <a 
                    href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $quote->flight->id], panel: 'admin', isAbsolute: false) }}" 
                    class="inline-flex items-center gap-3 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 hover:shadow-xl hover:shadow-cyan-500/30 hover:from-cyan-600 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 transition-all duration-200 group"
                >
                    <x-heroicon-m-rocket-launch class="h-5 w-5 group-hover:scale-110 transition-transform" />
                    Gestionar Vuelo
                    <x-heroicon-m-arrow-right class="h-4 w-4 group-hover:translate-x-1 transition-transform" />
                </a>
            </div>
        @endif
    </div>
</x-filament-panels::page>