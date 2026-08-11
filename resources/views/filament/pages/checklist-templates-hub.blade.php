<x-filament-panels::page>
    <div class="space-y-4">
        {{-- Pase principal --}}
        <section class="relative overflow-hidden rounded-2xl border border-slate-800 bg-slate-950 shadow-lg">
            <div class="absolute inset-0 opacity-[0.08]"
                style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;">
            </div>

            <div class="relative grid lg:grid-cols-[minmax(0,1fr)_280px]">
                <div class="px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div
                                class="flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-[0.22em] text-cyan-300">
                                <span>SKY VIP</span>
                                <span class="h-1 w-1 rounded-full bg-cyan-400"></span>
                                <span>Operaciones</span>
                                <span class="h-1 w-1 rounded-full bg-cyan-400"></span>
                                <span>Plantillas</span>
                            </div>

                            <div class="mt-2 flex items-center gap-3">
                                <div
                                    class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-400/10 text-cyan-300 ring-1 ring-cyan-300/20 sm:flex">
                                    <x-heroicon-o-clipboard-document-check class="h-5 w-5" />
                                </div>

                                <div class="min-w-0">
                                    <h1 class="truncate text-xl font-black tracking-tight text-white sm:text-2xl">
                                        Plantillas operacionales
                                    </h1>
                                    <p class="mt-0.5 text-xs text-slate-400 sm:text-sm">
                                        Checklists configurables por etapa, aeronave y tipo de vuelo.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <x-filament::button type="button" wire:click="openCreateForm" wire:loading.attr="disabled"
                            wire:target="openCreateForm" icon="heroicon-o-plus"
                            class="shrink-0 !bg-cyan-500 hover:!bg-cyan-400">
                            Nueva plantilla
                        </x-filament::button>
                    </div>
                </div>

                {{-- Talón desprendible --}}
                <div
                    class="relative border-t border-dashed border-slate-700 bg-white/[0.04] px-5 py-4 lg:border-l lg:border-t-0">
                    <span
                        class="absolute -left-2.5 -top-2.5 hidden h-5 w-5 rounded-full bg-gray-50 lg:block dark:bg-gray-950"></span>
                    <span
                        class="absolute -bottom-2.5 -left-2.5 hidden h-5 w-5 rounded-full bg-gray-50 lg:block dark:bg-gray-950"></span>

                    <div class="grid grid-cols-3 gap-3 lg:grid-cols-1">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-500">Módulo</p>
                            <p class="mt-1 truncate font-mono text-xs font-bold text-white">OPS-TPL</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-500">Vista</p>
                            <p class="mt-1 truncate text-xs font-semibold text-white">Maestro / detalle</p>
                        </div>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-slate-500">Estado</p>
                            <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                Configurable
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Contenido maestro / detalle --}}
        <div class="grid items-start gap-4 xl:grid-cols-[320px_minmax(0,1fr)]">
            {{-- Directorio de plantillas --}}
            <section
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="border-b border-slate-100 p-3 dark:border-white/10">
                    <div class="flex items-center justify-between gap-3 px-1 pb-2.5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Directorio</h2>
                            <p class="text-[11px] text-slate-500 dark:text-gray-400">Selecciona una plantilla para
                                revisarla.</p>
                        </div>

                        <span
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-300">
                            <x-heroicon-m-rectangle-stack class="h-4 w-4" />
                        </span>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_150px] xl:grid-cols-1">
                        <div class="relative">
                            <x-heroicon-m-magnifying-glass
                                class="pointer-events-none absolute left-3 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <x-filament::input type="search" wire:model.live.debounce.300ms="search"
                                placeholder="Buscar nombre o etapa" class="!pl-9 !text-sm" />
                        </div>

                        <x-filament::input.select wire:model.live="statusFilter" class="!text-sm">
                            <option value="active">Solo activas</option>
                            <option value="inactive">Solo inactivas</option>
                            <option value="all">Todas</option>
                        </x-filament::input.select>
                    </div>
                </div>

                <div class="max-h-[22rem] overflow-y-auto xl:max-h-[calc(100vh-23rem)] xl:min-h-[24rem]">
                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse ($this->templates() as $template)
                        <button type="button" wire:click="selectTemplate({{ $template->id }})"
                            wire:key="template-{{ $template->id }}"
                            @class([ 'group relative block w-full px-4 py-3 text-left transition'
                            , 'bg-cyan-50/80 dark:bg-cyan-500/10'=> $this->selectedTemplate()?->id === $template->id,
                            'hover:bg-slate-50 dark:hover:bg-white/5' => $this->selectedTemplate()?->id !==
                            $template->id,
                            ])
                            >
                            @if ($this->selectedTemplate()?->id === $template->id)
                            <span class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-cyan-500"></span>
                            @endif

                            <div class="flex items-start gap-3">
                                <div @class([ 'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl font-mono text-[11px] font-black ring-1'
                                    , 'bg-cyan-600 text-white ring-cyan-600'=> $this->selectedTemplate()?->id ===
                                    $template->id,
                                    'bg-slate-100 text-slate-600 ring-slate-200 group-hover:bg-white dark:bg-white/5
                                    dark:text-gray-300 dark:ring-white/10' => $this->selectedTemplate()?->id !==
                                    $template->id,
                                    ])>
                                    V{{ $template->version }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                            {{ $template->name }}
                                        </p>

                                        <span @class([ 'mt-0.5 h-2 w-2 shrink-0 rounded-full ring-4'
                                            , 'bg-emerald-500 ring-emerald-100 dark:ring-emerald-500/10'=>
                                            $template->is_active,
                                            'bg-slate-400 ring-slate-100 dark:ring-white/5' => ! $template->is_active,
                                            ])></span>
                                    </div>

                                    <p class="mt-0.5 truncate text-xs font-medium text-cyan-700 dark:text-cyan-300">
                                        {{ $template->phase }}
                                    </p>

                                    <div
                                        class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[10px] text-slate-500 dark:text-gray-400">
                                        <span class="inline-flex items-center gap-1">
                                            <x-heroicon-m-list-bullet class="h-3 w-3" />
                                            {{ $template->items->count() }} ítems
                                        </span>
                                        <span class="inline-flex min-w-0 items-center gap-1">
                                            <x-heroicon-m-cube class="h-3 w-3" />
                                            <span class="max-w-20 truncate">{{ $template->aircraftModel?->name ??
                                                'Todos' }}</span>
                                        </span>
                                        <span class="inline-flex min-w-0 items-center gap-1">
                                            <x-heroicon-m-tag class="h-3 w-3" />
                                            <span class="max-w-20 truncate">{{ $template->flightType?->name ?? 'Todos'
                                                }}</span>
                                        </span>
                                    </div>
                                </div>

                                <x-heroicon-m-chevron-right
                                    class="mt-2 h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-cyan-600" />
                            </div>
                        </button>
                        @empty
                        <div class="px-6 py-12 text-center">
                            <div
                                class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-white/5">
                                <x-heroicon-m-document-magnifying-glass class="h-5 w-5" />
                            </div>
                            <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-gray-200">Sin resultados</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">Cambia la búsqueda o el estado.
                            </p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </section>

            {{-- Panel principal --}}
            <aside class="min-w-0">
                @if ($showForm)
                <form wire:submit="saveTemplate"
                    class="overflow-hidden rounded-2xl border border-cyan-200 bg-white shadow-sm dark:border-cyan-500/20 dark:bg-gray-900">
                    {{-- Cabecera del formulario --}}
                    <div
                        class="relative border-b border-dashed border-slate-200 bg-gradient-to-r from-cyan-50 via-white to-white px-4 py-3.5 sm:px-5 dark:border-white/10 dark:from-cyan-500/10 dark:via-gray-900 dark:to-gray-900">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-600 text-white shadow-sm shadow-cyan-600/20">
                                    <x-heroicon-m-document-plus class="h-5 w-5" />
                                </div>

                                <div class="min-w-0">
                                    <p
                                        class="text-[10px] font-bold uppercase tracking-[0.18em] text-cyan-700 dark:text-cyan-300">
                                        {{ $editingTemplateId === null ? 'Nueva configuración' : 'Edición de plantilla'
                                        }}
                                    </p>
                                    <h2 class="truncate text-base font-black text-slate-900 dark:text-white sm:text-lg">
                                        {{ $name ?: 'Plantilla sin nombre' }}
                                    </h2>
                                </div>
                            </div>

                            <div
                                class="grid grid-cols-3 overflow-hidden rounded-xl border border-slate-200 bg-white text-center shadow-sm dark:border-white/10 dark:bg-white/5">
                                <div class="min-w-20 px-3 py-2">
                                    <p class="text-[8px] font-bold uppercase tracking-wider text-slate-400">Etapa</p>
                                    <p
                                        class="mt-0.5 max-w-28 truncate text-[11px] font-bold text-slate-700 dark:text-gray-200">
                                        {{ $phase ?: 'Pendiente' }}</p>
                                </div>
                                <div class="min-w-16 border-x border-slate-100 px-3 py-2 dark:border-white/10">
                                    <p class="text-[8px] font-bold uppercase tracking-wider text-slate-400">Versión</p>
                                    <p class="mt-0.5 font-mono text-[11px] font-bold text-slate-700 dark:text-gray-200">
                                        V{{ $version ?: 1 }}</p>
                                </div>
                                <div class="min-w-16 px-3 py-2">
                                    <p class="text-[8px] font-bold uppercase tracking-wider text-slate-400">Ítems</p>
                                    <p class="mt-0.5 font-mono text-[11px] font-bold text-slate-700 dark:text-gray-200">
                                        {{ count($items) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid lg:grid-cols-[minmax(0,0.95fr)_minmax(360px,1.05fr)]">
                        {{-- Configuración compacta --}}
                        <div
                            class="space-y-4 border-b border-slate-100 p-4 sm:p-5 lg:border-b-0 lg:border-r dark:border-white/10">
                            <section>
                                <div class="mb-3 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-gray-300">
                                        <x-heroicon-m-information-circle class="h-3.5 w-3.5" />
                                    </span>
                                    <h3
                                        class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-gray-200">
                                        Datos generales</h3>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="space-y-1.5 sm:col-span-2">
                                        <label for="template-name"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">
                                            Nombre de la plantilla
                                        </label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input id="template-name" wire:model="name"
                                                placeholder="Ej.: Prevuelo estándar" />
                                        </x-filament::input.wrapper>
                                        @error('name')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="template-phase"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">Etapa</label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input id="template-phase" wire:model="phase"
                                                placeholder="Prevuelo, vuelo..." />
                                        </x-filament::input.wrapper>
                                        @error('phase')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="template-version"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">Versión</label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input id="template-version" type="number" min="1"
                                                wire:model="version" placeholder="1" />
                                        </x-filament::input.wrapper>
                                        @error('version')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>

                                    <label
                                        class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 sm:col-span-2 dark:border-white/10 dark:bg-white/5">
                                        <div>
                                            <span
                                                class="block text-xs font-bold text-slate-700 dark:text-gray-200">Plantilla
                                                activa</span>
                                            <span class="block text-[10px] text-slate-500 dark:text-gray-400">Disponible
                                                para nuevas operaciones.</span>
                                        </div>
                                        <x-filament::input.checkbox wire:model="isActive" />
                                    </label>
                                </div>
                            </section>

                            <section class="border-t border-slate-100 pt-4 dark:border-white/10">
                                <div class="mb-3 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-gray-300">
                                        <x-heroicon-m-adjustments-horizontal class="h-3.5 w-3.5" />
                                    </span>
                                    <h3
                                        class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-gray-200">
                                        Aplicabilidad</h3>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <label for="aircraft-model"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">Modelo de
                                            aeronave</label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input.select id="aircraft-model" wire:model="aircraftModelId">
                                                <option value="">Todos los modelos</option>
                                                @foreach ($this->aircraftModels() as $model)
                                                <option value="{{ $model->id }}">
                                                    {{ $model->manufacturer }} {{ $model->name }}
                                                </option>
                                                @endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                        @error('aircraftModelId')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="flight-type"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">Tipo de
                                            vuelo</label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input.select id="flight-type" wire:model="flightTypeId">
                                                <option value="">Todos los tipos</option>
                                                @foreach ($this->flightTypes() as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                @endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                        @error('flightTypeId')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>

                                    <div class="space-y-1.5 sm:col-span-2">
                                        <label for="responsible-role"
                                            class="text-xs font-semibold text-slate-600 dark:text-gray-300">Responsable</label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input.select id="responsible-role"
                                                wire:model="responsibleRole">
                                                <option value="">Sin definir</option>
                                                @foreach ($this->responsibleRoleOptions() as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                                @endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                        @error('responsibleRole')
                                        <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                            <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                            {{ $message }}
                                        </p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            <section class="border-t border-slate-100 pt-4 dark:border-white/10">
                                <label for="template-notes"
                                    class="mb-1.5 block text-xs font-semibold text-slate-600 dark:text-gray-300">Notas o
                                    instrucciones</label>
                                <x-filament::input.wrapper>
                                    <textarea id="template-notes" wire:model="notes" rows="2"
                                        placeholder="Indicaciones generales de uso..."
                                        class="block w-full resize-none border-0 bg-transparent px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 dark:text-white"></textarea>
                                </x-filament::input.wrapper>
                                @error('notes')
                                <p class="mt-1 flex items-center gap-1 text-xs font-medium text-red-600">
                                    <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                    {{ $message }}
                                </p>
                                @enderror
                            </section>
                        </div>

                        {{-- Constructor de checklist --}}
                        <section class="flex min-h-[31rem] flex-col p-4 sm:p-5">
                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-white/10">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="flex h-6 w-6 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-300">
                                            <x-heroicon-m-list-bullet class="h-3.5 w-3.5" />
                                        </span>
                                        <h3
                                            class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-gray-200">
                                            Checklist</h3>
                                        <span
                                            class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-600 dark:bg-white/5 dark:text-gray-300">
                                            {{ count($items) }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-gray-400">Añade y configura los
                                        controles de esta etapa.</p>
                                </div>

                                <x-filament::button type="button" size="xs" wire:click="addItem"
                                    wire:loading.attr="disabled" wire:target="addItem" icon="heroicon-o-plus">
                                    Añadir ítem
                                </x-filament::button>
                            </div>

                            <div class="mt-3 max-h-[34rem] flex-1 space-y-2.5 overflow-y-auto pr-1">
                                @foreach ($items as $index => $item)
                                <article wire:key="checklist-item-{{ $index }}"
                                    class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.02]">
                                    <div
                                        class="flex items-center justify-between gap-3 bg-slate-50 px-3 py-2 dark:bg-white/5">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span
                                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-slate-900 font-mono text-[10px] font-black text-white dark:bg-cyan-500">
                                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                            <p class="truncate text-xs font-bold text-slate-700 dark:text-gray-200">
                                                Ítem del checklist
                                            </p>
                                        </div>

                                        @if (count($items) > 1)
                                        <button type="button" wire:click="removeItem({{ $index }})"
                                            wire:loading.attr="disabled" wire:target="removeItem({{ $index }})"
                                            class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold text-red-600 transition hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-500/10">
                                            <x-heroicon-m-trash class="h-3.5 w-3.5" />
                                            <span class="hidden sm:inline">Eliminar</span>
                                        </button>
                                        @endif
                                    </div>

                                    <div class="grid gap-2.5 p-3 sm:grid-cols-2">
                                        <div class="space-y-1 sm:col-span-2">
                                            <label class="text-[11px] font-semibold text-slate-600 dark:text-gray-300">
                                                Etiqueta <span class="text-red-500">*</span>
                                            </label>
                                            <x-filament::input.wrapper>
                                                <x-filament::input wire:model="items.{{ $index }}.label"
                                                    placeholder="Ej.: Verificar nivel de combustible" />
                                            </x-filament::input.wrapper>
                                            @error('items.'.$index.'.label')
                                            <p class="flex items-center gap-1 text-xs font-medium text-red-600">
                                                <x-heroicon-m-exclamation-circle class="h-3.5 w-3.5" />
                                                {{ $message }}
                                            </p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1">
                                            <label
                                                class="text-[11px] font-semibold text-slate-600 dark:text-gray-300">Sección</label>
                                            <x-filament::input.wrapper>
                                                <x-filament::input wire:model="items.{{ $index }}.section"
                                                    placeholder="Cabina, motor..." />
                                            </x-filament::input.wrapper>
                                        </div>

                                        <div class="space-y-1">
                                            <label
                                                class="text-[11px] font-semibold text-slate-600 dark:text-gray-300">Tipo
                                                de dato</label>
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="items.{{ $index }}.data_type">
                                                    @foreach ($this->dataTypeOptions() as $value => $label)
                                                    <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </div>

                                        <div class="space-y-1 sm:col-span-2">
                                            <label
                                                class="text-[11px] font-semibold text-slate-600 dark:text-gray-300">Descripción</label>
                                            <x-filament::input.wrapper>
                                                <textarea wire:model="items.{{ $index }}.description" rows="2"
                                                    placeholder="Instrucción breve para ejecutar el control..."
                                                    class="block w-full resize-none border-0 bg-transparent px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 dark:text-white"></textarea>
                                            </x-filament::input.wrapper>
                                        </div>

                                        <div class="grid gap-2 sm:col-span-2 sm:grid-cols-2">
                                            <label
                                                class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 dark:border-white/10">
                                                <span>
                                                    <span
                                                        class="block text-[11px] font-bold text-slate-700 dark:text-gray-200">Obligatorio</span>
                                                    <span class="block text-[9px] text-slate-500">Debe
                                                        completarse</span>
                                                </span>
                                                <x-filament::input.checkbox
                                                    wire:model="items.{{ $index }}.is_required" />
                                            </label>

                                            <label
                                                class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50/50 px-3 py-2 dark:border-amber-500/20 dark:bg-amber-500/5">
                                                <span>
                                                    <span
                                                        class="block text-[11px] font-bold text-amber-800 dark:text-amber-300">Crítico</span>
                                                    <span
                                                        class="block text-[9px] text-amber-600 dark:text-amber-400">Requiere
                                                        atención</span>
                                                </span>
                                                <x-filament::input.checkbox
                                                    wire:model="items.{{ $index }}.is_critical" />
                                            </label>
                                        </div>
                                    </div>
                                </article>
                                @endforeach

                                @if (count($items) === 0)
                                <div
                                    class="flex min-h-52 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 px-6 py-10 text-center dark:border-white/10">
                                    <div
                                        class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-white/5">
                                        <x-heroicon-m-document-plus class="h-5 w-5" />
                                    </div>
                                    <p class="mt-3 text-sm font-bold text-slate-700 dark:text-gray-200">Checklist vacío
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">Añade el primer control de
                                        la plantilla.</p>
                                </div>
                                @endif
                            </div>
                        </section>
                    </div>

                    {{-- Acciones siempre visibles --}}
                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/80 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:border-white/10 dark:bg-white/[0.02]">
                        <p class="text-[10px] text-slate-500 dark:text-gray-400">
                            Los cambios se aplicarán a las nuevas ejecuciones del checklist.
                        </p>

                        <div class="flex gap-2">
                            <x-filament::button type="button" color="gray" wire:click="$set('showForm', false)"
                                class="flex-1 sm:flex-none">
                                Cancelar
                            </x-filament::button>

                            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="saveTemplate"
                                icon="heroicon-o-check" class="flex-1 !bg-cyan-600 hover:!bg-cyan-500 sm:flex-none">
                                <span wire:loading.remove wire:target="saveTemplate">Guardar plantilla</span>
                                <span wire:loading wire:target="saveTemplate">Guardando...</span>
                            </x-filament::button>
                        </div>
                    </div>
                </form>
                @elseif ($template = $this->selectedTemplate())
                {{-- Detalle de la plantilla --}}
                <section
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                    <div
                        class="relative border-b border-dashed border-slate-200 bg-gradient-to-r from-slate-950 via-slate-900 to-cyan-950 px-4 py-4 sm:px-5 dark:border-white/10">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        @class([ 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider ring-1'
                                        , 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20'=>
                                        $template->is_active,
                                        'bg-slate-400/10 text-slate-300 ring-slate-400/20' => ! $template->is_active,
                                        ])>
                                        <span @class([ 'h-1.5 w-1.5 rounded-full' , 'bg-emerald-400'=>
                                            $template->is_active,
                                            'bg-slate-400' => ! $template->is_active,
                                            ])></span>
                                        {{ $template->is_active ? 'Activa' : 'Inactiva' }}
                                    </span>
                                    <span
                                        class="font-mono text-[10px] font-bold uppercase tracking-[0.18em] text-cyan-300">V{{
                                        $template->version }}</span>
                                </div>

                                <h2 class="mt-2 truncate text-xl font-black tracking-tight text-white sm:text-2xl">
                                    {{ $template->name }}
                                </h2>
                                <p class="mt-1 line-clamp-1 text-xs text-slate-400 sm:text-sm">
                                    {{ $template->notes ?? 'Sin notas o instrucciones adicionales.' }}
                                </p>
                            </div>

                            <div class="flex shrink-0 gap-2">
                                <x-filament::button type="button" size="sm" color="gray"
                                    wire:click="toggleActive({{ $template->id }})" wire:loading.attr="disabled"
                                    wire:target="toggleActive({{ $template->id }})"
                                    icon="{{ $template->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle' }}">
                                    {{ $template->is_active ? 'Desactivar' : 'Activar' }}
                                </x-filament::button>

                                <x-filament::button type="button" size="sm"
                                    wire:click="editTemplate({{ $template->id }})" wire:loading.attr="disabled"
                                    wire:target="editTemplate({{ $template->id }})" icon="heroicon-o-pencil-square"
                                    class="!bg-cyan-600 hover:!bg-cyan-500">
                                    Editar
                                </x-filament::button>
                            </div>
                        </div>

                        <span
                            class="absolute -bottom-2.5 left-8 h-5 w-5 rounded-full bg-gray-50 dark:bg-gray-950"></span>
                        <span
                            class="absolute -bottom-2.5 right-8 h-5 w-5 rounded-full bg-gray-50 dark:bg-gray-950"></span>
                    </div>

                    <div class="grid lg:grid-cols-[260px_minmax(0,1fr)]">
                        {{-- Talón informativo --}}
                        <div
                            class="border-b border-slate-100 p-4 sm:p-5 lg:border-b-0 lg:border-r dark:border-white/10">
                            <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-1">
                                <div
                                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-slate-400">Etapa
                                        operacional</p>
                                    <p class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{
                                        $template->phase }}</p>
                                </div>

                                <div
                                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-slate-400">Modelo
                                    </p>
                                    <p class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{
                                        $template->aircraftModel?->name ?? 'Todos' }}</p>
                                </div>

                                <div
                                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-slate-400">Tipo de
                                        vuelo</p>
                                    <p class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{
                                        $template->flightType?->name ?? 'Todos' }}</p>
                                </div>

                                <div
                                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
                                    <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-slate-400">Controles
                                    </p>
                                    <p class="mt-1 font-mono text-sm font-bold text-slate-900 dark:text-white">{{
                                        $template->items->count() }} ítems</p>
                                </div>
                            </div>
                        </div>

                        {{-- Lista del checklist --}}
                        <div class="p-4 sm:p-5">
                            <div class="mb-3 flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Checklist configurado
                                    </h3>
                                    <p class="text-[11px] text-slate-500 dark:text-gray-400">Secuencia de controles para
                                        esta plantilla.</p>
                                </div>

                                <span
                                    class="rounded-full bg-cyan-50 px-2.5 py-1 font-mono text-[10px] font-bold text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-300">
                                    {{ $template->items->count() }} total
                                </span>
                            </div>

                            <div class="max-h-[calc(100vh-27rem)] min-h-64 space-y-2 overflow-y-auto pr-1">
                                @forelse ($template->items as $index => $item)
                                <article
                                    @class([ 'grid gap-3 rounded-xl border p-3 transition sm:grid-cols-[36px_minmax(0,1fr)_auto] sm:items-center'
                                    , 'border-slate-200 bg-white hover:border-cyan-200 hover:shadow-sm dark:border-white/10 dark:bg-white/[0.02]'=>
                                    ! $item->is_critical,
                                    'border-amber-200 bg-amber-50/60 dark:border-amber-500/20 dark:bg-amber-500/5' =>
                                    $item->is_critical,
                                    ])>
                                    <span
                                        @class([ 'flex h-8 w-8 items-center justify-center rounded-lg font-mono text-[10px] font-black'
                                        , 'bg-slate-900 text-white dark:bg-white/10'=> ! $item->is_critical,
                                        'bg-amber-500 text-white' => $item->is_critical,
                                        ])>
                                        {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                    </span>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <h4 class="truncate text-sm font-bold text-slate-900 dark:text-white">{{
                                                $item->label }}</h4>
                                            @if ($item->is_required)
                                            <span
                                                class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[9px] font-bold uppercase text-blue-700 ring-1 ring-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20">
                                                Obligatorio
                                            </span>
                                            @endif
                                            @if ($item->is_critical)
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                                                <x-heroicon-m-exclamation-triangle class="h-3 w-3" />
                                                Crítico
                                            </span>
                                            @endif
                                        </div>

                                        @if ($item->description)
                                        <p class="mt-0.5 line-clamp-1 text-xs text-slate-500 dark:text-gray-400">{{
                                            $item->description }}</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 sm:max-w-40 sm:justify-end">
                                        @if ($item->section)
                                        <span
                                            class="max-w-28 truncate rounded-md bg-slate-100 px-2 py-1 text-[10px] font-medium text-slate-600 dark:bg-white/5 dark:text-gray-300">
                                            {{ $item->section }}
                                        </span>
                                        @endif
                                        <span
                                            class="rounded-md bg-slate-100 px-2 py-1 font-mono text-[10px] font-medium text-slate-600 dark:bg-white/5 dark:text-gray-300">
                                            {{ $item->data_type->value }}
                                        </span>
                                    </div>
                                </article>
                                @empty
                                <div
                                    class="flex min-h-64 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 px-6 py-10 text-center dark:border-white/10">
                                    <x-heroicon-m-clipboard-document-list
                                        class="h-8 w-8 text-slate-300 dark:text-gray-600" />
                                    <p class="mt-3 text-sm font-bold text-slate-700 dark:text-gray-200">Sin controles
                                        configurados</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">Edita la plantilla para
                                        añadir ítems.</p>
                                </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>
                @else
                {{-- Estado inicial --}}
                <section
                    class="flex min-h-[28rem] flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-slate-200 bg-white px-6 py-12 text-center shadow-sm dark:border-white/10 dark:bg-gray-900">
                    <div class="relative">
                        <div
                            class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-950 text-cyan-300 shadow-lg">
                            <x-heroicon-o-ticket class="h-8 w-8" />
                        </div>
                        <span
                            class="absolute -right-1 -top-1 h-4 w-4 rounded-full border-2 border-white bg-cyan-500 dark:border-gray-900"></span>
                    </div>

                    <p class="mt-5 text-base font-black text-slate-900 dark:text-white">Selecciona una plantilla</p>
                    <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-gray-400">
                        Revisa sus controles o crea una nueva configuración operacional.
                    </p>

                    <x-filament::button type="button" wire:click="openCreateForm" icon="heroicon-o-plus"
                        class="mt-5 !bg-cyan-600 hover:!bg-cyan-500">
                        Crear primera plantilla
                    </x-filament::button>
                </section>
                @endif
            </aside>
        </div>
    </div>
</x-filament-panels::page>