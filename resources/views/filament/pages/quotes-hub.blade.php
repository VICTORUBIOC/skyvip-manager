<x-filament-panels::page>
    <div class="space-y-5">
        <!-- Header -->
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
                            <span class="text-xs font-mono text-indigo-400">Quotes</span>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Cotizaciones</h1>
                        <p class="text-xs text-indigo-300/80 mt-0.5">Listado comercial con acciones según estado</p>
                    </div>
                    @if ($this->canCreateQuote())
                    <a href="{{ $this->newQuoteUrl() }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 hover:bg-indigo-600 hover:shadow-xl hover:shadow-indigo-500/30 transition-all duration-200">
                        <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                        Nueva cotización
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- KPIs Row - Una sola fila -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @php
            $summaryItems = $this->summaryItems();
            $kpiIcons = ['heroicon-m-document-text', 'heroicon-m-pencil-square', 'heroicon-m-paper-airplane',
            'heroicon-m-check-circle', 'heroicon-m-x-circle', 'heroicon-m-currency-dollar'];
            $kpiIconColors = ['text-indigo-600', 'text-amber-600', 'text-sky-600', 'text-emerald-600', 'text-red-600',
            'text-purple-600'];
            $kpiBgColors = ['bg-indigo-100', 'bg-amber-100', 'bg-sky-100', 'bg-emerald-100', 'bg-red-100',
            'bg-purple-100'];
            @endphp

            @foreach ($summaryItems as $index => $item)
            <div
                class="relative overflow-hidden rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:shadow-md transition-all duration-200 group">
                <div class="relative">
                    <div class="flex items-center gap-2 mb-2">
                        <div
                            class="p-1.5 rounded-lg {{ $kpiBgColors[$index] ?? 'bg-slate-100' }} {{ $kpiIconColors[$index] ?? 'text-slate-600' }}">
                            <x-filament::icon icon="{{ $kpiIcons[$index] ?? 'heroicon-m-document-text' }}"
                                class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider truncate">
                            {{ $item['label'] }}
                        </span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 tabular-nums">
                        {{ $item['value'] }}
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Filters Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-3.5">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-slate-100 text-slate-600">
                        <x-filament::icon icon="heroicon-m-funnel" class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Filtros de búsqueda</h2>
                        <p class="text-xs text-slate-500">Refina los resultados por criterios específicos</p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    <!-- Buscador -->
                    <div class="space-y-2 sm:col-span-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-magnifying-glass" class="size-4 text-slate-400" />
                            Buscar
                        </label>
                        <div class="relative">
                            <x-filament::icon icon="heroicon-m-magnifying-glass"
                                class="absolute left-3.5 top-1/2 -translate-y-1/2 size-5 text-slate-400" />
                            <input wire:model.live.debounce.300ms="search" type="search"
                                class="w-full rounded-lg border-slate-300 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="Código, cliente o ruta..." />
                        </div>
                    </div>

                    <!-- Estado -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-flag" class="size-4 text-slate-400" />
                            Estado
                        </label>
                        <select wire:model.live="statusFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="">Todos los estados</option>
                            @foreach ($this->statusOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cliente -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-user" class="size-4 text-slate-400" />
                            Cliente
                        </label>
                        <select wire:model.live="customerFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="">Todos los clientes</option>
                            @foreach ($this->customers() as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Fecha -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-4 text-slate-400" />
                            Fecha
                        </label>
                        <input wire:model.live="createdDateFilter" type="date"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm" />
                    </div>

                    <!-- Aeronave -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-rocket-launch" class="size-4 text-slate-400" />
                            Aeronave
                        </label>
                        <select wire:model.live="aircraftFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="">Todas las aeronaves</option>
                            @foreach ($this->aircraftOptions() as $aircraft)
                            <option value="{{ $aircraft->id }}">{{ $aircraft->registration }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results Table -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <!-- Table Header - Desktop -->
            <div
                class="hidden grid-cols-[0.5fr_0.8fr_1.2fr_0.8fr_1fr_0.8fr_0.7fr_0.8fr_1.4fr] gap-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 px-5 py-3 lg:grid">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Código</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Fecha</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Cliente</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tipo</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Ruta</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Aeronave</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Estado</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Acciones</div>
            </div>

            <!-- Table Body -->
            <div class="divide-y divide-slate-100">
                @forelse ($this->quotes() as $quote)
                @php($actions = $this->visibleQuoteActions($quote))
                <div
                    class="group grid grid-cols-1 gap-3 px-5 py-4 lg:grid-cols-[0.5fr_0.8fr_1.2fr_0.8fr_1fr_0.8fr_0.7fr_0.8fr_1.4fr] lg:items-center hover:bg-gradient-to-r hover:from-slate-50 hover:to-transparent transition-all duration-200">
                    <!-- Código -->
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-sm font-bold text-indigo-600">#{{ $quote->id }}</span>
                    </div>

                    <!-- Fecha -->
                    <div class="text-sm text-slate-600">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Fecha:</span>
                        {{ $quote->created_at->timezone('America/Guayaquil')->format('Y-m-d') }}
                    </div>

                    <!-- Cliente -->
                    <div class="min-w-0 truncate wrap-anywhere text-sm font-medium text-slate-900">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Cliente:</span>
                        {{ $quote->customer?->name ?? '—' }}
                    </div>

                    <!-- Tipo -->
                    <div class="text-sm">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Tipo:</span>
                        @if($quote->flightType)
                        <span
                            class="inline-flex items-center rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 ring-1 ring-indigo-100">
                            {{ $quote->flightType->name }}
                        </span>
                        @else
                        <span class="text-slate-400 text-xs">Sin tipo</span>
                        @endif
                    </div>

                    <!-- Ruta -->
                    <div class="min-w-0 truncate wrap-anywhere text-sm text-slate-600">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Ruta:</span>
                        <span class="font-mono text-xs">{{ $this->routeLabel($quote->route) }}</span>
                    </div>

                    <!-- Aeronave -->
                    <div class="text-sm">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Aeronave:</span>
                        @if($quote->aircraft)
                        <span class="font-mono text-xs font-semibold text-slate-900">{{ $quote->aircraft->registration
                            }}</span>
                        @else
                        <span class="text-slate-400 text-xs">Sin aeronave</span>
                        @endif
                    </div>

                    <!-- Total -->
                    <div class="text-sm font-bold text-slate-900 tabular-nums">
                        <span class="lg:hidden text-xs font-medium text-slate-500 mr-2">Total:</span>
                        {{ $quote->currency }} {{ $quote->total_amount }}
                    </div>

                    <!-- Estado -->
                    <div>
                        @if ($quote->status === \App\Enums\Quotes\QuoteStatus::Draft)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            {{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}
                        </span>
                        @elseif ($quote->status === \App\Enums\Quotes\QuoteStatus::Sent)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 ring-1 ring-sky-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                            {{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}
                        </span>
                        @elseif ($quote->status === \App\Enums\Quotes\QuoteStatus::Dismissed)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                            {{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}
                        </span>
                        @elseif ($quote->status === \App\Enums\Quotes\QuoteStatus::Converted)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            {{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            {{ $quote->status->value }}
                        </span>
                        @endif
                    </div>

                    <!-- Acciones -->
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ $this->quoteDetailUrl($quote) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                            <x-filament::icon icon="heroicon-m-eye" class="size-3.5" />
                            Ver
                        </a>

                        @if (in_array('edit', $actions, true))
                        <a href="{{ $this->editQuoteUrl($quote) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                            <x-filament::icon icon="heroicon-m-pencil" class="size-3.5" />
                            Editar
                        </a>
                        @endif

                        @if (in_array('duplicate', $actions, true))
                        <button wire:click="duplicateQuote({{ $quote->id }})" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm disabled:opacity-60">
                            <x-filament::icon icon="heroicon-m-document-duplicate" class="size-3.5" />
                            Duplicar
                        </button>
                        @endif

                        @if (in_array('send', $actions, true))
                        <button wire:click="sendQuote({{ $quote->id }})" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600 shadow-sm shadow-sky-500/20 transition-all disabled:opacity-60">
                            <x-filament::icon icon="heroicon-m-paper-airplane" class="size-3.5" />
                            Enviar
                        </button>
                        @endif

                        @if (in_array('dismiss', $actions, true))
                        <button wire:click="dismissQuote({{ $quote->id }})" wire:loading.attr="disabled"
                            wire:confirm="¿Desestimar esta cotización?"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 hover:border-red-300 transition-all shadow-sm disabled:opacity-60">
                            <x-filament::icon icon="heroicon-m-x-circle" class="size-3.5" />
                            Desestimar
                        </button>
                        @endif

                        @if (in_array('convert', $actions, true))
                        <button wire:click="convertQuote({{ $quote->id }})" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600 shadow-sm shadow-amber-500/20 transition-all disabled:opacity-60">
                            <x-filament::icon icon="heroicon-m-arrow-path" class="size-3.5" />
                            Convertir
                        </button>
                        @endif

                        @if (in_array('manage_flight', $actions, true))
                        <a href="{{ $this->manageFlightUrl($quote) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-rocket-launch" class="size-3.5" />
                            Gestionar vuelo
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <div class="px-5 py-16 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-slate-100 mb-5">
                        <x-filament::icon icon="heroicon-m-document-text" class="size-10 text-slate-400" />
                    </div>
                    <p class="text-base font-medium text-slate-600">No se encontraron cotizaciones</p>
                    <p class="mt-2 text-sm text-slate-400 max-w-md mx-auto">
                        No hay cotizaciones registradas con estos filtros. Usa "Nueva cotización" para iniciar el flujo
                        comercial.
                    </p>
                </div>
                @endforelse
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
