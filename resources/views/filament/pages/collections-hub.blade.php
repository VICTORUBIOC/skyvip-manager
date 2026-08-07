@php
    $summary = $this->accountSummary();
    $accounts = $this->accounts();
    $paymentQuote = $this->paymentQuote();
    $paymentValues = $this->paymentQuoteValues();
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Tarjetas de resumen --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#0f2b46]/10">
                        <svg class="h-4 w-4 text-[#0f2b46]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Estado de cuenta por cotización</h2>
                        <p class="text-sm text-slate-500">Cartera de cotizaciones convertidas y sus cobros válidos.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 p-5 sm:grid-cols-3 lg:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100">
                            <svg class="h-3.5 w-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Por cobrar</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-slate-900">{{ $this->money($summary['total_cents']) }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-emerald-50/50 to-white p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100">
                            <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cobrado</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-emerald-700">{{ $this->money($summary['paid_cents']) }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-cyan-50/50 to-white p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-cyan-100">
                            <svg class="h-3.5 w-3.5 text-cyan-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Saldo pendiente</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-cyan-700">{{ $this->money($summary['balance_cents']) }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-amber-50/50 to-white p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100">
                            <svg class="h-3.5 w-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Con deuda</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-amber-700">{{ $summary['debt_count'] }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-emerald-50/50 to-white p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100">
                            <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pagadas</span>
                    </div>
                    <div class="font-mono text-2xl font-bold text-emerald-700">{{ $summary['paid_count'] }}</div>
                </div>
            </div>
        </section>

        {{-- Listado de cartera --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {{-- Barra de herramientas: buscador + filtro de estado --}}
            <div class="border-b border-slate-100 px-5 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="font-semibold text-slate-900">Cartera</h3>
                        <p class="mt-1 text-xs text-slate-500">Una fila por cotización convertida.</p>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center w-full lg:w-auto">
                        {{-- Buscador --}}
                        <div class="relative flex-1 sm:flex-none sm:w-72">
                            <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <input type="search"
                                   wire:model.live.debounce.300ms="search"
                                   placeholder="Buscar cotización, cliente, ruta..."
                                   class="w-full rounded-lg border-slate-300 py-2 pl-10 pr-4 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                        </div>
                        {{-- Filtro de estado de deuda --}}
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
                            @foreach (['debt' => 'Con deuda', 'balance' => 'Con saldo', 'paid' => 'Pagados', 'all' => 'Todos'] as $value => $label)
                                <button type="button"
                                        wire:click="$set('accountState', '{{ $value }}')"
                                        class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold transition-all
                                               {{ $accountState === $value ? 'bg-[#0f2b46] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filtros adicionales --}}
            <div class="border-b border-slate-100 bg-slate-50/70 p-4">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Cliente</label>
                        <select wire:model.live="filterCustomerId"
                                class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todos los clientes</option>
                            @foreach($this->customers() as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Servicio</label>
                        <select wire:model.live="filterServiceId"
                                class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todos los servicios</option>
                            @foreach($this->services() as $service)
                                <option value="{{ $service->id }}">{{ $service->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Forma de pago</label>
                        <select wire:model.live="lastPaymentMethod"
                                class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <option value="">Todas las formas</option>
                            @foreach($this->paymentMethods() as $method)
                                <option value="{{ $method->payment_method }}">{{ $method->payment_method }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Cotización desde</label>
                        <input type="date" wire:model.live="quotedFrom"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Cotización hasta</label>
                        <input type="date" wire:model.live="quotedTo"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Vuelo desde</label>
                        <input type="date" wire:model.live="flightFrom"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-600">Vuelo hasta</label>
                        <input type="date" wire:model.live="flightTo"
                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                    </div>
                </div>
            </div>

            {{-- Tabla de cotizaciones --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3">Cotización</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Fechas y servicio</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Cobrado</th>
                            <th class="px-4 py-3 text-right">Saldo</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3">Último pago</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($accounts as $quote)
                            @php($values = $this->accountValues($quote))
                            <tr class="align-top transition hover:bg-slate-50/80">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">
                                        #{{ str_pad((string) $quote->id, 6, '0', STR_PAD_LEFT) }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $quote->created_at?->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-medium text-slate-900">
                                        {{ $quote->customer?->displayName() }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $quote->customer?->identification_number ?? $quote->customer?->document_reference ?? 'Identificación pendiente' }}
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-medium text-slate-800">
                                        {{ $this->routeLabel($quote) }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $quote->flightType?->name ?? 'Servicio pendiente' }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $this->flightDateLabel($quote) }}
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-right font-mono font-medium text-slate-900">
                                    {{ $values['total'] }}
                                </td>
                                <td class="px-4 py-4 text-right font-mono font-medium text-emerald-700">
                                    {{ $values['paid'] }}
                                </td>
                                <td class="px-4 py-4 text-right font-mono font-bold text-cyan-700">
                                    {{ $values['balance'] }}
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                                 {{ $values['state_tone'] === 'success' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : '' }}
                                                 {{ $values['state_tone'] === 'warning' ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20' : '' }}
                                                 {{ $values['state_tone'] === 'info' ? 'bg-cyan-50 text-cyan-700 ring-1 ring-cyan-600/20' : '' }}">
                                        <span class="h-1.5 w-1.5 rounded-full
                                                     {{ $values['state_tone'] === 'success' ? 'bg-emerald-500' : '' }}
                                                     {{ $values['state_tone'] === 'warning' ? 'bg-amber-500' : '' }}
                                                     {{ $values['state_tone'] === 'info' ? 'bg-cyan-500' : '' }}">
                                        </span>
                                        {{ $values['state'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-xs text-slate-600">
                                    {{ $this->lastPaymentLabel($quote) }}
                                    @if($quote->last_payment_method)
                                        <div class="mt-0.5 font-medium text-slate-500">{{ $quote->last_payment_method }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    {{-- Dropdown de acciones con engranaje --}}
                                    <div class="relative flex justify-end" x-data="{ open: false }">
                                        <button @click="open = !open"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>
                                        <div x-show="open"
                                             x-cloak
                                             @click.outside="open = false"
                                             x-transition:enter="transition ease-out duration-200"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             class="absolute right-0 top-full z-20 mt-1 w-44 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">

                                            @if($values['balance_cents'] > 0 && auth()->user()?->can(\App\Enums\Access\PermissionName::RecordCollections->value))
                                                <button wire:click="openPayment({{ $quote->id }})"
                                                        @click="open = false"
                                                        class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                    <svg class="h-4 w-4 text-cyan-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                    </svg>
                                                    Registrar pago
                                                </button>
                                            @endif

                                            <button wire:click="openHistory({{ $quote->id }})"
                                                    @click="open = false"
                                                    class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm3.75 11.625a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                                </svg>
                                                Ver pagos
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                        </svg>
                                        <span class="text-sm text-slate-400">No existen cotizaciones convertidas para los filtros aplicados.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($accounts->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">
                    {{ $accounts->links() }}
                </div>
            @endif
        </section>
    </div>

    {{-- Modal: Registrar pago --}}
    @if($paymentQuote && $paymentValues)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4" x-data>
            <section class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl" @click.outside="$wire.closePayment()">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#0f2b46]/10">
                            <svg class="h-4 w-4 text-[#0f2b46]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Registrar pago</h2>
                            <p class="text-sm text-slate-500">{{ $paymentQuote->customer?->displayName() }} · #{{ str_pad((string) $paymentQuote->id, 6, '0', STR_PAD_LEFT) }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closePayment" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="savePayment" class="space-y-6 p-6">
                    <div class="grid gap-3 rounded-xl bg-gradient-to-br from-slate-50 to-white border border-slate-200 p-4 text-sm sm:grid-cols-4">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total</span>
                            <div class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $paymentValues['total'] }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cobrado</span>
                            <div class="mt-1 font-mono text-lg font-bold text-emerald-700">{{ $paymentValues['paid'] }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Saldo</span>
                            <div class="mt-1 font-mono text-lg font-bold text-cyan-700">{{ $paymentValues['balance'] }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Vuelo</span>
                            <div class="mt-1 text-sm font-medium text-slate-800">{{ $this->flightDateLabel($paymentQuote) }}</div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Valor recibido *</label>
                            <input wire:model="amount" inputmode="decimal" placeholder="0.00"
                                   class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            <p class="mt-1 text-xs text-slate-400">No puede superar el saldo pendiente.</p>
                            @error('amount')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Fecha de recepción *</label>
                            <input type="date" wire:model="paidOn"
                                   class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                            @error('paidOn')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Forma de pago *</label>
                            <select wire:model="paymentMethod"
                                    class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                                <option value="">Seleccione forma de pago</option>
                                @foreach($this->paymentMethodOptions() as $method)
                                    <option value="{{ $method['code'] }}">{{ $method['name'] }}</option>
                                @endforeach
                            </select>
                            @error('paymentMethod')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Referencia o comprobante</label>
                            <input wire:model="referenceNumber" placeholder="Número de referencia"
                                   class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Comprobante de pago</label>
                            <input type="file" wire:model="receipt"
                                   class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-[#0f2b46]/10 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-[#0f2b46] hover:file:bg-[#0f2b46]/20">
                            @error('receipt')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Observaciones</label>
                            <input wire:model="notes" placeholder="Notas del cobro"
                                   class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-[#1595cf] focus:ring-2 focus:ring-[#1595cf]/20">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" wire:click="closePayment"
                                class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="rounded-lg bg-[#0f2b46] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a1f33] focus:outline-none focus:ring-2 focus:ring-[#1595cf] focus:ring-offset-2">
                            Registrar pago
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    {{-- Modal: Historial de pagos --}}
    @if($historyQuoteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4" x-data>
            <section class="max-h-[85vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl" @click.outside="$wire.closeHistory()">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#0f2b46]/10">
                            <svg class="h-4 w-4 text-[#0f2b46]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm3.75 11.625a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Pagos de la cotización</h2>
                            <p class="text-sm text-slate-500">Historial exclusivo del documento seleccionado.</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeHistory" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3 text-right">Valor</th>
                                <th class="px-4 py-3">Forma</th>
                                <th class="px-4 py-3">Referencia</th>
                                <th class="px-4 py-3">Usuario</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($this->historyPayments() as $payment)
                                <tr class="transition hover:bg-slate-50/80">
                                    <td class="px-4 py-3 font-medium">{{ $payment->paid_on?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold">{{ $payment->amount }}</td>
                                    <td class="px-4 py-3">{{ $payment->payment_method }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $payment->reference_number ?? 'Sin referencia' }}</td>
                                    <td class="px-4 py-3">{{ $payment->createdBy?->name }}</td>
                                    <td class="px-4 py-3">
                                        @if($payment->isValid())
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Válido
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-red-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Anulado
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($payment->isValid() && auth()->user()?->can(\App\Enums\Access\PermissionName::VoidCollections->value))
                                            <button wire:click="openVoid({{ $payment->id }})"
                                                    @click="open = false"
                                                    class="flex z-[90] w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                </svg>
                                                Anular
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center">
                                        <div class="flex flex-col items-center gap-2">
                                            <svg class="h-8 w-8 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                            </svg>
                                            <span class="text-sm text-slate-400">No hay pagos registrados para esta cotización.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Confirmación: anular pago --}}
                @if($voidPaymentId)
                    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/55 p-4" x-data>
                        <section class="w-full max-w-lg rounded-2xl border border-red-200 bg-white shadow-2xl" @click.outside="$wire.cancelVoid()">
                            <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-lg font-semibold text-slate-900">Anular pago</h2>
                                    <p class="mt-1 text-sm text-slate-500">El pago dejará de contar para el saldo de la cotización.</p>
                                </div>
                                <button type="button" wire:click="cancelVoid" class="rounded-lg p-1.5 text-slate-400 transition hover:text-slate-600">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <form wire:submit="confirmVoid" class="space-y-5 p-6">
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">Motivo de anulación *</label>
                                    <textarea wire:model="voidNotes" rows="4" placeholder="Explique el motivo de la anulación"
                                              class="w-full rounded-lg border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-500/20"></textarea>
                                    @error('voidNotes')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                                    <button type="button" wire:click="cancelVoid"
                                            class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                        Cancelar
                                    </button>
                                    <button type="submit"
                                            class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                        Confirmar anulación
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                @endif
            </section>
        </div>
    @endif
</x-filament-panels::page>
