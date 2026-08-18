<x-filament-panels::page>
    <div x-data="{
            storageKey: 'skyvip-flight-{{ $flight->id }}-active-tab',
            tab: sessionStorage.getItem('skyvip-flight-{{ $flight->id }}-active-tab') || 'resumen',
            setTab(value) {
                this.tab = value;
                sessionStorage.setItem(this.storageKey, value);
            },
            openTarget(href) {
                const target = (href || '').replace('#', '');
                const map = {
                    'flujo-vuelo': 'resumen',
                    'resumen-programacion': 'programacion',
                    'programacion-tripulacion': 'programacion',
                    'registrar-parametros': 'operacion',
                    'cierre-administrativo': 'operacion',
                    'refills-durante-vuelo': 'combustible',
                    'abastecimientos-combustible': 'combustible',
                    'checklist': 'checklist',
                    'costos-internos': 'costos'
                };

                this.setTab(map[target] || 'resumen');

                this.$nextTick(() => {
                    const element = document.getElementById(target);

                    if (element) {
                        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        }" x-init="if (window.location.hash) { openTarget(window.location.hash) }" class="space-y-4">
        <!-- Flight Cockpit Header -->
        <div
            class="relative overflow-hidden rounded-2xl border border-slate-800 bg-gradient-to-br from-slate-950 via-slate-900 to-cyan-950 shadow-sm">
            <!-- Radar Effect Background -->
            <div class="absolute inset-0 opacity-20">
                <div class="absolute inset-0"
                    style="background: radial-gradient(circle at 50% 50%, rgba(99, 102, 241, 0.3) 0%, transparent 70%);">
                </div>
                <div class="absolute inset-0"
                    style="background-image: repeating-linear-gradient(0deg, transparent, transparent 2px, rgba(255,255,255,0.03) 2px, rgba(255,255,255,0.03) 4px), repeating-linear-gradient(90deg, transparent, transparent 2px, rgba(255,255,255,0.03) 2px, rgba(255,255,255,0.03) 4px);">
                </div>
            </div>

            <!-- Scan Line Effect -->
            <div class="pointer-events-none absolute inset-0 hidden overflow-hidden sm:block">
                <div
                    class="absolute w-full h-px bg-gradient-to-r from-transparent via-indigo-400/20 to-transparent animate-scan">
                </div>
            </div>

            <div class="relative p-4 sm:p-5">
                <!-- Flight Number & Status -->
                <div class="mb-4 flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Operación de vuelo
                            </div>
                            <div class="h-4 w-px bg-indigo-500/30"></div>
                            <div class="text-xs font-mono text-indigo-400">#{{ $flight->id }}</div>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white sm:text-2xl">
                            {{ $flight->route?->name ?? 'Vuelo #' . $flight->id }}
                        </h1>
                    </div>

                    <!-- Flight Status Badge -->
                    <div class="flex items-center gap-3">
                        @php
                        $statusColors = [
                        'pending_assignment' => 'slate',
                        'scheduled' => 'sky',
                        'pre_flight' => 'amber',
                        'authorized' => 'indigo',
                        'in_flight' => 'indigo',
                        'landed' => 'amber',
                        'post_flight' => 'amber',
                        'operationally_closed' => 'emerald',
                        'closed' => 'emerald',
                        'cancelled' => 'red',
                        'rescheduled' => 'amber',
                        ];
                        $statusColor = $statusColors[$flight->status->value] ?? 'slate';
                        @endphp
                        <span
                            @class([ 'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wider border'
                            , 'bg-sky-500/10 text-sky-300 border-sky-500/30'=> $statusColor === 'sky',
                            'bg-amber-500/10 text-amber-300 border-amber-500/30' => $statusColor === 'amber',
                            'bg-indigo-500/10 text-indigo-300 border-indigo-500/30' => $statusColor === 'indigo',
                            'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' => $statusColor === 'emerald',
                            'bg-red-500/10 text-red-300 border-red-500/30' => $statusColor === 'red',
                            'bg-slate-500/10 text-slate-300 border-slate-500/30' => $statusColor === 'slate',
                            ])>
                            <span class="relative flex h-2.5 w-2.5">
                                <span @class([ 'animate-ping absolute inline-flex h-full w-full rounded-full opacity-75'
                                    , 'bg-sky-400'=> $statusColor === 'sky',
                                    'bg-amber-400' => $statusColor === 'amber',
                                    'bg-indigo-400' => $statusColor === 'indigo',
                                    'bg-emerald-400' => $statusColor === 'emerald',
                                    'bg-red-400' => $statusColor === 'red',
                                    'bg-slate-400' => $statusColor === 'slate',
                                    ])></span>
                                <span @class([ 'relative inline-flex rounded-full h-2.5 w-2.5' , 'bg-sky-400'=>
                                    $statusColor === 'sky',
                                    'bg-amber-400' => $statusColor === 'amber',
                                    'bg-indigo-400' => $statusColor === 'indigo',
                                    'bg-emerald-400' => $statusColor === 'emerald',
                                    'bg-red-400' => $statusColor === 'red',
                                    'bg-slate-400' => $statusColor === 'slate',
                                    ])></span>
                            </span>
                            {{ $flight->status->label() }}
                        </span>
                    </div>
                </div>

                <!-- Flight Instruments Panel -->
                <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase tracking-wider mb-1">Aeronave</div>
                        <div class="truncate font-mono text-base font-bold text-white">
                            {{ $flight->aircraft?->registration ?? 'N/A' }}
                        </div>
                        <div class="text-xs text-indigo-400 mt-1">{{ $flight->aircraft?->aircraftModel?->name }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase tracking-wider mb-1">Piloto al mando
                        </div>
                        <div class="truncate text-base font-bold text-white">
                            {{ $flight->pilot?->name ?? 'Unassigned' }}
                        </div>
                        <div class="text-xs text-indigo-400 mt-1">{{ $flight->customer?->name }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase tracking-wider mb-1">Tipo de vuelo</div>
                        <div class="truncate text-base font-bold text-white">
                            {{ $flight->flightType?->name ?? 'N/A' }}
                        </div>
                        <div class="text-xs text-indigo-400 mt-1">Pax: {{ $flight->passenger_count }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-xs font-mono text-indigo-300 uppercase tracking-wider mb-1">Programación</div>
                        <div class="font-mono text-base font-bold text-white">
                            {{ $this->formatFlightDateTime('scheduled_departure_at', 'H:i', '--:--') }}
                        </div>
                        <div class="text-xs text-indigo-400 mt-1">
                            {{ $this->formatFlightDateTime('scheduled_departure_at', 'd M Y', 'Pending') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Data Strip -->
            <div class="relative border-t border-indigo-500/20 bg-black/20 backdrop-blur-sm">
                <div class="grid grid-cols-2 divide-x divide-y divide-cyan-500/20 sm:grid-cols-4 sm:divide-y-0">
                    <div class="px-4 py-2.5">
                        <div class="text-xs font-mono text-indigo-400 uppercase">Origen</div>
                        <div class="text-sm font-bold text-white mt-1">
                            {{ $flight->route?->originAirport?->icao_code ?? '???' }}
                        </div>
                    </div>
                    <div class="px-4 py-2.5">
                        <div class="text-xs font-mono text-indigo-400 uppercase">Destino</div>
                        <div class="text-sm font-bold text-white mt-1">
                            {{ $flight->route?->destinationAirport?->icao_code ?? '???' }}
                        </div>
                    </div>
                    <div class="px-4 py-2.5">
                        <div class="text-xs font-mono text-indigo-400 uppercase">Tiempo Hobbs</div>
                        <div class="text-sm font-bold text-white mt-1 font-mono">
                            {{ $flight->parameters->hobbs_minutes ?? '--' }} min
                        </div>
                    </div>
                    <div class="px-4 py-2.5">
                        <div class="text-xs font-mono text-indigo-400 uppercase">Tiempo Flight</div>
                        <div class="text-sm font-bold text-white mt-1 font-mono">
                            {{ $flight->parameters->flight_minutes ?? '--' }} min
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <nav aria-label="Áreas del vuelo"
            class="sticky top-2 z-20 overflow-x-auto rounded-2xl border border-slate-200 bg-white/95 p-1.5 shadow-sm backdrop-blur dark:border-white/10 dark:bg-slate-900/95">
            <div class="flex min-w-max items-center gap-1">
                <button type="button" x-on:click="setTab('resumen')"
                    x-bind:aria-current="tab === 'resumen' ? 'page' : null"
                    x-bind:class="tab === 'resumen' ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-squares-2x2 class="h-4 w-4" />
                    Resumen
                </button>
                <button type="button" x-on:click="setTab('programacion')"
                    x-bind:aria-current="tab === 'programacion' ? 'page' : null"
                    x-bind:class="tab === 'programacion' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-calendar-days class="h-4 w-4" />
                    Programación
                </button>
                <button type="button" x-on:click="setTab('operacion')"
                    x-bind:aria-current="tab === 'operacion' ? 'page' : null"
                    x-bind:class="tab === 'operacion' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-chart-bar class="h-4 w-4" />
                    Operación
                </button>
                <button type="button" x-on:click="setTab('combustible')"
                    x-bind:aria-current="tab === 'combustible' ? 'page' : null"
                    x-bind:class="tab === 'combustible' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-beaker class="h-4 w-4" />
                    Combustible
                </button>
                <button type="button" x-on:click="setTab('checklist')"
                    x-bind:aria-current="tab === 'checklist' ? 'page' : null"
                    x-bind:class="tab === 'checklist' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-clipboard-document-list class="h-4 w-4" />
                    Checklist
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] dark:bg-white/10">{{
                        $this->completedChecklistsCount() }}/{{ $flight->checklists->count() }}</span>
                </button>
                @if (auth()->user()?->can(\App\Enums\Access\PermissionName::ViewInternalCosts->value))
                <button type="button" x-on:click="setTab('costos')"
                    x-bind:aria-current="tab === 'costos' ? 'page' : null"
                    x-bind:class="tab === 'costos' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                    <x-heroicon-m-banknotes class="h-4 w-4" />
                    Costos
                </button>
                @endif
            </div>
        </nav>

        @php
        $transitionSummary = $this->transitionSummary();
        $primaryActionLabel = $this->primaryActionLabel();
        $nextStatus = $transitionSummary['next'];
        $blockingRequirements = $this->actionableRequirements($transitionSummary['blocking']);
        $pendingRequirements = $this->actionableRequirements($transitionSummary['pending']);
        $nextRequirement = collect($blockingRequirements)->concat($pendingRequirements)->first();
        @endphp

        <aside
            class="sticky top-[4.65rem] z-10 overflow-hidden rounded-xl border border-cyan-200 bg-white/95 shadow-md backdrop-blur dark:border-cyan-500/30 dark:bg-slate-900/95"
            aria-label="Siguiente paso del vuelo">
            <div class="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between sm:px-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-300">
                        <x-heroicon-m-forward class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-cyan-700 dark:text-cyan-300">
                            Siguiente paso</p>
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                            @if ($primaryActionLabel !== null && $this->primaryActionReady())
                            {{ $primaryActionLabel }}
                            @elseif ($nextRequirement)
                            {{ $nextRequirement['message'] }}
                            @else
                            {{ $nextStatus?->label() ?? 'Operación sin acciones pendientes' }}
                            @endif
                        </p>
                    </div>
                </div>

                @if ($primaryActionLabel !== null && $this->primaryActionReady())
                <button type="button" wire:click="advanceFlight" wire:loading.attr="disabled"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-cyan-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-cyan-700 disabled:cursor-wait disabled:opacity-60">
                    <span wire:loading.remove wire:target="advanceFlight">{{ $primaryActionLabel }}</span>
                    <span wire:loading wire:target="advanceFlight">Procesando...</span>
                    <x-heroicon-m-arrow-right class="h-4 w-4" />
                </button>
                @elseif ($nextRequirement)
                <a href="{{ $nextRequirement['href'] }}"
                    x-on:click.prevent="openTarget($event.currentTarget.getAttribute('href'))"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-amber-600">
                    {{ $nextRequirement['label'] }}
                    <x-heroicon-m-arrow-right class="h-4 w-4" />
                </a>
                @endif
            </div>
        </aside>

        <section id="flujo-vuelo" x-cloak x-show="tab === 'resumen'" x-transition.opacity.duration.150ms
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm scroll-mt-24">
            <div class="border-b border-slate-100 bg-slate-50 px-6 py-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Flujo del vuelo</h2>
                        <p class="text-sm text-slate-500">
                            Siguiente etapa:
                            <span class="font-semibold text-slate-700">
                                {{ $nextStatus?->label() ?? 'Sin acciones pendientes' }}
                            </span>
                        </p>
                    </div>

                    @if ($primaryActionLabel !== null)
                    <button type="button" wire:click="advanceFlight" @disabled(! $this->primaryActionReady())
                        class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold
                        shadow-sm transition disabled:cursor-not-allowed disabled:opacity-50 {{
                        $this->primaryActionReady() ? 'bg-cyan-600 text-white hover:bg-cyan-700' : 'bg-slate-200
                        text-slate-500' }}">
                        <x-heroicon-m-arrow-right-circle class="h-5 w-5" />
                        {{ $primaryActionLabel }}
                    </button>
                    @endif

                    @if ($this->canCancelFlight())
                        <button type="button"
                            wire:click="cancelFlight"
                            wire:confirm="¿Cancelar este vuelo antes de gestionarlo? Se conservará su historial y no podrá continuar el flujo operativo."
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-5 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-100">
                            <x-heroicon-m-x-circle class="h-5 w-5" />
                            Cancelar vuelo
                        </button>
                    @endif
                </div>
            </div>

            <div class="p-4 sm:p-5">
                <div class="flex gap-2 overflow-x-auto pb-1">
                    @foreach ($this->workflowSteps() as $step)
                    <div @class([ 'min-w-[9rem] flex-1 rounded-xl border p-3'
                        , 'border-emerald-200 bg-emerald-50 text-emerald-800'=>
                        $step['state'] === 'complete',
                        'border-cyan-300 bg-cyan-50 text-cyan-900 ring-2 ring-cyan-100' => $step['state'] === 'current',
                        'border-slate-200 bg-white text-slate-600' => $step['state'] === 'pending',
                        ])>
                        <div class="flex items-center gap-2">
                            @if ($step['state'] === 'complete')
                            <x-heroicon-m-check-circle class="h-5 w-5 text-emerald-600" />
                            @elseif ($step['state'] === 'current')
                            <x-heroicon-m-play-circle class="h-5 w-5 text-cyan-600" />
                            @else
                            <x-heroicon-m-minus-circle class="h-5 w-5 text-slate-300" />
                            @endif
                            <span class="text-xs font-semibold leading-tight">{{ $step['label'] }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="mt-4 grid gap-3 lg:grid-cols-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5">
                        <div class="text-sm font-semibold text-emerald-800">Requisitos completos</div>
                        <ul class="mt-3 max-h-44 space-y-2 overflow-y-auto pr-1 text-sm text-emerald-700">
                            @forelse ($transitionSummary['complete'] as $message)
                            <li class="flex gap-2">
                                <x-heroicon-m-check class="mt-0.5 h-4 w-4 shrink-0" />{{ $message }}
                            </li>
                            @empty
                            <li>No hay requisitos completos para esta etapa.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5">
                        <div class="text-sm font-semibold text-amber-800">Requisitos pendientes</div>
                        <ul class="mt-3 max-h-44 space-y-2 overflow-y-auto pr-1 text-sm text-amber-700">
                            @forelse ($this->actionableRequirements($transitionSummary['pending']) as $requirement)
                            <li class="rounded-lg border border-amber-200 bg-white/60 p-3">
                                <div class="flex gap-2">
                                    <x-heroicon-m-clock class="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>{{ $requirement['message'] }}</span>
                                </div>
                                <a href="{{ $requirement['href'] }}"
                                    x-on:click.prevent="openTarget($event.currentTarget.getAttribute('href'))"
                                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-amber-800 hover:text-amber-950">
                                    <x-heroicon-m-arrow-down-circle class="h-4 w-4" />
                                    {{ $requirement['label'] }}
                                </a>
                            </li>
                            @empty
                            <li>Sin pendientes.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="rounded-xl border border-red-200 bg-red-50 p-3.5">
                        <div class="text-sm font-semibold text-red-800">Bloqueos</div>
                        <ul class="mt-3 max-h-44 space-y-2 overflow-y-auto pr-1 text-sm text-red-700">
                            @forelse ($this->actionableRequirements($transitionSummary['blocking']) as $requirement)
                            <li class="rounded-lg border border-red-200 bg-white/60 p-3">
                                <div class="flex gap-2">
                                    <x-heroicon-m-exclamation-triangle class="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>{{ $requirement['message'] }}</span>
                                </div>
                                <a href="{{ $requirement['href'] }}"
                                    x-on:click.prevent="openTarget($event.currentTarget.getAttribute('href'))"
                                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-red-800 hover:text-red-950">
                                    <x-heroicon-m-arrow-down-circle class="h-4 w-4" />
                                    {{ $requirement['label'] }}
                                </a>
                            </li>
                            @empty
                            <li>Sin bloqueos.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Content Grid -->
        <div x-cloak x-show="tab === 'resumen' || tab === 'programacion'" x-transition.opacity.duration.150ms
            class="grid gap-4 lg:grid-cols-2">
            <!-- Schedule & Route Panel -->
            <div id="resumen-programacion" x-show="tab === 'programacion'"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm scroll-mt-24 lg:col-span-2">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-sky-100 text-sky-600">
                            <x-heroicon-m-clock class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Programación del vuelo</h2>
                            <p class="text-sm text-slate-500">Programación y ruta del vuelo</p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Timeline Visualization -->
                    <div class="relative mb-6">
                        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gradient-to-b from-sky-400 to-purple-400">
                        </div>

                        <div class="space-y-6">
                            <div class="relative pl-10">
                                <div
                                    class="absolute left-0 w-8 h-8 rounded-full bg-sky-100 border-2 border-sky-400 flex items-center justify-center">
                                    <x-heroicon-m-arrow-up-circle class="h-5 w-5 text-sky-600" />
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">Salida Programada</div>
                                    <div class="text-2xl font-bold text-sky-600 font-mono mt-1">
                                        {{ $this->formatFlightDateTime('scheduled_departure_at', 'H:i', '--:--') }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $this->formatFlightDateTime('scheduled_departure_at', 'd/m/Y', 'Pendiente')
                                        }}
                                    </div>
                                    <div class="text-sm text-slate-600 mt-2">
                                        {{ $flight->route?->originAirport?->name ?? 'Origen pendiente' }}
                                    </div>
                                </div>
                            </div>

                            <div class="relative pl-10">
                                <div
                                    class="absolute left-0 w-8 h-8 rounded-full bg-purple-100 border-2 border-purple-400 flex items-center justify-center">
                                    <x-heroicon-m-arrow-down-circle class="h-5 w-5 text-purple-600" />
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-slate-900">Llegada Programada</div>
                                    <div class="text-2xl font-bold text-purple-600 font-mono mt-1">
                                        {{ $this->formatFlightDateTime('scheduled_arrival_at', 'H:i', '--:--') }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $this->formatFlightDateTime('scheduled_arrival_at', 'd/m/Y', 'Pendiente') }}
                                    </div>
                                    <div class="text-sm text-slate-600 mt-2">
                                        {{ $flight->route?->destinationAirport?->name ?? 'Destino pendiente' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <dl class="grid gap-3">
                        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50">
                            <dt class="text-sm text-slate-500">Ruta</dt>
                            <dd class="text-sm font-semibold text-slate-900">{{ $flight->route?->name ?? 'Sin ruta' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50">
                            <dt class="text-sm text-slate-500">Pasajeros</dt>
                            <dd class="text-sm font-semibold text-slate-900">{{ $flight->passenger_count }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Compact Crew Strip -->
            <div x-show="tab === 'resumen'"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-sm lg:col-span-2">
                <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                    <div class="flex shrink-0 items-center gap-2 lg:border-r lg:border-slate-200 lg:pr-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <x-heroicon-m-user-group class="h-4 w-4" />
                        </span>
                        <span class="text-xs font-bold uppercase tracking-wide text-slate-600">Tripulación</span>
                    </div>

                    <dl class="grid min-w-0 flex-1 gap-2 sm:grid-cols-3">
                        <div class="flex min-w-0 items-center gap-2 rounded-lg bg-amber-50 px-2.5 py-2">
                            <dt class="shrink-0 text-[10px] font-bold uppercase text-amber-700">Piloto</dt>
                            <dd class="truncate text-xs font-semibold text-slate-900">{{ $flight->pilot?->name ?? 'Sin
                                asignar' }}</dd>
                        </div>
                        <div class="flex min-w-0 items-center gap-2 rounded-lg bg-sky-50 px-2.5 py-2">
                            <dt class="shrink-0 text-[10px] font-bold uppercase text-sky-700">Instructor</dt>
                            <dd class="truncate text-xs font-semibold text-slate-900">{{ $flight->instructor?->name ??
                                'No aplica' }}</dd>
                        </div>
                        <div class="flex min-w-0 items-center gap-2 rounded-lg bg-emerald-50 px-2.5 py-2">
                            <dt class="shrink-0 text-[10px] font-bold uppercase text-emerald-700">Estudiante</dt>
                            <dd class="truncate text-xs font-semibold text-slate-900">{{ $flight->student?->name ?? 'No
                                aplica' }}</dd>
                        </div>
                    </dl>

                    @if ($flight->quote_id)
                    <span
                        class="shrink-0 rounded-lg bg-indigo-50 px-2.5 py-2 text-[11px] font-semibold text-indigo-700">
                        Cotización #{{ $flight->quote_id }}
                    </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Quote Section (if exists) -->
        @if ($flight->quote)
        <section x-cloak x-show="tab === 'resumen'" x-transition.opacity.duration.150ms
            class="overflow-hidden rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 to-white shadow-sm">
            <div class="border-b border-indigo-100 px-6 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-indigo-100 text-indigo-600">
                            <x-heroicon-m-document-text class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Cotización Convertida</h2>
                            <p class="text-sm text-slate-500">Datos heredados de la cotización original</p>
                        </div>
                    </div>
                    <a href="{{ \App\Filament\Pages\QuoteDetail::getUrl(['record' => $flight->quote->id], panel: 'admin', isAbsolute: false) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors duration-200">
                        <x-heroicon-m-arrow-top-right-on-square class="h-4 w-4" />
                        Ver Cotización #{{ $flight->quote->id }}
                    </a>
                </div>
            </div>

            <div class="p-6">
                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="p-4 rounded-xl bg-white border border-slate-200">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Cliente</dt>
                        <dd class="mt-2 text-base font-semibold text-slate-900 truncate">{{ $flight->customer?->name }}
                        </dd>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-slate-200">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Ruta</dt>
                        <dd class="mt-2 text-base font-semibold text-slate-900 truncate">{{ $flight->route?->name ??
                            'Sin ruta' }}</dd>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-slate-200">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Aeronave</dt>
                        <dd class="mt-2 text-base font-semibold text-slate-900">{{ $flight->aircraft?->registration }}
                        </dd>
                    </div>
                    <div class="p-4 rounded-xl bg-white border border-indigo-200 bg-indigo-50/50">
                        <dt class="text-xs font-medium text-indigo-600 uppercase tracking-wider">Total Cotizado</dt>
                        <dd class="mt-2 text-xl font-bold text-indigo-700 tabular-nums">
                            {{ $flight->quote->currency }} {{ number_format($flight->quote->total_amount, 2) }}
                        </dd>
                    </div>
                </dl>
            </div>
        </section>
        @endif

        <!-- Flight Management Form -->
        @if ($this->canManageFlightAssignment() || $this->canRescheduleFlight())
        <section id="programacion-tripulacion" x-cloak x-show="tab === 'programacion'"
            x-transition.opacity.duration.150ms
            class="rounded-2xl border border-cyan-200 bg-gradient-to-br from-cyan-50 to-white shadow-sm overflow-hidden scroll-mt-6">
            <div class="border-b border-cyan-100 px-6 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-cyan-100 text-cyan-600">
                            <x-heroicon-m-cog-6-tooth class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">{{ $this->canManageFlightAssignment() ? 'Gestión de Vuelo' : 'Reprogramar vuelo' }}</h2>
                            <p class="text-sm text-slate-500">{{ $this->canManageFlightAssignment() ? 'Aeronave heredada: '.$flight->aircraft?->registration : 'Modifica únicamente fecha y hora; se conserva la misma programación.' }}</p>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center rounded-full border border-cyan-200 bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">
                        {{ $flight->status->label() }}
                    </span>
                </div>
            </div>

                <div class="p-6">
                    @if ($this->canManageFlightAssignment())
                    <form wire:submit="manageFlight" class="grid gap-4 md:grid-cols-3">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-heroicon-m-calendar-days class="h-4 w-4 text-slate-400" />
                                Salida Programada
                            </label>
                            <input wire:model="manageScheduledDepartureAt" type="datetime-local" step="60" lang="es-EC"
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500" />
                            @error('manageScheduledDepartureAt') 
                                <p class="text-sm text-red-500 flex items-center gap-1"><x-heroicon-m-exclamation-circle class="h-4 w-4" />{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-heroicon-m-calendar-days class="h-4 w-4 text-slate-400" />
                                Llegada Programada
                            </label>
                            <input wire:model="manageScheduledArrivalAt" type="datetime-local" step="60" lang="es-EC"
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500" />
                            @error('manageScheduledArrivalAt') 
                                <p class="text-sm text-red-500 flex items-center gap-1"><x-heroicon-m-exclamation-circle class="h-4 w-4" />{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div class="space-y-2 md:col-span-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                <x-heroicon-m-users class="h-4 w-4 text-slate-400" />
                                Manifiesto heredado ({{ $flight->passengers->count() }} pasajeros)
                            </div>
                            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-slate-50">
                                <table class="min-w-full text-sm">
                                    <thead class="border-b border-slate-200 text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-2">Documento</th><th class="px-3 py-2">Número</th><th class="px-3 py-2">Nombres</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($flight->passengers as $passenger)
                                            <tr><td class="px-3 py-2">{{ $passenger->document_type->label() }}</td><td class="px-3 py-2 font-medium">{{ $passenger->document_number }}</td><td class="px-3 py-2">{{ $passenger->names }}</td></tr>
                                        @empty
                                            <tr><td colspan="3" class="px-3 py-3 text-slate-500">El vuelo aún no tiene un manifiesto heredado.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700">Piloto</label>
                            <select wire:model="managePilotId" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500">
                                <option value="">Pendiente</option>
                                @foreach ($this->pilotOptions() as $pilot)
                                    <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                                @endforeach
                            </select>
                            @error('managePilotId') 
                                <p class="text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700">Instructor</label>
                            <select wire:model="manageInstructorId" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500">
                                <option value="">No aplica</option>
                                @foreach ($this->pilotOptions() as $pilot)
                                    <option value="{{ $pilot->id }}">{{ $pilot->name }}</option>
                                @endforeach
                            </select>
                            @error('manageInstructorId') 
                                <p class="text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div class="space-y-2 md:col-span-3">
                            <label class="text-sm font-medium text-slate-700">Notas de Despacho</label>
                            <input wire:model="manageDispatchNotes" 
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500" 
                                placeholder="Notas adicionales para el despacho..." />
                            @error('manageDispatchNotes') 
                                <p class="text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div class="md:col-span-3">
                            <button type="submit" wire:loading.attr="disabled" 
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 hover:shadow-xl hover:from-cyan-600 hover:to-blue-700 transition-all duration-200 disabled:opacity-60">
                                <x-heroicon-m-check-circle class="h-5 w-5" />
                                <span wire:loading.remove>Guardar Gestión</span>
                                <span wire:loading>Guardando...</span>
                            </button>
                        </div>
                    </form>
                    @else
                    <form wire:submit="rescheduleFlight" class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-heroicon-m-calendar-days class="h-4 w-4 text-slate-400" />
                                Nueva salida programada
                            </label>
                            <input wire:model="rescheduleScheduledDepartureAt" type="datetime-local" step="60" lang="es-EC"
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500" />
                            @error('rescheduleScheduledDepartureAt')
                                <p class="text-sm text-red-500 flex items-center gap-1"><x-heroicon-m-exclamation-circle class="h-4 w-4" />{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                <x-heroicon-m-calendar-days class="h-4 w-4 text-slate-400" />
                                Nueva llegada programada
                            </label>
                            <input wire:model="rescheduleScheduledArrivalAt" type="datetime-local" step="60" lang="es-EC"
                                class="w-full rounded-lg border-slate-300 shadow-sm focus:border-cyan-500 focus:ring-cyan-500" />
                            @error('rescheduleScheduledArrivalAt')
                                <p class="text-sm text-red-500 flex items-center gap-1"><x-heroicon-m-exclamation-circle class="h-4 w-4" />{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-cyan-500/25 hover:shadow-xl hover:from-cyan-600 hover:to-blue-700 transition-all duration-200 disabled:opacity-60">
                                <x-heroicon-m-calendar-days class="h-5 w-5" />
                                <span wire:loading.remove>Guardar reprogramación</span>
                                <span wire:loading>Guardando...</span>
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
            </section>
        @endif

        <!-- Parameters & History Section -->
        <div class="grid gap-4 lg:grid-cols-2">
            <!-- Flight Parameters -->
            <div id="registrar-parametros" x-cloak x-show="tab === 'operacion'" x-transition.opacity.duration.150ms
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm scroll-mt-24 lg:col-span-2">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-emerald-100 text-emerald-600">
                            <x-heroicon-m-chart-bar class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Parámetros del vuelo</h2>
                            <p class="text-sm text-slate-500">{{ $this->parameterFormDescription() }}</p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    @if ($flight->parameters)
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Hobbs Start/End</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->hobbs_start }} / {{
                                $flight->parameters->hobbs_end }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Hobbs Minutes</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->hobbs_minutes ??
                                'Pendiente' }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Flight Start/End</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->flight_start }} / {{
                                $flight->parameters->flight_end }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Flight Minutes</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->flight_minutes ??
                                'Pendiente' }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Fuel Before/After</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->fuel_before }} / {{
                                $flight->parameters->fuel_after }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs font-mono text-slate-500 uppercase">Fuel Consumed</div>
                            <div class="mt-1 font-bold text-slate-900">{{ $flight->parameters->fuel_consumed ??
                                'Pendiente' }}</div>
                        </div>
                    </div>
                    @else
                    <div class="text-center py-8">
                        <x-heroicon-m-chart-bar class="h-12 w-12 text-slate-300 mx-auto" />
                        <p class="mt-3 text-sm text-slate-500">Parámetros pendientes de registro</p>
                    </div>
                    @endif

                    @if ($this->canRecordParameters())
                    <div class="mt-6 pt-6 border-t border-slate-200">
                        <h3 class="text-sm font-semibold text-slate-900">{{ $this->parameterFormTitle() }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $this->parameterFormDescription() }}</p>

                        @if ($this->showInitialParameterFields() || $this->showFinalParameterFields())
                        <form wire:submit="recordParameters" class="mt-4 grid gap-3 sm:grid-cols-2">
                            @if ($this->showInitialParameterFields())
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Salida Real</label>
                                <input wire:model="actualDepartureAt" type="datetime-local" step="60" lang="es-EC"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('actualDepartureAt') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Hobbs Inicial</label>
                                <input wire:model="hobbsStart" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('hobbsStart') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Flight Inicial</label>
                                <input wire:model="flightStart" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('flightStart') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Combustible Antes</label>
                                <input wire:model="fuelBefore" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('fuelBefore') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            @endif

                            @if ($this->showFinalParameterFields())
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Llegada Real</label>
                                <input wire:model="actualArrivalAt" type="datetime-local" step="60" lang="es-EC"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('actualArrivalAt') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Hobbs Final</label>
                                <input wire:model="hobbsEnd" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('hobbsEnd') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Flight Final</label>
                                <input wire:model="flightEnd" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('flightEnd') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-cyan-800">Combustible Después</label>
                                <input wire:model="fuelAfter" inputmode="decimal"
                                    class="{{ $this->parameterFieldClass() }}" />
                                @error('fuelAfter') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2 sm:col-span-2">
                                <label class="text-xs font-semibold text-cyan-800">Novedades</label>
                                <input wire:model="parameterNotes" class="{{ $this->parameterFieldClass() }}" />
                                @error('parameterNotes') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <label class="flex items-center gap-2 text-xs font-medium text-cyan-800 sm:col-span-2">
                                <input type="checkbox" wire:model="noIncidentsDeclared"
                                    class="rounded border-cyan-300 text-cyan-600" />
                                No existieron novedades durante este tramo.
                            </label>
                            @endif

                            <div class="sm:col-span-2">
                                <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl border-2 border-emerald-500 bg-white px-6 py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 transition-all duration-200">
                                    <x-heroicon-m-clipboard-document-check class="h-5 w-5" />
                                    {{ $this->parameterSubmitLabel() }}
                                </button>
                            </div>
                        </form>
                        @else
                        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                            El formulario se mostrará cuando corresponda registrar salida real o aterrizaje.
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>

            <section id="refills-durante-vuelo" x-cloak x-show="tab === 'combustible'"
                x-transition.opacity.duration.150ms
                class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden scroll-mt-6">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <h2 class="text-lg font-semibold text-slate-900">Refills durante el vuelo</h2>
                    <p class="text-sm text-slate-500">Cargas realizadas durante el itinerario; afectan el consumo y los
                        costos del tramo.</p>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="pb-3">Fecha y hora</th>
                                    <th class="pb-3">Ubicación</th>
                                    <th class="pb-3 text-right">Galones</th>
                                    <th class="pb-3 text-right">Total</th>
                                    <th class="pb-3">Comprobante</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($flight->inFlightRefills as $refill)
                                <tr>
                                    <td class="py-3">{{
                                        $refill->occurred_at?->timezone('America/Guayaquil')->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3">{{ $refill->location?->name }}</td>
                                    <td class="py-3 text-right">{{ $refill->quantity }}</td>
                                    <td class="py-3 text-right">{{ $refill->total_cost }}</td>
                                    <td class="py-3">{{ $refill->reference_number ?: '—' }}</td>
                                    <td class="py-3 text-right">
                                        @can('update', $refill)
                                        <button wire:click="editInFlightRefill({{ $refill->id }})"
                                            class="font-medium text-cyan-700">Editar</button>
                                        @endcan
                                        @can('delete', $refill)
                                        <button wire:click="deleteInFlightRefill({{ $refill->id }})"
                                            wire:confirm="¿Eliminar este refill?"
                                            class="ml-2 font-medium text-red-700">Eliminar</button>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-5 text-center text-slate-500">No se registraron refills
                                        durante el itinerario.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($this->canRecordFuelSupply())
                    <form wire:submit="saveInFlightRefill"
                        class="mt-6 grid gap-4 rounded-xl border border-cyan-100 bg-cyan-50/50 p-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div><label class="text-xs font-semibold text-cyan-900">Ubicación</label><select
                                wire:model="refillLocationId"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm">
                                <option value="">Seleccione</option>
                                @foreach ($this->fuelLocationOptions() as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>@error('refillLocationId')<p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror</div>
                        <div><label class="text-xs font-semibold text-cyan-900">Fecha y hora</label><input
                                type="datetime-local" step="60" lang="es-EC" wire:model="refillOccurredAt"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('refillOccurredAt')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div><label class="text-xs font-semibold text-cyan-900">Galones</label><input
                                wire:model="refillGallons" inputmode="decimal"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('refillGallons')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div><label class="text-xs font-semibold text-cyan-900">Costo por galón</label><input
                                wire:model="refillUnitCost" inputmode="decimal"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('refillUnitCost')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div><label class="text-xs font-semibold text-cyan-900">Comprobante</label><input
                                wire:model="refillReferenceNumber"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" /></div>
                        <div><label class="text-xs font-semibold text-cyan-900">Observación</label><input
                                wire:model="refillNotes"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" /></div>
                        <div class="lg:col-span-3"><button type="submit"
                                class="rounded-lg bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-cyan-700">{{
                                $refillId ? 'Actualizar refill' : 'Agregar refill' }}</button></div>
                    </form>
                    @endif
                </div>
            </section>

            <section id="abastecimientos-combustible" x-cloak x-show="tab === 'combustible'"
                x-transition.opacity.duration.150ms
                class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden scroll-mt-6">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="rounded-xl bg-cyan-100 p-2 text-cyan-700">
                            <x-heroicon-m-beaker class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Abastecimiento posterior</h2>
                            <p class="text-sm text-slate-500">Registre el abastecimiento de combustible, incluso cuando
                                la cantidad sea 0.</p>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <div class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                        Aeronave: <span class="font-semibold">{{ $flight->aircraft?->registration }}</span>
                        <span class="mx-2 text-slate-300">•</span> Vuelo #{{ $flight->id }}
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead
                                class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="pb-3">Fecha</th>
                                    <th class="pb-3">Ubicación</th>
                                    <th class="pb-3 text-right">Galones</th>
                                    <th class="pb-3 text-right">USD/gal</th>
                                    <th class="pb-3 text-right">Total USD</th>
                                    <th class="pb-3">Observación</th>
                                    <th class="pb-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($flight->fuelSupplies as $supply)
                                <tr>
                                    <td class="py-3">{{ $supply->movement_date?->format('d/m/Y') }}</td>
                                    <td class="py-3">{{ $supply->location?->name }}</td>
                                    <td class="py-3 text-right">{{ $supply->quantity }}</td>
                                    <td class="py-3 text-right">{{ $supply->unit_cost }}</td>
                                    <td class="py-3 text-right font-medium">{{ $supply->total_cost }}</td>
                                    <td class="py-3 text-slate-500">{{ $supply->notes ?: '—' }}</td>
                                    <td class="py-3 text-right">@can('update', $supply)<button
                                            wire:click="editFuelSupply({{ $supply->id }})"
                                            class="font-medium text-cyan-700 hover:text-cyan-900">Editar</button>@endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="py-5 text-center text-slate-500">Aún no hay declaraciones de
                                        abastecimiento.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($this->canRecordFuelSupply())
                    <form wire:submit="saveFuelSupply"
                        class="mt-6 grid gap-4 rounded-xl border border-cyan-100 bg-cyan-50/50 p-5 sm:grid-cols-2 lg:grid-cols-5">
                        <div class="lg:col-span-2"><label
                                class="text-xs font-semibold text-cyan-900">Ubicación</label><select
                                wire:model="supplyLocationId"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm">
                                <option value="">Seleccione</option>
                                @foreach ($this->fuelLocationOptions() as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>@error('supplyLocationId')<p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror</div>
                        <div><label class="text-xs font-semibold text-cyan-900">Fecha</label><input type="date"
                                wire:model="supplyMovementDate"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('supplyMovementDate')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div><label class="text-xs font-semibold text-cyan-900">Galones</label><input
                                wire:model="supplyGallons" inputmode="decimal"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('supplyGallons')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div><label class="text-xs font-semibold text-cyan-900">Costo por galón</label><input
                                wire:model="supplyUnitCost" inputmode="decimal"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" />@error('supplyUnitCost')
                            <p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4"><label
                                class="text-xs font-semibold text-cyan-900">Observación</label><input
                                wire:model="supplyNotes"
                                class="mt-1 w-full rounded-lg border-cyan-300 bg-white text-sm" /></div>
                        <div class="flex items-end"><button type="submit"
                                class="w-full rounded-lg bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-cyan-700">{{
                                $supplyId ? 'Actualizar' : 'Agregar abastecimiento' }}</button></div>
                    </form>
                    @endif
                </div>
            </section>

            <!-- History Panel -->
            <div x-cloak x-show="tab === 'resumen'" x-transition.opacity.duration.150ms
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-purple-100 text-purple-600">
                            <x-heroicon-m-clock class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Historial de Estado</h2>
                            <p class="text-sm text-slate-500">{{ $flight->statusHistory->count() }} cambios registrados
                            </p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    @if ($flight->statusHistory->count() > 0)
                    <div class="relative">
                        <div
                            class="absolute left-4 top-0 bottom-0 w-0.5 bg-gradient-to-b from-purple-400 to-indigo-400">
                        </div>
                        <div class="space-y-4">
                            @foreach ($flight->statusHistory->take(5) as $history)
                            <div class="relative pl-10">
                                <div
                                    class="absolute left-0 w-8 h-8 rounded-full bg-purple-100 border-2 border-purple-400 flex items-center justify-center">
                                    <x-heroicon-m-arrow-path class="h-4 w-4 text-purple-600" />
                                </div>
                                <div class="text-sm font-semibold text-slate-900">{{ $history->to_status?->label() ??
                                    'Estado registrado' }}</div>
                                <div class="text-xs text-slate-500 mt-1">{{ $history->created_at->diffForHumans() }}
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @else
                    <div class="text-center py-8">
                        <x-heroicon-m-clock class="h-12 w-12 text-slate-300 mx-auto" />
                        <p class="mt-3 text-sm text-slate-500">Sin historial disponible</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Flight Closure Section -->
        <section id="cierre-administrativo" x-cloak x-show="tab === 'operacion'" x-transition.opacity.duration.150ms
            class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden scroll-mt-6">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-red-100 text-red-600">
                        <x-heroicon-m-lock-closed class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Cierre del vuelo</h2>
                        <p class="text-sm text-slate-500">Cierre operacional y administrativo</p>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 flex-1">
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Parámetros</div>
                            <div @class([ 'mt-1 text-sm font-bold' , 'text-emerald-600'=>
                                $this->calculatedParametersReady(),
                                'text-amber-600' => !$this->calculatedParametersReady(),
                                ])>
                                {{ $this->calculatedParametersReady() ? 'Calculados ✓' : 'Pendientes' }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Checklist</div>
                            <div class="mt-1 text-sm font-bold text-slate-900">
                                {{ $this->completedChecklistsCount() }}/{{ $flight->checklists->count() }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Bloqueos</div>
                            <div @class([ 'mt-1 text-sm font-bold' , 'text-red-600'=> $this->blockedChecklistsCount() >
                                0,
                                'text-emerald-600' => $this->blockedChecklistsCount() === 0,
                                ])>
                                {{ $this->blockedChecklistsCount() }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Cierre Operacional</div>
                            <div class="mt-1 text-sm font-bold text-slate-900">
                                {{ $this->formatFlightDateTime('operationally_closed_at', 'd/m/Y H:i', 'Pendiente') }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Cierre Admin</div>
                            <div class="mt-1 text-sm font-bold text-slate-900">
                                {{ $this->formatFlightDateTime('administratively_closed_at', 'd/m/Y H:i', 'Pendiente')
                                }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50">
                            <div class="text-xs font-medium text-slate-500 uppercase">Eventos</div>
                            <div class="mt-1 text-sm font-bold text-slate-900">{{ $flight->statusHistory->count() }}
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                        Usa la acción principal del flujo para avanzar al cierre que corresponda.
                    </div>
                </div>
            </div>
        </section>

        <!-- Checklist Section -->
        <section id="checklist" x-cloak x-show="tab === 'checklist'" x-transition.opacity.duration.150ms
            class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden scroll-mt-6">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-orange-100 text-orange-600">
                        <x-heroicon-m-clipboard-document-list class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Listas de verificación</h2>
                        <p class="text-sm text-slate-500">{{ $flight->checklists->count() }} checklists registrados</p>
                    </div>
                </div>
            </div>

            <div class="max-h-[calc(100vh-16rem)] divide-y divide-slate-200 overflow-y-auto">
                @forelse ($flight->checklists as $checklist)
                @php
                $completedItems = $this->completedItemsCount($checklist);
                $totalItems = $checklist->items->count();
                $canReceiveActions = $this->checklistCanReceiveActions($checklist);
                $progressPercentage = $totalItems > 0 ? ($completedItems / $totalItems) * 100 : 0;
                @endphp

                <div class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-semibold text-slate-900">{{ $checklist->name_snapshot }}</h3>
                                <span @class([ 'rounded-full px-3 py-1 text-xs font-semibold'
                                    , 'bg-emerald-100 text-emerald-700'=> $checklist->status ===
                                    \App\Enums\Checklists\ChecklistStatus::Completed,
                                    'bg-amber-100 text-amber-700' => $checklist->status ===
                                    \App\Enums\Checklists\ChecklistStatus::InProgress,
                                    'bg-slate-100 text-slate-700' => $checklist->status ===
                                    \App\Enums\Checklists\ChecklistStatus::Pending,
                                    ])>
                                    {{ $checklist->status->value }}
                                </span>
                            </div>
                            <div class="flex gap-4 mt-2 text-xs text-slate-500">
                                <span>Fase: {{ $checklist->phase_snapshot }}</span>
                                <span>v{{ $checklist->version_snapshot }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <!-- Progress Bar -->
                            <div class="flex items-center gap-2">
                                <div class="w-32 h-2 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-cyan-500 to-emerald-500 rounded-full transition-all duration-500"
                                        style="width: {{ $progressPercentage }}%"></div>
                                </div>
                                <span class="text-xs font-bold text-slate-600">{{ $completedItems }}/{{ $totalItems
                                    }}</span>
                            </div>

                            @if ($this->canExecuteChecklist($checklist) && $checklist->status ===
                            \App\Enums\Checklists\ChecklistStatus::Pending)
                            <button type="button" wire:click="startChecklist({{ $checklist->id }})"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-4 py-2 text-sm font-semibold text-white hover:from-cyan-600 hover:to-blue-700 transition-all duration-200">
                                <x-heroicon-m-play class="h-4 w-4" />
                                Iniciar
                            </button>
                            @endif
                        </div>
                    </div>

                    <!-- Checklist Items -->
                    <div class="space-y-2">
                        @foreach ($checklist->items as $item)
                        <div wire:key="flight-checklist-item-{{ $item->id }}"
                            @class([ 'rounded-xl border p-4 transition-all duration-200'
                            , 'border-emerald-200 bg-emerald-50/50'=> $item->status ===
                            \App\Enums\Checklists\ChecklistStatus::Completed,
                            'border-red-200 bg-red-50/50' => $item->status ===
                            \App\Enums\Checklists\ChecklistStatus::Blocked,
                            'border-slate-200 bg-white hover:border-slate-300' => !in_array($item->status,
                            [\App\Enums\Checklists\ChecklistStatus::Completed,
                            \App\Enums\Checklists\ChecklistStatus::Blocked]),
                            ])>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-semibold text-slate-900">{{ $item->label_snapshot
                                            }}</span>
                                        <span @class([ 'rounded-full px-2 py-0.5 text-xs font-semibold'
                                            , 'bg-emerald-100 text-emerald-700'=> $item->status ===
                                            \App\Enums\Checklists\ChecklistStatus::Completed,
                                            'bg-red-100 text-red-700' => $item->status ===
                                            \App\Enums\Checklists\ChecklistStatus::Blocked,
                                            'bg-slate-100 text-slate-600' => !in_array($item->status,
                                            [\App\Enums\Checklists\ChecklistStatus::Completed,
                                            \App\Enums\Checklists\ChecklistStatus::Blocked]),
                                            ])>
                                            {{ $item->status->value }}
                                        </span>
                                        @if ($item->is_critical_snapshot)
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-700">
                                            <x-heroicon-m-exclamation-triangle class="h-3 w-3" />
                                            Crítico
                                        </span>
                                        @endif
                                    </div>
                                    @if ($item->section_snapshot || $item->description_snapshot)
                                    <div class="mt-2 text-xs text-slate-600 space-y-1">
                                        @if ($item->section_snapshot)
                                        <div class="font-medium text-slate-500">{{ $item->section_snapshot }}</div>
                                        @endif
                                        @if ($item->description_snapshot)
                                        <div>{{ $item->description_snapshot }}</div>
                                        @endif
                                    </div>
                                    @endif
                                </div>

                                @if ($canReceiveActions && !in_array($item->status,
                                [\App\Enums\Checklists\ChecklistStatus::Completed,
                                \App\Enums\Checklists\ChecklistStatus::Blocked], true))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="completeChecklistItem({{ $item->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-600 transition-colors duration-200">
                                        <x-heroicon-m-check class="h-4 w-4" />
                                        Completar
                                    </button>
                                    @if ($item->is_critical_snapshot)
                                    <button type="button" wire:click="blockChecklistItem({{ $item->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border-2 border-red-300 bg-white px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors duration-200">
                                        <x-heroicon-m-x-mark class="h-4 w-4" />
                                        Bloquear
                                    </button>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @empty
                <div class="p-12 text-center">
                    <x-heroicon-m-clipboard-document-list class="h-16 w-16 text-slate-300 mx-auto" />
                    <p class="mt-4 text-sm font-medium text-slate-500">No hay checklists registrados para este vuelo</p>
                </div>
                @endforelse
            </div>
        </section>

        @if (auth()->user()?->can(\App\Enums\Access\PermissionName::ViewInternalCosts->value))
        @php($costSheet = $this->costSheet())
        <section id="costos-internos" x-cloak x-show="tab === 'costos'" x-transition.opacity.duration.150ms
            class="rounded-2xl border border-slate-200 bg-white shadow-sm scroll-mt-24">
            <div
                class="flex flex-col gap-2 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Hoja interna de costeo</h2>
                    <p class="text-sm text-slate-500">Uso interno. El costo estándar por hora incluye combustible; los
                        refills externos se suman una sola vez.</p>
                </div><span @class(['inline-flex w-fit rounded-full px-3 py-1 text-xs
                    font-semibold', 'bg-red-100 text-red-700'=> $costSheet['is_over_estimate'], 'bg-emerald-100
                    text-emerald-700' => ! $costSheet['is_over_estimate']])>{{ $costSheet['is_over_estimate'] ? 'Sobre
                    estimado' : 'En o bajo estimado' }}</span>
            </div>
            <dl class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Costo estándar / Flight h</dt>
                    <dd class="mt-1 text-lg font-semibold text-slate-900">{{ $costSheet['hourly_cost'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Costo estimado</dt>
                    <dd class="mt-1 text-lg font-semibold text-slate-900">{{ $costSheet['estimated_cost'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Costo real</dt>
                    <dd class="mt-1 text-lg font-semibold text-slate-900">{{ $costSheet['real_cost'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Desviación</dt>
                    <dd
                        class="mt-1 text-lg font-semibold {{ $costSheet['is_over_estimate'] ? 'text-red-700' : 'text-emerald-700' }}">
                        {{ $costSheet['deviation_amount'] }}{{ $costSheet['deviation_percentage'] !== null ? ' ·
                        '.$costSheet['deviation_percentage'].'%' : '' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Adicionales estimados</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $costSheet['estimated_additional_cost'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Adicionales reales</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $costSheet['real_additional_cost'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Ingreso cobrado</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $costSheet['collected_amount'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-slate-500">Margen operativo</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $costSheet['operating_margin'] }}</dd>
                </div>
            </dl>
            @can('update', $flight)
            <div class="grid gap-5 border-t border-slate-100 p-6 lg:grid-cols-2">
                <form wire:submit="saveWaitingTime" class="rounded-xl bg-slate-50 p-4">
                    <h3 class="font-semibold text-slate-900">Registrar espera del tramo</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2"><input type="datetime-local" step="60" lang="es-EC"
                            wire:model="waitingStartedAt" class="rounded-lg border-slate-300 text-sm"><input
                            type="datetime-local" step="60" lang="es-EC" wire:model="waitingEndedAt"
                            class="rounded-lg border-slate-300 text-sm"><input wire:model="waitingNotes"
                            placeholder="Observación" class="rounded-lg border-slate-300 text-sm sm:col-span-2"><button
                            class="rounded-lg bg-cyan-600 px-3 py-2 text-sm font-semibold text-white sm:col-span-2">Guardar
                            espera</button></div>
                </form>
                <form wire:submit="saveOperationalExpense" class="rounded-xl bg-slate-50 p-4">
                    <h3 class="font-semibold text-slate-900">Tasa o gasto variable</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2"><select wire:model="expenseCategory"
                            class="rounded-lg border-slate-300 text-sm">
                            <option value="per_diem">Viático</option>
                            <option value="miscellaneous">Varios</option>
                            <option value="airport_fee">Tasa aeroportuaria</option>
                            <option value="waiting">Espera</option>
                            <option value="other">Otro</option>
                        </select><select wire:model="expenseAirportId" class="rounded-lg border-slate-300 text-sm">
                            <option value="">Aeropuerto / ubicación</option>
                            @foreach ($this->airports() as $airport)
                            <option value="{{ $airport->id }}">{{ $airport->name }}</option>
                            @endforeach
                        </select><input wire:model="expenseDescription" placeholder="Descripción"
                            class="rounded-lg border-slate-300 text-sm"><input type="date" wire:model="expenseDate"
                            class="rounded-lg border-slate-300 text-sm"><input wire:model="expenseQuantity"
                            placeholder="Cantidad" class="rounded-lg border-slate-300 text-sm"><input
                            wire:model="expenseUnitAmount" placeholder="Valor unitario"
                            class="rounded-lg border-slate-300 text-sm"><label
                            class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="expenseBillable">
                            Cobrable</label><label class="flex items-center gap-2 text-sm"><input type="checkbox"
                                wire:model="expenseInternal"> Costo interno</label><label
                            class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="expenseIncluded">
                            Incluida</label><label class="flex items-center gap-2 text-sm"><input type="checkbox"
                                wire:model="expenseTaxable"> IVA</label><input wire:model="expenseReference"
                            placeholder="Comprobante / referencia"
                            class="rounded-lg border-slate-300 text-sm sm:col-span-2"><button
                            class="rounded-lg bg-cyan-600 px-3 py-2 text-sm font-semibold text-white sm:col-span-2">Guardar
                            gasto</button></div>
                </form>
            </div>
            @endcan
        </section>
        @endif

    </div>

    <!-- Custom Styles -->
    <style>
        [x-cloak] {
            display: none !important;
        }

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