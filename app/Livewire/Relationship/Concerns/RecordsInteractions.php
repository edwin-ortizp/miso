<?php

namespace App\Livewire\Relationship\Concerns;

use App\Models\MoodState;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use App\Support\Relationships\RelationshipInteractions;
use Illuminate\Validation\Rule;

/** CHG-192: registrar una interacción con una persona (diálogo) o un contacto rápido con Deshacer. */
trait RecordsInteractions
{
    public bool $showInteractionForm = false;

    public ?string $interactionPersonId = null;

    public ?string $editingInteractionId = null;

    public string $interactionDate = '';

    public string $interactionType = 'message';

    public string $interactionMood = '';

    public string $interactionNote = '';

    /** @var array{id: string, name: string}|null */
    public ?array $lastInteraction = null;

    public function openInteraction(string $id, string $type = 'message'): void
    {
        $person = Relationship::findOrFail($id);
        $this->resetValidation();
        $this->interactionPersonId = $person->id;
        $this->editingInteractionId = null;
        $this->interactionDate = today()->toDateString();
        $this->interactionType = isset(RelationshipInteractions::typesFor($person)[$type]) ? $type : 'message';
        $this->interactionMood = '';
        $this->interactionNote = '';
        $this->showInteractionForm = true;
    }

    /** CHG-193: editar tipo, ánimo, nota y fecha de una interacción desde el Historial. */
    public function editInteraction(string $id): void
    {
        $event = RelationshipEvent::query()->whereNotNull('interaction_type')->with('mood')->findOrFail($id);
        $this->resetValidation();
        $this->interactionPersonId = $event->relationship_id;
        $this->editingInteractionId = $event->id;
        $this->interactionType = $event->interaction_type;
        $this->interactionMood = (string) ($event->mood?->mood_state_id ?? '');
        $this->interactionNote = (string) $event->notes;
        $this->interactionDate = $event->starts_on->toDateString();
        $this->showInteractionForm = true;
    }

    public function saveInteraction(): void
    {
        $person = Relationship::findOrFail($this->interactionPersonId);
        $this->validate([
            'interactionType' => ['required', Rule::in(array_keys(RelationshipInteractions::typesFor($person)))],
            'interactionMood' => ['nullable', 'string'],
            'interactionNote' => ['nullable', 'string', 'max:2000'],
            'interactionDate' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['interactionType' => 'tipo', 'interactionDate' => 'fecha']);
        $mood = $this->interactionMood !== '' ? MoodState::query()->find($this->interactionMood) : null;

        if ($this->editingInteractionId) {
            $event = RelationshipEvent::query()->whereNotNull('interaction_type')->findOrFail($this->editingInteractionId);
            RelationshipInteractions::update($event, $this->interactionType, $this->interactionNote, $mood, $this->interactionDate);
        } else {
            RelationshipInteractions::record($person, $this->interactionType, $this->interactionNote, $mood, $this->interactionDate);
        }
        $this->editingInteractionId = null;

        $this->showInteractionForm = false;
        $this->lastInteraction = null;
    }

    /** Un toque: queda un mensaje de hoy en el historial y se ofrece deshacerlo. */
    public function quickContact(string $id, string $type = 'message'): void
    {
        $person = Relationship::findOrFail($id);
        abort_unless(isset(RelationshipInteractions::typesFor($person)[$type]), 422);
        $event = RelationshipInteractions::record($person, $type);
        $this->lastInteraction = ['id' => $event->id, 'name' => $person->displayName(), 'type' => RelationshipInteractions::TYPES[$type]];
    }

    public function undoInteraction(): void
    {
        if ($this->lastInteraction) {
            RelationshipEvent::query()->whereKey($this->lastInteraction['id'])->first()?->delete();
        }
        $this->lastInteraction = null;
    }

    public function detailInteraction(): void
    {
        $event = $this->lastInteraction ? RelationshipEvent::query()->find($this->lastInteraction['id']) : null;
        $this->lastInteraction = null;
        if (! $event) {
            return;
        }
        $personId = $event->relationship_id;
        $event->delete();
        $this->openInteraction($personId);
    }

    /** @return array<string, string> */
    public function interactionTypes(): array
    {
        $person = $this->interactionPersonId ? Relationship::query()->find($this->interactionPersonId) : null;

        return $person ? RelationshipInteractions::typesFor($person) : RelationshipInteractions::TYPES;
    }

    public function interactionPersonName(): string
    {
        return $this->interactionPersonId ? (Relationship::query()->find($this->interactionPersonId)?->displayName() ?? '') : '';
    }

    /** @return array<string, string> */
    public function interactionMoods(): array
    {
        return MoodState::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (MoodState $state) => [$state->id => $state->emoji.' '.$state->text])->all();
    }
}
