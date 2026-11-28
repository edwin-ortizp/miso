<?php

namespace Tests\Feature\Home;

use App\Models\Task;
use App\Models\User;
use App\Support\DayTaskPriority;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CHG-189: Mi día y el Panel de pared comparten el orden de las prioridades del día. */
class DayTaskPriorityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 28)->setTime(15, 0));
        $this->actingAs(User::factory()->create());
    }

    public function test_orders_by_eisenhower_includes_overdue_and_reports_total(): void
    {
        Task::create(['title' => 'Sin urgencia', 'end_date' => today(), 'end_is_date' => true, 'priority' => 'not-urgent-not-important']);
        Task::create(['title' => 'Urgente', 'end_date' => today(), 'end_is_date' => true, 'priority' => 'urgent-not-important']);
        Task::create(['title' => 'Importante', 'end_date' => today(), 'end_is_date' => true, 'priority' => 'not-urgent-important']);
        Task::create(['title' => 'Vencida crítica', 'end_date' => today()->subDays(3), 'end_is_date' => true, 'priority' => 'urgent-important']);
        Task::create(['title' => 'Hecha', 'end_date' => today(), 'end_is_date' => true, 'priority' => 'urgent-important', 'completed' => true]);
        Task::create(['title' => 'Otro día', 'end_date' => today()->addDays(2), 'end_is_date' => true, 'priority' => 'urgent-important']);

        ['tasks' => $tasks, 'total' => $total] = DayTaskPriority::top(today(), 3);

        $this->assertSame(['Vencida crítica', 'Importante', 'Urgente'], $tasks->pluck('title')->all());
        $this->assertSame(4, $total);
    }

    public function test_accepts_the_date_string_used_by_mi_dia(): void
    {
        Task::create(['title' => 'Hoy', 'end_date' => today(), 'end_is_date' => true]);

        $this->assertSame(1, DayTaskPriority::top(today()->toDateString(), 5)['total']);
    }

    public function test_only_reads_the_authenticated_users_tasks(): void
    {
        Task::create(['title' => 'Propia', 'end_date' => today(), 'end_is_date' => true]);
        $this->actingAs(User::factory()->create());
        Task::create(['title' => 'Ajena', 'end_date' => today(), 'end_is_date' => true]);

        $this->assertSame(['Ajena'], DayTaskPriority::top(today(), 5)['tasks']->pluck('title')->all());
    }
}
