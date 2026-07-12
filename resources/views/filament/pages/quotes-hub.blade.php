<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="min-w-0">
                <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">Cotizaciones</h2>
                <p class="text-sm text-[var(--skyvip-text-muted)]">Listado comercial separado de la creacion, con acciones visibles segun estado.</p>
            </div>
            @if ($this->canCreateQuote())
                <a href="{{ $this->newQuoteUrl() }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm">
                    <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                    Nueva cotizacion
                </a>
            @endif
        </div>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->summaryItems() as $item)
                <div class="min-w-0 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                    <div class="text-xs uppercase tracking-normal text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-2xl font-semibold tabular-nums text-[var(--skyvip-text)]">{{ $item['value'] }}</div>
                </div>
            @endforeach
        </section>

        <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="grid gap-3 md:grid-cols-5">
                <label class="space-y-1 text-sm md:col-span-2">
                    <span class="text-[var(--skyvip-text-muted)]">Buscador</span>
                    <input wire:model.live.debounce.300ms="search" class="w-full rounded-lg border-[var(--skyvip-border)] bg-white text-[var(--skyvip-text)]" placeholder="Codigo, cliente o ruta" />
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-[var(--skyvip-text-muted)]">Estado</span>
                    <select wire:model.live="statusFilter" class="w-full rounded-lg border-[var(--skyvip-border)] bg-white text-[var(--skyvip-text)]">
                        <option value="">Todos</option>
                        @foreach ($this->statusOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-[var(--skyvip-text-muted)]">Cliente</span>
                    <select wire:model.live="customerFilter" class="w-full rounded-lg border-[var(--skyvip-border)] bg-white text-[var(--skyvip-text)]">
                        <option value="">Todos</option>
                        @foreach ($this->customers() as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm">
                    <span class="text-[var(--skyvip-text-muted)]">Fecha</span>
                    <input wire:model.live="createdDateFilter" type="date" class="w-full rounded-lg border-[var(--skyvip-border)] bg-white text-[var(--skyvip-text)]" />
                </label>
                <label class="space-y-1 text-sm md:col-span-2">
                    <span class="text-[var(--skyvip-text-muted)]">Aeronave</span>
                    <select wire:model.live="aircraftFilter" class="w-full rounded-lg border-[var(--skyvip-border)] bg-white text-[var(--skyvip-text)]">
                        <option value="">Todas</option>
                        @foreach ($this->aircraftOptions() as $aircraft)
                            <option value="{{ $aircraft->id }}">{{ $aircraft->registration }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-[var(--skyvip-border)] shadow-sm">
            <div class="hidden grid-cols-[0.7fr_1fr_1.2fr_1fr_1fr_1fr_0.8fr_0.8fr_1.5fr] gap-3 bg-[var(--skyvip-surface-muted)] px-4 py-3 text-xs font-semibold uppercase tracking-normal text-[var(--skyvip-text-muted)] lg:grid">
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

            <div class="divide-y divide-[var(--skyvip-border)] bg-[var(--skyvip-surface)]">
                @forelse ($this->quotes() as $quote)
                    @php($actions = $this->visibleQuoteActions($quote))
                    <div class="grid grid-cols-1 gap-3 px-4 py-4 text-sm text-[var(--skyvip-text)] lg:grid-cols-[0.7fr_1fr_1.2fr_1fr_1fr_1fr_0.8fr_0.8fr_1.5fr] lg:items-center">
                        <div class="min-w-0 font-semibold">#{{ $quote->id }}</div>
                        <div class="min-w-0">{{ $quote->created_at->timezone('America/Guayaquil')->format('Y-m-d') }}</div>
                        <div class="min-w-0 truncate">{{ $quote->customer?->name }}</div>
                        <div class="min-w-0 truncate">{{ $quote->flightType?->name ?? 'Sin tipo' }}</div>
                        <div class="min-w-0 truncate">{{ $this->routeLabel($quote->route) }}</div>
                        <div class="min-w-0 truncate">{{ $quote->aircraft?->registration ?? 'Sin aeronave' }}</div>
                        <div class="tabular-nums">{{ $quote->currency }} {{ $quote->total_amount }}</div>
                        <div>
                            <span @class([
                                'rounded-md px-2 py-1 text-xs font-semibold',
                                'bg-slate-100 text-slate-700' => $quote->status === \App\Enums\Quotes\QuoteStatus::Draft,
                                'bg-cyan-50 text-[var(--skyvip-primary)]' => $quote->status === \App\Enums\Quotes\QuoteStatus::Sent,
                                'bg-red-50 text-[var(--skyvip-danger)]' => $quote->status === \App\Enums\Quotes\QuoteStatus::Dismissed,
                                'bg-green-50 text-[var(--skyvip-success)]' => $quote->status === \App\Enums\Quotes\QuoteStatus::Converted,
                            ])>{{ $this->statusOptions()[$quote->status->value] ?? $quote->status->value }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ $this->quoteDetailUrl($quote) }}" class="rounded-md border border-[var(--skyvip-border)] px-2 py-1 text-xs text-[var(--skyvip-text)]">Ver</a>
                            @if (in_array('edit', $actions, true))
                                <a href="{{ $this->editQuoteUrl($quote) }}" class="rounded-md border border-[var(--skyvip-border)] px-2 py-1 text-xs text-[var(--skyvip-text)]">Editar</a>
                            @endif
                            @if (in_array('duplicate', $actions, true))
                                <button wire:click="duplicateQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-[var(--skyvip-border)] px-2 py-1 text-xs text-[var(--skyvip-text)] disabled:opacity-60">Duplicar</button>
                            @endif
                            @if (in_array('send', $actions, true))
                                <button wire:click="sendQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-[var(--skyvip-primary)]/50 px-2 py-1 text-xs text-[var(--skyvip-primary)] disabled:opacity-60">Enviar</button>
                            @endif
                            @if (in_array('dismiss', $actions, true))
                                <button wire:click="dismissQuote({{ $quote->id }})" wire:loading.attr="disabled" wire:confirm="Desestimar esta cotizacion?" class="rounded-md border border-[var(--skyvip-danger)]/60 px-2 py-1 text-xs text-[var(--skyvip-danger)] disabled:opacity-60">Desestimar</button>
                            @endif
                            @if (in_array('convert', $actions, true))
                                <button wire:click="convertQuote({{ $quote->id }})" wire:loading.attr="disabled" class="rounded-md border border-[var(--skyvip-warning)]/60 px-2 py-1 text-xs text-[var(--skyvip-warning)] disabled:opacity-60">Convertir</button>
                            @endif
                            @if (in_array('manage_flight', $actions, true))
                                <a href="{{ $this->manageFlightUrl($quote) }}" class="rounded-md border border-[var(--skyvip-primary)]/60 px-2 py-1 text-xs text-[var(--skyvip-primary)]">Gestionar vuelo</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-sm text-[var(--skyvip-text-muted)]">No hay cotizaciones registradas con estos filtros. Usa “Nueva cotizacion” para iniciar el flujo comercial.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
