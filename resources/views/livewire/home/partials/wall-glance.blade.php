{{--
    Vistazo móvil del Panel de pared (CHG-189): el día completo en una pantalla, sin scroll.
    Solo se muestra por debajo de 768 px; cada bloque abre su detalle con las hojas existentes del panel.
    El servidor envía un máximo de filas; `wallGlanceList` muestra solo las que caben completas y suma las ocultas al «+N más».
--}}
@php
    $glanceAgenda = collect($week[0]['rows']);
    $glanceAgendaShown = $glanceAgenda->take(12);
    $glanceKinds = ['task' => 'Tarea', 'plan' => 'Plan', 'person' => 'Persona', 'meal' => 'Comida'];
    $glanceBlockLabel = \App\Livewire\Habit\HabitSettings::TIMES_OF_DAY[$block];
    $glanceHabits = $habits->whereIn('time_of_day', [$block, 'anytime'])
        ->sortBy(fn ($habit) => in_array($habit->id, $completions) ? 1 : 0)->values();
    $glanceHabitsDone = $glanceHabits->filter(fn ($habit) => in_array($habit->id, $completions))->count();
    $glanceHabitsShown = $glanceHabits->take(8);
    $glanceNow = $currentTask
        ? ['id' => $currentTask->id, 'title' => $currentTask->title, 'scheduleLocked' => $currentTask->schedule_locked, 'time' => $currentTask->start_date->format('H:i')]
        : $nextTasks->first();
    $glanceAfter = $glanceNow ? $nextTasks->first(fn ($task) => $task['id'] !== $glanceNow['id']) : null;
    $glanceMood = $trend->last()['mood'] ?? null;
    $glanceEnergy = $trend->last()['energy'] ?? null;
    $glanceGoal = $goals->first();
    $glanceGoalProgress = $glanceGoal ? \App\Support\GoalProgress::calculate($glanceGoal->numeric_goal, $glanceGoal->start_date, $glanceGoal->due_date) : null;
    $glancePriorityBadges = ['urgent-important' => '🔴', 'not-urgent-important' => '🟡', 'urgent-not-important' => '🟠', 'not-urgent-not-important' => '⚪'];
@endphp
<section class="wall-glance" aria-label="Tu día de un vistazo">
    <div class="wall-glance__hero">
        <div class="wall-glance__clock">
            <strong x-text="clock"></strong>
            <span><span x-text="dateLabel"></span> · {{ $glanceBlockLabel }}</span>
        </div>
        <div class="wall-glance__controls" role="group" aria-label="Vista del panel">
            <x-ui.icon-action icon="bi-arrow-clockwise" label="Actualizar panel" @click="refreshData()" x-bind:disabled="refreshState?.refreshing" />
            <x-ui.icon-action icon="bi-moon" label="Modo noche" @click="toggleNight()" x-bind:aria-pressed="night" />
        </div>
        <div class="wall-glance__rings">
            @foreach ($rings as [$label, $value, $percent, $action])
                <button type="button" class="md-btn-text wall-ring-button" @click="{{ $action }}" aria-haspopup="dialog" aria-label="{{ $label }}: {{ $value }}">
                    <span class="wall-ring wall-ring--{{ ['habits', 'water', 'tasks', 'focus'][$loop->index] }}" style="--md-progress-value: {{ min(100, max(0, $percent)) }}"><b>{{ $value }}</b></span>
                    <span>{{ $label }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <button type="button" class="md-btn-text wall-glance__block wall-glance__agenda" x-data="wallGlanceList" @click="dayIndex = 0; agendaOpen = true" aria-haspopup="dialog"
            aria-label="Agenda de hoy: {{ $glanceAgenda->count() }} {{ $glanceAgenda->count() === 1 ? 'elemento' : 'elementos' }}. Abrir agenda">
        <span class="wall-glance__head"><i class="bi bi-calendar3" aria-hidden="true"></i> Agenda de hoy<b>{{ $glanceAgenda->count() }}</b></span>
        <span class="wall-glance__list" x-ref="list" data-glance-extra="{{ $glanceAgenda->count() - $glanceAgendaShown->count() }}">
            @forelse ($glanceAgendaShown as $row)
                <span data-glance-item class="wall-glance__row wall-row--{{ $row['kind'] }} {{ $row['done'] ? 'is-done' : '' }}">
                    <small>{{ $row['time'] ?? '—' }}</small><span>{{ $row['title'] }}</span>
                    <span class="visually-hidden">{{ $glanceKinds[$row['kind']] ?? '' }}{{ $row['done'] ? ', hecho' : '' }}</span>
                </span>
            @empty
                <span class="wall-muted">Día libre: nada programado</span>
            @endforelse
        </span>
        <span class="wall-glance__more" x-show="more > 0" x-text="`+${more} más`" @if ($glanceAgenda->count() <= $glanceAgendaShown->count()) style="display: none" @endif>+{{ $glanceAgenda->count() - $glanceAgendaShown->count() }} más</span>
    </button>

    <div class="wall-glance__block wall-glance__now" role="group" aria-labelledby="glance-now-title">
        @if ($glanceNow)
            <button type="button" class="md-btn-text wall-glance__now-main" wire:click="openDetail('task', '{{ $glanceNow['id'] }}')"
                    aria-label="{{ $currentTask ? 'Ahora' : 'Lo próximo' }}: {{ $glanceNow['time'] }} {{ $glanceNow['title'] }}. Abrir tarea">
                <span class="wall-glance__head" id="glance-now-title">{{ $currentTask ? 'Ahora' : 'Lo próximo' }}</span>
                <strong><x-ui.task-schedule-lock :locked="$glanceNow['scheduleLocked'] ?? false" />{{ $glanceNow['time'] }} · {{ $glanceNow['title'] }}</strong>
                @if ($glanceAfter)<small>Sigue {{ $glanceAfter['time'] }} · {{ $glanceAfter['title'] }}</small>@endif
            </button>
            <x-ui.icon-action emphasis="tonal" icon="bi-stopwatch" label="Iniciar foco" @click="$dispatch('panel-focus', {start: true, taskId: {{ \Illuminate\Support\Js::from($glanceNow['id']) }}})" />
        @else
            <button type="button" class="md-btn-text wall-glance__now-main" @click="dayIndex = 0; agendaOpen = true" aria-haspopup="dialog"
                    aria-label="Lo próximo: sin tareas con hora hoy. Abrir agenda">
                <span class="wall-glance__head" id="glance-now-title">Lo próximo</span>
                <strong>Sin tareas con hora hoy</strong>
            </button>
            <x-ui.icon-action emphasis="tonal" icon="bi-stopwatch" label="Iniciar foco" @click="$dispatch('panel-focus', {start: true})" />
        @endif
    </div>

    <div class="wall-glance__block wall-glance__priorities" role="group" aria-labelledby="glance-priorities-title" x-data="wallGlanceList">
        <span class="wall-glance__head" id="glance-priorities-title"><i class="bi bi-flag" aria-hidden="true"></i> Prioridades<b>{{ $priorityTotal }}</b></span>
        <div class="wall-glance__list" x-ref="list" data-glance-extra="{{ $priorityTotal - $priorityTasks->count() }}">
        @forelse ($priorityTasks as $task)
            @php($glanceOverdue = $task->end_date && $task->end_date->lt(now()->startOfDay()))
            <button type="button" data-glance-item class="md-btn-text wall-glance__priority" wire:key="glance-priority-{{ $task->id }}" wire:click="openDetail('task', '{{ $task->id }}')"
                    aria-label="Prioridad {{ $loop->iteration }}: {{ $task->title }}{{ $glanceOverdue ? ', vencida' : '' }}. Abrir tarea">
                <b aria-hidden="true">{{ $loop->iteration }}</b>
                <span>{{ $glancePriorityBadges[$task->priority] ?? '' }} {{ $task->title }}</span>
                @if ($glanceOverdue)<small aria-hidden="true">Vencida</small>@endif
            </button>
        @empty
            <span class="wall-muted">Nada prioritario pendiente</span>
        @endforelse
        </div>
        <span class="wall-glance__more" x-show="more > 0" x-text="`+${more} más`" @if ($priorityTotal <= $priorityTasks->count()) style="display: none" @endif>+{{ $priorityTotal - $priorityTasks->count() }} más</span>
    </div>

    <button type="button" class="md-btn-text wall-glance__block wall-glance__habits" @click="habitsOpen = true" aria-haspopup="dialog"
            aria-label="Hábitos de la {{ mb_strtolower($glanceBlockLabel) }}: {{ $glanceHabitsDone }} de {{ $glanceHabits->count() }}. Abrir hábitos">
        <span class="wall-glance__head"><i class="bi bi-check2-square" aria-hidden="true"></i> Hábitos · {{ $glanceBlockLabel }}<b>{{ $glanceHabitsDone }}/{{ $glanceHabits->count() }}</b></span>
        <span class="wall-glance__chips">
            @forelse ($glanceHabitsShown as $habit)
                @php($glanceHabitDone = in_array($habit->id, $completions))
                <span class="wall-glance__chip {{ $glanceHabitDone ? 'is-done' : '' }}"><i class="bi {{ $glanceHabitDone ? 'bi-check-circle-fill' : 'bi-circle' }}" aria-hidden="true"></i>{{ $habit->name }}</span>
            @empty
                <span class="wall-muted">Sin hábitos en este momento del día</span>
            @endforelse
        </span>
    </button>

    <div class="wall-glance__strip" role="group" aria-label="Seguimiento">
        <button type="button" class="md-btn-text" @click="moodOpen = true" aria-haspopup="dialog"
                aria-label="Ánimo {{ $glanceMood?->moodState?->name ?? 'sin registrar' }}, energía {{ $glanceEnergy ?? 'sin registrar' }}. Abrir ánimo y energía">
            <span aria-hidden="true">{{ $glanceMood?->moodState?->emoji ?? '—' }}</span><span aria-hidden="true"><i class="bi bi-lightning-charge"></i>{{ $glanceEnergy ?? '—' }}</span>
        </button>
        <button type="button" class="md-btn-text" @click="shoppingOpen = true" aria-haspopup="dialog"
                aria-label="{{ $shopping->count() }} {{ $shopping->count() === 1 ? 'compra pendiente' : 'compras pendientes' }}. Abrir lista de compras">
            <i class="bi bi-cart3" aria-hidden="true"></i><span aria-hidden="true">{{ $shopping->count() }}</span>
        </button>
        @if ($glanceGoal)
            <button type="button" class="md-btn-text wall-glance__goal" @click="goalsOpen = true" aria-haspopup="dialog"
                    aria-label="Objetivo {{ $glanceGoal->title }}{{ $glanceGoalProgress ? ', '.round($glanceGoalProgress['actualPercent']).' %' : '' }}. Abrir objetivos">
                <i class="bi bi-bullseye" aria-hidden="true"></i><span aria-hidden="true">{{ $glanceGoal->title }}</span>@if ($glanceGoalProgress)<b aria-hidden="true">{{ round($glanceGoalProgress['actualPercent']) }} %</b>@endif
            </button>
        @endif
    </div>
</section>
