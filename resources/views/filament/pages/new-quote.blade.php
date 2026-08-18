<x-filament-panels::page>
    @php
    $price = $this->currentPrice();
    $pricingMessage = $this->quotePreviewMessage;
    $missingStepMessage = $this->missingCurrentStepMessage();
    $route = $this->selectedRoute();
    $aircraft = $this->selectedAircraft();
    $customer = $this->selectedCustomer();
    $flightType = $this->selectedFlightType();
    $originCode = $route?->originAirport?->icao_code ?? ($route?->originAirport?->code ?? 'ORG');
    $destinationCode = $route?->destinationAirport?->icao_code ?? ($route?->destinationAirport?->code ?? 'DST');
    $progressPercentage = ($step / 4) * 100;
    $steps = [
    1 => ['label' => 'Cliente y servicio', 'icon' => 'heroicon-m-user-group'],
    2 => ['label' => 'Ruta y aeronave', 'icon' => 'heroicon-m-map-pin'],
    3 => ['label' => 'Precio', 'icon' => 'heroicon-m-currency-dollar'],
    4 => ['label' => 'Revisión', 'icon' => 'heroicon-m-clipboard-document-check'],
    ];
    $pricingSummaryItems = [
    ['label' => 'Tarifa Base', 'amount' => $price?->baseAmount, 'color' => 'blue'],
    ['label' => 'Descuento', 'amount' => $price?->discountAmount, 'color' => 'red'],
    ['label' => 'Recargos', 'amount' => $price?->surchargeAmount, 'color' => 'orange'],
    ['label' => 'IVA', 'amount' => $price?->taxAmount, 'color' => 'purple'],
    ['label' => 'Total', 'amount' => $price?->totalAmount, 'color' => 'green'],
    ['label' => 'Costos internos', 'amount' => $price?->internalCostAmount, 'color' => 'slate'],
    ['label' => 'Costo estimado', 'amount' => $price?->estimatedCostAmount, 'color' => 'slate'],
    ['label' => 'Margen estimado', 'amount' => $price?->estimatedMarginAmount, 'color' => 'blue'],
    ];
    $reviewFields = [
    [
    'label' => 'Cliente',
    'value' => $customerId ? $this->customers()->firstWhere('id', $customerId)?->name : 'Pendiente',
    ],
    [
    'label' => 'Servicio',
    'value' => $flightTypeId ? $this->flightTypes()->firstWhere('id', $flightTypeId)?->name : 'Pendiente',
    ],
    ['label' => 'Ruta', 'value' => $route?->name ?? 'Pendiente'],
    ['label' => 'Aeronave', 'value' => $aircraft?->registration ?? 'Pendiente', 'mono' => true],
    ['label' => 'Tiempo Estimado', 'value' => $price ? $price->flightMinutes . ' minutos' : 'Pendiente'],
    ['label' => 'Forma de Pago', 'value' => $paymentMethod],
    [
    'label' => 'Facturación',
    'value' => $billToSameCustomer
    ? 'Mismo cliente'
    : $this->selectedBillingProfile()?->billing_name ?? 'Perfil pendiente',
    'span' => true,
    ],
    ];
    @endphp

    <div class="sky-quote-form space-y-4">
        <!-- Cabecera compacta tipo pase de abordar -->
        <section class="sky-ticket relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <span class="sky-ticket-notch sky-ticket-notch-top" aria-hidden="true"></span>
            <span class="sky-ticket-notch sky-ticket-notch-bottom" aria-hidden="true"></span>

            <div class="grid xl:grid-cols-[minmax(0,1fr)_290px]">
                <div class="relative overflow-hidden bg-[#0f2b46] px-5 py-4 sm:px-6">
                    <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
                        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;">
                    </div>

                    <div class="relative grid gap-4 lg:grid-cols-[220px_minmax(0,1fr)] lg:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-cyan-300">
                                    Sky VIP · Nueva cotización
                                </p>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white ring-1 ring-inset ring-white/10">
                                    <span class="h-1.5 w-1.5 rounded-full bg-cyan-300"></span>
                                    En preparación
                                </span>
                            </div>
                            <h1 class="mt-2 text-xl font-black tracking-tight text-white sm:text-2xl">
                                Pase de servicio
                            </h1>
                            <p class="mt-1 truncate text-xs text-slate-400">
                                {{ $customer?->name ?? 'Cliente pendiente' }} ·
                                {{ $flightType?->name ?? 'Servicio pendiente' }}
                            </p>
                        </div>

                        <div class="min-w-0">
                            <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3">
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">Origen
                                    </p>
                                    <p class="font-mono text-3xl font-black tracking-wider text-white">
                                        {{ $originCode }}</p>
                                    <p class="truncate text-[11px] text-slate-400">
                                        {{ $route?->originAirport?->name ?? 'Por seleccionar' }}</p>
                                </div>

                                <div class="flex items-center text-cyan-300" aria-hidden="true">
                                    <span
                                        class="hidden h-px w-7 border-t border-dashed border-cyan-300/50 sm:block"></span>
                                    <span
                                        class="mx-2 flex h-8 w-8 items-center justify-center rounded-full bg-cyan-400 text-[#0f2b46] shadow-lg shadow-cyan-950/25">
                                        <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4 rotate-90" />
                                    </span>
                                    <span
                                        class="hidden h-px w-7 border-t border-dashed border-cyan-300/50 sm:block"></span>
                                </div>

                                <div class="min-w-0 text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">Destino
                                    </p>
                                    <p class="font-mono text-3xl font-black tracking-wider text-white">
                                        {{ $destinationCode }}</p>
                                    <p class="truncate text-[11px] text-slate-400">
                                        {{ $route?->destinationAirport?->name ?? 'Por seleccionar' }}</p>
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-3 border-t border-white/10 pt-3">
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Aeronave</p>
                                    <p class="truncate font-mono text-xs font-bold text-white">
                                        {{ $aircraft?->registration ?? 'Pendiente' }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Tiempo</p>
                                    <p class="truncate text-xs font-bold text-white">
                                        {{ $price ? $price->flightMinutes . ' min' : 'Pendiente' }}</p>
                                </div>
                                <div class="min-w-0 text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Total</p>
                                    <p class="truncate font-mono text-xs font-black text-cyan-300">
                                        {{ $price ? $price->currency . ' ' . number_format($price->totalAmount, 2) :
                                        'Pendiente' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <aside class="border-t border-dashed border-slate-300 bg-slate-50 px-5 py-4 xl:border-l xl:border-t-0">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-400">Paso actual</p>
                            <p class="mt-0.5 font-mono text-xl font-black text-[#0f2b46]">0{{ $step }} / 04</p>
                        </div>
                        <span
                            class="inline-flex rounded-full bg-cyan-50 px-3 py-1 text-[11px] font-bold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                            {{ $steps[$step]['label'] }}
                        </span>
                    </div>

                    <div class="mt-3">
                        <div
                            class="flex items-center justify-between text-[9px] font-bold uppercase tracking-wide text-slate-400">
                            <span>Avance</span>
                            <span>{{ number_format($progressPercentage, 0) }}%</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-cyan-500 transition-all duration-500"
                                style="width: {{ $progressPercentage }}%"></div>
                        </div>
                    </div>

                    @if (!$price && $pricingMessage)
                    <p class="mt-3 line-clamp-2 text-[11px] font-medium leading-4 text-amber-700">
                        {{ $pricingMessage }}
                    </p>
                    @endif
                </aside>
            </div>

            <!-- Progreso integrado: evita un bloque vertical adicional -->
            <nav class="border-t border-slate-100 bg-white px-3 py-2" aria-label="Progreso de la cotización">
                <ol class="sky-step-scroll flex gap-1.5 overflow-x-auto sm:grid sm:grid-cols-4 sm:overflow-visible">
                    @foreach ($steps as $number => $data)
                    <li class="flex min-w-[140px] items-center gap-2 rounded-lg border px-2.5 py-2 sm:min-w-0
                        {{ $step === $number ? 'border-cyan-300 bg-cyan-50 text-[#0f2b46]' : '' }}
                        {{ $step > $number ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : '' }}
                        {{ $step < $number ? 'border-transparent bg-slate-50 text-slate-400' : '' }}">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md
                            {{ $step === $number ? 'bg-[#0f2b46] text-cyan-300' : '' }}
                            {{ $step > $number ? 'bg-emerald-500 text-white' : '' }}
                            {{ $step < $number ? 'bg-slate-200 text-slate-400' : '' }}">
                            @if ($step > $number)
                            <x-filament::icon icon="heroicon-m-check" class="size-4" />
                            @else
                            <x-filament::icon :icon="$data['icon']" class="size-4" />
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[9px] font-bold uppercase tracking-wide">Paso
                                0{{ $number }}</span>
                            <span class="block truncate text-[11px] font-semibold">{{ $data['label'] }}</span>
                        </span>
                    </li>
                    @endforeach
                </ol>
            </nav>
        </section>

        <!-- Resumen plegable: disponible sin ocupar altura permanente -->
        <details class="sky-summary group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <summary
                class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 hover:bg-slate-50">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                        <x-filament::icon icon="heroicon-m-clipboard-document-list" class="size-4" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-[#0f2b46]">Resumen de la cotización</span>
                        <span class="block truncate text-[11px] text-slate-500">
                            {{ $customer?->name ?? 'Cliente pendiente' }} · {{ $route?->name ?? 'Ruta pendiente' }}
                        </span>
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <span class="text-right">
                        <span class="block text-[9px] font-bold uppercase tracking-wide text-slate-400">Total
                            provisional</span>
                        <span class="block font-mono text-sm font-black text-[#0f2b46]">
                            {{ $price ? $price->currency . ' ' . number_format($price->totalAmount, 2) : 'Pendiente' }}
                        </span>
                    </span>
                    <x-filament::icon icon="heroicon-m-chevron-down"
                        class="size-4 text-slate-400 transition group-open:rotate-180" />
                </div>
            </summary>

            <div class="grid border-t border-slate-100 sm:grid-cols-2 lg:grid-cols-4">
                <div class="border-b border-slate-100 px-4 py-3 sm:border-r lg:border-b-0">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Cliente y servicio</p>
                    <p class="mt-1 truncate text-xs font-bold text-slate-900">{{ $customer?->name ?? 'Pendiente' }}</p>
                    <p class="truncate text-[11px] text-slate-500">{{ $flightType?->name ?? 'Tipo pendiente' }}</p>
                </div>
                <div class="border-b border-slate-100 px-4 py-3 lg:border-r lg:border-b-0">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Ruta y aeronave</p>
                    <p class="mt-1 truncate text-xs font-bold text-slate-900">{{ $route?->name ?? 'Pendiente' }}</p>
                    <p class="truncate font-mono text-[11px] text-slate-500">
                        {{ $aircraft?->registration ?? 'Aeronave pendiente' }}</p>
                </div>
                <div class="border-b border-slate-100 px-4 py-3 sm:border-r sm:border-b-0">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Tiempo estimado</p>
                    <p class="mt-1 text-xs font-bold text-slate-900">
                        {{ $price ? $price->flightMinutes . ' min' : 'Pendiente' }}</p>
                    <p class="text-[11px] text-slate-500">Hobbs:
                        {{ $price ? $price->hobbsMinutes . ' min' : 'Pendiente' }}</p>
                </div>
                <div class="px-4 py-3">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Desglose</p>
                    <p class="mt-1 text-xs font-bold text-slate-900">
                        Base: {{ $price ? $price->currency . ' ' . number_format($price->baseAmount, 2) : 'Pendiente' }}
                    </p>
                    <p class="text-[11px] text-slate-500">
                        IVA {{ $price ? number_format($price->taxAmount, 2) : '—' }} · Rec.
                        {{ $price ? number_format($price->surchargeAmount, 2) : '—' }}
                    </p>
                </div>
            </div>
        </details>

        <!-- Step Content -->
        <div x-data="{ show: false }" x-init="show = true" x-show="show" class="sky-step-content"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0">

            @if ($step === 1)
            <div class="sky-form-card rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="sky-form-card-header border-b border-slate-100 bg-slate-50 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-3">
                        <div class="sky-form-card-icon p-2 rounded-lg bg-cyan-100 text-cyan-700">
                            <x-filament::icon icon="heroicon-m-user-group" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Cliente y servicio</h2>
                            <p class="text-xs text-slate-500">Cliente, fechas, facturación y pasajeros</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="grid gap-4 md:grid-cols-2">
                        <!-- Cliente -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-user" class="size-4 text-slate-400" />
                                Cliente
                            </label>
                            <select wire:model.live="customerId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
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

                        <label
                            class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2 hover:bg-slate-50">
                            <input type="checkbox" wire:model.live="isRoundTrip"
                                class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500" />
                            <span><span class="text-sm font-medium text-slate-700">Ida y regreso</span><span
                                    class="block text-xs text-slate-500">Genera los tramos definidos en la
                                    configuración
                                    operacional.</span></span>
                        </label>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-calendar-days" class="size-4 text-slate-400" />
                                Fecha y hora de salida
                            </label>
                            <input wire:model.live="commercialDepartureAt" type="datetime-local"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm" />
                            @error('commercialDepartureAt')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>

                        @if ($isRoundTrip)
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-arrow-uturn-left" class="size-4 text-slate-400" />
                                Fecha y hora de regreso
                            </label>
                            <input wire:model.live="commercialReturnAt" type="datetime-local"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm" />
                            @error('commercialReturnAt')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                        @endif

                        <!-- Cliente Rápido -->
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-plus-circle" class="size-4 text-slate-400" />
                                Cliente rápido
                            </label>
                            <button type="button" wire:click="$toggle('showQuickCustomerForm')"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg border-2 border-dashed border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-cyan-300 hover:text-cyan-600 hover:bg-cyan-50/50 transition-all">
                                <x-filament::icon icon="heroicon-m-user-plus" class="size-4" />
                                Nuevo cliente
                            </button>
                        </div>

                        @if ($showQuickCustomerForm)
                        <div
                            class="rounded-xl border-2 border-cyan-200 bg-gradient-to-br from-cyan-50 to-white p-4 md:col-span-2 shadow-sm">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="p-2 rounded-lg bg-cyan-100 text-cyan-600">
                                    <x-filament::icon icon="heroicon-m-user-plus" class="size-5" />
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900">Crear cliente rápido</h3>
                            </div>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="space-y-2">
                                    <label class="text-xs font-medium text-slate-600">Tipo</label>
                                    <select wire:model.live="quickCustomerType"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all">
                                        <option value="person">Persona natural</option>
                                        <option value="company">Empresa</option>
                                    </select>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-xs font-medium text-slate-600">Identificación</label>
                                    <input wire:model="quickIdentificationNumber"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Número de identificación" />
                                </div>
                                @if ($quickCustomerType === 'company')
                                <div class="space-y-2"><label class="text-xs font-medium text-slate-600">Razón
                                        social</label><input wire:model="quickLegalName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Razón social" /></div>
                                <div class="space-y-2"><label class="text-xs font-medium text-slate-600">Nombre
                                        comercial</label><input wire:model="quickTradeName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Nombre comercial" /></div>
                                @else
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Nombres</label><input
                                        wire:model="quickFirstName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Nombres" /></div>
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Apellidos</label><input
                                        wire:model="quickLastName"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Apellidos" /></div>
                                @endif
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Correo</label><input
                                        wire:model="quickEmail" type="email"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Correo electrónico" /></div>
                                <div class="space-y-2"><label
                                        class="text-xs font-medium text-slate-600">Teléfono</label><input
                                        wire:model="quickPhone"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                                        placeholder="Teléfono" /></div>
                                <div class="space-y-2 md:col-span-2"><label
                                        class="text-xs font-medium text-slate-600">Dirección</label>
                                    <textarea wire:model="quickAddress" rows="2"
                                        class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all resize-none"
                                        placeholder="Dirección"></textarea>
                                </div>
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button type="button" wire:click="createQuickCustomer"
                                    class="inline-flex items-center gap-2 rounded-lg bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-cyan-600 shadow-sm shadow-cyan-500/20 transition-all">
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
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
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
                                    class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500" />
                                <div>
                                    <span class="text-sm font-medium text-slate-700">Facturar al mismo
                                        cliente</span>
                                    <p class="text-xs text-slate-500">Usar datos del cliente para facturación</p>
                                </div>
                            </label>
                            @if (!$billToSameCustomer)
                            <div class="space-y-2">
                                <label class="text-xs font-medium text-slate-600">Perfil de facturación</label>
                                <select wire:model.live="billingProfileId"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
                                    <option value="">Seleccionar perfil de facturación</option>
                                    @foreach ($this->billingProfileOptions() as $profile)
                                    <option value="{{ $profile->id }}">{{ $profile->billing_name }} ·
                                        {{ $profile->identification_number ?? 'sin identificación' }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('billingProfileId')
                                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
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
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar estudiante</option>
                                @foreach ($this->students() as $student)
                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                                @endforeach
                            </select>
                            @error('studentId')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                        @endif
<!-- Manifiesto -->
<div class="space-y-3 md:col-span-2">
    <div class="flex items-center justify-between gap-3">
        <div>
            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-users" class="size-4 text-slate-400" />
                Manifiesto de pasajeros
            </label>
            <p class="mt-1 text-xs text-slate-500">
                Registra documento y nombres de cada pasajero.
            </p>
        </div>

        <button
            type="button"
            wire:click="addPassenger"
            class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
        >
            <x-filament::icon icon="heroicon-m-plus" class="size-4" />
            Agregar pasajero
        </button>
    </div>

    @error('passengers')
        <p class="text-sm text-red-500 flex items-center gap-1">
            <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />
            {{ $message }}
        </p>
    @enderror

    <div class="space-y-3">
        @foreach ($passengers as $index => $passenger)
            <div
                wire:key="passenger-{{ $index }}"
                class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12"
            >
                <div class="sm:col-span-3">
                    <label class="text-xs font-medium text-slate-600">
                        Documento
                    </label>

                    <select
                        wire:model.live="passengers.{{ $index }}.documentType"
                        class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="national_id">Cédula</option>
                        <option value="passport">Pasaporte</option>
                    </select>

                    @error("passengers.$index.documentType")
                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="sm:col-span-3">
                    <label class="text-xs font-medium text-slate-600">
                        Número
                    </label>

                    <input
                        wire:model.live="passengers.{{ $index }}.documentNumber"
                        class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500"
                    />

                    @error("passengers.$index.documentNumber")
                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="sm:col-span-5">
                    <label class="text-xs font-medium text-slate-600">
                        Nombres
                    </label>

                    <input
                        wire:model.live="passengers.{{ $index }}.names"
                        class="mt-1 w-full rounded-lg border-slate-300 bg-white py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500"
                    />

                    @error("passengers.$index.names")
                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="flex items-end sm:col-span-1">
                    <button
                        type="button"
                        wire:click="removePassenger({{ $index }})"
                        @disabled(count($passengers) === 1)
                        class="w-full rounded-lg border border-red-200 bg-white py-2 text-xs font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Quitar
                    </button>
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
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm resize-none"
                                placeholder="Observaciones iniciales (opcional)"></textarea>
                            @error('notes')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if ($step === 2)
            <div class="sky-form-card rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="sky-form-card-header border-b border-slate-100 bg-slate-50 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-3">
                        <div class="sky-form-card-icon p-2 rounded-lg bg-cyan-100 text-cyan-700">
                            <x-filament::icon icon="heroicon-m-map-pin" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Ruta y aeronave</h2>
                            <p class="text-xs text-slate-500">Trayecto, matrícula y tiempo previsto</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-map" class="size-4 text-slate-400" />Ruta
                            </label>
                            <select wire:model.live="routeId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar ruta</option>
                                @foreach ($this->routeOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </select>
                            @error('routeId')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-rocket-launch" class="size-4 text-slate-400" />
                                Aeronave
                            </label>
                            <select wire:model.live="aircraftId"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
                                <option value="">Seleccionar aeronave</option>
                                @foreach ($this->aircraftOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->registration }} ·
                                    {{ $option->aircraftModel?->name }}</option>
                                @endforeach
                            </select>
                            @error('aircraftId')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                    </div>

                    @if ($route || $aircraft)
                    <div class="mt-5 grid gap-4 md:grid-cols-3">
                        <div
                            class="rounded-xl border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100/50 p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="p-1.5 rounded-lg bg-blue-100 text-blue-600">
                                    <x-filament::icon icon="heroicon-m-arrow-up-circle" class="size-4" />
                                </div>
                                <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Origen</span>
                            </div>
                            <div class="text-base font-bold text-slate-900">
                                {{ $route?->originAirport?->name ?? 'Pendiente' }}
                            </div>
                            @if ($route?->originAirport?->icao_code)
                            <div class="text-lg font-bold text-blue-600 font-mono mt-1">
                                {{ $route->originAirport->icao_code }}</div>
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
                            <div class="text-base font-bold text-slate-900">
                                {{ $route?->destinationAirport?->name ?? 'Pendiente' }}
                            </div>
                            @if ($route?->destinationAirport?->icao_code)
                            <div class="text-lg font-bold text-purple-600 font-mono mt-1">
                                {{ $route->destinationAirport->icao_code }}</div>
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
                            <div class="text-base font-bold text-slate-900">
                                {{ $price ? $price->flightMinutes . ' min' : 'Pendiente' }}
                            </div>
                            <div class="text-sm text-emerald-600 font-mono mt-1">Hobbs:
                                {{ $price ? $price->hobbsMinutes . ' min' : '—' }}
                            </div>
                        </div>
                    </div>
                    @if (!$price && $pricingMessage)
                    <div
                        class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                        {{ $pricingMessage }}
                    </div>
                    @endif
                    @if ($aircraft)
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
            <div class="sky-form-card rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="sky-form-card-header border-b border-slate-100 bg-slate-50 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-3">
                        <div class="sky-form-card-icon p-2 rounded-lg bg-cyan-100 text-cyan-700">
                            <x-filament::icon icon="heroicon-m-currency-dollar" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Precio y costos</h2>
                            <p class="text-xs text-slate-500">Facturación, ajustes y rubros asociados</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="grid gap-4 md:grid-cols-4">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-credit-card" class="size-4 text-slate-400" />Forma de
                                pago
                            </label>
                            <select wire:model.live="paymentMethod"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm">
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
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm"
                                placeholder="{{ $price ? $price->flightMinutes : 'Auto' }}" />
                            @error('flightMinutes')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-receipt-percent" class="size-4 text-slate-400" />
                                Descuento USD
                            </label>
                            <input wire:model.live="discountAmount" type="text" inputmode="decimal"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm"
                                placeholder="0.00" />
                            @error('discountAmount')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-m-calculator" class="size-4 text-slate-400" />IVA
                                %
                            </label>
                            <input wire:model.live="taxPercentage" type="text" inputmode="decimal"
                                class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all shadow-sm"
                                placeholder="{{ $this->defaultTaxPercentage() }}" />
                            @error('taxPercentage')
                            <p class="text-sm text-red-500 flex items-center gap-1 mt-1">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />{{ $message }}
                            </p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70">
                        <button type="button" wire:click="$toggle('showAssociatedCosts')"
                            aria-expanded="{{ $showAssociatedCosts ? 'true' : 'false' }}"
                            class="flex w-full cursor-pointer items-center justify-between gap-4 px-4 py-3 text-left hover:bg-slate-100/70">
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-slate-900">Costos y conceptos
                                    asociados</span>
                                <span class="block truncate text-xs text-slate-500">
                                    {{ count($associatedCosts) }} rubro(s) · comerciales o de control interno
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                <span
                                    class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                                    Administrar
                                </span>
                                <x-filament::icon icon="heroicon-m-chevron-down"
                                    @class(['size-4 text-slate-400 transition', 'rotate-180' => $showAssociatedCosts]) />
                            </span>
                        </button>

                        @if ($showAssociatedCosts)
                        <div class="border-t border-slate-200 p-3 sm:p-4">
                            <div class="flex justify-end">
                                <button type="button" wire:click="addAssociatedCost"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-cyan-600 bg-white px-3 py-2 text-sm font-semibold text-cyan-700 hover:bg-cyan-50">
                                    <x-filament::icon icon="heroicon-m-plus" class="size-4" />Agregar rubro
                                </button>
                            </div>

                            <div class="mt-3 max-h-[430px] space-y-3 overflow-y-auto pr-1">
                                @forelse ($associatedCosts as $index => $cost)
                                <div wire:key="associated-cost-{{ $index }}"
                                    class="grid gap-3 rounded-lg border border-slate-200 bg-white p-3 md:grid-cols-12">
                                    <div class="md:col-span-3">
                                        <label class="text-xs font-medium text-slate-600">Tipo</label>
                                        <select wire:model.live="associatedCosts.{{ $index }}.conceptId"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            <option value="">Seleccione</option>
                                            @foreach ($this->associatedCostConceptOptions() as $concept)
                                            <option value="{{ $concept->id }}">{{ $concept->name }}
                                            </option>
                                            @endforeach
                                        </select>
                                        @error("associatedCosts.$index.conceptId")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="md:col-span-3"><label
                                            class="text-xs font-medium text-slate-600">Descripción</label><input
                                            wire:model.live="associatedCosts.{{ $index }}.description"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                                        @error("associatedCosts.$index.description")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="md:col-span-1"><label
                                            class="text-xs font-medium text-slate-600">Cantidad</label><input
                                            wire:model.live="associatedCosts.{{ $index }}.quantity" inputmode="decimal"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                                        @error("associatedCosts.$index.quantity")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="md:col-span-2"><label class="text-xs font-medium text-slate-600">Valor
                                            unitario</label><input
                                            wire:model.live="associatedCosts.{{ $index }}.unitAmount"
                                            inputmode="decimal"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                                        @error("associatedCosts.$index.unitAmount")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="md:col-span-2"><label
                                            class="text-xs font-medium text-slate-600">Total</label>
                                        <div
                                            class="mt-1 rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold tabular-nums text-slate-800">
                                            {{ $price?->associatedCosts[$index]['total_amount'] ?? '0.00' }}
                                        </div>
                                    </div>
                                    <div class="flex items-end justify-end"><button type="button"
                                            wire:click="removeAssociatedCost({{ $index }})"
                                            class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                            aria-label="Eliminar rubro">
                                            <x-filament::icon icon="heroicon-m-trash" class="size-5" />
                                        </button></div>
                                    <div class="flex flex-wrap gap-4 text-xs text-slate-700 md:col-span-12">
                                        <label class="inline-flex items-center gap-2"><input type="checkbox"
                                                wire:model.live="associatedCosts.{{ $index }}.isBillable"
                                                class="rounded border-slate-300 text-cyan-600" />Se cobra al
                                            cliente</label><label class="inline-flex items-center gap-2"><input
                                                type="checkbox"
                                                wire:model.live="associatedCosts.{{ $index }}.isInternalCost"
                                                class="rounded border-slate-300 text-cyan-600" />Costo
                                            interno</label><label class="inline-flex items-center gap-2"><input
                                                type="checkbox" wire:model.live="associatedCosts.{{ $index }}.isTaxable"
                                                class="rounded border-slate-300 text-cyan-600" />Aplica
                                            IVA</label><input wire:model.live="associatedCosts.{{ $index }}.notes"
                                            class="min-w-48 flex-1 rounded-lg border-slate-300 text-sm"
                                            placeholder="Observación" />
                                    </div>
                                </div>
                                @empty
                                <p
                                    class="rounded-lg border border-dashed border-slate-300 bg-white px-4 py-5 text-center text-sm text-slate-500">
                                    Sin conceptos asociados. Agrega solo los que apliquen a esta cotización.</p>
                                @endforelse
                            </div>
                        </div>
                        @endif
                    </div>
                    @if (!$price && $pricingMessage)
                    <div
                        class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                        {{ $pricingMessage }}
                    </div>
                    @endif
                    <div class="mt-4 grid grid-cols-2 gap-2 md:grid-cols-4 xl:grid-cols-8">
                        @foreach ($pricingSummaryItems as $item)
                        @php
                        $borderClass = match ($item['color']) {
                        'blue' => 'border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100/50',
                        'red' => 'border-red-200 bg-gradient-to-br from-red-50 to-red-100/50',
                        'orange'
                        => 'border-orange-200 bg-gradient-to-br from-orange-50 to-orange-100/50',
                        'purple'
                        => 'border-purple-200 bg-gradient-to-br from-purple-50 to-purple-100/50',
                        'green'
                        => 'border-emerald-300 bg-gradient-to-br from-emerald-50 to-emerald-100/50',
                        default => 'border-slate-200',
                        };
                        $textClass = match ($item['color']) {
                        'blue' => 'text-blue-900',
                        'red' => 'text-red-900',
                        'orange' => 'text-orange-900',
                        'purple' => 'text-purple-900',
                        'green' => 'text-emerald-900 text-2xl',
                        default => 'text-slate-900',
                        };
                        @endphp
                        <div
                            class="rounded-lg border p-3 transition-all duration-200 hover:shadow-sm {{ $borderClass }}">
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                {{ $item['label'] }}</div>
                            <div class="mt-1 truncate font-mono text-sm font-black tabular-nums {{ $textClass }}">
                                {{ $price ? $price->currency . ' ' . number_format($item['amount'], 2) : '—' }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            @if ($step === 4)
            <div class="sky-form-card rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="sky-form-card-header border-b border-slate-100 bg-slate-50 px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-3">
                        <div class="sky-form-card-icon p-2 rounded-lg bg-cyan-100 text-cyan-700">
                            <x-filament::icon icon="heroicon-m-clipboard-document-check" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Revisión final</h2>
                            <p class="text-xs text-slate-500">Verifica los datos antes de guardar</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($reviewFields as $field)
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2.5 {{ $field['span'] ?? false ? 'md:col-span-2' : '' }}">
                            <div class="text-xs font-medium text-slate-500 uppercase tracking-wider mb-1">
                                {{ $field['label'] }}</div>
                            <div
                                class="text-sm font-semibold text-slate-900 {{ $field['mono'] ?? false ? 'font-mono' : '' }}">
                                {{ $field['value'] }}</div>
                        </div>
                        @endforeach
                        <div
                            class="rounded-xl border-2 border-cyan-200 bg-gradient-to-br from-cyan-50 to-white p-4 md:col-span-2">
                            <div class="text-xs font-medium text-cyan-600 uppercase tracking-wider mb-1">Total a
                                Facturar</div>
                            <div class="text-2xl font-black text-cyan-900 font-mono">
                                {{ $price ? $price->currency . ' ' . number_format($price->totalAmount, 2) : 'Pendiente'
                                }}
                            </div>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4 md:col-span-2">
                            <div class="text-xs font-medium text-slate-500 uppercase tracking-wider mb-1">
                                Observaciones
                            </div>
                            <div class="text-base text-slate-900">{{ $notes ?: 'Sin observaciones' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Navigation Buttons -->
        <div
            class="sky-navigation sticky bottom-3 z-30 flex flex-col items-stretch justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-lg shadow-slate-900/10 backdrop-blur sm:flex-row sm:items-center sm:p-4">
            <button type="button" wire:click="cancel"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 transition-all duration-200">
                <x-filament::icon icon="heroicon-m-x-mark" class="size-4" />
                Cancelar
            </button>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                @if ($missingStepMessage)
                <div
                    class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800">
                    {{ $missingStepMessage }}
                </div>
                @endif

                @if ($step > 1)
                <button type="button" wire:click="previousStep"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 transition-all duration-200">
                    <x-filament::icon icon="heroicon-m-arrow-left" class="size-4" />
                    Anterior
                </button>
                @endif

                @if ($step < 4) <button type="button" wire:click="nextStep" @disabled(!$this->canContinueCurrentStep())
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-cyan-500 px-6 py-2.5 text-sm
                    font-semibold text-white hover:bg-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500
                    focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 transition-all duration-200
                    shadow-sm hover:shadow-md">
                    Siguiente
                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
                    </button>
                    @else
                    <button type="button" wire:click="saveDraft" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200">
                        <x-filament::icon icon="heroicon-m-document-text" class="size-4" />
                        <span wire:loading.remove wire:target="saveDraft">Guardar borrador</span>
                        <span wire:loading wire:target="saveDraft">Guardando...</span>
                    </button>
                    <button type="button" wire:click="saveSent" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-cyan-500 px-6 py-2.5 text-sm font-semibold text-white hover:bg-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:opacity-60 transition-all duration-200 shadow-sm hover:shadow-md">
                        <x-filament::icon icon="heroicon-m-paper-airplane" class="size-4" />
                        <span wire:loading.remove wire:target="saveSent">Guardar y enviar</span>
                        <span wire:loading wire:target="saveSent">Enviando...</span>
                    </button>
                    @endif
            </div>
        </div>
    </div>

    <style>
        .sky-quote-form {
            --sky-navy: #0f2b46;
            --sky-cyan: #1595cf;
            --sky-cyan-soft: #ecfeff;
        }

        .sky-ticket-notch {
            position: absolute;
            z-index: 20;
            right: 280px;
            display: none;
            width: 20px;
            height: 20px;
            border: 1px solid rgb(203 213 225);
            border-radius: 9999px;
            background: rgb(248 250 252);
            pointer-events: none;
        }

        .sky-ticket-notch-top {
            top: -11px;
        }

        .sky-ticket-notch-bottom {
            bottom: -11px;
        }

        .sky-form-card-header {
            position: relative;
        }

        .sky-form-card-header::before {
            content: '';
            position: absolute;
            inset-block: 14px;
            left: 0;
            width: 3px;
            border-radius: 0 9999px 9999px 0;
            background: var(--sky-cyan);
        }

        .sky-summary summary::-webkit-details-marker,
        .sky-quote-form details summary::-webkit-details-marker {
            display: none;
        }

        .sky-quote-form :is(input:not([type='checkbox']):not([type='radio']), select, textarea) {
            min-height: 42px;
            border-color: rgb(203 213 225);
            border-radius: 0.75rem;
            background-color: #fff;
            box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
            transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .sky-quote-form :is(input:not([type='checkbox']):not([type='radio']), select, textarea):hover {
            border-color: rgb(148 163 184);
        }

        .sky-quote-form :is(input:not([type='checkbox']):not([type='radio']), select, textarea):focus {
            border-color: var(--sky-cyan);
            box-shadow: 0 0 0 3px rgb(21 149 207 / 0.13);
            outline: none;
        }

        .sky-quote-form :is(input[type='checkbox'], input[type='radio']) {
            color: var(--sky-cyan);
        }

        .sky-quote-form button:not(:disabled) {
            transition: transform 150ms ease, background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
        }

        .sky-quote-form button:not(:disabled):active {
            transform: translateY(1px);
        }

        .sky-step-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgb(203 213 225) transparent;
        }

        .sky-step-scroll::-webkit-scrollbar {
            height: 4px;
        }

        .sky-step-scroll::-webkit-scrollbar-thumb {
            border-radius: 9999px;
            background: rgb(203 213 225);
        }

        .sky-navigation {
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }

        @media (min-width: 1280px) {
            .sky-ticket-notch {
                display: block;
            }
        }

        @media (max-width: 639px) {
            .sky-quote-form {
                margin-inline: -0.25rem;
            }

            .sky-navigation {
                position: static;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .sky-quote-form *,
            .sky-quote-form *::before,
            .sky-quote-form *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
    </style>
</x-filament-panels::page>
