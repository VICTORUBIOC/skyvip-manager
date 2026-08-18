<x-filament-panels::page>
    @php
    $price = $this->currentPrice();
    $pricingMessage = $this->quotePreviewMessage;
    $missingStepMessage = $this->missingCurrentStepMessage();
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

    <div class="space-y-5">
        <!-- Cockpit Header -->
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
                            <span class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Commercial</span>
                            <span class="h-3 w-px bg-indigo-500/30"></span>
                            <span class="text-xs font-mono text-indigo-400">New Quote</span>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Nueva Cotización</h1>
                        <p class="text-xs text-indigo-300/80 mt-0.5">Complete los pasos para generar la cotización</p>
                    </div>
                    <div class="text-right bg-white/10 rounded-lg px-4 py-2 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase">Paso</div>
                        <div class="text-lg font-bold text-white">{{ $step }} de 4</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Steps -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="p-5">
                <nav aria-label="Progress">
                    <ol class="grid grid-cols-4 gap-3">
                        @foreach ($steps as $number => $data)
                        <li class="relative flex flex-col items-center">
                            <div class="relative flex h-10 w-10 items-center justify-center rounded-full transition-all duration-300
                                    {{ $step === $number ? 'bg-indigo-500 text-white shadow-lg shadow-indigo-500/30 scale-110' : '' }}
                                    {{ $step > $number ? 'bg-emerald-500 text-white' : '' }}
                                    {{ $step < $number ? 'bg-slate-100 text-slate-400' : '' }}">
                                @if($step > $number)
                                <x-filament::icon icon="heroicon-m-check" class="size-5" />
                                @else
                                <x-filament::icon :icon="$data['icon']" class="size-5" />
                                @endif
                            </div>
                            <div class="mt-2 text-center">
                                <span class="text-xs font-medium transition-colors duration-300
                                        {{ $step === $number ? 'text-indigo-600 font-semibold' : '' }}
                                        {{ $step > $number ? 'text-emerald-600' : '' }}
                                        {{ $step < $number ? 'text-slate-400' : '' }}">
                                    {{ $data['label'] }}
                                </span>
                            </div>
                        </li>
                        @endforeach
                    </ol>
                    <!-- Progress Bar -->
                    <div class="mt-4 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-indigo-500 to-emerald-500 rounded-full transition-all duration-500"
                            style="width: {{ (($step - 1) / 3) * 100 }}%"></div>
                    </div>
                </nav>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-white">Resumen de Cotización</h2>
                        <p class="text-xs text-indigo-200 mt-0.5">Información consolidada del servicio</p>
                    </div>
                    <div class="text-right bg-white/20 rounded-lg px-5 py-3 backdrop-blur-sm">
                        <div class="text-xs font-medium text-indigo-200">Total Provisional</div>
                        <div class="text-2xl font-bold text-white tabular-nums font-mono">
                            {{ $price ? $price->currency.' '.number_format($price->totalAmount, 2) : 'Pendiente' }}
                        </div>
                        @if(! $price && $pricingMessage)
                        <div class="mt-1 max-w-xs text-xs font-medium text-indigo-100">{{ $pricingMessage }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                <div class="p-4 transition-all duration-200 hover:bg-slate-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                            <x-filament::icon icon="heroicon-m-user" class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Cliente</span>
                    </div>
                    <div class="font-semibold text-slate-900 text-sm truncate">{{ $customer?->name ?? '—' }}</div>
                    <div class="text-xs text-slate-500 mt-1">{{ $flightType?->name ?? 'Tipo pendiente' }}</div>
                </div>

                <div class="p-4 transition-all duration-200 hover:bg-slate-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-purple-100 text-purple-600">
                            <x-filament::icon icon="heroicon-m-map-pin" class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Ruta</span>
                    </div>
                    <div class="font-semibold text-slate-900 text-sm truncate">{{ $route?->name ?? '—' }}</div>
                    <div class="text-xs text-slate-500 mt-1">{{ $aircraft?->registration ?? 'Aeronave pendiente' }}
                    </div>
                </div>

                <div class="p-4 transition-all duration-200 hover:bg-slate-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-emerald-100 text-emerald-600">
                            <x-filament::icon icon="heroicon-m-clock" class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Tiempo Est.</span>
                    </div>
                    <div class="font-semibold text-slate-900 text-sm">{{ $price ? $price->flightMinutes.' min' : '—' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Hobbs: {{ $price ? $price->hobbsMinutes.' min' :
                        'Pendiente' }}</div>
                </div>

                <div class="p-4 transition-all duration-200 hover:bg-slate-50">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 rounded-lg bg-orange-100 text-orange-600">
                            <x-filament::icon icon="heroicon-m-currency-dollar" class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Desglose</span>
                    </div>
                    <div class="font-semibold text-slate-900 text-sm">
                        Base: {{ $price ? $price->currency.' '.number_format($price->baseAmount, 2) : '—' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        IVA {{ $price ? number_format($price->taxAmount, 2) : '—' }} · Rec. {{ $price ?
                        number_format($price->surchargeAmount, 2) : '—' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Step Content -->
        <div x-data="{ show: false }" x-init="show = true" x-show="show"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0">

            @if ($step === 1)
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-user-group" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Cliente y Servicio</h2>
                            <p class="text-sm text-slate-500">Selecciona el cliente y tipo de servicio</p>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-4 md:grid-cols-2">
                        <!-- Cliente -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-user" class="size-4 text-slate-400" />
                                Cliente
                            </label>
                            <select wire:model.live="customerId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar cliente</option>
                                @foreach ($this->customers() as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                            @error('customerId')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />
                                {{ $message }}
                            </p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2 hover:bg-slate-50">
                            <input type="checkbox" wire:model.live="isRoundTrip" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            <span><span class="text-sm font-medium text-slate-700">Ida y regreso</span><span class="block text-xs text-slate-500">Genera los tramos definidos en la configuración operacional.</span></span>
                        </label>

                        <!-- Cliente Rápido -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-plus-circle" class="size-4 text-slate-400" />
                                Cliente rápido
                            </label>
                            <button type="button" wire:click="$toggle('showQuickCustomerForm')"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg border-2 border-dashed border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-indigo-300 hover:text-indigo-600 hover:bg-indigo-50/50 transition-all">
                                <x-filament::icon icon="heroicon-m-user-plus" class="size-4" />
                                Nuevo cliente
                            </button>
                        </div>

                        @if ($showQuickCustomerForm)
                        <div
                            class="rounded-xl border-2 border-indigo-200 bg-gradient-to-br from-indigo-50 to-white p-5 md:col-span-2 shadow-sm">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                                    <x-filament::icon icon="heroicon-m-user-plus" class="size-5" />
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900">Crear cliente rápido</h3>
                            </div>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="space-y-2">
                                    <label class="text-xs font-medium text-slate-600">Tipo</label>
                                    <select wire:model.live="quickCustomerType"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                                        <option value="person">Persona natural</option>
                                        <option value="company">Empresa</option>
                                    </select>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-xs font-medium text-slate-600">Identificación</label>
                                    <input wire:model="quickIdentificationNumber"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Número de identificación" />
                                </div>
                                @if ($quickCustomerType === 'company')
                                <div class="space-y-2"><label class="text-xs font-medium text-slate-600">Razón
                                        social</label><input wire:model="quickLegalName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Razón social" /></div>
                                <div class="space-y-2"><label class="text-xs font-medium text-slate-600">Nombre
                                        comercial</label><input wire:model="quickTradeName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Nombre comercial" /></div>
                                @else
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Nombres</label><input
                                        wire:model="quickFirstName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Nombres" /></div>
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Apellidos</label><input
                                        wire:model="quickLastName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Apellidos" /></div>
                                @endif
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Correo</label><input
                                        wire:model="quickEmail" type="email"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Correo electrónico" /></div>
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Teléfono</label><input
                                        wire:model="quickPhone"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                                        placeholder="Teléfono" /></div>
                                <div class="space-y-2 md:col-span-2"><label
                                        class="text-xs font-medium text-slate-600">Dirección</label><textarea
                                        wire:model="quickAddress" rows="2"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all resize-none"
                                        placeholder="Dirección"></textarea></div>
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button type="button" wire:click="createQuickCustomer"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                                    <x-filament::icon icon="heroicon-m-check" class="size-4" />
                                    Crear y seleccionar
                                </button>
                            </div>
                        </div>
                        @endif

                        <!-- Tipo de Vuelo -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-tag" class="size-4 text-slate-400" />
                                Tipo de vuelo
                            </label>
                            <select wire:model.live="flightTypeId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar tipo de vuelo</option>
                                @foreach ($this->flightTypes() as $flightType)
                                <option value="{{ $flightType->id }}">{{ $flightType->name }}</option>
                                @endforeach
                            </select>
                            @error('flightTypeId')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>

                        <!-- Facturación -->
                        <div class="space-y-3 md:col-span-2">
                            <label
                                class="flex items-center gap-3 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                                <input type="checkbox" wire:model.live="billToSameCustomer"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <div>
                                    <span class="text-sm font-medium text-slate-700">Facturar al mismo cliente</span>
                                    <p class="text-xs text-slate-500">Usar datos del cliente para facturación</p>
                                </div>
                            </label>
                            @if (! $billToSameCustomer)
                            <div class="space-y-2">
                                <label class="text-xs font-medium text-slate-600">Perfil de facturación</label>
                                <select wire:model.live="billingProfileId"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                    <option value="">Seleccionar perfil de facturación</option>
                                    @foreach ($this->billingProfileOptions() as $profile)
                                    <option value="{{ $profile->id }}">{{ $profile->billing_name }} · {{
                                        $profile->identification_number ?? 'sin identificación' }}</option>
                                    @endforeach
                                </select>
                                @error('billingProfileId')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            @endif
                        </div>

                        <!-- Estudiante -->
                        @if ($this->selectedFlightTypeIsTraining())
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-academic-cap" class="size-4 text-slate-400" />
                                Estudiante
                            </label>
                            <select wire:model.live="studentId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar estudiante</option>
                                @foreach ($this->students() as $student)
                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                                @endforeach
                            </select>
                            @error('studentId')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                        @endif

                        <!-- Manifiesto -->
                        <div class="space-y-3 md:col-span-2">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                        <x-filament::icon icon="heroicon-m-users" class="size-4 text-slate-400" />Manifiesto de pasajeros
                                    </label>
                                    <p class="mt-1 text-xs text-slate-500">Registra documento y nombres de cada pasajero.</p>
                                </div>
                                <button type="button" wire:click="addPassenger"
                                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                    <x-filament::icon icon="heroicon-m-plus" class="size-4" />Agregar pasajero
                                </button>
                            </div>

                            @error('passengers')<p class="text-sm text-red-500 flex items-center gap-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror

                            <div class="space-y-3">
                                @foreach ($passengers as $index => $passenger)
                                    <div wire:key="passenger-{{ $index }}" class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12">
                                        <div class="sm:col-span-3">
                                            <label class="text-xs font-medium text-slate-600">Documento</label>
                                            <select wire:model.live="passengers.{{ $index }}.documentType" class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="national_id">Cédula</option>
                                                <option value="passport">Pasaporte</option>
                                            </select>
                                            @error("passengers.$index.documentType")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="text-xs font-medium text-slate-600">Número</label>
                                            <input wire:model.live="passengers.{{ $index }}.documentNumber" class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500" />
                                            @error("passengers.$index.documentNumber")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="sm:col-span-5">
                                            <label class="text-xs font-medium text-slate-600">Nombres</label>
                                            <input wire:model.live="passengers.{{ $index }}.names" class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500" />
                                            @error("passengers.$index.names")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="flex items-end sm:col-span-1">
                                            <button type="button" wire:click="removePassenger({{ $index }})" @disabled(count($passengers) === 1)
                                                class="w-full rounded-lg border border-red-200 bg-white py-2 text-xs font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">Quitar</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Observaciones -->
                        <div class="space-y-2 md:col-span-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-pencil-square" class="size-4 text-slate-400" />
                                Observaciones
                            </label>
                            <textarea wire:model.live="notes" rows="3"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm resize-none"
                                placeholder="Observaciones iniciales (opcional)"></textarea>
                            @error('notes')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if ($step === 2)
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-map-pin" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Ruta y Aeronave</h2>
                            <p class="text-sm text-slate-500">Define origen, destino y aeronave</p>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-map" class="size-4 text-slate-400" />Ruta
                            </label>
                            <select wire:model.live="routeId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar ruta</option>
                                @foreach ($this->routeOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </select>
                            @error('routeId')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-rocket-launch" class="size-4 text-slate-400" />
                                Aeronave
                            </label>
                            <select wire:model.live="aircraftId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar aeronave</option>
                                @foreach ($this->aircraftOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->registration }} · {{
                                    $option->aircraftModel?->name }}</option>
                                @endforeach
                            </select>
                            @error('aircraftId')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                    </div>

                    @if($route || $aircraft)
                    <div class="mt-5 grid gap-4 md:grid-cols-3">
                        <div
                            class="rounded-xl border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100/50 p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                                    <x-filament::icon icon="heroicon-m-arrow-up-circle" class="size-4" />
                                </div>
                                <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Origen</span>
                            </div>
                            <div class="text-base font-bold text-slate-900">{{ $route?->originAirport?->name ??
                                'Pendiente' }}</div>
                            @if($route?->originAirport?->icao_code)
                            <div class="text-lg font-bold text-blue-600 font-mono mt-1">{{
                                $route->originAirport->icao_code }}</div>
                            @endif
                        </div>
                        <div
                            class="rounded-xl border-2 border-purple-200 bg-gradient-to-br from-purple-50 to-purple-100/50 p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="p-1.5 rounded-lg bg-purple-100 text-purple-600">
                                    <x-filament::icon icon="heroicon-m-arrow-down-circle" class="size-4" />
                                </div>
                                <span class="text-xs font-bold text-purple-700 uppercase tracking-wider">Destino</span>
                            </div>
                            <div class="text-base font-bold text-slate-900">{{ $route?->destinationAirport?->name ??
                                'Pendiente' }}</div>
                            @if($route?->destinationAirport?->icao_code)
                            <div class="text-lg font-bold text-purple-600 font-mono mt-1">{{
                                $route->destinationAirport->icao_code }}</div>
                            @endif
                        </div>
                        <div
                            class="rounded-xl border-2 border-emerald-200 bg-gradient-to-br from-emerald-50 to-emerald-100/50 p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="p-1.5 rounded-lg bg-emerald-100 text-emerald-600">
                                    <x-filament::icon icon="heroicon-m-clock" class="size-4" />
                                </div>
                                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Tiempo
                                    Est.</span>
                            </div>
                            <div class="text-base font-bold text-slate-900">{{ $price ? $price->flightMinutes.' min' :
                                'Pendiente' }}</div>
                            <div class="text-sm text-emerald-600 font-mono mt-1">Hobbs: {{ $price ?
                                $price->hobbsMinutes.' min' : '—' }}</div>
                        </div>
                    </div>
                    @if(! $price && $pricingMessage)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                        {{ $pricingMessage }}
                    </div>
                    @endif
                    @if($aircraft)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white p-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-slate-100 text-slate-500">
                                <x-filament::icon icon="heroicon-m-information-circle" class="size-5" />
                            </div>
                            <div class="text-sm text-slate-700 font-mono">
                                <span class="font-bold text-slate-900">{{ $aircraft->registration }}</span>
                                · {{ $aircraft->aircraftModel?->name }}
                                · Hobbs: <span class="font-semibold">{{ $aircraft->current_hobbs_hours }}</span>
                                · Flight: <span class="font-semibold">{{ $aircraft->current_flight_hours }}</span>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
            @endif

            @if ($step === 3)
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-currency-dollar" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Precio</h2>
                            <p class="text-sm text-slate-500">Ajusta los parámetros de facturación</p>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-4 md:grid-cols-4">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-credit-card" class="size-4 text-slate-400" />Forma de
                                pago
                            </label>
                            <select wire:model.live="paymentMethod"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                @foreach ($this->paymentMethodOptions() as $method)
                                <option value="{{ $method['code'] }}">{{ $method['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-clock" class="size-4 text-slate-400" />Horas
                                estimadas
                            </label>
                            <input wire:model.live="flightMinutes" type="number" min="1" max="1440"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="{{ $price ? $price->flightMinutes : 'Auto' }}" />
                            @error('flightMinutes')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-receipt-percent" class="size-4 text-slate-400" />
                                Descuento USD
                            </label>
                            <input wire:model.live="discountAmount" type="text" inputmode="decimal"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="0.00" />
                            @error('discountAmount')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-calculator" class="size-4 text-slate-400" />IVA %
                            </label>
                            <input wire:model.live="taxPercentage" type="text" inputmode="decimal"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="{{ $this->defaultTaxPercentage() }}" />
                            @error('taxPercentage')<p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>@enderror
                        </div>
                    </div>
                    <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div><h3 class="font-semibold text-slate-900">Costos y conceptos asociados</h3><p class="text-sm text-slate-500">Agrega rubros comerciales o de control interno sin salir del cotizador.</p></div>
                            <button type="button" wire:click="addAssociatedCost" class="inline-flex items-center justify-center gap-2 rounded-lg border border-cyan-600 bg-white px-3 py-2 text-sm font-semibold text-cyan-700 hover:bg-cyan-50"><x-filament::icon icon="heroicon-m-plus" class="size-4" />Agregar rubro</button>
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($associatedCosts as $index => $cost)
                                <div wire:key="associated-cost-{{ $index }}" class="grid gap-3 rounded-lg border border-slate-200 bg-white p-3 md:grid-cols-12">
                                    <div class="md:col-span-3"><label class="text-xs font-medium text-slate-600">Tipo</label><select wire:model.live="associatedCosts.{{ $index }}.conceptId" class="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Seleccione</option>@foreach ($this->associatedCostConceptOptions() as $concept)<option value="{{ $concept->id }}">{{ $concept->name }}</option>@endforeach</select>@error("associatedCosts.$index.conceptId")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                                    <div class="md:col-span-3"><label class="text-xs font-medium text-slate-600">Descripción</label><input wire:model.live="associatedCosts.{{ $index }}.description" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />@error("associatedCosts.$index.description")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                                    <div class="md:col-span-1"><label class="text-xs font-medium text-slate-600">Cantidad</label><input wire:model.live="associatedCosts.{{ $index }}.quantity" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />@error("associatedCosts.$index.quantity")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                                    <div class="md:col-span-2"><label class="text-xs font-medium text-slate-600">Valor unitario</label><input wire:model.live="associatedCosts.{{ $index }}.unitAmount" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />@error("associatedCosts.$index.unitAmount")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                                    <div class="md:col-span-2"><label class="text-xs font-medium text-slate-600">Total</label><div class="mt-1 rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold tabular-nums text-slate-800">{{ $price?->associatedCosts[$index]['total_amount'] ?? '0.00' }}</div></div>
                                    <div class="flex items-end justify-end"><button type="button" wire:click="removeAssociatedCost({{ $index }})" class="rounded-lg p-2 text-red-600 hover:bg-red-50" aria-label="Eliminar rubro"><x-filament::icon icon="heroicon-m-trash" class="size-5" /></button></div>
                                    <div class="flex flex-wrap gap-4 text-xs text-slate-700 md:col-span-12"><label class="inline-flex items-center gap-2"><input type="checkbox" wire:model.live="associatedCosts.{{ $index }}.isBillable" class="rounded border-slate-300 text-cyan-600" />Se cobra al cliente</label><label class="inline-flex items-center gap-2"><input type="checkbox" wire:model.live="associatedCosts.{{ $index }}.isInternalCost" class="rounded border-slate-300 text-cyan-600" />Costo interno</label><label class="inline-flex items-center gap-2"><input type="checkbox" wire:model.live="associatedCosts.{{ $index }}.isTaxable" class="rounded border-slate-300 text-cyan-600" />Aplica IVA</label><input wire:model.live="associatedCosts.{{ $index }}.notes" class="min-w-48 flex-1 rounded-lg border-slate-300 text-sm" placeholder="Observación" /></div>
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-slate-300 bg-white px-4 py-5 text-center text-sm text-slate-500">Sin conceptos asociados. Agrega solo los que apliquen a esta cotización.</p>
                            @endforelse
                        </div>
                    </section>
                    @if(! $price && $pricingMessage)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                        {{ $pricingMessage }}
                    </div>
                    @endif
                    <div class="mt-5 grid gap-3 grid-cols-2 md:grid-cols-4 lg:grid-cols-8">
                        @foreach ([
                        ['label' => 'Tarifa Base', 'amount' => $price?->baseAmount, 'color' => 'blue'],
                        ['label' => 'Descuento', 'amount' => $price?->discountAmount, 'color' => 'red'],
                        ['label' => 'Recargos', 'amount' => $price?->surchargeAmount, 'color' => 'orange'],
                        ['label' => 'IVA', 'amount' => $price?->taxAmount, 'color' => 'purple'],
                        ['label' => 'Total', 'amount' => $price?->totalAmount, 'color' => 'green'],
                        ['label' => 'Costos internos', 'amount' => $price?->internalCostAmount, 'color' => 'slate'],
                        ['label' => 'Costo estimado', 'amount' => $price?->estimatedCostAmount, 'color' => 'slate'],
                        ['label' => 'Margen estimado', 'amount' => $price?->estimatedMarginAmount, 'color' => 'blue'],
                        ] as $item)
                        @php
                        $borderClass = match($item['color']) {
                        'blue' => 'border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100/50',
                        'red' => 'border-red-200 bg-gradient-to-br from-red-50 to-red-100/50',
                        'orange' => 'border-orange-200 bg-gradient-to-br from-orange-50 to-orange-100/50',
                        'purple' => 'border-purple-200 bg-gradient-to-br from-purple-50 to-purple-100/50',
                        'green' => 'border-emerald-300 bg-gradient-to-br from-emerald-50 to-emerald-100/50',
                        default => 'border-slate-200'
                        };
                        $textClass = match($item['color']) {
                        'blue' => 'text-blue-900',
                        'red' => 'text-red-900',
                        'orange' => 'text-orange-900',
                        'purple' => 'text-purple-900',
                        'green' => 'text-emerald-900 text-2xl',
                        default => 'text-slate-900'
                        };
                        @endphp
                        <div
                            class="rounded-xl border-2 p-4 transition-all duration-200 hover:shadow-md {{ $borderClass }}">
                            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $item['label']
                                }}</div>
                            <div class="mt-1 text-xl font-bold tabular-nums font-mono {{ $textClass }}">
                                {{ $price ? $price->currency.' '.number_format($item['amount'], 2) : '—' }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            @if ($step === 4)
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-clipboard-document-check" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Revisión Final</h2>
                            <p class="text-sm text-slate-500">Verifica todos los datos antes de guardar</p>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ([
                        ['label' => 'Cliente', 'value' => $customerId ? $this->customers()->firstWhere('id',
                        $customerId)?->name : 'Pendiente'],
                        ['label' => 'Servicio', 'value' => $flightTypeId ? $this->flightTypes()->firstWhere('id',
                        $flightTypeId)?->name : 'Pendiente'],
                        ['label' => 'Ruta', 'value' => $route?->name ?? 'Pendiente'],
                        ['label' => 'Aeronave', 'value' => $aircraft?->registration ?? 'Pendiente', 'mono' => true],
                        ['label' => 'Tiempo Estimado', 'value' => $price ? $price->flightMinutes.' minutos' :
                        'Pendiente'],
                        ['label' => 'Forma de Pago', 'value' => $paymentMethod],
                        ['label' => 'Facturación', 'value' => $billToSameCustomer ? 'Mismo cliente' :
                        ($this->selectedBillingProfile()?->billing_name ?? 'Perfil pendiente'), 'span' => true],
                        ] as $field)
                        <div
                            class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4 {{ $field['span'] ?? false ? 'md:col-span-2' : '' }}">
                            <div class="text-xs font-medium text-slate-500 uppercase tracking-wider mb-1">{{
                                $field['label'] }}</div>
                            <div
                                class="text-base font-semibold text-slate-900 {{ ($field['mono'] ?? false) ? 'font-mono' : '' }}">
                                {{ $field['value'] }}</div>
                        </div>
                        @endforeach
                        <div
                            class="rounded-xl border-2 border-indigo-200 bg-gradient-to-br from-indigo-50 to-white p-5 md:col-span-2">
                            <div class="text-xs font-medium text-indigo-600 uppercase tracking-wider mb-1">Total a
                                Facturar</div>
                            <div class="text-3xl font-bold text-indigo-900 font-mono">
                                {{ $price ? $price->currency.' '.number_format($price->totalAmount, 2) : 'Pendiente' }}
                            </div>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4 md:col-span-2">
                            <div class="text-xs font-medium text-slate-500 uppercase tracking-wider mb-1">Observaciones
                            </div>
                            <div class="text-base text-slate-900">{{ $notes ?: 'Sin observaciones' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Navigation Buttons -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <button type="button" wire:click="cancel"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200">
                <x-filament::icon icon="heroicon-m-x-mark" class="size-4" />
                Cancelar
            </button>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                @if($missingStepMessage)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800">
                    {{ $missingStepMessage }}
                </div>
                @endif

                @if ($step > 1)
                <button type="button" wire:click="previousStep"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200">
                    <x-filament::icon icon="heroicon-m-arrow-left" class="size-4" />
                    Anterior
                </button>
                @endif

                @if ($step < 4) <button type="button" wire:click="nextStep" @disabled(! $this->canContinueCurrentStep())
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-500 px-6 py-2.5 text-sm
                    font-semibold text-white hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500
                    focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 transition-all duration-200
                    shadow-sm hover:shadow-md">
                    Siguiente
                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
                    </button>
                    @else
                    <button type="button" wire:click="saveDraft" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200">
                        <x-filament::icon icon="heroicon-m-document-text" class="size-4" />
                        <span wire:loading.remove wire:target="saveDraft">Guardar borrador</span>
                        <span wire:loading wire:target="saveDraft">Guardando...</span>
                    </button>
                    <button type="button" wire:click="saveSent" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-500 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200 shadow-sm hover:shadow-md">
                        <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4" />
                        <span wire:loading.remove wire:target="saveSent">Guardar y enviar</span>
                        <span wire:loading wire:target="saveSent">Enviando...</span>
                    </button>
                    @endif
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
