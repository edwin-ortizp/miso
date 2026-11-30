<?php

namespace Tests\Feature;

use App\Actions\RecordPlanVisit;
use App\Livewire\Relationship\InteractionEditor;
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

        Livewire::test(InteractionEditor::class)
            ->call('openInteraction', $this->person->id)
            ->assertSee('Registrar interacción con Adriana Poloche')
            ->set('interactionType', 'met')
            ->set('interactionMood', $mood->id)
            ->set('interactionNote', 'Almorzamos')
            ->call('saveInteraction')
            ->assertHasNoErrors()
            ->assertDispatched(InteractionEditor::CHANGED_EVENT)
            ->assertSet('showInteractionForm', false);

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

    /** CHG-193 */
    public function test_the_mood_belongs_to_the_interaction(): void
    {
        $mood = MoodState::create(['emoji' => '🙂', 'text' => 'Bien', 'value' => 4, 'is_active' => true]);
        $event = RelationshipInteractions::record($this->person, 'met', 'Cena', $mood);

        $this->assertSame($event->id, $event->mood->relationship_event_id);
        $history = RelationshipHistoryEntries::for($this->person->fresh());
        $this->assertCount(1, $history);
        $this->assertStringContainsString('🙂 Bien', $history->first()['title']);

        $event->delete();
        $this->assertSame(0, \App\Models\MoodEntry::count());
    }

    public function test_an_interaction_can_be_edited_from_the_history(): void
    {
        $good = MoodState::create(['emoji' => '😄', 'text' => 'Genial', 'value' => 5, 'is_active' => true]);
        $event = RelationshipInteractions::record($this->person, 'message');

        Livewire::test(InteractionEditor::class)
            ->call('editInteraction', $event->id)
            ->assertSee('Editar interacción con Adriana Poloche')
            ->set('interactionType', 'call')
            ->set('interactionMood', $good->id)
            ->call('saveInteraction')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(['call', 'Llamada', 5], [$event->interaction_type, $event->title, (int) $event->mood->value]);
    }

    public function test_intimacy_is_only_for_a_partner_and_stays_private(): void
    {
        Livewire::test(InteractionEditor::class)
            ->call('openInteraction', $this->person->id)
            ->assertDontSee('Intimidad')
            ->set('interactionType', 'intimacy')
            ->call('saveInteraction')
            ->assertHasErrors('interactionType');

        $partner = Relationship::create(['full_name' => 'Alison Pino', 'category' => 'pareja']);
        $event = RelationshipInteractions::record($partner, 'intimacy');

        $this->assertTrue($event->is_sensitive);
        $this->assertTrue($partner->fresh()->last_seen_at->isToday());
        $this->assertFalse(RelationshipEvent::query()->visibleGlobally()->whereKey($event->id)->exists());
        $this->assertStringNotContainsString('Intimidad', json_encode(app(\App\Support\WallPanelData::class)->forToday()));
    }

    /** CHG-195: el diálogo es un componente aparte; la lista solo se refresca al guardar. */
    public function test_lists_open_the_editor_without_a_server_round_trip(): void
    {
        $this->get(route('relationships'))->assertOk()
            ->assertSee("\$dispatch('interaction-editor', {action: 'openInteraction', id: '{$this->person->id}'})", false)
            ->assertDontSee("openInteraction('{$this->person->id}')", false);

        Livewire::test(RelationshipIndex::class)
            ->call('quickContact', $this->person->id)
            ->assertSet('lastInteraction.name', 'Adriana Poloche')
            ->dispatch(InteractionEditor::CHANGED_EVENT)
            ->assertSet('lastInteraction', null);
    }

    public function test_adding_detail_reopens_the_editor_with_the_same_type(): void
    {
        Livewire::test(RelationshipIndex::class)
            ->call('quickContact', $this->person->id, 'call')
            ->call('detailInteraction')
            ->assertDispatched('interaction-editor', action: 'openInteraction', id: $this->person->id, prefill: ['interactionType' => 'call']);

        $this->assertSame(0, RelationshipEvent::count());
    }
}
