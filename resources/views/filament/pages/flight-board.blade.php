<x-filament-panels::page>
    <div class="space-y-6">
        <section class="grid gap-3 sm:grid-cols-3">
            @foreach ($this->summaryItems() as $item)
                <div class="min-w-0 rounded-lg border border-slate-200 bg-white p-4">
                    <div class="text-xs uppercase tracking-normal text-slate-600">{{ $item['label'] }}</div>
                    <div class="wrap-anywhere mt-2 text-2xl font-semibold text-slate-950">{{ $item['value'] }}</div>
                </div>
            @endforeach
        </section>

        <section class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4 md:flex-row md:items-end md:justify-between">
            <label class="space-y-1 text-sm">
                <span class="text-slate-700">Fecha</span>
                <input wire:model.live="selectedDate" type="date" class="rounded-md border-slate-200 bg-white text-slate-900" />
            </label>

            <div class="inline-flex rounded-md border border-slate-200 p-1">
                <button wire:click="setViewMode('day')" class="rounded px-3 py-1 text-sm {{ $viewMode === 'day' ? 'bg-cyan-500 text-slate-950' : 'text-slate-700' }}">Dia</button>
                <button wire:click="setViewMode('week')" class="rounded px-3 py-1 text-sm {{ $viewMode === 'week' ? 'bg-cyan-500 text-slate-950' : 'text-slate-700' }}">Semana</button>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-slate-200">
            <div class="hidden grid-cols-6 gap-3 bg-white px-4 py-3 text-xs font-semibold uppercase tracking-normal text-slate-600 md:grid">
                <div>Hora</div>
                <div>Aeronave</div>
                <div>Cliente</div>
                <div>Ruta</div>
                <div>Estado</div>
                <div>Detalle</div>
            </div>

            <div class="divide-y divide-slate-200 bg-white">
                @forelse ($this->agendaFlights() as $flight)
                    <div class="grid grid-cols-1 gap-3 px-4 py-4 text-sm text-slate-900 md:grid-cols-6 md:items-center">
                        <div>{{ $flight->scheduled_departure_at->timezone('America/Guayaquil')->format('H:i') }}</div>
                        <div class="min-w-0 truncate">{{ $flight->aircraft?->registration }}</div>
                        <div class="min-w-0 truncate">{{ $flight->customer?->name }}</div>
                        <div class="min-w-0 truncate">{{ $flight->route?->name ?? 'Sin ruta' }}</div>
                        <div><span class="rounded-md border border-cyan-400/30 px-2 py-1 text-xs text-cyan-700">{{ $flight->status->value }}</span></div>
                        <div>
                            <a href="{{ \App\Filament\Pages\FlightDetail::getUrl(['record' => $flight->id], panel: 'admin') }}" class="rounded-md border border-cyan-500/50 px-2 py-1 text-xs text-cyan-700">
                                Abrir
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-sm text-slate-600">No hay vuelos en el rango seleccionado.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
