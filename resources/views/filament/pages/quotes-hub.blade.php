<x-filament-panels::page>
    <div class="space-y-6">
        <section class="grid gap-3 sm:grid-cols-3">
            @foreach ($this->summaryItems() as $item)
                <div class="min-w-0 rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                    <div class="text-xs uppercase tracking-normal text-slate-400">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-2xl font-semibold text-slate-50">{{ $item['value'] }}</div>
                </div>
            @endforeach
        </section>

        @if ($this->canCreateQuote())
            <section class="rounded-lg border border-cyan-500/25 bg-slate-950/70 p-4">
                <form wire:submit="createQuote" class="grid gap-4 lg:grid-cols-4">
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
                        <span class="text-slate-300">Aeronave</span>
                        <select wire:model="aircraftId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->aircraftOptions() as $aircraft)
                                <option value="{{ $aircraft->id }}">{{ $aircraft->registration }}</option>
                            @endforeach
                        </select>
                        @error('aircraftId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Ruta</span>
                        <select wire:model="routeId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->routeOptions() as $route)
                                <option value="{{ $route->id }}">{{ $route->name }}</option>
                            @endforeach
                        </select>
                        @error('routeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Tipo</span>
                        <select wire:model="flightTypeId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Seleccionar</option>
                            @foreach ($this->flightTypeOptions() as $flightType)
                                <option value="{{ $flightType->id }}">{{ $flightType->name }}</option>
                            @endforeach
                        </select>
                        @error('flightTypeId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Pago</span>
                        <select wire:model="paymentMethod" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="transfer">Transferencia</option>
                            <option value="cash">Efectivo</option>
                            <option value="card">Tarjeta</option>
                        </select>
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Descuento USD</span>
                        <input wire:model="discountAmount" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('discountAmount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">IVA % provisional</span>
                        <input wire:model="taxPercentage" inputmode="decimal" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('taxPercentage') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Salida conversion</span>
                        <input wire:model="scheduledDepartureAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('scheduledDepartureAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Llegada conversion</span>
                        <input wire:model="scheduledArrivalAt" type="datetime-local" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('scheduledArrivalAt') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Estudiante</span>
                        <select wire:model="studentId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">No aplica</option>
                            @foreach ($this->studentOptions() as $student)
                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                            @endforeach
                        </select>
                        @error('studentId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Piloto</span>
                        <select wire:model="pilotId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">Pendiente</option>
                            @foreach ($this->pilotOptions() as $pilot)
                                <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                            @endforeach
                        </select>
                        @error('pilotId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Instructor</span>
                        <select wire:model="instructorId" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                            <option value="">No aplica</option>
                            @foreach ($this->pilotOptions() as $pilot)
                                <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                            @endforeach
                        </select>
                        @error('instructorId') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm">
                        <span class="text-slate-300">Pasajeros</span>
                        <input wire:model="passengerCount" type="number" min="0" max="20" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                        @error('passengerCount') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                    </label>

                    <label class="space-y-1 text-sm lg:col-span-3">
                        <span class="text-slate-300">Notas</span>
                        <input wire:model="notes" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                    </label>

                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950">
                            Crear cotizacion
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-lg border border-slate-700/70">
            <div class="hidden grid-cols-6 gap-3 bg-slate-900 px-4 py-3 text-xs font-semibold uppercase tracking-normal text-slate-400 md:grid">
                <div>Cliente</div>
                <div>Aeronave</div>
                <div>Ruta</div>
                <div>Estado</div>
                <div>Total</div>
                <div>Acciones</div>
            </div>

            <div class="divide-y divide-slate-800 bg-slate-950/70">
                @forelse ($this->quotes() as $quote)
                    <div class="grid grid-cols-1 gap-3 px-4 py-4 text-sm text-slate-100 md:grid-cols-6 md:items-center">
                        <div class="min-w-0 truncate">{{ $quote->customer?->name }}</div>
                        <div class="min-w-0 truncate">{{ $quote->aircraft?->registration ?? 'Sin aeronave' }}</div>
                        <div class="min-w-0 truncate">{{ $quote->route?->name ?? 'Sin ruta' }}</div>
                        <div>
                            <span class="rounded-md border border-cyan-400/30 px-2 py-1 text-xs text-cyan-200">{{ $quote->status->value }}</span>
                        </div>
                        <div>{{ $quote->currency }} {{ $quote->total_amount }}</div>
                        <div class="flex flex-wrap gap-2">
                            @if ($this->canSendQuote($quote))
                                <button wire:click="sendQuote({{ $quote->id }})" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200">Enviar</button>
                            @endif
                            @if ($this->canDismissQuote($quote))
                                <button wire:click="dismissQuote({{ $quote->id }})" class="rounded-md border border-rose-500/60 px-2 py-1 text-xs text-rose-200">Desestimar</button>
                            @endif
                            @if ($this->canDuplicateQuote($quote))
                                <button wire:click="duplicateQuote({{ $quote->id }})" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200">Duplicar</button>
                            @endif
                            @if ($this->canConvertQuote($quote))
                                <button wire:click="convertQuote({{ $quote->id }})" class="rounded-md border border-amber-500/60 px-2 py-1 text-xs text-amber-200">Convertir</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-sm text-slate-400">No hay cotizaciones registradas.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
