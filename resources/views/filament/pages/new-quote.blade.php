<x-filament-panels::page>
    @php
        $price = $this->currentPrice();
        $route = $this->selectedRoute();
        $aircraft = $this->selectedAircraft();
        $customer = $this->selectedCustomer();
        $flightType = $this->selectedFlightType();
        $steps = [
            1 => 'Cliente y servicio',
            2 => 'Ruta y aeronave',
            3 => 'Precio',
            4 => 'Revision',
        ];
    @endphp

    <div class="space-y-6">
        <nav class="grid gap-2 md:grid-cols-4">
            @foreach ($steps as $number => $label)
                <div class="rounded-lg border p-3 {{ $step === $number ? 'border-cyan-500/60 bg-cyan-500/10' : 'border-slate-200 bg-white' }}">
                    <div class="text-xs uppercase tracking-normal text-slate-600">Etapa {{ $number }}</div>
                    <div class="mt-1 min-w-0 truncate text-sm font-semibold text-slate-900">{{ $label }}</div>
                </div>
            @endforeach
        </nav>

        <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold text-[var(--skyvip-text)]">Resumen de cotizacion</h2>
                    <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">El snapshot se guardara con cliente, ruta, aeronave, tarifa, IVA, recargos y total.</p>
                </div>
                <div class="text-right text-sm">
                    <div class="text-[var(--skyvip-text-muted)]">Total provisional</div>
                    <div class="text-2xl font-semibold text-[var(--skyvip-text)] tabular-nums">{{ $price ? $price->currency.' '.$price->totalAmount : 'Pendiente' }}</div>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
                <div class="rounded-lg bg-[var(--skyvip-surface-muted)] p-3">
                    <div class="text-xs font-medium text-[var(--skyvip-text-muted)]">Cliente / tipo</div>
                    <div class="mt-1 truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $customer?->name ?? 'Cliente pendiente' }}</div>
                    <div class="text-xs text-[var(--skyvip-text-muted)]">{{ $flightType?->name ?? 'Tipo pendiente' }}</div>
                </div>
                <div class="rounded-lg bg-[var(--skyvip-surface-muted)] p-3">
                    <div class="text-xs font-medium text-[var(--skyvip-text-muted)]">Ruta / aeronave</div>
                    <div class="mt-1 truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $route?->name ?? 'Ruta pendiente' }}</div>
                    <div class="text-xs text-[var(--skyvip-text-muted)]">{{ $aircraft?->registration ?? 'Aeronave pendiente' }}</div>
                </div>
                <div class="rounded-lg bg-[var(--skyvip-surface-muted)] p-3">
                    <div class="text-xs font-medium text-[var(--skyvip-text-muted)]">Horas estimadas</div>
                    <div class="mt-1 text-sm font-semibold text-[var(--skyvip-text)]">{{ $price ? $price->flightMinutes.' min Flight' : 'Pendiente' }}</div>
                    <div class="text-xs text-[var(--skyvip-text-muted)]">{{ $price ? $price->hobbsMinutes.' min Hobbs' : 'Selecciona ruta y aeronave' }}</div>
                </div>
                <div class="rounded-lg bg-[var(--skyvip-surface-muted)] p-3">
                    <div class="text-xs font-medium text-[var(--skyvip-text-muted)]">Precio</div>
                    <div class="mt-1 text-sm font-semibold text-[var(--skyvip-text)]">Base {{ $price ? $price->currency.' '.$price->baseAmount : '--' }}</div>
                    <div class="text-xs text-[var(--skyvip-text-muted)]">IVA {{ $price ? $price->taxAmount : '--' }} · Recargos {{ $price ? $price->surchargeAmount : '--' }}</div>
                </div>
            </div>
        </section>

        @if ($step === 1)
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Cliente y servicio</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Cliente</span>
                        <select wire:model="customerId" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                            <option value="">Seleccionar</option>
                            @foreach ($this->customers() as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                        @error('customerId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Tipo de vuelo</span>
                        <select wire:model.live="flightTypeId" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                            <option value="">Seleccionar</option>
                            @foreach ($this->flightTypes() as $flightType)
                                <option value="{{ $flightType->id }}">{{ $flightType->name }}</option>
                            @endforeach
                        </select>
                        @error('flightTypeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    @if ($this->selectedFlightTypeIsTraining())
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-700">Estudiante</span>
                            <select wire:model="studentId" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                                <option value="">Seleccionar</option>
                                @foreach ($this->students() as $student)
                                    <option value="{{ $student->id }}">{{ $student->name }}</option>
                                @endforeach
                            </select>
                            @error('studentId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                    @endif

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Pasajeros</span>
                        <input wire:model="passengerCount" type="number" min="0" max="20" class="w-full rounded-md border-slate-200 bg-white text-slate-900" />
                        @error('passengerCount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm md:col-span-2">
                        <span class="text-slate-700">Observaciones iniciales</span>
                        <textarea wire:model="notes" rows="3" class="w-full rounded-md border-slate-200 bg-white text-slate-900"></textarea>
                        @error('notes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                </div>
            </section>
        @endif

        @if ($step === 2)
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Ruta y aeronave</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Ruta</span>
                        <select wire:model.live="routeId" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                            <option value="">Seleccionar</option>
                            @foreach ($this->routeOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('routeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Aeronave</span>
                        <select wire:model.live="aircraftId" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                            <option value="">Seleccionar</option>
                            @foreach ($this->aircraftOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->registration }} · {{ $option->aircraftModel?->name }}</option>
                            @endforeach
                        </select>
                        @error('aircraftId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-3">
                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Origen</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900">{{ $route?->originAirport?->name ?? 'Pendiente' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Destino</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900">{{ $route?->destinationAirport?->name ?? 'Pendiente' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Tiempo estimado</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900">{{ $price ? $price->flightMinutes.' min Flight / '.$price->hobbsMinutes.' min Hobbs' : 'Pendiente tarifario' }}</div>
                    </div>
                </div>

                <div class="mt-3 rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">
                    {{ $aircraft ? $aircraft->registration.' · '.$aircraft->aircraftModel?->name.' · Hobbs '.$aircraft->current_hobbs_hours.' · Flight '.$aircraft->current_flight_hours : 'Selecciona una aeronave para ver su resumen.' }}
                </div>
            </section>
        @endif

        @if ($step === 3)
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Precio</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-4">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Forma de pago</span>
                        <select wire:model.live="paymentMethod" class="w-full rounded-md border-slate-200 bg-white text-slate-900">
                            @foreach ($this->paymentMethodOptions() as $method)
                                <option value="{{ $method['code'] }}">{{ $method['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Horas estimadas</span>
                        <input wire:model.live="flightMinutes" type="number" min="1" max="1440" class="w-full rounded-md border-slate-200 bg-white text-slate-900" placeholder="{{ $price ? $price->flightMinutes : 'Auto' }}" />
                        @error('flightMinutes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">Descuento USD</span>
                        <input wire:model.live="discountAmount" inputmode="decimal" class="w-full rounded-md border-slate-200 bg-white text-slate-900" />
                        @error('discountAmount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-700">IVA % provisional</span>
                        <input wire:model.live="taxPercentage" inputmode="decimal" class="w-full rounded-md border-slate-200 bg-white text-slate-900" placeholder="{{ $this->defaultTaxPercentage() }}" />
                        @error('taxPercentage') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-5">
                    @foreach ([
                        'Tarifa base' => $price?->baseAmount,
                        'Descuento' => $price?->discountAmount,
                        'Recargos' => $price?->surchargeAmount,
                        'IVA' => $price?->taxAmount,
                        'Total' => $price?->totalAmount,
                    ] as $label => $amount)
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <div class="text-xs uppercase tracking-normal text-slate-500">{{ $label }}</div>
                            <div class="mt-1 text-lg font-semibold text-slate-900">{{ $price ? $price->currency.' '.$amount : 'Pendiente' }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($step === 4)
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">Revision</h2>
                <div class="mt-5 grid gap-3 md:grid-cols-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Cliente: {{ $customerId ? $this->customers()->firstWhere('id', $customerId)?->name : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Servicio: {{ $flightTypeId ? $this->flightTypes()->firstWhere('id', $flightTypeId)?->name : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Ruta: {{ $route?->name ?? 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Aeronave: {{ $aircraft?->registration ?? 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Tiempo: {{ $price ? $price->flightMinutes.' min' : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">Pago: {{ $paymentMethod }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700 md:col-span-2">Total: {{ $price ? $price->currency.' '.$price->totalAmount : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700 md:col-span-2">Observaciones: {{ $notes ?: 'Sin observaciones' }}</div>
                </div>
            </section>
        @endif

        <div class="flex flex-wrap justify-between gap-3">
            <button type="button" wire:click="cancel" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-700">Cancelar</button>
            <div class="flex flex-wrap gap-2">
                @if ($step > 1)
                    <button type="button" wire:click="previousStep" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-700">Anterior</button>
                @endif
                @if ($step < 4)
                    <button
                        type="button"
                        wire:click="nextStep"
                        @disabled(! $this->canContinueCurrentStep())
                        class="rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Siguiente
                    </button>
                @else
                    <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-700 disabled:opacity-60">Guardar como borrador</button>
                    <button type="button" wire:click="saveSent" wire:loading.attr="disabled" class="rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 disabled:opacity-60">Guardar y marcar como enviada</button>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
