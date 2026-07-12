<x-filament-panels::page>
    @php
        $price = $this->currentPrice();
        $route = $this->selectedRoute();
        $aircraft = $this->selectedAircraft();
        $customer = $this->selectedCustomer();
        $flightType = $this->selectedFlightType();
        $steps = [
            1 => ['label' => 'Cliente y servicio', 'icon' => 'heroicon-m-user-group'],
            2 => ['label' => 'Ruta y aeronave', 'icon' => 'heroicon-m-map-pin'],
            3 => ['label' => 'Precio', 'icon' => 'heroicon-m-currency-dollar'],
            4 => ['label' => 'Revisión', 'icon' => 'heroicon-m-clipboard-document-check'],
        ];
    @endphp

    <div class="space-y-8">
        <!-- Progress Steps -->
        <nav aria-label="Progress" class="relative">
            <div class="hidden sm:block absolute top-5 left-0 right-0 h-0.5 bg-gray-200" aria-hidden="true">
                <div class="absolute inset-y-0 left-0 bg-primary-500 transition-all duration-500" 
                     style="width: {{ (($step - 1) / 3) * 100 }}%"></div>
            </div>
            <ol role="list" class="grid grid-cols-4 gap-4">
                @foreach ($steps as $number => $data)
                    <li class="relative flex flex-col items-center">
                        <div @class([
                            'relative flex h-10 w-10 items-center justify-center rounded-full transition-all duration-300',
                            'bg-primary-500 text-white shadow-lg shadow-primary-500/30 scale-110' => $step === $number,
                            'bg-primary-100 text-primary-700' => $step > $number,
                            'bg-gray-100 text-gray-500' => $step < $number,
                        ])>
                            @if($step > $number)
                                <x-heroicon-m-check class="h-5 w-5" />
                            @else
                                <x-dynamic-component :component="$data['icon']" class="h-5 w-5" />
                            @endif
                            <span class="sr-only">Paso {{ $number }}</span>
                        </div>
                        <div class="mt-2 text-center">
                            <span @class([
                                'text-xs font-medium transition-colors duration-300',
                                'text-primary-600' => $step === $number,
                                'text-primary-700' => $step > $number,
                                'text-gray-500' => $step < $number,
                            ])>
                                {{ $data['label'] }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ol>
        </nav>

        <!-- Summary Card -->
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-white">Resumen de Cotización</h2>
                        <p class="mt-1 text-sm text-primary-100">Información consolidada del servicio</p>
                    </div>
                    <div class="text-right bg-white/20 rounded-lg px-6 py-3 backdrop-blur-sm">
                        <div class="text-xs font-medium text-primary-100">Total Provisional</div>
                        <div class="text-3xl font-bold text-white tabular-nums">
                            {{ $price ? $price->currency.' '.number_format($price->totalAmount, 2) : 'Pendiente' }}
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
                <!-- Cliente -->
                <div class="p-4 transition-all duration-200 hover:bg-gray-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                            <x-heroicon-m-user class="h-4 w-4" />
                        </div>
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</span>
                    </div>
                    <div class="font-semibold text-gray-900 text-sm truncate">
                        {{ $customer?->name ?? '—' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $flightType?->name ?? 'Tipo pendiente' }}
                    </div>
                </div>

                <!-- Ruta -->
                <div class="p-4 transition-all duration-200 hover:bg-gray-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-purple-100 text-purple-600">
                            <x-heroicon-m-map-pin class="h-4 w-4" />
                        </div>
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Ruta</span>
                    </div>
                    <div class="font-semibold text-gray-900 text-sm truncate">
                        {{ $route?->name ?? '—' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $aircraft?->registration ?? 'Aeronave pendiente' }}
                    </div>
                </div>

                <!-- Tiempo -->
                <div class="p-4 transition-all duration-200 hover:bg-gray-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-green-100 text-green-600">
                            <x-heroicon-m-clock class="h-4 w-4" />
                        </div>
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Tiempo Est.</span>
                    </div>
                    <div class="font-semibold text-gray-900 text-sm">
                        {{ $price ? $price->flightMinutes.' min' : '—' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        Hobbs: {{ $price ? $price->hobbsMinutes.' min' : 'Pendiente' }}
                    </div>
                </div>

                <!-- Precio -->
                <div class="p-4 transition-all duration-200 hover:bg-gray-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-orange-100 text-orange-600">
                            <x-heroicon-m-currency-dollar class="h-4 w-4" />
                        </div>
                        <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Desglose</span>
                    </div>
                    <div class="font-semibold text-gray-900 text-sm">
                        Base: {{ $price ? $price->currency.' '.number_format($price->baseAmount, 2) : '—' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        IVA {{ $price ? number_format($price->taxAmount, 2) : '—' }} · Rec. {{ $price ? number_format($price->surchargeAmount, 2) : '—' }}
                    </div>
                </div>
            </div>
        </section>

        <!-- Step Content -->
        <div x-data="{ show: false }" x-init="show = true" x-show="show" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
            @if ($step === 1)
                <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 bg-gray-50/50 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-primary-100 text-primary-600">
                                <x-heroicon-m-user-group class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Cliente y Servicio</h2>
                                <p class="text-sm text-gray-500">Selecciona el cliente y tipo de servicio</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid gap-6 md:grid-cols-2">
                            <div class="space-y-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        wire:model.live="customerId"
                                        id="customerId"
                                    >
                                        <option value="">Seleccionar cliente</option>
                                        @foreach ($this->customers() as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error('customerId') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <button type="button" wire:click="$toggle('showQuickCustomerForm')" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Nuevo cliente
                                </button>
                            </div>

                            @if ($showQuickCustomerForm)
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 md:col-span-2">
                                    <div class="grid gap-3 md:grid-cols-2">
                                        <select wire:model.live="quickCustomerType" class="rounded-lg border-gray-300 text-sm">
                                            <option value="person">Persona natural</option>
                                            <option value="company">Empresa</option>
                                        </select>
                                        <input wire:model="quickIdentificationNumber" class="rounded-lg border-gray-300 text-sm" placeholder="Identificacion" />
                                        @if ($quickCustomerType === 'company')
                                            <input wire:model="quickLegalName" class="rounded-lg border-gray-300 text-sm" placeholder="Razon social" />
                                            <input wire:model="quickTradeName" class="rounded-lg border-gray-300 text-sm" placeholder="Nombre comercial" />
                                        @else
                                            <input wire:model="quickFirstName" class="rounded-lg border-gray-300 text-sm" placeholder="Nombres" />
                                            <input wire:model="quickLastName" class="rounded-lg border-gray-300 text-sm" placeholder="Apellidos" />
                                        @endif
                                        <input wire:model="quickEmail" type="email" class="rounded-lg border-gray-300 text-sm" placeholder="Correo" />
                                        <input wire:model="quickPhone" class="rounded-lg border-gray-300 text-sm" placeholder="Telefono" />
                                        <textarea wire:model="quickAddress" rows="2" class="rounded-lg border-gray-300 text-sm md:col-span-2" placeholder="Direccion"></textarea>
                                    </div>
                                    <button type="button" wire:click="createQuickCustomer" class="mt-3 rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Crear y seleccionar</button>
                                </div>
                            @endif

                            <div class="space-y-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        wire:model.live="flightTypeId"
                                        id="flightTypeId"
                                    >
                                        <option value="">Seleccionar tipo de vuelo</option>
                                        @foreach ($this->flightTypes() as $flightType)
                                            <option value="{{ $flightType->id }}">{{ $flightType->name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error('flightTypeId') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                                    <input type="checkbox" wire:model.live="billToSameCustomer" class="rounded border-gray-300" />
                                    Facturar al mismo cliente
                                </label>
                                @if (! $billToSameCustomer)
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select wire:model="billingProfileId">
                                            <option value="">Seleccionar perfil de facturacion</option>
                                            @foreach ($this->billingProfileOptions() as $profile)
                                                <option value="{{ $profile->id }}">{{ $profile->billing_name }} · {{ $profile->identification_number ?? 'sin identificacion' }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('billingProfileId')
                                        <p class="text-sm text-danger-500">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            @if ($this->selectedFlightTypeIsTraining())
                                <div class="space-y-2">
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select
                                            wire:model="studentId"
                                            id="studentId"
                                        >
                                            <option value="">Seleccionar estudiante</option>
                                            @foreach ($this->students() as $student)
                                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('studentId') 
                                        <p class="text-sm text-danger-500 flex items-center gap-1">
                                            <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            @endif

                            <div class="space-y-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        wire:model="passengerCount"
                                        type="number"
                                        min="0"
                                        max="20"
                                        placeholder="Número de pasajeros"
                                    />
                                </x-filament::input.wrapper>
                                @error('passengerCount') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <x-filament::input.wrapper>
                                    <textarea 
                                        wire:model="notes" 
                                        rows="3"
                                        placeholder="Observaciones iniciales (opcional)"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                                    ></textarea>
                                </x-filament::input.wrapper>
                                @error('notes') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            @if ($step === 2)
                <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 bg-gray-50/50 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-primary-100 text-primary-600">
                                <x-heroicon-m-map-pin class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Ruta y Aeronave</h2>
                                <p class="text-sm text-gray-500">Define origen, destino y aeronave</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid gap-6 md:grid-cols-2">
                            <div class="space-y-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        wire:model.live="routeId"
                                        id="routeId"
                                    >
                                        <option value="">Seleccionar ruta</option>
                                        @foreach ($this->routeOptions() as $option)
                                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error('routeId') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        wire:model.live="aircraftId"
                                        id="aircraftId"
                                    >
                                        <option value="">Seleccionar aeronave</option>
                                        @foreach ($this->aircraftOptions() as $option)
                                            <option value="{{ $option->id }}">
                                                {{ $option->registration }} · {{ $option->aircraftModel?->name }}
                                            </option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error('aircraftId') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        @if($route || $aircraft)
                            <div class="mt-6 grid gap-4 md:grid-cols-3">
                                <div class="rounded-xl border border-gray-200 bg-gradient-to-br from-blue-50 to-blue-100 p-5">
                                    <div class="flex items-center gap-2 mb-2">
                                        <div class="p-1.5 rounded-lg bg-blue-200 text-blue-600">
                                            <x-heroicon-m-arrow-up-circle class="h-4 w-4" />
                                        </div>
                                        <span class="text-xs font-semibold text-blue-700 uppercase">Origen</span>
                                    </div>
                                    <div class="text-base font-bold text-gray-900">
                                        {{ $route?->originAirport?->name ?? 'Pendiente' }}
                                    </div>
                                    @if($route?->originAirport?->icao_code)
                                        <div class="text-sm text-blue-600 font-mono mt-1">{{ $route->originAirport->icao_code }}</div>
                                    @endif
                                </div>
                                
                                <div class="rounded-xl border border-gray-200 bg-gradient-to-br from-purple-50 to-purple-100 p-5">
                                    <div class="flex items-center gap-2 mb-2">
                                        <div class="p-1.5 rounded-lg bg-purple-200 text-purple-600">
                                            <x-heroicon-m-arrow-down-circle class="h-4 w-4" />
                                        </div>
                                        <span class="text-xs font-semibold text-purple-700 uppercase">Destino</span>
                                    </div>
                                    <div class="text-base font-bold text-gray-900">
                                        {{ $route?->destinationAirport?->name ?? 'Pendiente' }}
                                    </div>
                                    @if($route?->destinationAirport?->icao_code)
                                        <div class="text-sm text-purple-600 font-mono mt-1">{{ $route->destinationAirport->icao_code }}</div>
                                    @endif
                                </div>
                                
                                <div class="rounded-xl border border-gray-200 bg-gradient-to-br from-green-50 to-green-100 p-5">
                                    <div class="flex items-center gap-2 mb-2">
                                        <div class="p-1.5 rounded-lg bg-green-200 text-green-600">
                                            <x-heroicon-m-clock class="h-4 w-4" />
                                        </div>
                                        <span class="text-xs font-semibold text-green-700 uppercase">Tiempo Est.</span>
                                    </div>
                                    <div class="text-base font-bold text-gray-900">
                                        {{ $price ? $price->flightMinutes.' min' : 'Pendiente' }}
                                    </div>
                                    <div class="text-sm text-green-600 mt-1">
                                        Hobbs: {{ $price ? $price->hobbsMinutes.' min' : '—' }}
                                    </div>
                                </div>
                            </div>

                            @if($aircraft)
                                <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                    <div class="flex items-center gap-3">
                                        <x-heroicon-m-information-circle class="h-5 w-5 text-gray-400" />
                                        <div class="text-sm text-gray-700">
                                            <span class="font-semibold">{{ $aircraft->registration }}</span>
                                            · {{ $aircraft->aircraftModel?->name }}
                                            · <span class="text-gray-500">Hobbs:</span> {{ $aircraft->current_hobbs_hours }}
                                            · <span class="text-gray-500">Flight:</span> {{ $aircraft->current_flight_hours }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </section>
            @endif

            @if ($step === 3)
                <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 bg-gray-50/50 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-primary-100 text-primary-600">
                                <x-heroicon-m-currency-dollar class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Precio</h2>
                                <p class="text-sm text-gray-500">Ajusta los parámetros de facturación</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid gap-6 md:grid-cols-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700">Forma de pago</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        wire:model.live="paymentMethod"
                                        id="paymentMethod"
                                    >
                                        @foreach ($this->paymentMethodOptions() as $method)
                                            <option value="{{ $method['code'] }}">{{ $method['name'] }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700">Horas estimadas</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        wire:model.live="flightMinutes"
                                        type="number"
                                        min="1"
                                        max="1440"
                                        placeholder="{{ $price ? $price->flightMinutes : 'Auto' }}"
                                    />
                                </x-filament::input.wrapper>
                                @error('flightMinutes') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700">Descuento USD</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        wire:model.live="discountAmount"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="0.00"
                                    />
                                </x-filament::input.wrapper>
                                @error('discountAmount') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700">IVA %</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        wire:model.live="taxPercentage"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="{{ $this->defaultTaxPercentage() }}"
                                    />
                                </x-filament::input.wrapper>
                                @error('taxPercentage') 
                                    <p class="text-sm text-danger-500 flex items-center gap-1">
                                        <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6 grid gap-4 grid-cols-2 md:grid-cols-5">
                            @foreach ([
                                ['label' => 'Tarifa Base', 'amount' => $price?->baseAmount, 'color' => 'blue'],
                                ['label' => 'Descuento', 'amount' => $price?->discountAmount, 'color' => 'red'],
                                ['label' => 'Recargos', 'amount' => $price?->surchargeAmount, 'color' => 'orange'],
                                ['label' => 'IVA', 'amount' => $price?->taxAmount, 'color' => 'purple'],
                                ['label' => 'Total', 'amount' => $price?->totalAmount, 'color' => 'green'],
                            ] as $item)
                                <div @class([
                                    'rounded-xl border border-gray-200 p-4 transition-all duration-200 hover:shadow-md',
                                    'bg-gradient-to-br from-blue-50 to-blue-100' => $item['color'] === 'blue',
                                    'bg-gradient-to-br from-red-50 to-red-100' => $item['color'] === 'red',
                                    'bg-gradient-to-br from-orange-50 to-orange-100' => $item['color'] === 'orange',
                                    'bg-gradient-to-br from-purple-50 to-purple-100' => $item['color'] === 'purple',
                                    'bg-gradient-to-br from-green-50 to-green-100 border-green-300' => $item['color'] === 'green',
                                ])>
                                    <div class="text-xs font-semibold text-gray-600 uppercase tracking-wider">{{ $item['label'] }}</div>
                                    <div @class([
                                        'mt-1 text-xl font-bold tabular-nums',
                                        'text-blue-900' => $item['color'] === 'blue',
                                        'text-red-900' => $item['color'] === 'red',
                                        'text-orange-900' => $item['color'] === 'orange',
                                        'text-purple-900' => $item['color'] === 'purple',
                                        'text-green-900 text-2xl' => $item['color'] === 'green',
                                    ])>
                                        {{ $price ? $price->currency.' '.number_format($item['amount'], 2) : '—' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            @if ($step === 4)
                <section class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 bg-gray-50/50 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-primary-100 text-primary-600">
                                <x-heroicon-m-clipboard-document-check class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Revisión Final</h2>
                                <p class="text-sm text-gray-500">Verifica todos los datos antes de guardar</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Cliente</div>
                                <div class="text-base font-semibold text-gray-900">
                                    {{ $customerId ? $this->customers()->firstWhere('id', $customerId)?->name : 'Pendiente' }}
                                </div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Servicio</div>
                                <div class="text-base font-semibold text-gray-900">
                                    {{ $flightTypeId ? $this->flightTypes()->firstWhere('id', $flightTypeId)?->name : 'Pendiente' }}
                                </div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Ruta</div>
                                <div class="text-base font-semibold text-gray-900">{{ $route?->name ?? 'Pendiente' }}</div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Aeronave</div>
                                <div class="text-base font-semibold text-gray-900">{{ $aircraft?->registration ?? 'Pendiente' }}</div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Tiempo Estimado</div>
                                <div class="text-base font-semibold text-gray-900">
                                    {{ $price ? $price->flightMinutes.' minutos' : 'Pendiente' }}
                                </div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50">
                                <div class="text-xs font-medium text-gray-500 uppercase">Forma de Pago</div>
                                <div class="text-base font-semibold text-gray-900">{{ $paymentMethod }}</div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50 md:col-span-2">
                                <div class="text-xs font-medium text-gray-500 uppercase">Facturacion</div>
                                <div class="text-base font-semibold text-gray-900">
                                    @if ($billToSameCustomer)
                                        Mismo cliente
                                    @else
                                        {{ $this->selectedBillingProfile()?->billing_name ?? 'Perfil pendiente' }}
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-primary-50 border border-primary-200 md:col-span-2">
                                <div class="text-xs font-medium text-primary-600 uppercase">Total a Facturar</div>
                                <div class="text-2xl font-bold text-primary-900">
                                    {{ $price ? $price->currency.' '.number_format($price->totalAmount, 2) : 'Pendiente' }}
                                </div>
                            </div>

                            <div class="space-y-1 p-4 rounded-lg bg-gray-50 md:col-span-2">
                                <div class="text-xs font-medium text-gray-500 uppercase">Observaciones</div>
                                <div class="text-base text-gray-900">{{ $notes ?: 'Sin observaciones' }}</div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <!-- Navigation Buttons -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 pt-4">
            <button 
                type="button" 
                wire:click="cancel"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-all duration-200"
            >
                <x-heroicon-m-x-mark class="h-4 w-4" />
                Cancelar
            </button>
            
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                @if ($step > 1)
                    <button 
                        type="button" 
                        wire:click="previousStep"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-all duration-200"
                    >
                        <x-heroicon-m-arrow-left class="h-4 w-4" />
                        Anterior
                    </button>
                @endif
                
                @if ($step < 4)
                    <button
                        type="button"
                        wire:click="nextStep"
                        @disabled(! $this->canContinueCurrentStep())
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-500 px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 transition-all duration-200 shadow-sm hover:shadow-md"
                    >
                        Siguiente
                        <x-heroicon-m-arrow-right class="h-4 w-4" />
                    </button>
                @else
                    <button 
                        type="button" 
                        wire:click="saveDraft" 
                        wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200"
                    >
                        <x-heroicon-m-document-text class="h-4 w-4" />
                        <span wire:loading.remove wire:target="saveDraft">Guardar borrador</span>
                        <span wire:loading wire:target="saveDraft">Guardando...</span>
                    </button>
                    
                    <button 
                        type="button" 
                        wire:click="saveSent" 
                        wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-500 px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200 shadow-sm hover:shadow-md"
                    >
                        <x-heroicon-m-paper-airplane class="h-4 w-4" />
                        <span wire:loading.remove wire:target="saveSent">Guardar y enviar</span>
                        <span wire:loading wire:target="saveSent">Enviando...</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
