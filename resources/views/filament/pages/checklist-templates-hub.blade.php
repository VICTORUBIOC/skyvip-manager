<x-filament-panels::page>
    <div class="space-y-4">
        <!-- Header -->
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 shadow-lg">
            <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 16px 16px;"></div>
            <div class="relative px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <div class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Operations</div>
                            <div class="h-3 w-px bg-indigo-500/30"></div>
                            <div class="text-xs font-mono text-indigo-400">Templates</div>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Plantillas Operacionales</h1>
                        <p class="text-xs text-indigo-300/80 mt-0.5">Configurables por tipo de vuelo y modelo</p>
                    </div>
                    <x-filament::button 
                        type="button" 
                        wire:click="openCreateForm" 
                        icon="heroicon-o-plus"
                        class="bg-indigo-500 hover:bg-indigo-600"
                    >
                        Nueva plantilla
                    </x-filament::button>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
            <!-- Left: Search & List -->
            <section class="space-y-3">
                <!-- Search Bar -->
                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                    <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_160px]">
                        <div class="relative">
                            <x-heroicon-m-magnifying-glass class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                            <x-filament::input
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Buscar por nombre, etapa..."
                                class="pl-9 !text-sm"
                            />
                        </div>
                        <x-filament::input.select wire:model.live="statusFilter" class="!text-sm">
                            <option value="active">Activas</option>
                            <option value="inactive">Inactivas</option>
                            <option value="all">Todas</option>
                        </x-filament::input.select>
                    </div>
                </div>

                <!-- Templates List -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm max-h-[calc(100vh-20rem)] overflow-y-auto">
                    <div class="divide-y divide-slate-100">
                        @forelse ($this->templates() as $template)
                            <button
                                type="button"
                                wire:click="selectTemplate({{ $template->id }})"
                                @class([
                                    'block w-full p-3 text-left transition-all duration-150',
                                    'bg-indigo-50/50 border-l-2 border-indigo-500' => $this->selectedTemplate()?->id === $template->id,
                                    'hover:bg-slate-50 border-l-2 border-transparent' => $this->selectedTemplate()?->id !== $template->id,
                                ])
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900 text-sm truncate">{{ $template->name }}</span>
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                                                'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200' => $template->is_active,
                                                'bg-slate-100 text-slate-500 ring-1 ring-slate-200' => ! $template->is_active,
                                            ])>
                                                {{ $template->is_active ? 'Activa' : 'Inactiva' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 flex flex-wrap gap-1.5 text-[11px]">
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-slate-600 font-mono">
                                                v{{ $template->version }}
                                            </span>
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-slate-600">
                                                {{ $template->phase }}
                                            </span>
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-slate-600">
                                                {{ $template->items->count() }} items
                                            </span>
                                        </div>
                                        <div class="mt-1.5 flex flex-wrap gap-1 text-[11px] text-slate-500">
                                            <span class="inline-flex items-center gap-1">
                                                <x-heroicon-m-cube class="h-3 w-3" />
                                                {{ $template->aircraftModel?->name ?? 'Todos' }}
                                            </span>
                                            <span class="inline-flex items-center gap-1">
                                                <x-heroicon-m-tag class="h-3 w-3" />
                                                {{ $template->flightType?->name ?? 'Todos' }}
                                            </span>
                                        </div>
                                    </div>
                                    <x-heroicon-m-chevron-right class="h-4 w-4 text-slate-400 flex-shrink-0 mt-1" />
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-center">
                                <x-heroicon-m-document-text class="h-8 w-8 text-slate-300 mx-auto" />
                                <p class="mt-2 text-sm text-slate-500">Sin plantillas con los filtros actuales</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            <!-- Right: Form or Detail -->
<aside class="space-y-3">
    @if ($showForm)
        <form wire:submit="saveTemplate" class="rounded-xl border border-indigo-200 bg-white shadow-sm overflow-hidden max-h-[calc(100vh-12rem)] flex flex-col">
            <!-- Header -->
            <div class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-3.5 flex-shrink-0">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                        <x-heroicon-m-document-plus class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="font-semibold text-slate-900">
                            {{ $editingTemplateId === null ? 'Nueva plantilla' : 'Editar plantilla' }}
                        </h3>
                        <p class="text-sm text-slate-500">Configura los datos de la plantilla</p>
                    </div>
                </div>
            </div>

            <!-- Form Body -->
            <div class="p-5 space-y-5 overflow-y-auto flex-1">
                <!-- Datos Generales -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <x-heroicon-m-information-circle class="h-4 w-4 text-indigo-500" />
                        Datos generales
                    </h4>
                    
                    <div class="grid gap-4 sm:grid-cols-2">
                        <!-- Nombre -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-identification class="h-4 w-4 text-slate-400" />
                                Nombre
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input 
                                    wire:model="name" 
                                    placeholder="Ej: Pre-vuelo estándar"
                                />
                            </x-filament::input.wrapper>
                            @error('name') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Etapa -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-queue-list class="h-4 w-4 text-slate-400" />
                                Etapa
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input 
                                    wire:model="phase" 
                                    placeholder="Ej: Pre-vuelo, Despegue..."
                                />
                            </x-filament::input.wrapper>
                            @error('phase') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Versión -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-hashtag class="h-4 w-4 text-slate-400" />
                                Versión
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input 
                                    type="number" 
                                    min="1" 
                                    wire:model="version"
                                    placeholder="1"
                                />
                            </x-filament::input.wrapper>
                            @error('version') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Estado Activo -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-check-circle class="h-4 w-4 text-slate-400" />
                                Estado
                            </label>
                            <div class="flex items-center gap-3 h-10 px-3 rounded-lg border border-slate-300 bg-white">
                                <x-filament::input.checkbox wire:model="isActive" />
                                <span class="text-sm text-slate-700">Plantilla activa</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Separador -->
                <div class="border-t border-slate-200"></div>

                <!-- Configuración de Aplicabilidad -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <x-heroicon-m-adjustments-horizontal class="h-4 w-4 text-indigo-500" />
                        Aplicabilidad
                    </h4>
                    
                    <div class="grid gap-4 sm:grid-cols-2">
                        <!-- Modelo de Aeronave -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-cube class="h-4 w-4 text-slate-400" />
                                Modelo de aeronave
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model="aircraftModelId">
                                    <option value="">Todos los modelos</option>
                                    @foreach ($this->aircraftModels() as $model)
                                        <option value="{{ $model->id }}">
                                            {{ $model->manufacturer }} {{ $model->name }}
                                        </option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            @error('aircraftModelId') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Tipo de Vuelo -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-tag class="h-4 w-4 text-slate-400" />
                                Tipo de vuelo
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model="flightTypeId">
                                    <option value="">Todos los tipos</option>
                                    @foreach ($this->flightTypes() as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            @error('flightTypeId') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Responsable -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                                <x-heroicon-m-user-circle class="h-4 w-4 text-slate-400" />
                                Responsable
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model="responsibleRole">
                                    <option value="">Sin definir</option>
                                    @foreach ($this->responsibleRoleOptions() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            @error('responsibleRole') 
                                <p class="text-sm text-danger-500 flex items-center gap-1">
                                    <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Separador -->
                <div class="border-t border-slate-200"></div>

                <!-- Notas -->
                <div class="space-y-1.5">
                    <label class="text-sm font-medium text-slate-700 flex items-center gap-1.5">
                        <x-heroicon-m-pencil-square class="h-4 w-4 text-slate-400" />
                        Notas
                    </label>
                    <x-filament::input.wrapper>
                        <textarea 
                            wire:model="notes" 
                            rows="2"
                            placeholder="Notas o instrucciones adicionales..."
                            class="block w-full rounded-lg border-0 bg-transparent py-2.5 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                        ></textarea>
                    </x-filament::input.wrapper>
                    @error('notes') 
                        <p class="text-sm text-danger-500 flex items-center gap-1">
                            <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Separador -->
                <div class="border-t border-slate-200"></div>

                <!-- Items del Checklist -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                            <x-heroicon-m-list-bullet class="h-4 w-4 text-indigo-500" />
                            Items del checklist
                            <span class="text-xs font-normal text-slate-500">({{ count($items) }})</span>
                        </h4>
                        <x-filament::button 
                            type="button" 
                            size="xs" 
                            color="indigo"
                            wire:click="addItem" 
                            icon="heroicon-o-plus"
                            class="shadow-sm"
                        >
                            Añadir item
                        </x-filament::button>
                    </div>

                    <div class="space-y-3 max-h-64 overflow-y-auto pr-2">
                        @foreach ($items as $index => $item)
                            <div class="rounded-lg border border-slate-200 bg-white shadow-sm overflow-hidden">
                                <!-- Item Header -->
                                <div class="flex items-center justify-between px-4 py-2.5 bg-slate-50 border-b border-slate-200">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-indigo-100 text-indigo-700 text-xs font-bold">
                                            {{ $index + 1 }}
                                        </span>
                                        <span class="text-sm font-medium text-slate-700">Item</span>
                                    </div>
                                    @if (count($items) > 1)
                                        <button 
                                            type="button" 
                                            wire:click="removeItem({{ $index }})" 
                                            class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-700 transition-colors"
                                        >
                                            <x-heroicon-m-trash class="h-3.5 w-3.5" />
                                            Eliminar
                                        </button>
                                    @endif
                                </div>

                                <!-- Item Content -->
                                <div class="p-4 space-y-3">
                                    <!-- Etiqueta -->
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium text-slate-700">
                                            Etiqueta <span class="text-danger-500">*</span>
                                        </label>
                                        <x-filament::input.wrapper>
                                            <x-filament::input 
                                                wire:model="items.{{ $index }}.label" 
                                                placeholder="Ej: Verificar nivel de combustible"
                                            />
                                        </x-filament::input.wrapper>
                                        @error('items.'.$index.'.label') 
                                            <p class="text-sm text-danger-500 flex items-center gap-1">
                                                <x-heroicon-m-exclamation-circle class="h-4 w-4" />
                                                {{ $message }}
                                            </p>
                                        @enderror
                                    </div>

                                    <!-- Sección y Tipo de Dato -->
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div class="space-y-1.5">
                                            <label class="text-sm font-medium text-slate-700">Sección</label>
                                            <x-filament::input.wrapper>
                                                <x-filament::input 
                                                    wire:model="items.{{ $index }}.section" 
                                                    placeholder="Ej: Cabina, Motor..."
                                                />
                                            </x-filament::input.wrapper>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-sm font-medium text-slate-700">Tipo de dato</label>
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="items.{{ $index }}.data_type">
                                                    @foreach ($this->dataTypeOptions() as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </div>
                                    </div>

                                    <!-- Descripción -->
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium text-slate-700">Descripción</label>
                                        <x-filament::input.wrapper>
                                            <textarea 
                                                wire:model="items.{{ $index }}.description" 
                                                rows="2"
                                                placeholder="Descripción o instrucciones del item..."
                                                class="block w-full rounded-lg border-0 bg-transparent py-2 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 resize-none"
                                            ></textarea>
                                        </x-filament::input.wrapper>
                                    </div>

                                    <!-- Flags -->
                                    <div class="flex flex-wrap gap-4">
                                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                                            <x-filament::input.checkbox wire:model="items.{{ $index }}.is_required" />
                                            <div>
                                                <span class="text-sm font-medium text-slate-700">Obligatorio</span>
                                                <p class="text-xs text-slate-500">Debe completarse</p>
                                            </div>
                                        </label>
                                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-amber-50 cursor-pointer transition-colors">
                                            <x-filament::input.checkbox wire:model="items.{{ $index }}.is_critical" />
                                            <div>
                                                <span class="text-sm font-medium text-slate-700">Crítico</span>
                                                <p class="text-xs text-amber-600">Requiere atención especial</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        @if (count($items) === 0)
                            <div class="text-center py-8 border-2 border-dashed border-slate-200 rounded-lg">
                                <x-heroicon-m-document-plus class="h-8 w-8 text-slate-300 mx-auto" />
                                <p class="mt-2 text-sm text-slate-500">Sin items definidos</p>
                                <p class="text-xs text-slate-400">Añade el primer item del checklist</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="border-t border-slate-200 px-5 py-3.5 flex justify-end gap-3 flex-shrink-0 bg-slate-50/80">
                <x-filament::button 
                    type="button" 
                    color="gray" 
                    wire:click="$set('showForm', false)"
                >
                    Cancelar
                </x-filament::button>
                <x-filament::button 
                    type="submit"
                    class="bg-indigo-500 hover:bg-indigo-600"
                    icon="heroicon-o-check"
                >
                    Guardar plantilla
                </x-filament::button>
            </div>
        </form>
    @elseif ($template = $this->selectedTemplate())
        <!-- Vista de Detalle -->
        <div class="rounded-xl border border-indigo-200 bg-white shadow-sm overflow-hidden max-h-[calc(100vh-12rem)] flex flex-col">
            <div class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-3.5 flex-shrink-0">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600 flex-shrink-0">
                            <x-heroicon-m-clipboard-document-check class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900 truncate">{{ $template->name }}</h3>
                            <p class="text-sm text-slate-500 truncate">{{ $template->notes ?? 'Sin notas' }}</p>
                        </div>
                    </div>
                    <x-filament::button 
                        type="button" 
                        size="sm" 
                        wire:click="editTemplate({{ $template->id }})"
                        class="flex-shrink-0"
                        icon="heroicon-o-pencil"
                    >
                        Editar
                    </x-filament::button>
                </div>
            </div>

            <div class="p-5 space-y-4 overflow-y-auto flex-1">
                <!-- Info Meta -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-lg bg-gradient-to-br from-slate-50 to-white border border-slate-200 p-3">
                        <div class="flex items-center gap-2 text-xs text-slate-500 uppercase tracking-wider font-medium mb-1">
                            <x-heroicon-m-queue-list class="h-3.5 w-3.5" />
                            Etapa
                        </div>
                        <div class="font-semibold text-slate-900">{{ $template->phase }}</div>
                    </div>
                    <div class="rounded-lg bg-gradient-to-br from-slate-50 to-white border border-slate-200 p-3">
                        <div class="flex items-center gap-2 text-xs text-slate-500 uppercase tracking-wider font-medium mb-1">
                            <x-heroicon-m-hashtag class="h-3.5 w-3.5" />
                            Versión
                        </div>
                        <div class="font-semibold text-slate-900 font-mono">v{{ $template->version }}</div>
                    </div>
                    <div class="rounded-lg bg-gradient-to-br from-slate-50 to-white border border-slate-200 p-3">
                        <div class="flex items-center gap-2 text-xs text-slate-500 uppercase tracking-wider font-medium mb-1">
                            <x-heroicon-m-cube class="h-3.5 w-3.5" />
                            Modelo
                        </div>
                        <div class="font-semibold text-slate-900 truncate">{{ $template->aircraftModel?->name ?? 'Todos' }}</div>
                    </div>
                    <div class="rounded-lg bg-gradient-to-br from-slate-50 to-white border border-slate-200 p-3">
                        <div class="flex items-center gap-2 text-xs text-slate-500 uppercase tracking-wider font-medium mb-1">
                            <x-heroicon-m-tag class="h-3.5 w-3.5" />
                            Tipo
                        </div>
                        <div class="font-semibold text-slate-900 truncate">{{ $template->flightType?->name ?? 'Todos' }}</div>
                    </div>
                </div>

                <!-- Toggle Active -->
                <x-filament::button
                    type="button"
                    size="sm"
                    color="{{ $template->is_active ? 'gray' : 'success' }}"
                    wire:click="toggleActive({{ $template->id }})"
                    class="w-full"
                    icon="{{ $template->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle' }}"
                >
                    {{ $template->is_active ? 'Desactivar plantilla' : 'Activar plantilla' }}
                </x-filament::button>

                <!-- Items List -->
                <div class="space-y-2">
                    <h4 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <x-heroicon-m-list-bullet class="h-4 w-4 text-indigo-500" />
                        Items del checklist
                        <span class="text-xs font-normal text-slate-500">({{ $template->items->count() }})</span>
                    </h4>
                    <div class="space-y-2 max-h-56 overflow-y-auto">
                        @foreach ($template->items as $index => $item)
                            <div @class([
                                'rounded-lg border p-3 transition-all',
                                'border-slate-200 bg-white hover:shadow-sm' => !$item->is_critical,
                                'border-amber-200 bg-amber-50/70' => $item->is_critical,
                            ])>
                                <div class="flex items-start gap-3">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-slate-100 text-slate-600 text-xs font-bold flex-shrink-0 mt-0.5">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-slate-900 text-sm">{{ $item->label }}</div>
                                        @if($item->description)
                                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $item->description }}</p>
                                        @endif
                                        <div class="flex flex-wrap gap-1.5 mt-2">
                                            <span class="inline-flex items-center rounded-md bg-white px-2 py-0.5 text-xs ring-1 ring-slate-200 text-slate-600">
                                                {{ $item->data_type->value }}
                                            </span>
                                            @if($item->section)
                                                <span class="inline-flex items-center rounded-md bg-white px-2 py-0.5 text-xs ring-1 ring-slate-200 text-slate-600">
                                                    {{ $item->section }}
                                                </span>
                                            @endif
                                            @if($item->is_required)
                                                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-blue-200">
                                                    Obligatorio
                                                </span>
                                            @endif
                                            @if($item->is_critical)
                                                <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-amber-200">
                                                    <x-heroicon-m-exclamation-triangle class="h-3 w-3" />
                                                    Crítico
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="rounded-xl border-2 border-dashed border-slate-300 bg-white p-10 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-slate-100 mb-4">
                <x-heroicon-m-clipboard-document-list class="h-8 w-8 text-slate-400" />
            </div>
            <p class="text-base font-medium text-slate-600">Selecciona una plantilla</p>
            <p class="mt-1 text-sm text-slate-400">o crea una nueva desde el botón superior</p>
        </div>
    @endif
</aside>
        </div>
    </div>
</x-filament-panels::page>