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

    public string $interactionType = 'message';

    public string $interactionMood = '';

    public string $interactionNote = '';

    /** @var array{id: string, name: string}|null */
    public ?array $lastInteraction = null;

    public function openInteraction(string $id): void
    {
        $person = Relationship::findOrFail($id);
        $this->resetValidation();
        $this->interactionPersonId = $person->id;
        $this->interactionType = 'message';
        $this->interactionMood = '';
        $this->interactionNote = '';
        $this->showInteractionForm = true;
    }

    public function saveInteraction(): void
    {
        $this->validate([
            'interactionType' => ['required', Rule::in(array_keys(RelationshipInteractions::TYPES))],
            'interactionMood' => ['nullable', 'string'],
            'interactionNote' => ['nullable', 'string', 'max:2000'],
        ]);
        $person = Relationship::findOrFail($this->interactionPersonId);
        $mood = $this->interactionMood !== '' ? MoodState::query()->find($this->interactionMood) : null;

        RelationshipInteractions::record($person, $this->interactionType, $this->interactionNote, $mood);

        $this->showInteractionForm = false;
        $this->lastInteraction = null;
    }

    /** Un toque: queda un mensaje de hoy en el historial y se ofrece deshacerlo. */
    public function quickContact(string $id): void
    {
        $person = Relationship::findOrFail($id);
        $event = RelationshipInteractions::record($person, 'message');
        $this->lastInteraction = ['id' => $event->id, 'name' => $person->displayName()];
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
