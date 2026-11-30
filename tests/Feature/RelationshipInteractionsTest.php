<?php

namespace Tests\Feature;

use App\Actions\RecordPlanVisit;
use App\Livewire\Relationship\RelationshipIndex;
use App\Models\MoodState;
use App\Models\Plan;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use App\Models\User;
use App\Support\Relationships\RelationshipHistoryEntries;
use App\Support\Relationships\RelationshipInteractions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** CHG-192: el historial de interacciones mueve el último contacto y la última vez que se vieron. */
class RelationshipInteractionsTest extends TestCase
{
    use RefreshDatabase;

    private Relationship $person;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-30 10:00:00');
        $this->actingAs(User::factory()->create());
        $this->person = Relationship::create(['full_name' => 'Adriana Poloche', 'category' => 'family']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_call_is_contact_but_not_seeing_each_other(): void
    {
        RelationshipInteractions::record($this->person, 'call', 'Hablamos de la boda');
        $person = $this->person->fresh();

        $this->assertTrue($person->last_contact_at->isToday());
        $this->assertNull($person->last_seen_at);
        $row = RelationshipHistoryEntries::for($person)->first();
        $this->assertSame(['Llamada', 'Interacción', 'Hablamos de la boda'], [$row['title'], $row['type'], $row['notes']]);
    }

    public function test_meeting_or_a_plan_moves_both_dates(): void
    {
        RelationshipInteractions::record($this->person, 'met', date: '2026-11-20');
        $this->assertSame('2026-11-20', $this->person->fresh()->last_seen_at->toDateString());

        $plan = Plan::factory()->for(auth()->user())->create(['title' => 'Café', 'status' => 'pending']);
        $visit = RecordPlanVisit::handle($plan, '2026-11-25', [$this->person->id]);
        $person = $this->person->fresh();
        $this->assertSame('2026-11-25', $person->last_contact_at->toDateString());
        $this->assertSame('2026-11-25', $person->last_seen_at->toDateString());

        $visit->delete();
        $this->assertSame('2026-11-20', $this->person->fresh()->last_seen_at->toDateString());
    }

    public function test_deleting_an_interaction_recalculates_the_dates(): void
    {
        RelationshipInteractions::record($this->person, 'message', date: '2026-11-10');
        $latest = RelationshipInteractions::record($this->person, 'message');
        $latest->delete();

        $this->assertSame('2026-11-10', $this->person->fresh()->last_contact_at->toDateString());
    }

    public function test_quick_contact_can_be_undone_from_the_list(): void
    {
        Livewire::test(RelationshipIndex::class)
            ->call('quickContact', $this->person->id)
            ->assertSee('Contacto con Adriana Poloche registrado')
            ->call('undoInteraction');

        $this->assertNull($this->person->fresh()->last_contact_at);
        $this->assertSame(0, RelationshipEvent::count());
    }

    public function test_the_dialog_records_type_note_and_mood(): void
    {
        $mood = MoodState::create(['emoji' => '🙂', 'text' => 'Bien', 'value' => 4, 'is_active' => true]);

        Livewire::test(RelationshipIndex::class)
            ->call('openInteraction', $this->person->id)
            ->assertSee('Registrar interacción con Adriana Poloche')
            ->set('interactionType', 'met')
            ->set('interactionMood', $mood->id)
            ->set('interactionNote', 'Almorzamos')
            ->call('saveInteraction')
            ->assertHasNoErrors();

        $person = $this->person->fresh();
        $this->assertTrue($person->last_seen_at->isToday());
        $this->assertSame(1, $person->moodEntries()->count());
        $this->assertSame('met', RelationshipEvent::first()->interaction_type);
    }

    public function test_completed_linked_tasks_appear_in_the_history(): void
    {
        $task = \App\Models\Task::create(['title' => 'Comprar regalo', 'completed' => true, 'completed_at' => now()]);
        \App\Models\TaskAssociation::create(['task_id' => $task->id, 'target_type' => 'relationship', 'target_id' => $this->person->id]);

        $this->assertTrue(RelationshipHistoryEntries::for($this->person, ['type' => 'task'])->contains('title', 'Comprar regalo'));
    }
}
