<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Configuración de tarifa --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="border-b border-slate-100 bg-gradient-to-r from-[#0f2b46] via-[#123b5c] to-[#1595cf] px-5 py-5 text-white sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"></path>
                            </svg>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-100">
                                SKY VIP · Configuración operacional
                            </p>

                            <h2 class="mt-1 text-xl font-bold tracking-tight">
                                Horas de espera
                            </h2>

                            <p class="mt-1 max-w-2xl text-sm text-slate-200">
                                Define el valor por hora, el tiempo de gracia y la vigencia de la tarifa.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex w-fit items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20">
                        <span class="size-2 rounded-full bg-cyan-300"></span>
                        Tarifa configurable
                    </div>
                </div>
            </div>

            <form wire:submit="save">
                <div class="grid lg:grid-cols-[minmax(0,1fr)_19rem]">
                    {{-- Cuerpo principal del pase --}}
                    <div class="p-5 sm:p-6 lg:p-7">
                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-700 ring-1 ring-cyan-100">
                                01
                            </span>

                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Tarifa y vigencia
                                </h3>

                                <p class="text-xs text-slate-500">
                                    Información económica aplicable a la espera.
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="hourlyRate"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Valor por hora
                                </label>

                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 font-mono text-sm font-bold text-slate-500">
                                        $
                                    </span>

                                    <input id="hourlyRate" wire:model="hourlyRate" inputmode="decimal"
                                        placeholder="0.00"
                                        class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-8 pr-3.5 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">
                                </div>

                                @error('hourlyRate')
                                <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path stroke-linecap="round" d="M12 8v4m0 4h.01"></path>
                                    </svg>
                                    {{ $message }}
                                </p>
                                @enderror
                            </div>

                            <div>
                                <label for="graceMinutes"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Minutos de gracia
                                </label>

                                <div class="relative">
                                    <input id="graceMinutes" wire:model="graceMinutes" type="number" min="0"
                                        placeholder="0"
                                        class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3.5 pr-16 text-sm font-semibold text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                    <span
                                        class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-slate-500">
                                        min
                                    </span>
                                </div>

                                <p class="mt-1.5 text-xs text-slate-500">
                                    La tarifa se aplica después de este periodo.
                                </p>

                                @error('graceMinutes')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="effectiveFrom"
                                    class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Vigente desde
                                </label>

                                <input id="effectiveFrom" wire:model="effectiveFrom" type="date"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                @error('effectiveFrom')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <label for="effectiveUntil"
                                        class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Vigente hasta
                                    </label>

                                    <span class="text-[11px] font-medium text-slate-400">
                                        Opcional
                                    </span>
                                </div>

                                <input id="effectiveUntil" wire:model="effectiveUntil" type="date"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                <p class="mt-1.5 text-xs text-slate-500">
                                    Déjala vacía para mantener una vigencia abierta.
                                </p>

                                @error('effectiveUntil')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <label for="notes"
                                        class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Observación
                                    </label>

                                    <span class="text-[11px] font-medium text-slate-400">
                                        Opcional
                                    </span>
                                </div>

                                <input id="notes" wire:model="notes"
                                    placeholder="Ej.: Tarifa vigente para vuelos chárter"
                                    class="w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20">

                                @error('notes')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Talón desprendible --}}
                    <aside
                        class="relative border-t border-dashed border-slate-300 bg-slate-50/80 p-5 sm:p-6 lg:border-l lg:border-t-0 lg:p-7">
                        <span
                            class="absolute -left-3 -top-3 hidden size-6 rounded-full border border-slate-200 bg-slate-100 lg:block"></span>
                        <span
                            class="absolute -bottom-3 -left-3 hidden size-6 rounded-full border border-slate-200 bg-slate-100 lg:block"></span>

                        <div class="mb-5 flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-full bg-[#0f2b46] text-sm font-bold text-white">
                                02
                            </span>

                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Aplicación
                                </h3>

                                <p class="text-xs text-slate-500">
                                    Define cómo se utilizará.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label
                                class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50/30">
                                <input wire:model="isBillable" type="checkbox"
                                    class="mt-0.5 size-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">

                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Cobrar al cliente</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500">Se incluirá como valor
                                        facturable.</span>
                                </span>
                            </label>

                            <label
                                class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50/30">
                                <input wire:model="isInternalCost" type="checkbox"
                                    class="mt-0.5 size-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">

                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Costo interno</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500">Afectará el costo
                                        operacional.</span>
                                </span>
                            </label>

                            <label
                                class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50/30">
                                <input wire:model="isTaxable" type="checkbox"
                                    class="mt-0.5 size-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">

                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Aplica IVA</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500">El valor estará sujeto a
                                        impuesto.</span>
                                </span>
                            </label>

                            <label
                                class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-cyan-300 hover:bg-cyan-50/30">
                                <input wire:model="isActive" type="checkbox"
                                    class="mt-0.5 size-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">

                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Configuración activa</span>
                                    <span class="mt-0.5 block text-xs leading-5 text-slate-500">Estará disponible
                                        durante su vigencia.</span>
                                </span>
                            </label>
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1595cf] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0f82b6] focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                            <svg wire:loading.remove wire:target="save" class="size-4" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6"></path>
                            </svg>

                            <svg wire:loading wire:target="save" class="size-4 animate-spin" viewBox="0 0 24 24"
                                fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>

                            <span wire:loading.remove wire:target="save">Guardar configuración</span>
                            <span wire:loading wire:target="save">Guardando...</span>
                        </button>
                    </aside>
                </div>
            </form>
        </section>

        {{-- Historial de configuraciones --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-[#0f2b46]/10 text-[#0f2b46]">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 4v16m14-16v16M3 8h18M3 16h18"></path>
                            </svg>
                        </div>

                        <h2 class="text-base font-semibold text-slate-900">
                            Historial de tarifas
                        </h2>
                    </div>

                    <p class="mt-1 pl-10 text-sm text-slate-500">
                        Vigencias y condiciones registradas para las horas de espera.
                    </p>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    Registro histórico
                </span>
            </div>

            {{-- Tabla para escritorio --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Vigencia</th>
                            <th class="px-6 py-3.5">Valor por hora</th>
                            <th class="px-6 py-3.5">Gracia</th>
                            <th class="px-6 py-3.5">Aplicación</th>
                            <th class="px-6 py-3.5 text-right">Estado</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($this->settings() as $setting)
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" aria-hidden="true">
                                            <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                                            <path stroke-linecap="round" d="M8 3v4m8-4v4M3 10h18"></path>
                                        </svg>
                                    </div>

                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            {{ $setting->effective_from?->format('d/m/Y') ?? 'Sin fecha inicial' }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Hasta {{ $setting->effective_until?->format('d/m/Y') ?? 'vigencia abierta'
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="font-mono text-base font-bold text-[#0f2b46]">
                                    $ {{ number_format((float) $setting->hourly_rate, 2) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-semibold text-slate-700">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                                    </svg>
                                    {{ $setting->grace_minutes }} min
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($setting->is_billable)
                                    <span
                                        class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">
                                        Cobrable
                                    </span>
                                    @endif

                                    @if($setting->is_internal_cost)
                                    <span
                                        class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                        Costo interno
                                    </span>
                                    @endif

                                    @if($setting->is_taxable)
                                    <span
                                        class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        IVA
                                    </span>
                                    @endif

                                    @if(! $setting->is_billable && ! $setting->is_internal_cost && !
                                    $setting->is_taxable)
                                    <span class="text-xs font-medium text-slate-400">Sin aplicación definida</span>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if($setting->is_active)
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Activa
                                </span>
                                @else
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                    <span class="size-1.5 rounded-full bg-slate-400"></span>
                                    Inactiva
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div
                                    class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                                    </svg>
                                </div>

                                <h3 class="mt-3 text-sm font-semibold text-slate-900">No hay tarifas registradas</h3>
                                <p class="mt-1 text-sm text-slate-500">La primera configuración aparecerá aquí.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas para móvil --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @forelse($this->settings() as $setting)
                <article class="p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Valor por hora
                            </p>

                            <p class="mt-1 font-mono text-xl font-bold text-[#0f2b46]">
                                $ {{ number_format((float) $setting->hourly_rate, 2) }}
                            </p>
                        </div>

                        @if($setting->is_active)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            Activa
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20">
                            <span class="size-1.5 rounded-full bg-slate-400"></span>
                            Inactiva
                        </span>
                        @endif
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Desde</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $setting->effective_from?->format('d/m/Y') ?? 'Sin fecha' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-slate-500">Hasta</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $setting->effective_until?->format('d/m/Y') ?? 'Abierta' }}
                            </dd>
                        </div>

                        <div class="col-span-2 border-t border-slate-200 pt-3">
                            <dt class="text-xs font-medium text-slate-500">Tiempo de gracia</dt>
                            <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">
                                {{ $setting->grace_minutes }} minutos
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @if($setting->is_billable)
                        <span
                            class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700 ring-1 ring-inset ring-cyan-600/20">Cobrable</span>
                        @endif

                        @if($setting->is_internal_cost)
                        <span
                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">Costo
                            interno</span>
                        @endif

                        @if($setting->is_taxable)
                        <span
                            class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">IVA</span>
                        @endif

                        @if(! $setting->is_billable && ! $setting->is_internal_cost && ! $setting->is_taxable)
                        <span class="text-xs font-medium text-slate-400">Sin aplicación definida</span>
                        @endif
                    </div>
                </article>
                @empty
                <div class="px-6 py-12 text-center">
                    <div
                        class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path stroke-linecap="round" d="M12 7v5l3 2"></path>
                        </svg>
                    </div>

                    <h3 class="mt-3 text-sm font-semibold text-slate-900">No hay tarifas registradas</h3>
                    <p class="mt-1 text-sm text-slate-500">La primera configuración aparecerá aquí.</p>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>