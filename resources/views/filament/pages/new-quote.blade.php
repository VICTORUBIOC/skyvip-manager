<x-filament-panels::page>
    @php
        $price = $this->currentPrice();
        $route = $this->selectedRoute();
        $aircraft = $this->selectedAircraft();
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
                <div class="rounded-lg border p-3 {{ $step === $number ? 'border-cyan-500/60 bg-cyan-500/10' : 'border-slate-700 bg-slate-900/70' }}">
                    <div class="text-xs uppercase tracking-normal text-slate-400">Etapa {{ $number }}</div>
                    <div class="mt-1 min-w-0 truncate text-sm font-semibold text-slate-100">{{ $label }}</div>
                </div>
            @endforeach
        </nav>

        @if ($step === 1)
            <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-5">
                <h2 class="text-base font-semibold text-slate-100">Cliente y servicio</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Cliente</span>
                        <select wire:model="customerId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->customers() as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                        @error('customerId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Tipo de vuelo</span>
                        <select wire:model.live="flightTypeId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->flightTypes() as $flightType)
                                <option value="{{ $flightType->id }}">{{ $flightType->name }}</option>
                            @endforeach
                        </select>
                        @error('flightTypeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    @if ($this->selectedFlightTypeIsTraining())
                        <label class="space-y-1 text-sm">
                            <span class="text-slate-300">Estudiante</span>
                            <select wire:model="studentId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                                <option value="">Seleccionar</option>
                                @foreach ($this->students() as $student)
                                    <option value="{{ $student->id }}">{{ $student->name }}</option>
                                @endforeach
                            </select>
                            @error('studentId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                        </label>
                    @endif

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Pasajeros</span>
                        <input wire:model="passengerCount" type="number" min="0" max="20" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('passengerCount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm md:col-span-2">
                        <span class="text-slate-300">Observaciones iniciales</span>
                        <textarea wire:model="notes" rows="3" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100"></textarea>
                        @error('notes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                </div>
            </section>
        @endif

        @if ($step === 2)
            <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-5">
                <h2 class="text-base font-semibold text-slate-100">Ruta y aeronave</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Ruta</span>
                        <select wire:model.live="routeId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->routeOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('routeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Aeronave</span>
                        <select wire:model.live="aircraftId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->aircraftOptions() as $option)
                                <option value="{{ $option->id }}">{{ $option->registration }} · {{ $option->aircraftModel?->name }}</option>
                            @endforeach
                        </select>
                        @error('aircraftId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-3">
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Origen</div>
                        <div class="mt-1 text-sm font-semibold text-slate-100">{{ $route?->originAirport?->name ?? 'Pendiente' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Destino</div>
                        <div class="mt-1 text-sm font-semibold text-slate-100">{{ $route?->destinationAirport?->name ?? 'Pendiente' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4">
                        <div class="text-xs uppercase tracking-normal text-slate-500">Tiempo estimado</div>
                        <div class="mt-1 text-sm font-semibold text-slate-100">{{ $price ? $price->flightMinutes.' min Flight / '.$price->hobbsMinutes.' min Hobbs' : 'Pendiente tarifario' }}</div>
                    </div>
                </div>

                <div class="mt-3 rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">
                    {{ $aircraft ? $aircraft->registration.' · '.$aircraft->aircraftModel?->name.' · Hobbs '.$aircraft->current_hobbs_hours.' · Flight '.$aircraft->current_flight_hours : 'Selecciona una aeronave para ver su resumen.' }}
                </div>
            </section>
        @endif

        @if ($step === 3)
            <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-5">
                <h2 class="text-base font-semibold text-slate-100">Precio</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-4">
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Forma de pago</span>
                        <select wire:model.live="paymentMethod" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="transfer">Transferencia</option>
                            <option value="cash">Efectivo</option>
                            <option value="card">Tarjeta</option>
                        </select>
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Horas estimadas</span>
                        <input wire:model.live="flightMinutes" type="number" min="1" max="1440" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" placeholder="{{ $price ? $price->flightMinutes : 'Auto' }}" />
                        @error('flightMinutes') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Descuento USD</span>
                        <input wire:model.live="discountAmount" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('discountAmount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">IVA % provisional</span>
                        <input wire:model.live="taxPercentage" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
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
                        <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4">
                            <div class="text-xs uppercase tracking-normal text-slate-500">{{ $label }}</div>
                            <div class="mt-1 text-lg font-semibold text-slate-100">{{ $price ? $price->currency.' '.$amount : 'Pendiente' }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($step === 4)
            <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-5">
                <h2 class="text-base font-semibold text-slate-100">Revision</h2>
                <div class="mt-5 grid gap-3 md:grid-cols-2">
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Cliente: {{ $customerId ? $this->customers()->firstWhere('id', $customerId)?->name : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Servicio: {{ $flightTypeId ? $this->flightTypes()->firstWhere('id', $flightTypeId)?->name : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Ruta: {{ $route?->name ?? 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Aeronave: {{ $aircraft?->registration ?? 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Tiempo: {{ $price ? $price->flightMinutes.' min' : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">Pago: {{ $paymentMethod }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300 md:col-span-2">Total: {{ $price ? $price->currency.' '.$price->totalAmount : 'Pendiente' }}</div>
                    <div class="rounded-lg border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300 md:col-span-2">Observaciones: {{ $notes ?: 'Sin observaciones' }}</div>
                </div>
            </section>
        @endif

        <div class="flex flex-wrap justify-between gap-3">
            <button type="button" wire:click="cancel" class="rounded-md border border-slate-700 px-4 py-2 text-sm text-slate-200">Cancelar</button>
            <div class="flex flex-wrap gap-2">
                @if ($step > 1)
                    <button type="button" wire:click="previousStep" class="rounded-md border border-slate-700 px-4 py-2 text-sm text-slate-200">Anterior</button>
                @endif
                @if ($step < 4)
                    <button type="button" wire:click="nextStep" class="rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950">Siguiente</button>
                @else
                    <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" class="rounded-md border border-slate-700 px-4 py-2 text-sm text-slate-200 disabled:opacity-60">Guardar como borrador</button>
                    <button type="button" wire:click="saveSent" wire:loading.attr="disabled" class="rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 disabled:opacity-60">Guardar y marcar como enviada</button>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
