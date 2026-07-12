<x-filament-panels::page>
    @php
        $students = $this->students();
        $selectedStudent = $this->selectedStudent();
        $programs = $this->programs();
    @endphp

    <div class="space-y-6">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($this->summaryItems() as $item)
                <article class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                    <div class="text-sm text-[var(--skyvip-text-muted)]">{{ $item['label'] }}</div>
                    <div class="mt-2 text-2xl font-semibold text-[var(--skyvip-text)] tabular-nums">{{ $item['value'] }}</div>
                </article>
            @endforeach
        </section>

        <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">Estudiantes</h2>
                    <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">Crea alumnos y gestiona sus inscripciones de programa.</p>
                </div>

                <button
                    type="button"
                    wire:click="openCreateForm"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm md:w-auto"
                >
                    <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                    Nuevo estudiante
                </button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_12rem]">
                <label class="min-w-0">
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Buscar</span>
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm text-[var(--skyvip-text)]"
                        placeholder="Nombre, email o telefono"
                    />
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Estado</span>
                    <select wire:model.live="statusFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm text-[var(--skyvip-text)]">
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                        <option value="all">Todos</option>
                    </select>
                </label>
            </div>

            @if ($showStudentForm)
                <form wire:submit="saveStudent" class="mt-4 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface-muted)] p-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <label class="min-w-0">
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Cliente persona</span>
                            <select wire:model="studentCustomerId" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                                <option value="">Selecciona cliente</option>
                                @foreach ($this->personCustomers() as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->displayName() }} · {{ $customer->identification_number ?? 'sin identificacion' }}</option>
                                @endforeach
                            </select>
                            @error('studentCustomerId') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                        </label>

                        <label class="min-w-0 md:col-span-2">
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Notas academicas</span>
                            <textarea wire:model="studentNotes" rows="2" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm"></textarea>
                            @error('studentNotes') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                        </label>

                        <label class="flex items-center gap-2 pt-6 text-sm text-[var(--skyvip-text)]">
                            <input type="checkbox" wire:model="studentIsActive" class="rounded border-[var(--skyvip-border)]" />
                            Estudiante activo
                        </label>
                    </div>

                    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="$set('showStudentForm', false)" class="rounded-lg border border-[var(--skyvip-border)] px-4 py-2 text-sm font-medium text-[var(--skyvip-text)]">Cancelar</button>
                        <button type="submit" class="rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white">{{ $editingStudentId ? 'Guardar cambios' : 'Crear estudiante' }}</button>
                    </div>
                </form>
            @endif

            <div class="mt-4 overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                <div class="hidden grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_8rem_9rem_10rem] gap-3 bg-[var(--skyvip-surface-muted)] px-4 py-3 text-xs font-semibold uppercase text-[var(--skyvip-text-muted)] md:grid">
                    <div>Estudiante</div>
                    <div>Programa</div>
                    <div>Voladas</div>
                    <div>Restantes</div>
                    <div class="text-right">Acciones</div>
                </div>

                <div class="divide-y divide-[var(--skyvip-border)]">
                    @forelse ($students as $student)
                        @php
                            $enrollment = $student->enrollments->first();
                            $target = $enrollment?->program?->target_flight_hours;
                            $flown = $enrollment?->credited_flight_hours;
                            $remaining = $this->remainingHours($target, $flown);
                        @endphp

                        <article class="grid grid-cols-1 gap-3 bg-white px-4 py-4 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_8rem_9rem_10rem] md:items-center">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $student->displayName() }}</div>
                                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-[var(--skyvip-text-muted)]">
                                    <span>{{ $student->customer?->email ?? 'Sin email' }}</span>
                                    <span>{{ $student->customer?->phone ?? 'Sin telefono' }}</span>
                                    <span>{{ $student->is_active ? 'Activo' : 'Inactivo' }}</span>
                                </div>
                            </div>
                            <div class="min-w-0 text-sm text-[var(--skyvip-text)]">{{ $enrollment?->program?->name ?? 'Sin inscripcion' }}</div>
                            <div class="text-sm tabular-nums text-[var(--skyvip-text)]">{{ $flown ?? '0.00' }}</div>
                            <div class="text-sm tabular-nums text-[var(--skyvip-text-muted)]">{{ $remaining }}</div>
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <button type="button" wire:click="selectStudent({{ $student->id }})" class="rounded-md border border-[var(--skyvip-border)] px-3 py-1.5 text-xs font-medium">Ver</button>
                                <button type="button" wire:click="editStudent({{ $student->id }})" class="rounded-md bg-[var(--skyvip-primary)] px-3 py-1.5 text-xs font-semibold text-white">Editar</button>
                            </div>
                        </article>
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">
                            No hay estudiantes con estos filtros. Usa “Nuevo estudiante” para crear el primero.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        @if ($selectedStudent)
            <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">{{ $selectedStudent->displayName() }}</h2>
                        <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">Detalle de inscripciones y horas acreditadas.</p>

                        <div class="mt-4 divide-y divide-[var(--skyvip-border)] overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                            @forelse ($selectedStudent->enrollments as $enrollment)
                                <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-[minmax(0,1fr)_7rem_7rem_7rem] md:items-center">
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-[var(--skyvip-text)]">{{ $enrollment->program?->name ?? 'Programa pendiente' }}</div>
                                        <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $enrollment->status }} · desde {{ $enrollment->started_on?->format('d/m/Y') }}</div>
                                    </div>
                                    <div class="text-sm text-[var(--skyvip-text-muted)]">Contratadas<br><span class="font-semibold text-[var(--skyvip-text)]">{{ $enrollment->program?->target_flight_hours ?? 'No definido' }}</span></div>
                                    <div class="text-sm text-[var(--skyvip-text-muted)]">Voladas<br><span class="font-semibold text-[var(--skyvip-text)]">{{ $enrollment->credited_flight_hours }}</span></div>
                                    <div class="text-sm text-[var(--skyvip-text-muted)]">Restantes<br><span class="font-semibold text-[var(--skyvip-text)]">
                                        {{ $this->remainingHours($enrollment->program?->target_flight_hours, $enrollment->credited_flight_hours) }}
                                    </span></div>
                                </div>
                            @empty
                                <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">Este estudiante todavia no tiene inscripciones.</div>
                            @endforelse
                        </div>
                    </div>

                    <form wire:submit="saveEnrollment" class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface-muted)] p-4">
                        <h3 class="text-sm font-semibold text-[var(--skyvip-text)]">Gestionar inscripcion</h3>

                        <div class="mt-3 space-y-3">
                            <label class="block">
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Programa</span>
                                <select wire:model="enrollmentProgramId" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                                    <option value="">Selecciona programa</option>
                                    @foreach ($programs as $program)
                                        <option value="{{ $program->id }}">{{ $program->name }}</option>
                                    @endforeach
                                </select>
                                @error('enrollmentProgramId') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                            </label>

                            <label class="block">
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Inicio</span>
                                <input type="date" wire:model="enrollmentStartedOn" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                @error('enrollmentStartedOn') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                            </label>

                            <label class="block">
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Estado</span>
                                <select wire:model="enrollmentStatus" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                                    <option value="active">Activa</option>
                                    <option value="paused">Pausada</option>
                                    <option value="completed">Completada</option>
                                </select>
                            </label>

                            <label class="block">
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Completada el</span>
                                <input type="date" wire:model="enrollmentCompletedOn" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                            </label>

                            <label class="block">
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Notas</span>
                                <textarea wire:model="enrollmentNotes" rows="3" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm"></textarea>
                            </label>
                        </div>

                        <button type="submit" class="mt-4 w-full rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white">Guardar inscripcion</button>
                    </form>
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
