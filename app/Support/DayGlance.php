<?php

namespace App\Support;

use App\Livewire\Habit\HabitSettings;
use App\Models\DrinkLog;
use App\Models\EnergyEntry;
use App\Models\Goal;
use App\Models\HabitCompletion;
use App\Models\HabitDefinition;
use App\Models\MoodEntry;
use App\Models\PomodoroSession;
use App\Models\ShoppingItem;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos del vistazo del día (CHG-189/190), compartidos por Mi día y el Panel de pared.
 * El panel los arma con lo que ya consultó (`fromPanel`); Mi día consulta solo lo de hoy (`today`).
 */
class DayGlance
{
    /** Filas máximas que el servidor envía; la vista muestra las que caben completas. */
    public const AGENDA_LIMIT = 12;

    public const PRIORITY_LIMIT = 8;

    public static function fromPanel(array $data): array
    {
        ['tasks' => $priorities, 'total' => $priorityTotal] = DayTaskPriority::top(today(), self::PRIORITY_LIMIT);
        $last = $data['trend']->last();

        return self::build(
            rows: $data['week'][0]['rows'],
            currentTask: $data['currentTask'],
            nextTasks: $data['nextTasks'],
            habits: $data['habits'],
            completions: $data['completions'],
            block: $data['block'],
            water: [(float) $data['waterTotal'], (float) $data['waterGoal']],
            focus: [(int) $data['focusMinutes'], (int) $data['focusGoal']],
            mood: $last['mood'] ?? null,
            energy: $last['energy'] ?? null,
            priorities: $priorities,
            priorityTotal: $priorityTotal,
            shoppingCount: $data['shopping']->count(),
            goal: $data['goals']->first(),
        );
    }

    public static function today(): array
    {
        abort_unless(auth()->check(), 403);
        $today = today();
        ['week' => $week, 'tasks' => $tasks] = app(WallPanelData::class)->agenda($today, 1);
        ['tasks' => $priorities, 'total' => $priorityTotal] = DayTaskPriority::top($today, self::PRIORITY_LIMIT);

        return self::build(
            rows: $week[0]['rows'],
            currentTask: WallPanelData::currentTask($tasks),
            nextTasks: WallPanelData::nextTasks($week[0]['rows']),
            habits: HabitDefinition::orderBy('base_time')->get(),
            completions: HabitCompletion::whereDate('date', $today)->where('completed', true)->pluck('habit_id')->all(),
            block: WallPanelData::timeBlock(),
            water: [(float) DrinkLog::whereDate('date', $today)->sum('hydration_value'), (float) WaterGoal::forUser(auth()->user())],
            focus: [
                (int) floor(PomodoroSession::whereDate('date', $today)->where('completed', true)->sum('duration') / 60),
                (int) app(PomodoroSettings::class)->goalFor($today),
            ],
            mood: MoodEntry::with('moodState')->whereDate('date', $today)->latest('timestamp')->first(),
            energy: EnergyEntry::whereDate('date', $today)->latest('timestamp')->value('level'),
            priorities: $priorities,
            priorityTotal: $priorityTotal,
            shoppingCount: ShoppingItem::where('next_purchase', true)->count(),
            goal: Goal::where('status', 'active')->orderBy('due_date')->first(),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  Collection<int, array<string, mixed>>  $nextTasks
     * @param  Collection<int, HabitDefinition>  $habits
     * @param  list<int>  $completions
     * @param  array{0: float, 1: float}  $water
     * @param  array{0: int, 1: int}  $focus
     * @param  Collection<int, Task>  $priorities
     */
    private static function build(array $rows, ?Task $currentTask, Collection $nextTasks, Collection $habits, array $completions, string $block,
        array $water, array $focus, ?MoodEntry $mood, ?int $energy, Collection $priorities, int $priorityTotal, int $shoppingCount, ?Goal $goal): array
    {
        $now = $currentTask ? [
            'id' => $currentTask->id,
            'title' => $currentTask->title,
            'scheduleLocked' => (bool) $currentTask->schedule_locked,
            'start' => $currentTask->start_date,
            'end' => $currentTask->end_date && $currentTask->end_date->gt($currentTask->start_date) ? $currentTask->end_date : null,
            'current' => true,
        ] : null;
        if (! $now && ($next = $nextTasks->first())) {
            $task = Task::find($next['id']);
            $now = $task ? [
                'id' => $task->id,
                'title' => $task->title,
                'scheduleLocked' => (bool) $task->schedule_locked,
                'start' => $task->start_date,
                'end' => $task->end_date && $task->start_date && $task->end_date->gt($task->start_date) ? $task->end_date : null,
                'current' => false,
            ] : null;
        }
        $after = $now ? $nextTasks->first(fn ($row) => $row['id'] !== $now['id']) : null;

        $agenda = collect($rows)->map(fn ($row) => $row + ['current' => $now && $now['current'] && $row['kind'] === 'task' && $row['id'] === $now['id']]);
        $dayTasks = $agenda->where('kind', 'task');
        $tasksDone = $dayTasks->where('done', true)->count();

        $blockHabits = $habits->whereIn('time_of_day', [$block, 'anytime'])
            ->map(fn ($habit) => ['id' => $habit->id, 'name' => $habit->name, 'icon' => $habit->icon ?: null, 'done' => in_array($habit->id, $completions)])
            ->sortBy(fn ($habit) => $habit['done'] ? 1 : 0)->values();
        $habitsDone = count(array_intersect($completions, $habits->pluck('id')->all()));

        [$waterTotal, $waterGoal] = $water;
        [$focusMinutes, $focusGoal] = $focus;
        $percent = fn ($value, $goal) => $goal > 0 ? max(0, min(100, $value / $goal * 100)) : 0;
        $goalProgress = $goal ? GoalProgress::calculate($goal->numeric_goal, $goal->start_date, $goal->due_date) : null;

        return [
            'date' => today(),
            'block' => $block,
            'blockLabel' => HabitSettings::TIMES_OF_DAY[$block],
            'agenda' => $agenda->take(self::AGENDA_LIMIT)->values(),
            'agendaTotal' => $agenda->count(),
            'now' => $now,
            'after' => $after,
            'tasksDone' => $tasksDone,
            'tasksTotal' => $dayTasks->count(),
            'habits' => $blockHabits,
            'habitsDone' => $blockHabits->where('done', true)->count(),
            'habitsTotal' => $blockHabits->count(),
            'priorities' => $priorities,
            'priorityTotal' => $priorityTotal,
            'rings' => [
                ['key' => 'habits', 'label' => 'Hábitos', 'icon' => 'bi-check2-circle', 'value' => $habitsDone.'/'.$habits->count(), 'percent' => $percent($habitsDone, $habits->count())],
                ['key' => 'water', 'label' => 'Agua', 'icon' => 'bi-droplet', 'value' => round($percent($waterTotal, $waterGoal)).'%', 'percent' => $percent($waterTotal, $waterGoal)],
                ['key' => 'tasks', 'label' => 'Tareas', 'icon' => 'bi-list-check', 'value' => $tasksDone.'/'.$dayTasks->count(), 'percent' => $percent($tasksDone, $dayTasks->count())],
                ['key' => 'focus', 'label' => 'Min. foco', 'icon' => 'bi-bullseye', 'value' => $focusMinutes.'/'.$focusGoal, 'percent' => $percent($focusMinutes, $focusGoal)],
            ],
            'mood' => $mood ? ['emoji' => $mood->moodState?->emoji ?? $mood->emoji, 'label' => $mood->moodState?->text ?? $mood->text] : null,
            'energy' => $energy,
            'shoppingCount' => $shoppingCount,
            'goal' => $goal ? ['title' => $goal->title, 'percent' => $goalProgress ? (int) round($goalProgress['actualPercent']) : null] : null,
        ];
    }
}
