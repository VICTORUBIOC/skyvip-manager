<x-filament-panels::page>
    <div class="space-y-6">
        <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><label class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fecha desde</label><input type="date" wire:model.live="dateFrom" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></div>
            <div><label class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fecha hasta</label><input type="date" wire:model.live="dateTo" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></div>
            <div><label class="text-xs font-semibold uppercase tracking-wide text-slate-600">Aeronave</label><select wire:model.live="aircraftId" class="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Todas</option>@foreach($this->aircraft() as $aircraft)<option value="{{ $aircraft->id }}">{{ $aircraft->registration }}</option>@endforeach</select></div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4"><h2 class="text-lg font-semibold text-slate-900">Vuelos con cierre operacional</h2><p class="text-sm text-slate-500">Costos y rendimiento basados en parámetros y valores ya configurados.</p></div>
            <div class="overflow-x-auto">
                <table class="min-w-max w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr class="border-b border-slate-200"><th colspan="4" class="px-4 py-3">Operación</th><th colspan="2" class="px-4 py-3">Costos unitarios</th><th class="px-4 py-3">Vuelo</th><th colspan="2" class="px-4 py-3">Departure</th><th colspan="2" class="px-4 py-3">Arrival</th><th colspan="2" class="px-4 py-3">Horas voladas</th><th colspan="3" class="px-4 py-3">Combustible</th><th colspan="3" class="px-4 py-3">Costo operación</th><th colspan="7" class="px-4 py-3">Costeo real</th></tr>
                        <tr><th class="px-4 py-3">Cliente / Alumno</th><th class="px-4 py-3">Ruta</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Aeronave</th><th class="px-4 py-3">Costo galón</th><th class="px-4 py-3">Costo avión/h</th><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Hobbs inicial</th><th class="px-4 py-3">Flight inicial</th><th class="px-4 py-3">Hobbs final</th><th class="px-4 py-3">Flight final</th><th class="px-4 py-3">Hobbs volado</th><th class="px-4 py-3">Flight volado</th><th class="px-4 py-3">Fuel salida</th><th class="px-4 py-3">Fuel llegada</th><th class="px-4 py-3">Fuel consumido</th><th class="px-4 py-3">Costo fuel</th><th class="px-4 py-3">Costo avión</th><th class="px-4 py-3">Costo total</th><th class="px-4 py-3">Costo estimado</th><th class="px-4 py-3">Costo real</th><th class="px-4 py-3">Desviación</th><th class="px-4 py-3">Desviación %</th><th class="px-4 py-3">Costo real/h</th><th class="px-4 py-3">Cobrado</th><th class="px-4 py-3">Margen operativo</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($this->rows() as $row)
                            <tr class="hover:bg-slate-50/70">
                                @foreach(['client', 'route', 'flight_type', 'aircraft', 'fuel_unit_cost', 'aircraft_hourly_cost', 'date', 'hobbs_start', 'flight_start', 'hobbs_end', 'flight_end', 'hobbs_flight', 'flight_flight', 'fuel_departure', 'fuel_arrival', 'fuel_consumed', 'fuel_cost', 'aircraft_cost', 'total_cost'] as $field)
                                    <td class="whitespace-nowrap px-4 py-3 {{ in_array($field, ['fuel_cost', 'aircraft_cost', 'total_cost', 'real_hourly_cost', 'estimated_hourly_cost', 'deviation'], true) ? 'font-medium' : '' }}">{{ $row[$field] ?? 'Pendiente' }}</td>
                                @endforeach
                                <td @class(['whitespace-nowrap px-4 py-3 font-semibold', 'text-red-700' => $row['cost_deviation_status'] === 'danger', 'text-emerald-700' => $row['cost_deviation_status'] === 'success'])>{{ $row['estimated_cost'] }}</td>
                                <td @class(['whitespace-nowrap px-4 py-3 font-semibold', 'text-red-700' => $row['cost_deviation_status'] === 'danger', 'text-emerald-700' => $row['cost_deviation_status'] === 'success'])>{{ $row['real_cost'] }}</td>
                                <td @class(['whitespace-nowrap px-4 py-3 font-semibold', 'text-red-700' => $row['cost_deviation_status'] === 'danger', 'text-emerald-700' => $row['cost_deviation_status'] === 'success'])>{{ $row['cost_deviation_label'] }} · {{ $row['cost_deviation'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $row['cost_deviation_percentage'] ?? '—' }}{{ $row['cost_deviation_percentage'] !== null ? '%' : '' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $row['real_hourly_cost'] ?? '—' }}</td><td class="whitespace-nowrap px-4 py-3">{{ $row['collected_amount'] }}</td><td class="whitespace-nowrap px-4 py-3">{{ $row['operating_margin'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="26" class="px-6 py-10 text-center text-slate-500">No hay vuelos con cierre operacional para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
