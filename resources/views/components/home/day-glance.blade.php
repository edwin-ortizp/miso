{{--
    Vistazo del día (CHG-189/190): todo el día en una pantalla del celular. Solo se ve por debajo de 768 px.
    `glance` sale de App\Support\DayGlance. `host` decide a dónde lleva cada toque:
    - panel: abre las hojas del Panel de pared (estado Alpine de wallPanel).
    - home: lleva a las tarjetas de Mi día o a su módulo.
    Tocar nunca completa nada aquí: abre el detalle.
--}}
@props(['glance', 'host' => 'home'])
@php
    $panel = $host === 'panel';
    // Cada destino es un enlace (href) o una acción Alpine (click) que abre una hoja.
    $targets = $panel ? [
        'agenda' => ['click' => 'dayIndex = 0; agendaOpen = true'],
        'habits' => ['click' => 'habitsOpen = true'],
        'water' => ['click' => 'waterOpen = true'],
        'tasks' => ['click' => 'dayIndex = 0; agendaOpen = true'],
        'focus' => ['click' => '$dispatch(\'panel-focus\', {})'],
        'mood' => ['click' => 'moodOpen = true'],
        'shopping' => ['click' => 'shoppingOpen = true'],
        'goal' => ['click' => 'goalsOpen = true'],
        'more' => ['href' => route('tasks.list')],
    ] : [
        'agenda' => ['href' => route('tasks.calendar'), 'navigate' => true],
        'habits' => ['href' => '#home-habits'],
        'water' => ['href' => '#home-quick'],
        'tasks' => ['href' => '#home-tasks'],
        'focus' => ['click' => '$dispatch(\'panel-focus\', {})'],
        'mood' => ['href' => '#home-quick'],
        'shopping' => ['href' => route('meals.shopping'), 'navigate' => true],
        'goal' => ['href' => route('goals'), 'navigate' => true],
        'more' => ['href' => route('tasks.list'), 'navigate' => true],
    ];
    $open = function (string $key) use ($targets): string {
        $target = $targets[$key];
        if (isset($target['href'])) {
            return 'href="'.e($target['href']).'"'.(! empty($target['navigate']) ? ' wire:navigate.hover' : '');
        }

        return 'type="button" @click="'.e($target['click']).'" aria-haspopup="dialog"';
    };
    $tag = fn (string $key) => isset($targets[$key]['href']) ? 'a' : 'button';

    $date = ucfirst($glance['date']->locale('es')->translatedFormat('l, j \d\e F'));
    $tasksLine = $glance['tasksTotal']
        ? $glance['tasksDone'].' de '.$glance['tasksTotal'].' '.($glance['tasksTotal'] === 1 ? 'tarea hecha' : 'tareas hechas')
        : 'Sin tareas programadas';
    $now = $glance['now'];
    $nowRange = $now ? $now['start']->format('H:i').($now['end'] ? ' – '.$now['end']->format('H:i') : '') : null;
    $priorityLabels = [
        'urgent-important' => ['urgent', 'Urgente e importante'],
        'not-urgent-important' => ['important', 'Importante'],
        'urgent-not-important' => ['soon', 'Urgente'],
        'not-urgent-not-important' => ['calm', 'Sin urgencia'],
    ];
    $kinds = ['task' => 'Tarea', 'plan' => 'Plan', 'person' => 'Persona', 'meal' => 'Comida'];
    $agendaExtra = $glance['agendaTotal'] - $glance['agenda']->count();
    $priorityExtra = $glance['priorityTotal'] - $glance['priorities']->count();
@endphp
<section {{ $attributes->class(['day-glance', 'day-glance--'.$host]) }} aria-label="Tu día de un vistazo">
    <header class="day-glance__header">
        <div class="day-glance__title">
            <h2>{{ $date }}</h2>
            <p>{{ $glance['blockLabel'] }} · {{ $tasksLine }}</p>
        </div>
        <div class="day-glance__actions" role="group" aria-label="{{ $panel ? 'Vista del panel' : 'Acciones del vistazo' }}">
            @if ($panel)
                <x-ui.icon-action icon="bi-arrow-clockwise" label="Actualizar panel" @click="refreshData()" x-bind:disabled="refreshState?.refreshing" />
                <x-ui.icon-action icon="bi-moon" label="Modo noche" @click="toggleNight()" x-bind:aria-pressed="night" />
            @else
                <x-ui.icon-action icon="bi-chevron-down" label="Ver detalle del día" href="#home-detail" />
            @endif
        </div>
    </header>

    <div class="day-glance__rings">
        @foreach ($glance['rings'] as $ring)
            <{{ $tag($ring['key']) }} {!! $open($ring['key']) !!} class="day-glance__ring" aria-label="{{ $ring['label'] }}: {{ $ring['value'] }}">
                <span class="wall-ring wall-ring--{{ $ring['key'] }} {{ $ring['percent'] >= 100 ? 'is-complete' : '' }}" style="--md-progress-value: {{ $ring['percent'] }}" aria-hidden="true">
                    <i class="bi {{ $ring['percent'] >= 100 ? 'bi-check-circle-fill' : $ring['icon'] }}"></i><b>{{ $ring['value'] }}</b>
                </span>
                <span aria-hidden="true">{{ $ring['label'] }}</span>
            </{{ $tag($ring['key']) }}>
        @endforeach
    </div>

    <div class="day-glance__now {{ $now && $now['current'] ? 'is-current' : '' }}" role="group" aria-labelledby="day-glance-now-{{ $host }}"
        @if ($now) x-data="dayGlanceNow({{ \Illuminate\Support\Js::from($now['start']->toIso8601String()) }}, {{ \Illuminate\Support\Js::from($now['end']?->toIso8601String()) }})" @endif>
        @if ($now)
            <button type="button" class="day-glance__now-main" @click="$dispatch('task-editor', {action: 'openForm', id: {{ \Illuminate\Support\Js::from($now['id']) }}})"
                aria-label="{{ $now['current'] ? 'Ahora' : 'Lo próximo' }}: {{ $now['title'] }}, {{ $nowRange }}. Abrir tarea">
                <span class="day-glance__now-head">
                    <span class="day-glance__badge" id="day-glance-now-{{ $host }}">{{ $now['current'] ? 'Ahora' : 'Lo próximo' }}</span>
                    <strong>{{ $now['title'] }}</strong>
                </span>
                <span class="day-glance__now-meta">
                    <x-ui.task-schedule-lock :locked="$now['scheduleLocked']" /><i class="bi bi-clock" aria-hidden="true"></i>
                    <span>{{ $nowRange }}</span><span aria-hidden="true">·</span><span x-text="status">{{ $now['current'] ? 'En curso' : 'Pronto' }}</span>
                </span>
                @if ($now['current'] && $now['end'])
                    <span class="day-glance__progress" role="progressbar" aria-label="Avance de {{ $now['title'] }}" aria-valuemin="0" aria-valuemax="100"
                        x-bind:aria-valuenow="progress" x-bind:style="`--day-glance-progress: ${progress}%`"><span></span></span>
                @endif
                @if ($glance['after'])
                    <small class="day-glance__after">Sigue {{ $glance['after']['time'] }} · {{ $glance['after']['title'] }}</small>
                @endif
            </button>
            <x-ui.icon-action emphasis="filled" size="lg" icon="bi-play-fill" label="Iniciar foco" class="day-glance__play"
                @click="$dispatch('panel-focus', {start: true, taskId: {{ \Illuminate\Support\Js::from($now['id']) }}})" />
        @else
            <{{ $tag('agenda') }} {!! $open('agenda') !!} class="day-glance__now-main" aria-label="Lo próximo: sin tareas con hora hoy. Abrir agenda">
                <span class="day-glance__now-head"><span class="day-glance__badge" id="day-glance-now-{{ $host }}">Lo próximo</span><strong>Sin tareas con hora hoy</strong></span>
                <span class="day-glance__now-meta">Puedes iniciar un foco libre</span>
            </{{ $tag('agenda') }}>
            <x-ui.icon-action emphasis="filled" size="lg" icon="bi-play-fill" label="Iniciar foco" class="day-glance__play" @click="$dispatch('panel-focus', {start: true})" />
        @endif
    </div>

    <{{ $tag('agenda') }} {!! $open('agenda') !!} class="day-glance__card day-glance__agenda" x-data="dayGlanceList"
        aria-label="Agenda de hoy: {{ $glance['agendaTotal'] }} {{ $glance['agendaTotal'] === 1 ? 'elemento' : 'elementos' }}. Abrir agenda">
        <span class="day-glance__card-head" aria-hidden="true">
            <i class="bi bi-calendar3"></i><span>Agenda</span><b class="day-glance__count">{{ $glance['agendaTotal'] }}</b>
        </span>
        <span class="day-glance__list day-glance__timeline" x-ref="list" data-glance-extra="{{ $agendaExtra }}">
            @forelse ($glance['agenda'] as $row)
                <span data-glance-item @class(['day-glance__event', 'day-glance__event--'.$row['kind'], 'is-done' => $row['done'], 'is-current' => $row['current'], 'is-untimed' => ! $row['time']])>
                    <span class="day-glance__dot" aria-hidden="true">@if ($row['done'])<i class="bi bi-check"></i>@endif</span>
                    @if ($row['time'])<span class="day-glance__time">{{ $row['time'] }}</span>@endif
                    <span class="day-glance__event-title">{{ $row['title'] }}</span>
                    <span class="visually-hidden">{{ $kinds[$row['kind']] ?? '' }}{{ $row['done'] ? ', hecho' : '' }}{{ $row['current'] ? ', ahora' : '' }}</span>
                </span>
            @empty
                <span class="day-glance__empty">Día libre: nada programado</span>
            @endforelse
        </span>
        <span class="day-glance__more" x-show="more > 0" x-text="`+${more} más`" @if ($agendaExtra <= 0) style="display: none" @endif>+{{ $agendaExtra }} más</span>
    </{{ $tag('agenda') }}>

    <div class="day-glance__card day-glance__priorities" role="group" aria-labelledby="day-glance-priorities-{{ $host }}" x-data="dayGlanceList">
        <span class="day-glance__card-head">
            <i class="bi bi-flag" aria-hidden="true"></i><span id="day-glance-priorities-{{ $host }}">Prioridades</span><b class="day-glance__count">{{ $glance['priorityTotal'] }}</b>
        </span>
        <div class="day-glance__list" x-ref="list" data-glance-extra="{{ $priorityExtra }}">
            @forelse ($glance['priorities'] as $task)
                @php
                    [$level, $levelLabel] = $priorityLabels[$task->priority] ?? $priorityLabels['not-urgent-not-important'];
                    $overdue = $task->end_date && $task->end_date->lt(now()->startOfDay());
                @endphp
                <button type="button" data-glance-item class="day-glance__priority" wire:key="day-glance-priority-{{ $host }}-{{ $task->id }}"
                    @click="$dispatch('task-editor', {action: 'openForm', id: {{ \Illuminate\Support\Js::from($task->id) }}})"
                    aria-label="{{ $task->title }}: {{ $levelLabel }}{{ $overdue ? ', vencida' : '' }}. Abrir tarea">
                    <span class="day-glance__level day-glance__level--{{ $level }}" aria-hidden="true"></span>
                    <span class="day-glance__priority-title">{{ $task->title }}</span>
                    @if ($overdue)<span class="day-glance__overdue" aria-hidden="true">Vencida</span>@endif
                </button>
            @empty
                <span class="day-glance__empty">Nada prioritario pendiente</span>
            @endforelse
        </div>
        <a {!! $open('more') !!} class="day-glance__more-pill" x-show="more > 0" @if ($priorityExtra <= 0) style="display: none" @endif
            x-bind:aria-label="`Ver ${more} tareas más`"><span x-text="`+${more} más`">+{{ $priorityExtra }} más</span><i class="bi bi-chevron-down" aria-hidden="true"></i></a>
    </div>

    <{{ $tag('habits') }} {!! $open('habits') !!} class="day-glance__card day-glance__habits"
        aria-label="Hábitos de la {{ mb_strtolower($glance['blockLabel']) }}: {{ $glance['habitsDone'] }} de {{ $glance['habitsTotal'] }}. Abrir hábitos">
        <span class="day-glance__card-head" aria-hidden="true">
            <i class="bi bi-flower1"></i><span>Hábitos · {{ $glance['blockLabel'] }}</span><b class="day-glance__count day-glance__count--plain">{{ $glance['habitsDone'] }}/{{ $glance['habitsTotal'] }}</b>
        </span>
        <span class="day-glance__chips" aria-hidden="true">
            @forelse ($glance['habits']->take(8) as $habit)
                <span @class(['day-glance__chip', 'is-done' => $habit['done']])>
                    @if ($habit['done'])<i class="bi bi-check-circle-fill"></i>@else<span class="day-glance__emoji">{{ $habit['icon'] ?? '✅' }}</span>@endif
                    <span>{{ $habit['name'] }}</span>
                </span>
            @empty
                <span class="day-glance__empty">Sin hábitos en este momento del día</span>
            @endforelse
        </span>
    </{{ $tag('habits') }}>

    <div class="day-glance__strip" role="group" aria-label="Seguimiento">
        <{{ $tag('mood') }} {!! $open('mood') !!} class="day-glance__pill"
            aria-label="Ánimo {{ $glance['mood']['label'] ?? 'sin registrar' }}, energía {{ $glance['energy'] ?? 'sin registrar' }}. Abrir ánimo y energía">
            <span aria-hidden="true">{{ $glance['mood']['emoji'] ?? '—' }}</span><span aria-hidden="true"><i class="bi bi-lightning-charge"></i>{{ $glance['energy'] ?? '—' }}</span>
        </{{ $tag('mood') }}>
        <{{ $tag('shopping') }} {!! $open('shopping') !!} class="day-glance__pill"
            aria-label="{{ $glance['shoppingCount'] }} {{ $glance['shoppingCount'] === 1 ? 'compra pendiente' : 'compras pendientes' }}. Abrir lista de compras">
            <i class="bi bi-cart3" aria-hidden="true"></i><span aria-hidden="true">{{ $glance['shoppingCount'] }}</span>
        </{{ $tag('shopping') }}>
        @if ($glance['goal'])
            <{{ $tag('goal') }} {!! $open('goal') !!} class="day-glance__pill day-glance__goal"
                aria-label="Objetivo {{ $glance['goal']['title'] }}{{ $glance['goal']['percent'] !== null ? ', '.$glance['goal']['percent'].' %' : '' }}. Abrir objetivos">
                <i class="bi bi-bullseye" aria-hidden="true"></i><span aria-hidden="true">{{ $glance['goal']['title'] }}</span>@if ($glance['goal']['percent'] !== null)<b aria-hidden="true">{{ $glance['goal']['percent'] }} %</b>@endif
            </{{ $tag('goal') }}>
        @endif
    </div>
</section>
