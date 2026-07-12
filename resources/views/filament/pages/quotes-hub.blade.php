<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-100">Cotizaciones</h2>
                <p class="text-sm text-slate-400">Listado comercial con acciones por estado.</p>
            </div>
            @if ($this->canCreateQuote())
                <a href="{{ $this->newQuoteUrl() }}" class="inline-flex min-h-10 items-center justify-center rounded-md bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950">
                    Nueva cotizacion
                </a>
            @endif
        </div>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->summaryItems() as $item)
                <div class="min-w-0 rounded-lg border border-slate-700/70 bg-slate-900/70 p-4">
                    <div class="text-xs uppercase tracking-normal text-slate-400">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-2xl font-semibold tabular-nums text-slate-50">{{ $item['value'] }}</div>
                </div>
            @endforeach
        </section>

        <section class="rounded-lg border border-slate-700/70 bg-slate-950/70 p-4">
            <div class="grid gap-3 md:grid-cols-5">
                <label class="space-y-1 text-sm md:col-span-2">
                    <span class="text-slate-300">Buscador</span>
                    <input wire:model.live.debounce.300ms="search" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" placeholder="Codigo, cliente o ruta" />
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-slate-300">Estado</span>
                    <select wire:model.live="statusFilter" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                        <option value="">Todos</option>
                        @foreach ($this->statusOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-slate-300">Cliente</span>
                    <select wire:model.live="customerFilter" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                        <option value="">Todos</option>
                        @foreach ($this->customers() as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-slate-300">Fecha</span>
                    <input wire:model.live="createdDateFilter" type="date" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100" />
                </label>
                <label class="space-y-1 text-sm md:col-span-2">
                    <span class="text-slate-300">Aeronave</span>
                    <select wire:model.live="aircraftFilter" class="w-full rounded-md border-slate-700 bg-slate-900 text-slate-100">
                        <option value="">Todas</option>
                        @foreach ($this->aircraftOptions() as $aircraft)
                            <option value="{{ $aircraft->id }}">{{ $aircraft->registration }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-700/70">
            <div class="hidden grid-cols-[0.7fr_1fr_1.2fr_1fr_1fr_1fr_0.8fr_0.8fr_1.5fr] gap-3 bg-slate-900 px-4 py-3 text-xs font-semibold uppercase tracking-normal text-slate-400 lg:grid">
                <div>Codigo</div>
                <div>Fecha</div>
                <div>Cliente</div>
                <div>Tipo</div>
                <div>Ruta</div>
                <div>Aeronave</div>
                <div>Total</div>
                <div>Estado</div>
                <div>Acciones</div>
            </div>

            <div class="divide-y divide-slate-800 bg-slate-950/70">
                @forelse ($this->quotes() as $quote)
                    <div class="grid grid-cols-1 gap-3 px-4 py-4 text-sm text-slate-100 lg:grid-cols-[0.7fr_1fr_1.2fr_1fr_1fr_1fr_0.8fr_0.8fr_1.5fr] lg:items-center">
                        <div class="min-w-0 font-semibold">#{{ $quote->id }}</div>
                        <div class="min-w-0">{{ $quote->created_at->timezone('America/Guayaquil')->format('Y-m-d') }}</div>
                        <div class="min-w-0 truncate">{{ $quote->customer?->name }}</div>
                        <div class="min-w-0 truncate">{{ $quote->flightType?->name ?? 'Sin tipo' }}</div>
                        <div class="min-w-0 truncate">{{ $this->routeLabel($quote->route) }}</div>
                        <div class="min-w-0 truncate">{{ $quote->aircraft?->registration ?? 'Sin aeronave' }}</div>
                        <div class="tabular-nums">{{ $quote->currency }} {{ $quote->total_amount }}</div>
                        <div>
                            <span class="rounded-md border border-cyan-400/30 px-2 py-1 text-xs text-cyan-200">{{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ $this->quoteDetailUrl($quote) }}" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-300">Ver</a>
                            @if ($quote->status === \App\Enums\Quotes\QuoteStatus::Draft && auth()->user()?->can('update', $quote))
                                <a href="{{ $this->editQuoteUrl($quote) }}" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-300">Editar</a>
                            @endif
                            @if ($this->canDuplicateQuote($quote))
                                <button wire:click="duplicateQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200 disabled:opacity-60">Duplicar</button>
                            @endif
                            @if ($this->canSendQuote($quote))
                                <button wire:click="sendQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200 disabled:opacity-60">Enviar</button>
                            @endif
                            @if ($this->canDismissQuote($quote))
                                <button wire:click="dismissQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-rose-500/60 px-2 py-1 text-xs text-rose-200 disabled:opacity-60">Desestimar</button>
                            @endif
                            @if ($this->canConvertQuote($quote))
                                <button wire:click="convertQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-amber-500/60 px-2 py-1 text-xs text-amber-200 disabled:opacity-60">Convertir</button>
                            @endif
                            @if ($quote->status === \App\Enums\Quotes\QuoteStatus::Converted && $this->manageFlightUrl($quote))
                                <a href="{{ $this->manageFlightUrl($quote) }}" class="rounded-md border border-cyan-500/60 px-2 py-1 text-xs text-cyan-200">Gestionar vuelo</a>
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
