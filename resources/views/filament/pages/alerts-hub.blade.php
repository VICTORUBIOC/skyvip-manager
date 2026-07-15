<x-filament-panels::page>
    @php
    $alerts = $this->alerts();
    $selectedAlert = $this->selectedAlert();
    @endphp

    <div class="space-y-5">
        <!-- Cockpit Header -->
        <div
            class="relative overflow-hidden rounded-xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 shadow-lg">
            <div class="absolute inset-0 opacity-10"
                style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 16px 16px;">
            </div>
            <div class="absolute inset-0 overflow-hidden">
                <div
                    class="absolute w-full h-px bg-gradient-to-r from-transparent via-red-400/20 to-transparent animate-scan">
                </div>
            </div>
            <div class="relative px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono text-red-400 uppercase tracking-widest">Warning</span>
                            <span class="h-3 w-px bg-red-500/30"></span>
                            <span class="text-xs font-mono text-red-400">Panel</span>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Alertas Operativas</h1>
                        <p class="text-xs text-red-300/80 mt-0.5">Monitoreo y gestión de novedades del sistema</p>
                    </div>
                    @if($this->summaryItems())
                    @php $criticalCount = collect($this->summaryItems())->where('label', 'Críticas')->first(); @endphp
                    @if($criticalCount && $criticalCount['value'] > 0)
                    <div
                        class="flex items-center gap-3 bg-red-500/20 rounded-lg px-4 py-2.5 backdrop-blur-sm border border-red-500/30 animate-pulse">
                        <span class="relative flex h-3 w-3">
                            <span
                                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500"></span>
                        </span>
                        <span class="text-sm font-bold text-red-300">{{ $criticalCount['value'] }} alertas
                            críticas</span>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @php
            $summaryIcons = ['heroicon-m-exclamation-triangle', 'heroicon-m-flag', 'heroicon-m-check-circle',
            'heroicon-m-clock'];
            $summaryColors = [
            ['icon' => 'text-red-600', 'bg' => 'bg-red-100', 'border' => 'border-red-200'],
            ['icon' => 'text-amber-600', 'bg' => 'bg-amber-100', 'border' => 'border-amber-200'],
            ['icon' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'border' => 'border-emerald-200'],
            ['icon' => 'text-indigo-600', 'bg' => 'bg-indigo-100', 'border' => 'border-indigo-200'],
            ];
            @endphp

            @foreach ($this->summaryItems() as $index => $item)
            <div
                class="relative overflow-hidden rounded-xl border-2 bg-white p-4 shadow-sm hover:shadow-md transition-all duration-200 group {{ $summaryColors[$index]['border'] ?? 'border-slate-200' }}">
                <div class="relative">
                    <div class="flex items-center gap-2 mb-2">
                        <div
                            class="p-1.5 rounded-lg {{ $summaryColors[$index]['bg'] ?? 'bg-slate-100' }} {{ $summaryColors[$index]['icon'] ?? 'text-slate-600' }}">
                            <x-filament::icon icon="{{ $summaryIcons[$index] ?? 'heroicon-m-document-text' }}"
                                class="size-4" />
                        </div>
                        <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">{{ $item['label']
                            }}</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 tabular-nums font-mono">{{ $item['value'] }}</div>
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
                        <h2 class="text-sm font-semibold text-slate-800">Filtros de alertas</h2>
                        <p class="text-xs text-slate-500">Refina por severidad, estado y tipo</p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    <!-- Buscar -->
                    <div class="space-y-2 lg:col-span-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-magnifying-glass" class="size-4 text-slate-400" />
                            Buscar
                        </label>
                        <div class="relative">
                            <x-filament::icon icon="heroicon-m-magnifying-glass"
                                class="absolute left-3.5 top-1/2 -translate-y-1/2 size-5 text-slate-400" />
                            <input wire:model.live.debounce.300ms="search" type="search"
                                class="w-full rounded-lg border-slate-300 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="Título, mensaje o fuente..." />
                        </div>
                    </div>

                    <!-- Severidad -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-4 text-slate-400" />
                            Severidad
                        </label>
                        <select wire:model.live="severityFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="all">Todas</option>
                            <option value="critical">Crítica</option>
                            <option value="high">Alta</option>
                            <option value="medium">Media</option>
                            <option value="info">Informativa</option>
                        </select>
                    </div>

                    <!-- Estado -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-flag" class="size-4 text-slate-400" />
                            Estado
                        </label>
                        <select wire:model.live="statusFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="open">Abiertas</option>
                            <option value="acknowledged">Reconocidas</option>
                            <option value="resolved">Resueltas</option>
                            <option value="all">Todas</option>
                        </select>
                    </div>

                    <!-- Tipo -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-tag" class="size-4 text-slate-400" />
                            Tipo
                        </label>
                        <select wire:model.live="sourceFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="all">Todos</option>
                            @foreach ($this->sourceOptions() as $source)
                            <option value="{{ $source['value'] }}">{{ $source['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Fecha -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-4 text-slate-400" />
                            Fecha
                        </label>
                        <select wire:model.live="dateFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="all">Todas</option>
                            <option value="today">Hoy</option>
                            <option value="week">Últimos 7 días</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alerts Table -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <!-- Table Header -->
            <div
                class="hidden md:grid grid-cols-[6rem_minmax(0,1fr)_7rem_7rem_8rem] gap-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 px-5 py-3">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Severidad</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Alerta</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Estado</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Fecha</div>
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Acciones</div>
            </div>

            <!-- Table Body -->
            <div class="divide-y divide-slate-100">
                @forelse ($alerts as $alert)
                <div
                    class="group grid grid-cols-1 gap-3 px-5 py-4 md:grid-cols-[6rem_minmax(0,1fr)_7rem_7rem_8rem] md:items-center hover:bg-gradient-to-r hover:from-slate-50 hover:to-transparent transition-all duration-200
                        {{ $selectedAlert && $selectedAlert->id === $alert->id ? 'bg-indigo-50/50 border-l-2 border-l-indigo-500' : 'border-l-2 border-l-transparent' }}">

                    <!-- Severidad -->
                    <div>
                        @if ($alert->severity === \App\Enums\Alerts\AlertSeverity::Critical)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 ring-1 ring-red-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                            {{ $alert->severity->label() }}
                        </span>
                        @elseif (in_array($alert->severity, [\App\Enums\Alerts\AlertSeverity::High,
                        \App\Enums\Alerts\AlertSeverity::Warning], true))
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 ring-1 ring-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            {{ $alert->severity->label() }}
                        </span>
                        @elseif ($alert->severity === \App\Enums\Alerts\AlertSeverity::Medium)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-yellow-50 px-3 py-1.5 text-xs font-bold text-yellow-700 ring-1 ring-yellow-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-yellow-500"></span>
                            {{ $alert->severity->label() }}
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 ring-1 ring-indigo-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                            {{ $alert->severity->label() }}
                        </span>
                        @endif
                    </div>

                    <!-- Alerta -->
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-slate-900 truncate">{{ $alert->title }}</span>
                        </div>
                        <div class="mt-1 text-xs text-slate-500 truncate">{{ $alert->message ?? 'Sin mensaje' }}</div>
                        <div class="mt-1 text-xs font-mono text-slate-400">
                            {{ $alert->aircraft?->registration ?? ($alert->flight_id ? 'Vuelo #'.$alert->flight_id :
                            'Sin vínculo') }}
                        </div>
                    </div>

                    <!-- Estado -->
                    <div>
                        @if ($alert->status === \App\Enums\Alerts\AlertStatus::Open)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                            Abierta
                        </span>
                        @elseif ($alert->status === \App\Enums\Alerts\AlertStatus::Acknowledged)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                            Reconocida
                        </span>
                        @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                            Resuelta
                        </span>
                        @endif
                    </div>

                    <!-- Fecha -->
                    <div class="text-sm text-slate-500 font-mono">
                        <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Fecha:</span>
                        {{ $alert->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                    </div>

                    <!-- Acciones -->
                    <div class="flex flex-wrap gap-1.5 md:justify-end">
                        <button type="button" wire:click="selectAlert({{ $alert->id }})"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                            <x-filament::icon icon="heroicon-m-eye" class="size-3.5" />
                            Ver
                        </button>

                        @if ($alert->status === \App\Enums\Alerts\AlertStatus::Open)
                        <button type="button" wire:click="acknowledge({{ $alert->id }})"
                            class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-white px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50 transition-all shadow-sm">
                            <x-filament::icon icon="heroicon-m-hand-raised" class="size-3.5" />
                            Reconocer
                        </button>
                        @endif

                        @if ($alert->status !== \App\Enums\Alerts\AlertStatus::Resolved)
                        <button type="button" wire:click="resolve({{ $alert->id }})"
                            wire:confirm="¿Marcar esta alerta como resuelta?"
                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-600 shadow-sm shadow-emerald-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-check-circle" class="size-3.5" />
                            Resolver
                        </button>
                        @else
                        <button type="button" wire:click="reopen({{ $alert->id }})"
                            class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600 shadow-sm shadow-amber-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-arrow-path" class="size-3.5" />
                            Reabrir
                        </button>
                        @endif
                    </div>
                </div>
                @empty
                <div class="px-5 py-16 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-emerald-100 mb-5">
                        <x-filament::icon icon="heroicon-m-check-circle" class="size-10 text-emerald-500" />
                    </div>
                    <p class="text-base font-medium text-slate-600">No hay alertas activas</p>
                    <p class="mt-2 text-sm text-slate-400 max-w-md mx-auto">
                        Las alertas generadas por cierres y eventos del sistema aparecerán aquí.
                    </p>
                </div>
                @endforelse
            </div>
        </div>

        <!-- Alert Detail Panel -->
        @if ($selectedAlert)
        <div class="rounded-xl border-2 border-indigo-200 bg-white shadow-lg overflow-hidden">
            <div class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                        <x-filament::icon icon="heroicon-m-information-circle" class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Detalle de alerta</h2>
                        <p class="text-xs text-slate-500">Información completa y acciones disponibles</p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-3 mb-3">
                            <h3 class="text-lg font-bold text-slate-900">{{ $selectedAlert->title }}</h3>
                            @if ($selectedAlert->severity === \App\Enums\Alerts\AlertSeverity::Critical)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700 ring-1 ring-red-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                {{ $selectedAlert->severity->label() }}
                            </span>
                            @elseif (in_array($selectedAlert->severity, [\App\Enums\Alerts\AlertSeverity::High,
                            \App\Enums\Alerts\AlertSeverity::Warning], true))
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-200">
                                {{ $selectedAlert->severity->label() }}
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 ring-1 ring-indigo-200">
                                {{ $selectedAlert->severity->label() }}
                            </span>
                            @endif
                        </div>

                        <p class="text-sm text-slate-600 bg-slate-50 rounded-lg p-4 mb-4">
                            {{ $selectedAlert->message ?? 'Sin mensaje registrado.' }}
                        </p>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Estado</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedAlert->status->value
                                    }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Tipo</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedAlert->type ?? 'No
                                    definido' }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Aeronave</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900 font-mono">{{
                                    $selectedAlert->aircraft?->registration ?? 'Sin aeronave' }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Detectada</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900">{{
                                    $selectedAlert->detected_at?->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                    ?? 'Sin fecha' }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Reconocida por</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900">{{
                                    $selectedAlert->acknowledgedByUser?->name ?? 'Pendiente' }}</div>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <div class="text-xs text-slate-500 uppercase font-medium">Resuelta por</div>
                                <div class="mt-1 text-sm font-semibold text-slate-900">{{
                                    $selectedAlert->resolvedByUser?->name ?? 'Pendiente' }}</div>
                            </div>
                        </div>

                        @if ($selectedAlert->resolution_notes)
                        <div class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 p-4">
                            <div class="text-xs text-emerald-600 uppercase font-medium mb-1">Notas de resolución</div>
                            <p class="text-sm text-emerald-900">{{ $selectedAlert->resolution_notes }}</p>
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row lg:flex-col lg:w-48 flex-shrink-0">
                        @if ($url = $this->relatedUrl($selectedAlert))
                        <a href="{{ $url }}"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-rocket-launch" class="size-4" />
                            Abrir vuelo
                        </a>
                        @endif

                        @if ($selectedAlert->status !== \App\Enums\Alerts\AlertStatus::Resolved)
                        @if ($selectedAlert->status === \App\Enums\Alerts\AlertStatus::Open)
                        <button type="button" wire:click="acknowledge({{ $selectedAlert->id }})"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-amber-200 bg-white px-4 py-2.5 text-sm font-semibold text-amber-700 hover:bg-amber-50 transition-all">
                            <x-filament::icon icon="heroicon-m-hand-raised" class="size-4" />
                            Reconocer
                        </button>
                        @endif
                        <button type="button" wire:click="resolve({{ $selectedAlert->id }})"
                            wire:confirm="¿Marcar esta alerta como resuelta?"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-600 shadow-sm shadow-emerald-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-check-circle" class="size-4" />
                            Marcar resuelta
                        </button>
                        @else
                        <button type="button" wire:click="reopen({{ $selectedAlert->id }})"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-600 shadow-sm shadow-amber-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-arrow-path" class="size-4" />
                            Reabrir alerta
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif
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