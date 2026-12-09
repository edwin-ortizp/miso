<x-module-shell module="vehicles" :title="$vehicle->name" :subtitle="trim($vehicle->make.' '.$vehicle->model).' · '.ucfirst($vehicle->vehicle_type)" icon="bi-car-front" :tabs="\App\Support\Ui\Tabs\VehicleTabs::for($vehicle, $energyUi)" :back="\App\Support\Ui\Tabs\VehicleTabs::back()">
    <x-slot:actions>
        <div class="d-flex align-items-center justify-content-end gap-2" role="group" aria-label="Acciones del vehículo">
            <x-ui.action variant="filled" shape="rectangle" accent="module" wire:click="editVehicle">Editar vehículo</x-ui.action>
            <x-ui.menu label="Más acciones del vehículo">
                <x-ui.menu-item icon="bi-tools" :href="route('vehicles.catalog')">Catálogo de mantenimientos</x-ui.menu-item>
                <x-ui.menu-item icon="bi-trash" tone="danger" wire:click="deleteVehicle('{{ $vehicle->id }}')"
                                wire:confirm="¿Eliminar este vehículo y todo su historial?">Eliminar vehículo</x-ui.menu-item>
            </x-ui.menu>
        </div>
    </x-slot:actions>

    <section class="vehicle-summary-grid">
        <article class="vehicle-identity-card md-card-elevated">
            @if($vehicle->photo_path)<img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="{{ $vehicle->name }}">@else<div class="vehicle-identity-card__placeholder"><i class="bi bi-car-front"></i></div>@endif
            <div><span>Contador actual</span><strong>{{ $vehicle->current_usage !== null ? number_format($vehicle->current_usage, 0, ',', '.').' '.$vehicle->usage_unit : 'Sin lectura' }}</strong><small>{{ $vehicle->registration_identifier ?: 'Sin placa o identificador' }}</small></div>
        </article>

        <article class="md-card-outlined vehicle-technical-card">
            <div class="vehicle-section-heading"><h2>Ficha técnica</h2></div>
            <dl><div><dt>Propulsión</dt><dd class="text-capitalize">{{ $vehicle->power_source }}</dd></div><div><dt>Transmisión</dt><dd class="text-capitalize">{{ str_replace('_', ' ', $vehicle->transmission_type ?: '—') }}</dd></div><div><dt>Año</dt><dd>{{ $vehicle->year ?: '—' }}</dd></div><div><dt>VIN</dt><dd>{{ $vehicle->vin ?: '—' }}</dd></div><div><dt>Motor</dt><dd>{{ $vehicle->engine_displacement ? $vehicle->engine_displacement.' cc' : '—' }}</dd></div><div><dt>Tanque / batería</dt><dd>{{ $vehicle->tank_capacity ? $vehicle->tank_capacity.' L' : ($vehicle->battery_capacity ? $vehicle->battery_capacity.' kWh' : '—') }}</dd></div></dl>
        </article>
    </section>

    <section class="md-card-outlined vehicle-care-card">
        <div class="vehicle-section-heading"><div><h2>Próximos cuidados</h2><p>Fechas y lecturas que requieren atención.</p></div><a href="{{ route('vehicles.maintenance', $vehicle) }}" class="md-btn-text">Ver plan</a></div>
        <div class="vehicle-care-list">
            @forelse($plans->sortBy(fn ($plan) => ['vencido' => 0, 'proximo' => 1, 'al_dia' => 2][$plan->status_data['status']]) as $plan)
                @php($status = $plan->status_data['status'])
                <article class="vehicle-care-item is-{{ $status }}">
                    <div><strong>{{ $plan->template->name }}</strong><span>@if($plan->status_data['due_date']) Por tiempo: {{ $plan->status_data['due_date']->translatedFormat('d M Y') }} @endif @if($plan->status_data['due_usage']) · {{ number_format($plan->status_data['due_usage'], 0, ',', '.') }} {{ $vehicle->usage_unit }} @endif</span>
                    @if($plan->status_data['usage_projection'])<small>Estimado por uso: {{ $plan->status_data['projected_usage_date']->translatedFormat('d M Y') }} · {{ number_format($plan->status_data['usage_projection']['daily_rate'], 1, ',', '.') }} {{ $vehicle->usage_unit }}/día</small>@elseif($plan->status_data['due_usage'])<small>Estimación por uso: datos insuficientes.</small>@endif</div>
                    <span class="vehicle-status-chip">{{ str_replace('_', ' ', $status) }}</span>
                </article>
            @empty
                <x-ui.state variant="empty" icon="bi-tools" title="Sin planes activos"
                            message="Activa un mantenimiento para comenzar a recibir estimaciones.">
                    <x-slot:actions>
                        <x-ui.action variant="tonal" :href="route('vehicles.maintenance', $vehicle)">Configurar cuidados</x-ui.action>
                    </x-slot:actions>
                </x-ui.state>
            @endforelse
        </div>
    </section>

    @include('livewire.vehicle.partials.vehicle-form')
</x-module-shell>
