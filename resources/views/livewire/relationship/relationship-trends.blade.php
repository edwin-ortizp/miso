@php
    $interactionAction = ['label' => 'Registrar interacción', 'icon' => 'bi-chat-heart', 'action' => "openInteraction('".$relationship->id."')"];
    $typeIcons = \App\Support\Relationships\RelationshipInteractions::ICONS;
    $chart = fn (array $config) => json_encode($config, JSON_UNESCAPED_UNICODE);
@endphp

<x-module-shell module="relationships" :title="$relationship->full_name"
                :tabs="\App\Support\Ui\Tabs\PersonTabs::for($relationship)" :back="\App\Support\Ui\Tabs\PersonTabs::back()">
    <x-slot:actions>
        <x-module-actions :primary="$interactionAction" />
    </x-slot:actions>

    <div class="relationship-trends">
        {{-- Registro en un toque: lo más frecuente no debería pedir un formulario. --}}
        <section class="md-card-outlined relationship-trends__quick" aria-labelledby="trends-quick-title">
            <h2 id="trends-quick-title" class="md-title-small mb-2">Registrar en un toque</h2>
            <div class="md-chip-rail" role="group" aria-label="Tipos de interacción">
                @foreach ($types as $key => $label)
                    <x-ui.chip variant="assist" :icon="$typeIcons[$key]" wire:click="quickContact('{{ $relationship->id }}', '{{ $key }}')" wire:key="quick-{{ $key }}">{{ $label }}</x-ui.chip>
                @endforeach
            </div>
        </section>

        <div class="md-chip-rail" role="group" aria-label="Periodo">
            @foreach (\App\Support\Relationships\RelationshipTrends::RANGES as $value => $label)
                <x-ui.chip variant="filter" :selected="$weeks === $value" wire:click="setWeeks({{ $value }})" wire:key="range-{{ $value }}">{{ $label }}</x-ui.chip>
            @endforeach
        </div>

        <x-ui.metric-grid label="Resumen del periodo">
            <x-ui.metric label="Interacciones" :value="$trends['total']" :support="number_format($trends['perWeek'], 1, ',', '').' por semana'" icon="bi-chat-heart" tone="primary" />
            <x-ui.metric label="Veces que se vieron" :value="$trends['seen']" icon="bi-people" tone="success" />
            <x-ui.metric label="Ánimo promedio" :value="$trends['moodAverage'] !== null ? number_format($trends['moodAverage'], 1, ',', '') : null" unit="/ 5" icon="bi-emoji-smile" tone="info" />
            @if ($trends['intimacy'] !== null)
                <x-ui.metric label="Intimidad" :value="$trends['intimacy']" icon="bi-heart" tone="danger" />
            @endif
        </x-ui.metric-grid>

        @if ($trends['total'] === 0 && collect($trends['moodLine'])->filter()->isEmpty())
            <x-empty-state icon="bi-graph-up" title="Aún no hay interacciones en este periodo"
                           message="Registra lo que pasa con {{ $relationship->displayName() }} y aquí verás cómo evoluciona." />
        @else
            <section class="md-card-outlined relationship-trends__chart" aria-labelledby="trends-weekly">
                <h2 id="trends-weekly" class="md-title-small">Interacciones por semana</h2>
                <div wire:ignore wire:key="chart-weekly-{{ $weeks }}-{{ md5(json_encode($trends['series'])) }}" class="relationship-trends__canvas"
                     aria-hidden="true" inert
                     data-relationship-chart='{{ $chart(['type' => 'bar', 'stacked' => true, 'categories' => $trends['labels'], 'series' => $trends['series']]) }}'></div>
                <table class="md-visually-hidden">
                    <caption>Interacciones por semana</caption>
                    <tr><th>Tipo</th><th>Total</th></tr>
                    @foreach ($trends['series'] as $serie)<tr><td>{{ $serie['name'] }}</td><td>{{ array_sum($serie['data']) }}</td></tr>@endforeach
                </table>
            </section>

            <section class="md-card-outlined relationship-trends__chart" aria-labelledby="trends-mood">
                <h2 id="trends-mood" class="md-title-small">Cómo te sientes{{ $trends['smoothed'] ? ' (promedio de 4 semanas)' : ' por semana' }}</h2>
                @if (collect($trends['moodLine'])->filter()->isEmpty())
                    <p class="md-body-small relationship-trends__hint">Agrega cómo te sentiste al registrar una interacción para ver esta gráfica.</p>
                @else
                    <div wire:ignore wire:key="chart-mood-{{ $weeks }}-{{ md5(json_encode($trends['moodLine'])) }}" class="relationship-trends__canvas"
                             aria-hidden="true" inert
                         data-relationship-chart='{{ $chart(['type' => 'line', 'min' => 1, 'max' => 5, 'categories' => $trends['labels'], 'series' => [['key' => 'mood', 'name' => 'Ánimo', 'data' => $trends['moodLine']]]]) }}'></div>
                    <p class="md-visually-hidden">Ánimo de 1 a 5{{ $trends['smoothed'] ? ', promedio de 4 semanas' : '' }}: {{ collect($trends['labels'])->zip($trends['moodLine'])->filter(fn ($p) => $p[1] !== null)->map(fn ($p) => $p[0].' '.number_format($p[1], 1, ',', ''))->implode('; ') }}.</p>
                @endif
            </section>

            @if ($trends['moodByType'])
                <section class="md-card-outlined relationship-trends__chart" aria-labelledby="trends-by-type">
                    <h2 id="trends-by-type" class="md-title-small">Cómo te sientes según lo que hacen</h2>
                    <ul class="relationship-trends__bars">
                        @foreach ($trends['moodByType'] as $row)
                            <li>
                                <span class="relationship-trends__bar-label">{{ $row['name'] }}</span>
                                <span class="relationship-trends__bar" aria-hidden="true"><span style="width: {{ $row['average'] / 5 * 100 }}%"></span></span>
                                <span class="relationship-trends__bar-value">{{ number_format($row['average'], 1, ',', '') }} <small>({{ $row['count'] }})</small></span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>

    @include('livewire.relationship.partials.interaction-dialog')
</x-module-shell>
