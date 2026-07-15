<x-filament-panels::page>
    @php
    $students = $this->students();
    $selectedStudent = $this->selectedStudent();
    $programs = $this->programs();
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
                    class="absolute w-full h-px bg-gradient-to-r from-transparent via-indigo-400/20 to-transparent animate-scan">
                </div>
            </div>
            <div class="relative px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono text-indigo-400 uppercase tracking-widest">Training</span>
                            <span class="h-3 w-px bg-indigo-500/30"></span>
                            <span class="text-xs font-mono text-indigo-400">Students</span>
                        </div>
                        <h1 class="mt-1 text-xl font-bold text-white">Gestión de Estudiantes</h1>
                        <p class="text-xs text-indigo-300/80 mt-0.5">Administración de alumnos y programas de vuelo</p>
                    </div>
                    <button type="button" wire:click="openCreateForm"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 hover:bg-indigo-600 hover:shadow-xl hover:shadow-indigo-500/30 transition-all duration-200">
                        <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                        Nuevo estudiante
                    </button>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            @php
            $summaryIcons = ['heroicon-m-academic-cap', 'heroicon-m-book-open', 'heroicon-m-check-circle'];
            $summaryColors = [
            ['icon' => 'text-indigo-600', 'bg' => 'bg-indigo-100', 'border' => 'border-indigo-200'],
            ['icon' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'border' => 'border-emerald-200'],
            ['icon' => 'text-sky-600', 'bg' => 'bg-sky-100', 'border' => 'border-sky-200'],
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

        <!-- Main Content -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-user-group" class="size-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Listado de estudiantes</h2>
                            <p class="text-xs text-slate-500">Gestiona alumnos y sus inscripciones</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <!-- Search & Filters -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_12rem] mb-5">
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-magnifying-glass" class="size-4 text-slate-400" />
                            Buscar
                        </label>
                        <div class="relative">
                            <x-filament::icon icon="heroicon-m-magnifying-glass"
                                class="absolute left-3.5 top-1/2 -translate-y-1/2 size-5 text-slate-400" />
                            <input type="search" wire:model.live.debounce.300ms="search"
                                class="w-full rounded-lg border-slate-300 bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm"
                                placeholder="Nombre, email o teléfono..." />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-flag" class="size-4 text-slate-400" />
                            Estado
                        </label>
                        <select wire:model.live="statusFilter"
                            class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                            <option value="active">Activos</option>
                            <option value="inactive">Inactivos</option>
                            <option value="all">Todos</option>
                        </select>
                    </div>
                </div>

                <!-- Student Form -->
                @if ($showStudentForm)
                <div
                    class="mb-5 rounded-xl border-2 border-indigo-200 bg-gradient-to-br from-indigo-50 to-white p-5 shadow-sm">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                            <x-filament::icon icon="heroicon-m-user-plus" class="size-5" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            {{ $editingStudentId ? 'Editar estudiante' : 'Nuevo estudiante' }}
                        </h3>
                    </div>

                    <form wire:submit="saveStudent">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                    <x-filament::icon icon="heroicon-m-user" class="size-4 text-slate-400" />
                                    Cliente persona
                                </label>
                                <select wire:model="studentCustomerId"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                    <option value="">Selecciona cliente</option>
                                    @foreach ($this->personCustomers() as $customer)
                                    <option value="{{ $customer->id }}">
                                        {{ $customer->displayName() }} · {{ $customer->identification_number ?? 'sin
                                        identificación' }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('studentCustomerId')
                                <p class="text-sm text-red-500 flex items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />
                                    {{ $message }}
                                </p>
                                @enderror
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <label class="text-sm font-medium text-slate-700 flex items-center gap-2">
                                    <x-filament::icon icon="heroicon-m-pencil-square" class="size-4 text-slate-400" />
                                    Notas académicas
                                </label>
                                <textarea wire:model="studentNotes" rows="2"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm resize-none"
                                    placeholder="Observaciones sobre el estudiante..."></textarea>
                                @error('studentNotes')
                                <p class="text-sm text-red-500 flex items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-4" />
                                    {{ $message }}
                                </p>
                                @enderror
                            </div>

                            <div class="flex items-center gap-3 h-10 px-3 rounded-lg border border-slate-300 bg-white">
                                <input type="checkbox" wire:model="studentIsActive"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span class="text-sm text-slate-700">Estudiante activo</span>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col sm:flex-row sm:justify-end gap-3">
                            <button type="button" wire:click="$set('showStudentForm', false)"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-all">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                                <x-filament::icon icon="heroicon-m-check" class="size-4" />
                                {{ $editingStudentId ? 'Guardar cambios' : 'Crear estudiante' }}
                            </button>
                        </div>
                    </form>
                </div>
                @endif

                <!-- Students Table -->
                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <!-- Table Header -->
                    <div
                        class="hidden md:grid grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_6rem_6rem_8rem] gap-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-200 px-5 py-3">
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Estudiante</div>
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Programa</div>
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Voladas</div>
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Restantes</div>
                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Acciones
                        </div>
                    </div>

                    <!-- Table Body -->
                    <div class="divide-y divide-slate-100">
                        @forelse ($students as $student)
                        @php
                        $enrollment = $student->enrollments->first();
                        $target = $enrollment?->program?->target_flight_hours;
                        $flown = $enrollment?->credited_flight_hours;
                        $remaining = $this->remainingHours($target, $flown);
                        $progressPercent = $target > 0 ? min(100, ($flown / $target) * 100) : 0;
                        @endphp

                        <div
                            class="group grid grid-cols-1 gap-3 px-5 py-4 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_6rem_6rem_8rem] md:items-center hover:bg-gradient-to-r hover:from-slate-50 hover:to-transparent transition-all duration-200
                                {{ $selectedStudent && $selectedStudent->id === $student->id ? 'bg-indigo-50/50 border-l-2 border-l-indigo-500' : 'border-l-2 border-l-transparent' }}">

                            <!-- Estudiante -->
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                                        <x-filament::icon icon="heroicon-m-academic-cap"
                                            class="size-4 text-indigo-600" />
                                    </div>
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{
                                            $student->displayName() }}</div>
                                        <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500 mt-0.5">
                                            <span>{{ $student->customer?->email ?? 'Sin email' }}</span>
                                            <span>{{ $student->customer?->phone ?? 'Sin teléfono' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2 md:hidden">
                                    @if($student->is_active)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        Activo
                                    </span>
                                    @else
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500 ring-1 ring-slate-200">
                                        Inactivo
                                    </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Programa -->
                            <div class="text-sm text-slate-700">
                                <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Programa:</span>
                                {{ $enrollment?->program?->name ?? 'Sin inscripción' }}
                            </div>

                            <!-- Horas Voladas -->
                            <div class="text-sm font-semibold text-slate-900 tabular-nums font-mono">
                                <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Voladas:</span>
                                {{ $flown ?? '0.00' }}
                            </div>

                            <!-- Horas Restantes con barra de progreso -->
                            <div>
                                <span class="md:hidden text-xs font-medium text-slate-500 mr-2">Restantes:</span>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-sm tabular-nums font-mono {{ $remaining > 0 ? 'text-amber-600 font-semibold' : 'text-emerald-600 font-semibold' }}">
                                        {{ $remaining }}
                                    </span>
                                    @if($target > 0)
                                    <div class="flex-1 h-1.5 bg-slate-200 rounded-full overflow-hidden hidden md:block">
                                        <div class="h-full rounded-full transition-all duration-500 {{ $progressPercent >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                            style="width: {{ $progressPercent }}%"></div>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <button type="button" wire:click="selectStudent({{ $student->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                                    <x-filament::icon icon="heroicon-m-eye" class="size-3.5" />
                                    Ver
                                </button>
                                <button type="button" wire:click="editStudent({{ $student->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                                    <x-filament::icon icon="heroicon-m-pencil" class="size-3.5" />
                                    Editar
                                </button>
                            </div>
                        </div>
                        @empty
                        <div class="px-5 py-16 text-center">
                            <div
                                class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-slate-100 mb-5">
                                <x-filament::icon icon="heroicon-m-user-group" class="size-10 text-slate-400" />
                            </div>
                            <p class="text-base font-medium text-slate-600">No hay estudiantes registrados</p>
                            <p class="mt-2 text-sm text-slate-400 max-w-md mx-auto">
                                Usa "Nuevo estudiante" para crear el primer alumno y gestionar sus inscripciones.
                            </p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Detail Panel -->
        @if ($selectedStudent)
        <div class="rounded-xl border-2 border-indigo-200 bg-white shadow-lg overflow-hidden">
            <div class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center">
                        <x-filament::icon icon="heroicon-m-academic-cap" class="size-5 text-indigo-600" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $selectedStudent->displayName() }}</h2>
                        <p class="text-xs text-slate-500">Detalle de inscripciones y horas acreditadas</p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <!-- Enrollments List -->
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                            <x-filament::icon icon="heroicon-m-book-open" class="size-4 text-indigo-500" />
                            Historial de inscripciones
                        </h3>

                        <div class="divide-y divide-slate-100 rounded-lg border border-slate-200 overflow-hidden">
                            @forelse ($selectedStudent->enrollments as $enrollment)
                            @php
                            $targetHours = $enrollment->program?->target_flight_hours;
                            $flownHours = $enrollment->credited_flight_hours;
                            $remainingHours = $this->remainingHours($targetHours, $flownHours);
                            $progressPercent = $targetHours > 0 ? min(100, ($flownHours / $targetHours) * 100) : 0;
                            @endphp
                            <div class="p-4 hover:bg-slate-50 transition-colors">
                                <div class="flex items-start justify-between gap-3 mb-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900">
                                            {{ $enrollment->program?->name ?? 'Programa pendiente' }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-1">
                                            @if ($enrollment->status === 'active')
                                            <span class="inline-flex items-center gap-1 text-emerald-600">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                Activa
                                            </span>
                                            @elseif ($enrollment->status === 'paused')
                                            <span class="inline-flex items-center gap-1 text-amber-600">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                Pausada
                                            </span>
                                            @else
                                            <span class="inline-flex items-center gap-1 text-slate-500">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                {{ $enrollment->status }}
                                            </span>
                                            @endif
                                            · desde {{ $enrollment->started_on?->format('d/m/Y') }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Progress Bar -->
                                <div class="mb-3">
                                    <div class="flex justify-between text-xs text-slate-500 mb-1">
                                        <span>Progreso: {{ number_format($progressPercent, 1) }}%</span>
                                        <span>{{ $flownHours }} / {{ $targetHours }} hrs</span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-500 {{ $progressPercent >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                            style="width: {{ $progressPercent }}%"></div>
                                    </div>
                                </div>

                                <!-- Hours Grid -->
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="rounded-lg bg-slate-50 p-2 text-center">
                                        <div class="text-xs text-slate-500">Contratadas</div>
                                        <div class="text-sm font-bold text-slate-900 font-mono">{{ $targetHours ?? '—'
                                            }}</div>
                                    </div>
                                    <div class="rounded-lg bg-indigo-50 p-2 text-center">
                                        <div class="text-xs text-indigo-600">Voladas</div>
                                        <div class="text-sm font-bold text-indigo-700 font-mono">{{ $flownHours }}</div>
                                    </div>
                                    <div
                                        class="rounded-lg p-2 text-center {{ $remainingHours > 0 ? 'bg-amber-50' : 'bg-emerald-50' }}">
                                        <div
                                            class="text-xs {{ $remainingHours > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                            Restantes</div>
                                        <div
                                            class="text-sm font-bold {{ $remainingHours > 0 ? 'text-amber-700' : 'text-emerald-700' }} font-mono">
                                            {{ $remainingHours }}</div>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <div class="p-8 text-center text-sm text-slate-500">
                                Este estudiante todavía no tiene inscripciones.
                            </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Enrollment Form -->
                    <form wire:submit="saveEnrollment"
                        class="rounded-xl border-2 border-indigo-200 bg-gradient-to-br from-indigo-50 to-white p-5 shadow-sm h-fit">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-2 rounded-lg bg-indigo-100 text-indigo-600">
                                <x-filament::icon icon="heroicon-m-plus-circle" class="size-5" />
                            </div>
                            <h3 class="text-sm font-semibold text-slate-900">Gestionar inscripción</h3>
                        </div>

                        <div class="space-y-3">
                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700">Programa</label>
                                <select wire:model="enrollmentProgramId"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                    <option value="">Selecciona programa</option>
                                    @foreach ($programs as $program)
                                    <option value="{{ $program->id }}">{{ $program->name }}</option>
                                    @endforeach
                                </select>
                                @error('enrollmentProgramId')
                                <p class="text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700">Inicio</label>
                                <input type="date" wire:model="enrollmentStartedOn"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm" />
                                @error('enrollmentStartedOn')
                                <p class="text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700">Estado</label>
                                <select wire:model="enrollmentStatus"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm">
                                    <option value="active">Activa</option>
                                    <option value="paused">Pausada</option>
                                    <option value="completed">Completada</option>
                                </select>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700">Completada el</label>
                                <input type="date" wire:model="enrollmentCompletedOn"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm" />
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-slate-700">Notas</label>
                                <textarea wire:model="enrollmentNotes" rows="3"
                                    class="w-full rounded-lg border-slate-300 bg-white py-2.5 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all shadow-sm resize-none"
                                    placeholder="Observaciones de la inscripción..."></textarea>
                            </div>
                        </div>

                        <button type="submit"
                            class="mt-4 w-full inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-600 shadow-sm shadow-indigo-500/20 transition-all">
                            <x-filament::icon icon="heroicon-m-check" class="size-4" />
                            Guardar inscripción
                        </button>
                    </form>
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