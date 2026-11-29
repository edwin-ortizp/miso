<?php

namespace Tests\Feature\Home;

use App\Models\Goal;
use App\Models\HabitCompletion;
use App\Models\HabitDefinition;
use App\Models\ShoppingItem;
use App\Models\Task;
use App\Models\User;
use App\Support\DayGlance;
use App\Support\WallPanelData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CHG-190: el vistazo de Mi día y el del panel salen de los mismos datos. */
class DayGlanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 28)->setTime(15, 10));
        $this->actingAs(User::factory()->create());
    }

    private function seedDay(): void
    {
        Task::create(['title' => 'Reunión', 'start_date' => today()->setTime(8, 0), 'end_date' => today()->setTime(9, 0), 'start_is_date' => false, 'completed' => true]);
        Task::create(['title' => 'Clase', 'start_date' => today()->setTime(15, 0), 'end_date' => today()->setTime(16, 30), 'start_is_date' => false]);
        Task::create(['title' => 'Gimnasio', 'start_date' => today()->setTime(18, 0), 'end_date' => today()->setTime(19, 0), 'start_is_date' => false]);
        Task::create(['title' => 'Mañana', 'start_date' => today()->addDay()->setTime(9, 0), 'start_is_date' => false]);
        Task::create(['title' => 'Informe', 'end_date' => today()->subDays(2), 'end_is_date' => true, 'priority' => 'urgent-important']);
        $stretch = HabitDefinition::create(['name' => 'Estirar', 'icon' => '🤸', 'time_of_day' => 'afternoon']);
        HabitDefinition::create(['name' => 'Leer', 'time_of_day' => 'anytime']);
        HabitDefinition::create(['name' => 'Dormir temprano', 'time_of_day' => 'night']);
        HabitCompletion::create(['habit_id' => $stretch->id, 'date' => today(), 'completed' => true]);
        Goal::create(['title' => 'Correr 10 km', 'status' => 'active']);
        ShoppingItem::create(['status' => 'available', 'name' => 'Pan', 'base_unit' => 'unit', 'next_purchase' => true, 'to_buy' => 1, 'stock' => 0]);
    }

    public function test_today_builds_agenda_now_habits_and_rings(): void
    {
        $this->seedDay();
        $glance = DayGlance::today();

        $this->assertSame(['Clase', 'Gimnasio', 'Reunión'], $glance['agenda']->pluck('title')->all());
        $this->assertTrue($glance['agenda']->firstWhere('title', 'Clase')['current']);
        $this->assertSame('Clase', $glance['now']['title']);
        $this->assertTrue($glance['now']['current']);
        $this->assertSame('16:30', $glance['now']['end']->format('H:i'));
        $this->assertSame('Gimnasio', $glance['after']['title']);
        $this->assertSame(['tasksDone' => 1, 'tasksTotal' => 3], ['tasksDone' => $glance['tasksDone'], 'tasksTotal' => $glance['tasksTotal']]);
        $this->assertSame('Tarde', $glance['blockLabel']);
        $this->assertSame(['Leer', 'Estirar'], $glance['habits']->pluck('name')->all());
        $this->assertSame('🤸', $glance['habits']->last()['icon']);
        $this->assertSame(1, $glance['habitsDone']);
        $this->assertSame(['habits', 'water', 'tasks', 'focus'], array_column($glance['rings'], 'key'));
        $this->assertSame('1/3', $glance['rings'][0]['value']);
        $this->assertSame('Informe', $glance['priorities']->first()->title);
        $this->assertSame(1, $glance['shoppingCount']);
        $this->assertSame('Correr 10 km', $glance['goal']['title']);
    }

    public function test_without_a_current_task_the_next_one_is_shown(): void
    {
        $this->travelTo(today()->setTime(12, 0));
        $this->seedDay();
        $glance = DayGlance::today();

        $this->assertFalse($glance['now']['current']);
        $this->assertSame('Clase', $glance['now']['title']);
        $this->assertFalse($glance['agenda']->contains('current', true));
    }

    public function test_panel_and_home_agree(): void
    {
        $this->seedDay();
        $panel = DayGlance::fromPanel(app(WallPanelData::class)->forToday());
        $home = DayGlance::today();

        foreach (['agendaTotal', 'tasksDone', 'tasksTotal', 'habitsDone', 'habitsTotal', 'priorityTotal', 'shoppingCount', 'rings', 'goal'] as $key) {
            $this->assertEquals($home[$key], $panel[$key], $key);
        }
        $this->assertSame($home['now']['id'], $panel['now']['id']);
    }

    public function test_extracted_agenda_keeps_the_five_day_panel(): void
    {
        $this->seedDay();
        $week = app(WallPanelData::class)->forToday()['week'];

        $this->assertCount(5, $week);
        $this->assertTrue(collect($week[1]['rows'])->contains('title', 'Mañana'));
        $this->assertFalse(collect(DayGlance::today()['agenda'])->contains('title', 'Mañana'));
    }
}
