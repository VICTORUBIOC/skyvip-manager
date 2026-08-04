<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-lg font-semibold text-slate-900">Configuración por aeronave</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Define costos unitarios y contadores independientes de Hobbs y Flight para cada matrícula.
                </p>
            </div>

            <form wire:submit="save" class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="text-sm font-medium text-slate-700" for="aircraftId">Aeronave</label>
                    <select id="aircraftId" wire:model.live="aircraftId" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Seleccione una aeronave</option>
                        @foreach ($this->aircraft() as $aircraft)
                            <option value="{{ $aircraft->id }}">
                                {{ $aircraft->registration }} · {{ $aircraft->aircraftModel?->manufacturer }} {{ $aircraft->aircraftModel?->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('aircraftId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700" for="fuelUnitCost">Costo galón (USD)</label>
                    <input id="fuelUnitCost" wire:model="fuelUnitCost" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    @error('fuelUnitCost') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700" for="aircraftHourlyCost">Costo avión/h (USD)</label>
                    <input id="aircraftHourlyCost" wire:model="aircraftHourlyCost" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    @error('aircraftHourlyCost') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700" for="currentHobbsHours">Hobbs actual</label>
                    <input id="currentHobbsHours" wire:model="currentHobbsHours" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    @error('currentHobbsHours') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700" for="currentFlightHours">Flight actual</label>
                    <input id="currentFlightHours" wire:model="currentFlightHours" inputmode="decimal" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    @error('currentFlightHours') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-end sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="rounded-lg bg-cyan-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-cyan-700">
                        Guardar parámetros
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-900">Aeronaves configuradas</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Aeronave</th>
                            <th class="px-6 py-3 text-right">Costo galón</th>
                            <th class="px-6 py-3 text-right">Costo avión/h</th>
                            <th class="px-6 py-3 text-right">Hobbs</th>
                            <th class="px-6 py-3 text-right">Flight</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($this->aircraft() as $aircraft)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3 font-medium text-slate-900">
                                    {{ $aircraft->registration }}
                                    <span class="font-normal text-slate-500">
                                        · {{ $aircraft->aircraftModel?->manufacturer }} {{ $aircraft->aircraftModel?->name }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right">{{ $aircraft->fuel_unit_cost ?? 'Pendiente' }}</td>
                                <td class="px-6 py-3 text-right">{{ $aircraft->aircraft_hourly_cost ?? 'Pendiente' }}</td>
                                <td class="px-6 py-3 text-right">{{ $aircraft->current_hobbs_hours }}</td>
                                <td class="px-6 py-3 text-right">{{ $aircraft->current_flight_hours }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">No hay aeronaves registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
