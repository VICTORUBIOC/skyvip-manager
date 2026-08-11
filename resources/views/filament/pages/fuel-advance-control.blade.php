<x-filament-panels::page>
    <div class="space-y-5">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {{-- Cabecera del módulo --}}
            <div class="bg-gradient-to-r from-[#0f2b46] via-[#123b5c] to-[#1595cf] px-5 py-5 text-white sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 3c3 4 6 7.2 6 11a6 6 0 1 1-12 0c0-3.8 3-7 6-11Z"></path>
                                <path stroke-linecap="round" d="M9.5 15.5c.5 1.2 1.3 1.8 2.5 2"></path>
                            </svg>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">
                                SKY VIP · Control de combustible
                            </p>

                            <h2 class="mt-1 text-xl font-bold tracking-tight">
                                Abastecimiento y anticipos
                            </h2>

                            <p class="mt-1 max-w-2xl text-sm text-slate-200">
                                Registra pagos anticipados y las cargas recibidas por ubicación.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex w-fit items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold ring-1 ring-white/20">
                        <span class="size-2 rounded-full bg-cyan-300"></span>
                        Control operativo
                    </div>
                </div>
            </div>

            {{-- Flujo de registro --}}
            <div class="grid divide-y divide-slate-200 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {{-- Paso 1: anticipo --}}
                <form wire:submit="saveAdvance" class="flex min-w-0 flex-col">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-cyan-600 text-sm font-bold text-white shadow-sm">
                            01
                        </span>

                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900">Pago anticipado</h3>
                            <p class="truncate text-xs text-slate-500">Crédito disponible con el proveedor.</p>
                        </div>

                        <span
                            class="ml-auto hidden rounded-full bg-cyan-50 px-2.5 py-1 text-[11px] font-semibold text-cyan-700 sm:inline-flex">
                            Opcional
                        </span>
                    </div>

                    <div class="grid flex-1 gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div>
                            <label for="advanceLocationId"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Ubicación
                            </label>

                            <select id="advanceLocationId" wire:model="advanceLocationId"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <option value="">Seleccione una ubicación</option>

                                @foreach($this->locations() as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>

                            @error('advanceLocationId')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="advanceSupplier"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Proveedor
                            </label>

                            <input id="advanceSupplier" wire:model="advanceSupplier" placeholder="Nombre del proveedor"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('advanceSupplier')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="advancePaidOn"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Fecha de pago
                            </label>

                            <input id="advancePaidOn" type="date" wire:model="advancePaidOn"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('advancePaidOn')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="advanceReference"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Referencia
                            </label>

                            <input id="advanceReference" wire:model="advanceReference"
                                placeholder="Factura, transferencia..."
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('advanceReference')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="advanceAmount"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Valor pagado
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">$</span>
                                <input id="advanceAmount" wire:model="advanceAmount" inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">USD</span>
                            </div>

                            @error('advanceAmount')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="advanceGallons"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Galones acreditados
                            </label>

                            <div class="relative">
                                <input id="advanceGallons" wire:model="advanceGallons" inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">gal</span>
                            </div>

                            @error('advanceGallons')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="advanceUnitCost"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Costo por galón
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">$</span>
                                <input id="advanceUnitCost" wire:model="advanceUnitCost" inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-20 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">USD/gal</span>
                            </div>

                            @error('advanceUnitCost')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="border-t border-dashed border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveAdvance"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <svg wire:loading.remove wire:target="saveAdvance" class="size-4" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"></path>
                            </svg>
                            <svg wire:loading wire:target="saveAdvance" class="size-4 animate-spin" viewBox="0 0 24 24"
                                fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="saveAdvance">Guardar anticipo</span>
                            <span wire:loading wire:target="saveAdvance">Guardando...</span>
                        </button>
                    </div>
                </form>

                {{-- Paso 2: carga --}}
                <form wire:submit="saveLoad" class="flex min-w-0 flex-col">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#0f2b46] text-sm font-bold text-white shadow-sm">
                            02
                        </span>

                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900">Carga total del tanquero</h3>
                            <p class="truncate text-xs text-slate-500">Recepción física del combustible.</p>
                        </div>

                        <span
                            class="ml-auto hidden items-center gap-1.5 rounded-full bg-slate-200/70 px-2.5 py-1 text-[11px] font-semibold text-slate-600 sm:inline-flex">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h8m-4-4 4 4-4 4"></path>
                            </svg>
                            Recepción
                        </span>
                    </div>

                    <div class="grid flex-1 gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div>
                            <label for="loadLocationId"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Ubicación
                            </label>

                            <select id="loadLocationId" wire:model="loadLocationId"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <option value="">Seleccione una ubicación</option>

                                @foreach($this->locations() as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>

                            @error('loadLocationId')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="loadAdvanceId"
                                    class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Aplicar anticipo
                                </label>
                                <span class="text-[11px] font-medium text-slate-400">Opcional</span>
                            </div>

                            <select id="loadAdvanceId" wire:model="loadAdvanceId"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <option value="">Registrar sin anticipo</option>

                                @foreach($this->advances() as $advance)
                                <option value="{{ $advance->id }}">#{{ $advance->id }} · {{ $advance->supplier }}
                                </option>
                                @endforeach
                            </select>

                            @error('loadAdvanceId')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loadSupplier"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Proveedor
                            </label>

                            <input id="loadSupplier" wire:model="loadSupplier" placeholder="Nombre del proveedor"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('loadSupplier')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loadNumber"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Número de carga
                            </label>

                            <input id="loadNumber" wire:model="loadNumber" placeholder="Ej.: CARGA-001"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('loadNumber')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="loadReceivedOn"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Fecha de recepción
                            </label>

                            <input id="loadReceivedOn" type="date" wire:model="loadReceivedOn"
                                class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                            @error('loadReceivedOn')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loadGallons"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Galones recibidos
                            </label>

                            <div class="relative">
                                <input id="loadGallons" wire:model="loadGallons" inputmode="decimal" placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">gal</span>
                            </div>

                            @error('loadGallons')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loadAmount"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Valor total
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">$</span>
                                <input id="loadAmount" wire:model="loadAmount" inputmode="decimal" placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-14 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">USD</span>
                            </div>

                            @error('loadAmount')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="loadUnitCost"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Costo por galón
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">$</span>
                                <input id="loadUnitCost" wire:model="loadUnitCost" inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-20 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                <span
                                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">USD/gal</span>
                            </div>

                            @error('loadUnitCost')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="border-t border-dashed border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveLoad"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f2b46] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#153b5c] focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <svg wire:loading.remove wire:target="saveLoad" class="size-4" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"></path>
                            </svg>
                            <svg wire:loading wire:target="saveLoad" class="size-4 animate-spin" viewBox="0 0 24 24"
                                fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="saveLoad">Guardar carga</span>
                            <span wire:loading wire:target="saveLoad">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Saldos disponibles --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 7h14a2 2 0 0 1 2 2v9H6a2 2 0 0 1-2-2V7Zm0 0 2-3h11l1 3m-3 5h5"></path>
                            <circle cx="16" cy="13" r="1"></circle>
                        </svg>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Saldos de anticipos</h2>
                        <p class="text-xs text-slate-500">Disponibilidad pendiente de consumir por proveedor.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    Anticipos activos
                </div>
            </div>

            <div
                class="hidden grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_9rem_9rem] gap-4 bg-slate-50 px-6 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 md:grid">
                <span>Proveedor</span>
                <span>Ubicación</span>
                <span class="text-right">Saldo USD</span>
                <span class="text-right">Saldo galones</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($this->advances() as $advance)
                @php($balance = $this->balance($advance))

                <article wire:key="advance-balance-{{ $advance->id }}"
                    class="grid gap-4 px-5 py-4 transition hover:bg-slate-50/70 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_9rem_9rem] md:items-center md:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-[#0f2b46] font-mono text-xs font-bold text-white">
                            #{{ $advance->id }}
                        </span>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $advance->supplier }}</p>
                            <p class="mt-0.5 text-xs text-slate-500 md:hidden">Anticipo disponible</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-slate-600">
                        <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"></path>
                            <circle cx="12" cy="10" r="2"></circle>
                        </svg>
                        <span>{{ $advance->location?->name ?: 'Sin ubicación' }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 md:contents">
                        <div
                            class="rounded-xl bg-emerald-50 px-3 py-2.5 ring-1 ring-inset ring-emerald-100 md:rounded-none md:bg-transparent md:p-0 md:text-right md:ring-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700 md:hidden">
                                Saldo USD</p>
                            <p class="mt-0.5 font-mono text-sm font-bold text-emerald-700 md:mt-0 md:text-slate-900">
                                $ {{ $balance['usd'] }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl bg-cyan-50 px-3 py-2.5 ring-1 ring-inset ring-cyan-100 md:rounded-none md:bg-transparent md:p-0 md:text-right md:ring-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-cyan-700 md:hidden">Saldo
                                galones</p>
                            <p class="mt-0.5 font-mono text-sm font-bold text-cyan-700 md:mt-0 md:text-slate-900">
                                {{ $balance['gallons'] }} <span class="font-sans text-xs font-medium">gal</span>
                            </p>
                        </div>
                    </div>
                </article>
                @empty
                <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <div class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 7h14a2 2 0 0 1 2 2v9H6a2 2 0 0 1-2-2V7Zm0 0 2-3h11l1 3m-3 5h5"></path>
                        </svg>
                    </div>

                    <h3 class="mt-3 text-sm font-semibold text-slate-800">No hay anticipos activos</h3>
                    <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">
                        Cuando registres un pago anticipado, su saldo disponible aparecerá aquí.
                    </p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>