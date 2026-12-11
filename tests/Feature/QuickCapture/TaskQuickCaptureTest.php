<?php

namespace Tests\Feature\QuickCapture;

use App\Livewire\Task\TaskEditor;
use App\Models\Task;
use App\Models\User;
use App\Support\QuickCapture\QuickCaptureResolver;
use App\Support\QuickCapture\TaskCaptureSchema;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskQuickCaptureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::create(2026, 12, 10, 10, 0, 0, 'America/Bogota'));
    }

    public function test_a_full_line_fills_the_editor_and_saves_the_task(): void
    {
        $user = $this->actingUser();
        $ana = $this->person($user, 'Ana Gómez');
        $user->taskCategories()->create(['key' => 'trabajo', 'name' => 'Trabajo']);

        $chips = QuickCaptureResolver::resolve('Llamar a @ana mañana 3pm #trabajo !1 ~30m', new TaskCaptureSchema, $user->id)->chips;
        $this->assertSame(['person', 'date', 'category', 'priority', 'duration'], array_column($chips, 'type'));
        $this->assertSame(['ok'], array_values(array_unique(array_column($chips, 'state'))));

        Livewire::test(TaskEditor::class)->call('openForm')
            ->call('previewCapture', 'Llamar a @ana mañana 3pm #trabajo !1 ~30m')
            ->assertSet('title', 'Llamar a Ana Gómez')
            ->assertSet('category', 'trabajo')
            ->assertSet('priority', 'urgent-important')
            ->assertSet('startDate', '2026-12-11')
            ->assertSet('startTime', '15:00')
            ->assertSet('endTime', '15:30')
            ->assertSet('estimatedTime', 30)
            ->call('save')
            ->assertHasNoErrors();

        $task = Task::firstWhere('title', 'Llamar a Ana Gómez');
        $this->assertSame('trabajo', $task->category);
        $this->assertSame('2026-12-11 15:00', $task->start_date->format('Y-m-d H:i'));
        $this->assertFalse((bool) $task->start_is_date);
        $this->assertTrue($task->relationships()->whereKey($ana->id)->exists());
    }

    public function test_a_number_that_is_not_a_time_creates_no_date(): void
    {
        $user = $this->actingUser();

        $this->assertSame([], QuickCaptureResolver::resolve('Revisar la tarea número 9 del gestor', new TaskCaptureSchema, $user->id)->chips);
        Livewire::test(TaskEditor::class)->call('openForm')
            ->call('previewCapture', 'Revisar la tarea número 9 del gestor')
            ->assertSet('title', 'Revisar la tarea número 9 del gestor')->assertSet('startDate', null);
    }

    public function test_an_ambiguous_person_is_never_linked_until_chosen(): void
    {
        $user = $this->actingUser();
        $first = $this->person($user, 'Juan Torres');
        $this->person($user, 'Juan Díaz');

        $chip = QuickCaptureResolver::resolve('Hablar con @juan', new TaskCaptureSchema, $user->id)->chips[0];
        $this->assertSame('ambiguous', $chip['state']);
        $this->assertCount(2, $chip['options']);

        $component = Livewire::test(TaskEditor::class)->call('openForm')->call('previewCapture', 'Hablar con @juan');
        $this->assertSame([], array_filter(array_column($component->get('relations'), 'id')));

        $component->call('previewCapture', 'Hablar con @juan', ['picks' => [$chip['key'] => $first->id]]);
        $this->assertContains($first->id, array_column($component->get('relations'), 'id'));
    }

    public function test_dismissing_a_chip_returns_its_text_and_clears_the_field(): void
    {
        $this->actingUser();

        Livewire::test(TaskEditor::class)->call('openForm')
            ->call('previewCapture', 'Pagar arriendo mañana 3pm')
            ->assertSet('startDate', '2026-12-11')
            ->call('previewCapture', 'Pagar arriendo mañana 3pm', ['dismissed' => ['date:date']])
            ->assertSet('title', 'Pagar arriendo mañana 3pm')->assertSet('startDate', null)->assertSet('startTime', null);
    }

    public function test_a_field_edited_by_hand_survives_the_line(): void
    {
        $this->actingUser();

        Livewire::test(TaskEditor::class)->call('openForm')
            ->call('previewCapture', 'Revisar !1')
            ->assertSet('priority', 'urgent-important')
            ->set('priority', 'not-urgent-not-important')
            ->call('previewCapture', 'Revisar')
            ->assertSet('priority', 'not-urgent-not-important');
    }

    public function test_the_guessed_meridiem_is_reported_and_can_be_flipped(): void
    {
        $user = $this->actingUser();

        $this->assertSame('pm', QuickCaptureResolver::resolve('Gym a las 7', new TaskCaptureSchema, $user->id)->chips[0]['meridiem']);
        Livewire::test(TaskEditor::class)->call('openForm')
            ->call('previewCapture', 'Gym a las 7')
            ->assertSet('startTime', '19:00')
            ->call('previewCapture', 'Gym a las 7', ['meridiem' => 'am'])
            ->assertSet('startTime', '07:00');
    }

    public function test_another_users_contacts_are_never_found_or_linked(): void
    {
        $other = User::factory()->create();
        $foreign = $this->person($other, 'Ana Ajena');
        $user = $this->actingUser();

        $result = QuickCaptureResolver::resolve('Ver a @ana', new TaskCaptureSchema, $user->id, ['picks' => ['person:ana' => $foreign->id]]);

        $this->assertSame([], $result->people);
        $this->assertSame('unmatched', $result->chips[0]['state']);
    }

    public function test_the_companion_chat_understands_dates_and_times(): void
    {
        $this->actingUser();

        Livewire::test(\App\Livewire\Task\TaskList::class)->call('quickCreateTasks', 'Comprar pan mañana 7am');

        $task = Task::firstWhere('title', 'Comprar pan');
        $this->assertNotNull($task);
        $this->assertSame('2026-12-11 07:00', $task->start_date->format('Y-m-d H:i'));
    }

    private function actingUser(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function person(User $user, string $name)
    {
        $circle = $user->circles()->create(['name' => 'Amistades']);

        return $user->relationships()->create(['circle_id' => $circle->id, 'full_name' => $name, 'category' => 'amistad']);
    }
}
