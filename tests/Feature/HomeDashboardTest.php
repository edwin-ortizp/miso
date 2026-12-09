<?php

namespace Tests\Feature;

use App\Livewire\Home\Dashboard;
use App\Models\DrinkLog;
use App\Models\DrinkType;
use App\Models\EnergyEntry;
use App\Models\HabitCompletion;
use App\Models\HabitDefinition;
use App\Models\MealPlanEntry;
use App\Models\MoodEntry;
use App\Models\MoodState;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-07-13 10:00:00', 'America/Bogota'));
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_renders_all_home_sections(): void
    {
        $meal = MealPlanEntry::create([
            'date' => now()->toDateString(),
            'meal_type' => 'almuerzo',
            'calories' => 620,
        ]);
        $meal->items()->create(['name' => 'Lentejas con arroz', 'position' => 0]);

        $this->get('/')->assertOk()->assertSee('data-module="home"', false);

        Livewire::test(Dashboard::class)
            ->assertSee('Registro rápido')
            ->assertSee('Lunes 13 de julio')
            ->assertSee('Hábitos')
            ->assertSee('Tareas por atender')
            ->assertSee('Comidas de hoy')
            ->assertSee('Lentejas con arroz')
            ->assertSee('Tendencia semanal')
            ->assertSeeHtml('data-dashboard-chart');
    }

    public function test_quick_add_water_applies_hydration_factor(): void
    {
        $coffee = DrinkType::create(['name' => 'Café', 'hydration_factor' => 0.8]);

        Livewire::test(Dashboard::class)
            ->call('quickAddWater', $coffee->id, 250);

        $log = DrinkLog::first();
        $this->assertNotNull($log);
        $this->assertSame(250, (int) $log->amount);
        $this->assertSame(200, (int) $log->hydration_value);
        $this->assertSame('2026-07-13', $log->date->toDateString());
    }

    public function test_save_mood_creates_entry_from_catalog_state(): void
    {
        $state = MoodState::create(['emoji' => '😄', 'text' => 'Feliz', 'value' => 5]);

        Livewire::test(Dashboard::class)
            ->call('saveMood', $state->id);

        $entry = MoodEntry::first();
        $this->assertNotNull($entry);
        $this->assertSame('😄', $entry->emoji);
        $this->assertSame('Feliz', $entry->text);
        $this->assertSame(5, (int) $entry->value);
    }

    public function test_save_energy_creates_entry_and_rejects_out_of_range_levels(): void
    {
        Livewire::test(Dashboard::class)
            ->call('saveEnergy', 4)
            ->call('saveEnergy', 9);

        $this->assertSame(1, EnergyEntry::count());
        $this->assertSame(4, (int) EnergyEntry::first()->level);
    }

    public function test_toggle_habit_completes_and_dispatches_feedback(): void
    {
        $habit = HabitDefinition::create(['name' => 'Meditar', 'time_of_day' => 'morning']);
        HabitDefinition::create(['name' => 'Leer', 'time_of_day' => 'night']);

        Livewire::test(Dashboard::class)
            ->call('toggleHabit', $habit->id)
            ->assertDispatched('habit-feedback');

        $this->assertTrue((bool) HabitCompletion::where('habit_id', $habit->id)->first()->completed);
    }

    public function test_pending_habits_only_show_current_time_block_and_anytime(): void
    {
        HabitDefinition::create(['name' => 'Estirar', 'time_of_day' => 'morning']);
        HabitDefinition::create(['name' => 'Leer', 'time_of_day' => 'night']);
        HabitDefinition::create(['name' => 'Hidratarse', 'time_of_day' => 'anytime']);

        Livewire::test(Dashboard::class)
            ->assertViewHas('pendingHabits', function ($habits) {
                return $habits->pluck('name')->all() === ['Estirar', 'Hidratarse'];
            });
    }

    public function test_toggle_task_completes_regular_task(): void
    {
        $task = Task::create([
            'task_code' => 11111,
            'title' => 'Pagar servicios',
            'end_date' => now(),
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Pagar servicios')
            ->call('toggleTask', $task->id)
            ->assertDispatched('task-completed');

        $this->assertTrue((bool) $task->fresh()->completed);
    }

    public function test_toggle_recurring_task_opens_dialog_and_confirm_schedules_next(): void
    {
        $task = Task::create([
            'task_code' => 22222,
            'title' => 'Regar plantas',
            'end_date' => now(),
            'is_recurrent' => true,
            'recurrence' => ['pattern' => 'custom', 'frequency' => 1, 'customDays' => 3],
        ]);

        Livewire::test(Dashboard::class)
            ->call('toggleTask', $task->id)
            ->assertSet('showRecurringCompletion', true)
            ->set('nextOccurrenceDate', '2026-07-16')
            ->call('confirmRecurringCompletion')
            ->assertSet('showRecurringCompletion', false);

        // La tarea viva se mueve a la próxima fecha; lo completado queda como copia de historial.
        $task->refresh();
        $this->assertFalse((bool) $task->completed);
        $this->assertSame('2026-07-16', $task->end_date->toDateString());
        $this->assertTrue(Task::where('is_recurrence_history', true)->where('completed', true)->where('recurrence_series_id', $task->recurrence_series_id)->exists());
    }

    public function test_weekly_trend_reports_seven_days_of_percentages(): void
    {
        $water = DrinkType::create(['name' => 'Agua', 'hydration_factor' => 1.0]);
        $habit = HabitDefinition::create(['name' => 'Meditar', 'time_of_day' => 'morning']);
        DrinkLog::create([
            'date' => '2026-07-12',
            'drink_type' => $water->name,
            'amount' => 1250,
            'hydration_value' => 1250,
            'time' => '09:00',
            'timestamp' => now()->timestamp,
            'drink_type_id' => $water->id,
        ]);
        HabitCompletion::create(['habit_id' => $habit->id, 'date' => '2026-07-12', 'completed' => true]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('weeklyTrend', function (array $trend) {
                $yesterday = $trend[5];

                return count($trend) === 7
                    && $yesterday['water'] === 50
                    && $yesterday['habits'] === 100;
            });
    }

    public function test_dashboard_shows_quick_create_menu_and_editors(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Crear tarea')
            ->assertSee('Agregar plan')
            ->assertSee('Agregar compra')
            ->assertSee('Agregar hábito')
            ->assertSee('Registrar bebida')
            ->assertSeeLivewire('home.panel.quick-editor');
    }

    public function test_dashboard_refreshes_when_panel_changes(): void
    {
        Livewire::test(Dashboard::class)->dispatch('panel-changed')->assertOk();
    }

    /** CHG-075: bienvenida con la fecha y el check-in como pedido del compañero, sin la fila suelta. */
    public function test_home_hero_shows_date_and_asks_for_checkin(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSeeHtml('game-buddy-hero')
            ->assertSee('Lunes 13 de julio')
            ->assertSee('¿Cómo vas hoy?')
            ->assertSee('Hacer check-in')
            ->assertSee('Abre tu primera ball para conocer a tu compañero.')
            ->assertDontSee('Ya hiciste tu check-in de hoy.');
    }

    public function test_home_hero_acknowledges_checkin_done_and_reopens_sheet(): void
    {
        $state = MoodState::create(['emoji' => '😄', 'text' => 'Feliz', 'value' => 5]);

        Livewire::test(Dashboard::class)
            ->call('saveMood', $state->id)
            ->call('saveEnergy', 4)
            ->assertSee('Ya hiciste tu check-in de hoy.')
            ->assertDontSee('Hacer check-in')
            ->set('checkin', true)
            ->assertSet('checkin', true);
    }

    /** CHG-136: el resumen del día usa los mismos datos de las tarjetas y enlaza a cada bloque. */
    public function test_day_summary_shows_habits_tasks_water_and_mood_at_a_glance(): void
    {
        $done = HabitDefinition::create(['name' => 'Meditar', 'time_of_day' => 'morning']);
        HabitDefinition::create(['name' => 'Leer', 'time_of_day' => 'night']);
        HabitCompletion::create(['habit_id' => $done->id, 'date' => now()->toDateString(), 'completed' => true]);
        foreach (range(1, 7) as $i) {
            Task::create(['title' => "Pendiente {$i}", 'start_date' => now(), 'end_date' => now()]);
        }

        Livewire::test(Dashboard::class)
            ->assertViewHas('todayTaskCount', 7)
            ->assertViewHas('laterHabits', 1)
            ->assertSeeInOrder(['Tu día de un vistazo', 'Hábitos: 1 de 2', 'Tareas: 7 por atender', 'Agua: ', 'litros', 'Ánimo: sin registrar'])
            ->assertSee('7 pendientes')
            ->assertSee('Se muestran las 5 más importantes de 7.')
            ->assertSee('7 pendientes en total')
            ->assertSeeHtml('href="#home-habits"')
            ->assertSeeHtml('id="home-tasks"');
    }

    /** CHG-136: los formularios del + no piden sus listas hasta que se abren. */
    public function test_closed_panel_editors_do_not_load_their_option_lists(): void
    {
        \App\Models\Store::create(['name' => 'D1']);
        \App\Models\Circle::create(['name' => 'Familia', 'sort_order' => 1]);

        $queries = [];
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $this->get('/')->assertOk();

        foreach (['from "stores"', 'from "plan_tags"', 'from "circles"', 'from "habit_actions"'] as $table) {
            $this->assertSame([], array_values(array_filter($queries, fn (string $sql) => str_contains($sql, $table))),
                "Mi día consultó {$table} con el formulario cerrado.");
        }

        Livewire::test(\App\Livewire\Home\Panel\ShoppingEditor::class)
            ->assertViewHas('places', fn ($places) => $places->isEmpty())
            ->call('openPanelShopping')
            ->assertSet('showForm', true)
            ->assertSee('Buscar en el catálogo')
            ->assertViewHas('places', fn ($places) => $places->values()->all() === ['D1']);

        Livewire::test(\App\Livewire\Home\Panel\PlanEditor::class)
            ->assertViewHas('circleOptions', [])
            ->call('openPanelPlan')
            ->assertSet('showPlanForm', true)
            ->assertViewHas('circleOptions', fn ($circles) => in_array('Familia', $circles, true));

        Livewire::test(\App\Livewire\Home\Panel\HabitEditor::class)
            ->call('openPanelHabit')
            ->assertSet('showForm', true)
            ->set('name', 'Estirar')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);
        $this->assertTrue(HabitDefinition::where('name', 'Estirar')->exists());
    }

    public function test_mobile_home_opens_with_todays_glance_and_five_prioritized_tasks(): void
    {
        foreach (range(1, 6) as $i) {
            Task::create(['title' => 'Tarea '.$i, 'end_date' => today(), 'end_is_date' => true, 'priority' => $i === 6 ? 'urgent-important' : 'not-urgent-not-important']);
        }

        Livewire::test(Dashboard::class)
            ->assertSeeHtml('aria-label="Tu día de un vistazo"')
            ->assertSeeHtml('class="day-glance day-glance--home"')
            ->assertSeeHtml('href="'.route('tasks.calendar').'"')
            ->assertSeeHtml('href="#home-habits"')
            ->assertSeeHtml('href="#home-detail"')
            ->assertDontSee('Ver el día de un vistazo')
            ->assertViewHas('glance', fn ($glance) => $glance['priorityTotal'] === 6 && $glance['priorities']->first()->title === 'Tarea 6')
            ->assertViewHas('todayTaskCount', 6)
            ->assertViewHas('todayTasks', fn ($tasks) => $tasks->count() === 5 && $tasks->first()->title === 'Tarea 6');
    }

    public function test_glance_is_only_for_today(): void
    {
        Livewire::withQueryParams(['date' => today()->subDay()->toDateString()])
            ->test(Dashboard::class)
            ->assertViewHas('glance', null)
            ->assertDontSeeHtml('class="day-glance day-glance--home"');
    }
}
