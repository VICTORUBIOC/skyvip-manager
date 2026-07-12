<x-filament-panels::page>
    @php
        $alerts = $this->alerts();
        $selectedAlert = $this->selectedAlert();
    @endphp

    <div class="space-y-6">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->summaryItems() as $item)
                <article class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                    <div class="text-sm text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                    <div class="mt-2 text-2xl font-semibold text-[var(--skyvip-text)] tabular-nums">{{ $item['value'] }}</div>
                </article>
            @endforeach
        </section>

        <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">Alertas operativas</h2>
                <p class="text-sm text-[var(--skyvip-text-muted)]">Revisa novedades, resuelve alertas y navega al vuelo relacionado cuando exista.</p>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_11rem_11rem_12rem_10rem]">
                <label class="min-w-0">
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Buscar</span>
                    <input wire:model.live.debounce.300ms="search" type="search" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" placeholder="Titulo, mensaje o fuente" />
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Severidad</span>
                    <select wire:model.live="severityFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="all">Todas</option>
                        <option value="critical">Critica</option>
                        <option value="high">Alta</option>
                        <option value="medium">Media</option>
                        <option value="info">Informativa</option>
                    </select>
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Estado</span>
                    <select wire:model.live="statusFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="open">Abiertas</option>
                        <option value="acknowledged">Reconocidas</option>
                        <option value="resolved">Resueltas</option>
                        <option value="all">Todas</option>
                    </select>
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Tipo</span>
                    <select wire:model.live="sourceFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="all">Todos</option>
                        @foreach ($this->sourceOptions() as $source)
                            <option value="{{ $source['value'] }}">{{ $source['label'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Fecha</span>
                    <select wire:model.live="dateFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="all">Todas</option>
                        <option value="today">Hoy</option>
                        <option value="week">Ultimos 7 dias</option>
                    </select>
                </label>
            </div>

            <div class="mt-4 overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                <div class="hidden grid-cols-[8rem_minmax(0,1fr)_9rem_9rem_10rem] gap-3 bg-[var(--skyvip-surface-muted)] px-4 py-3 text-xs font-semibold uppercase text-[var(--skyvip-text-muted)] md:grid">
                    <div>Severidad</div>
                    <div>Alerta</div>
                    <div>Estado</div>
                    <div>Fecha</div>
                    <div class="text-right">Acciones</div>
                </div>

                <div class="divide-y divide-[var(--skyvip-border)]">
                    @forelse ($alerts as $alert)
                        <article class="grid grid-cols-1 gap-3 bg-white px-4 py-4 md:grid-cols-[8rem_minmax(0,1fr)_9rem_9rem_10rem] md:items-center">
                            <div>
                                <span @class([
                                    'rounded-md px-2 py-1 text-xs font-semibold',
                                    'bg-red-50 text-[var(--skyvip-danger)]' => $alert->severity === \App\Enums\Alerts\AlertSeverity::Critical,
                                    'bg-amber-50 text-[var(--skyvip-warning)]' => in_array($alert->severity, [\App\Enums\Alerts\AlertSeverity::High, \App\Enums\Alerts\AlertSeverity::Warning], true),
                                    'bg-yellow-50 text-yellow-700' => $alert->severity === \App\Enums\Alerts\AlertSeverity::Medium,
                                    'bg-cyan-50 text-[var(--skyvip-primary)]' => $alert->severity === \App\Enums\Alerts\AlertSeverity::Info,
                                ])>
                                    {{ $alert->severity->label() }}
                                </span>
                            </div>
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $alert->title }}</div>
                                <div class="mt-1 truncate text-xs text-[var(--skyvip-text-muted)]">{{ $alert->message ?? 'Sin mensaje' }}</div>
                                <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $alert->aircraft?->registration ?? ($alert->flight_id ? 'Vuelo #'.$alert->flight_id : 'Sin vinculo') }}</div>
                            </div>
                            <div class="text-sm text-[var(--skyvip-text)]">{{ match ($alert->status) {
                                \App\Enums\Alerts\AlertStatus::Open => 'Abierta',
                                \App\Enums\Alerts\AlertStatus::Acknowledged => 'Reconocida',
                                \App\Enums\Alerts\AlertStatus::Resolved => 'Resuelta',
                            } }}</div>
                            <div class="text-sm text-[var(--skyvip-text-muted)]">{{ $alert->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</div>
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <button type="button" wire:click="selectAlert({{ $alert->id }})" class="rounded-md border border-[var(--skyvip-border)] px-3 py-1.5 text-xs font-medium">Ver</button>
                                @if ($alert->status === \App\Enums\Alerts\AlertStatus::Open)
                                    <button type="button" wire:click="acknowledge({{ $alert->id }})" class="rounded-md border border-[var(--skyvip-border)] px-3 py-1.5 text-xs font-medium">Reconocer</button>
                                @endif
                                @if ($alert->status !== \App\Enums\Alerts\AlertStatus::Resolved)
                                    <button type="button" wire:click="resolve({{ $alert->id }})" wire:confirm="Marcar esta alerta como resuelta?" class="rounded-md bg-[var(--skyvip-success)] px-3 py-1.5 text-xs font-semibold text-white">Resolver</button>
                                @else
                                    <button type="button" wire:click="reopen({{ $alert->id }})" class="rounded-md bg-[var(--skyvip-warning)] px-3 py-1.5 text-xs font-semibold text-white">Reabrir</button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">
                            No hay alertas con estos filtros. Las alertas generadas por cierres apareceran aqui.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        @if ($selectedAlert)
            <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <h2 class="wrap-anywhere text-lg font-semibold text-[var(--skyvip-text)]">{{ $selectedAlert->title }}</h2>
                        <p class="mt-2 wrap-anywhere text-sm text-[var(--skyvip-text-muted)]">{{ $selectedAlert->message ?? 'Sin mensaje registrado.' }}</p>
                        <div class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Estado</span>{{ $selectedAlert->status->value }}</div>
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Tipo</span>{{ $selectedAlert->type ?? 'No definido' }}</div>
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Aeronave</span>{{ $selectedAlert->aircraft?->registration ?? 'Sin aeronave' }}</div>
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Detectada</span>{{ $selectedAlert->detected_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Sin fecha' }}</div>
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Reconocida por</span>{{ $selectedAlert->acknowledgedByUser?->name ?? 'Pendiente' }}</div>
                            <div><span class="block text-xs text-[var(--skyvip-text-muted)]">Resuelta por</span>{{ $selectedAlert->resolvedByUser?->name ?? 'Pendiente' }}</div>
                        </div>
                        @if ($selectedAlert->resolution_notes)
                            <p class="mt-4 text-sm text-[var(--skyvip-text-muted)]">{{ $selectedAlert->resolution_notes }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
                        @if ($url = $this->relatedUrl($selectedAlert))
                            <a href="{{ $url }}" class="inline-flex items-center justify-center rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white">Abrir vuelo</a>
                        @endif
                        @if ($selectedAlert->status !== \App\Enums\Alerts\AlertStatus::Resolved)
                            @if ($selectedAlert->status === \App\Enums\Alerts\AlertStatus::Open)
                                <button type="button" wire:click="acknowledge({{ $selectedAlert->id }})" class="rounded-lg border border-[var(--skyvip-border)] px-4 py-2 text-sm font-semibold">Reconocer</button>
                            @endif
                            <button type="button" wire:click="resolve({{ $selectedAlert->id }})" wire:confirm="Marcar esta alerta como resuelta?" class="rounded-lg bg-[var(--skyvip-success)] px-4 py-2 text-sm font-semibold text-white">Marcar resuelta</button>
                        @else
                            <button type="button" wire:click="reopen({{ $selectedAlert->id }})" class="rounded-lg bg-[var(--skyvip-warning)] px-4 py-2 text-sm font-semibold text-white">Reabrir alerta</button>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
