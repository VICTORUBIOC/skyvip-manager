<x-filament-panels::page>
    <div x-data="{ movementModalOpen: false }" class="space-y-6" @keydown.escape.window="movementModalOpen = false">
        {{-- Encabezado --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">
                        Control de combustible
                    </h1>

                    <p class="mt-1 max-w-2xl text-sm text-slate-500">
                        Gestiona las acreditaciones y los abastecimientos de combustible asociados a ubicaciones,
                        aeronaves y vuelos.
                    </p>
                </div>

                <button type="button" @click="movementModalOpen = true"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0f2b46] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a1f33] focus:outline-none focus:ring-2 focus:ring-[#1595cf] focus:ring-offset-2">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>

                    Nuevo movimiento
                </button>
            </div>
        </section>

        {{-- Listado --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">
                        Movimientos recientes
                    </h2>

                    <p class="mt-0.5 text-sm text-slate-500">
                        Historial de acreditaciones y abastecimientos registrados.
                    </p>
                </div>
            </div>

            {{-- Tabla escritorio --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Fecha</th>
                            <th class="px-5 py-3.5">Tipo</th>
                            <th class="px-5 py-3.5">Ubicación</th>
                            <th class="px-5 py-3.5">Aeronave / vuelo</th>
                            <th class="px-5 py-3.5 text-right">Galones</th>
                            <th class="px-5 py-3.5 text-right">Total USD</th>
                            <th class="px-5 py-3.5">Registrado por</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($this->movements() as $movement)
                        @php
                        $isSupply = $movement->type->value === 'supply';
                        @endphp

                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">
                                {{ $movement->movement_date?->format('d/m/Y') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <span
                                    @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                                    , 'bg-cyan-50 text-cyan-700 ring-cyan-600/20'=> ! $isSupply,
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $isSupply,
                                    ])>
                                    <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-cyan-500'=> ! $isSupply,
                                        'bg-emerald-500' => $isSupply,
                                        ])></span>

                                    {{ $movement->type->label() }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $movement->location?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                @if($movement->aircraft || $movement->flight)
                                <div class="font-semibold text-slate-900">
                                    {{ $movement->aircraft?->registration ?? 'Sin aeronave' }}
                                </div>

                                @if($movement->flight)
                                <div class="mt-0.5 text-xs text-slate-500">
                                    Vuelo #{{ $movement->flight->id }}
                                </div>
                                @endif
                                @else
                                <span class="text-slate-400">No aplica</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono font-semibold text-slate-900">
                                {{ number_format((float) $movement->quantity, 2) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono font-bold text-slate-900">
                                @if($movement->total_cost !== null)
                                $ {{ number_format((float) $movement->total_cost, 2) }}
                                @else
                                <span class="font-sans font-normal text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->createdBy?->name ?? '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                    No hay movimientos registrados
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Registra la primera acreditación o abastecimiento.
                                </p>

                                <button type="button" @click="movementModalOpen = true"
                                    class="mt-4 rounded-lg px-3 py-1.5 text-xs font-semibold text-[#0f2b46] transition hover:bg-[#0f2b46]/10">
                                    Crear movimiento
                                </button>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas móvil y tablet --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse($this->movements() as $movement)
                @php
                $isSupply = $movement->type->value === 'supply';
                @endphp

                <article class="p-5 transition hover:bg-slate-50/70">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $movement->movement_date?->format('d/m/Y') }}
                            </p>

                            <p class="mt-1 font-semibold text-slate-900">
                                {{ $movement->location?->name ?? 'Sin ubicación' }}
                            </p>
                        </div>

                        <span
                            @class([ 'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset'
                            , 'bg-cyan-50 text-cyan-700 ring-cyan-600/20'=> ! $isSupply,
                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $isSupply,
                            ])>
                            <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-cyan-500'=> ! $isSupply,
                                'bg-emerald-500' => $isSupply,
                                ])></span>

                            {{ $movement->type->label() }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Galones
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ number_format((float) $movement->quantity, 2) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Total
                            </dt>

                            <dd class="mt-1 font-mono text-sm font-bold text-slate-900">
                                {{ $movement->total_cost !== null
                                ? '$ '.number_format((float) $movement->total_cost, 2)
                                : '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Aeronave
                            </dt>

                            <dd class="mt-1 text-sm font-semibold text-slate-700">
                                {{ $movement->aircraft?->registration ?? 'No aplica' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Vuelo
                            </dt>

                            <dd class="mt-1 text-sm font-semibold text-slate-700">
                                {{ $movement->flight ? '#'.$movement->flight->id : 'No aplica' }}
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-3 text-xs text-slate-500">
                        Registrado por
                        <span class="font-semibold text-slate-700">
                            {{ $movement->createdBy?->name ?? '—' }}
                        </span>
                    </p>
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No hay movimientos registrados
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Registra la primera acreditación o abastecimiento.
                    </p>
                </div>
                @endforelse
            </div>
        </section>

        {{-- Modal de creación y edición --}}
        <div x-cloak x-show="movementModalOpen" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4" role="dialog"
            aria-modal="true" aria-labelledby="movement-modal-title">
            <div x-show="movementModalOpen" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 opacity-100"
                x-transition:leave-end="scale-95 opacity-0" @click.outside="movementModalOpen = false"
                class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div
                    class="sticky top-0 z-10 flex items-start justify-between border-b border-slate-100 bg-white px-5 py-4 sm:px-6 sm:py-5">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0f2b46]/10 text-[#0f2b46]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                            </svg>
                        </div>

                        <div>
                            <h2 id="movement-modal-title" class="text-lg font-semibold text-slate-900">
                                {{ $movementId ? 'Editar movimiento' : 'Nuevo movimiento' }}
                            </h2>

                            <p class="mt-0.5 text-sm text-slate-500">
                                Completa la información del movimiento de combustible.
                            </p>
                        </div>
                    </div>

                    <button type="button" @click="movementModalOpen = false"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#1595cf]/30"
                        aria-label="Cerrar modal">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            aria-hidden="true">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveAccreditation">
                    <div class="space-y-6 p-5 sm:p-6">
                        {{-- Tipo de movimiento --}}
                        <section>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Tipo de movimiento
                                </h3>

                                <p class="mt-0.5 text-sm text-slate-500">
                                    Selecciona la operación que deseas registrar.
                                </p>
                            </div>

                            <div
                                class="mt-3 inline-flex w-full rounded-lg border border-slate-200 bg-white p-1 shadow-sm sm:w-auto">
                                <button type="button" wire:click="$set('movementType', 'accreditation')"
                                    @class([ 'flex-1 rounded-md px-4 py-2 text-xs font-semibold transition-all sm:flex-none'
                                    , 'bg-[#0f2b46] text-white shadow-sm'=> $movementType === 'accreditation',
                                    'text-slate-600 hover:bg-slate-100' => $movementType !== 'accreditation',
                                    ])
                                    >
                                    Acreditación
                                </button>

                                <button type="button" wire:click="$set('movementType', 'supply')"
                                    @class([ 'flex-1 rounded-md px-4 py-2 text-xs font-semibold transition-all sm:flex-none'
                                    , 'bg-[#0f2b46] text-white shadow-sm'=> $movementType === 'supply',
                                    'text-slate-600 hover:bg-slate-100' => $movementType !== 'supply',
                                    ])
                                    >
                                    Abastecimiento
                                </button>
                            </div>
                        </section>

                        {{-- Datos principales --}}
                        <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Ubicación
                                    </label>

                                    <select wire:model="locationId"
                                        class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                                        <option value="">Seleccione una ubicación</option>

                                        @foreach($this->locations() as $location)
                                        <option value="{{ $location->id }}">
                                            {{ $location->name }}
                                        </option>
                                        @endforeach
                                    </select>

                                    @error('locationId')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Fecha
                                    </label>

                                    <input type="date" wire:model="movementDate"
                                        class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">

                                    @error('movementDate')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                @if($movementType === 'supply')
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Aeronave
                                    </label>

                                    <select wire:model="aircraftId"
                                        class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                                        <option value="">Seleccione una aeronave</option>

                                        @foreach($this->aircraft() as $aircraft)
                                        <option value="{{ $aircraft->id }}">
                                            {{ $aircraft->registration }}
                                        </option>
                                        @endforeach
                                    </select>

                                    @error('aircraftId')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Vuelo asociado
                                    </label>

                                    <select wire:model="flightId"
                                        class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">
                                        <option value="">Seleccione un vuelo</option>

                                        @foreach($this->flights() as $flight)
                                        <option value="{{ $flight->id }}">
                                            #{{ $flight->id }} · {{ $flight->aircraft?->registration ?? 'Sin aeronave'
                                            }}
                                        </option>
                                        @endforeach
                                    </select>

                                    @error('flightId')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>
                                @endif
                            </div>
                        </section>

                        {{-- Cantidades y valores --}}
                        <section>
                            <div class="mb-4">
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Cantidad y costo
                                </h3>

                                <p class="mt-0.5 text-sm text-slate-500">
                                    Ingresa los valores correspondientes al combustible.
                                </p>
                            </div>

                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Galones
                                    </label>

                                    <div class="relative">
                                        <input wire:model="gallons" inputmode="decimal" placeholder="0.00"
                                            class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 pr-16 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-slate-400">
                                            GAL
                                        </span>
                                    </div>

                                    @error('gallons')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Costo por galón
                                    </label>

                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-semibold text-slate-400">
                                            $
                                        </span>

                                        <input wire:model="unitCost" inputmode="decimal" placeholder="0.00"
                                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-8 pr-14 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20">

                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-slate-400">
                                            USD
                                        </span>
                                    </div>

                                    @error('unitCost')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>

                                <div class="md:col-span-2">
                                    <label
                                        class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Observación
                                    </label>

                                    <textarea wire:model="notes" rows="3"
                                        placeholder="Ingresa una observación opcional..."
                                        class="w-full resize-y rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-[#1595cf] focus:outline-none focus:ring-2 focus:ring-[#1595cf]/20"></textarea>

                                    @error('notes')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">
                                        {{ $message }}
                                    </p>
                                    @enderror
                                </div>
                            </div>
                        </section>
                    </div>

                    <div
                        class="sticky bottom-0 flex flex-col-reverse gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="movementModalOpen = false"
                            class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2">
                            Cancelar
                        </button>

                        <button type="submit" wire:loading.attr="disabled" wire:target="saveAccreditation"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0f2b46] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a1f33] focus:outline-none focus:ring-2 focus:ring-[#1595cf] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                            <svg wire:loading wire:target="saveAccreditation" class="h-4 w-4 animate-spin"
                                viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>

                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>

                            <span wire:loading.remove wire:target="saveAccreditation">
                                {{ $movementId ? 'Actualizar movimiento' : 'Guardar movimiento' }}
                            </span>

                            <span wire:loading wire:target="saveAccreditation">
                                Guardando...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-filament-panels::page>