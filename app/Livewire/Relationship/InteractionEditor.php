<?php

namespace App\Livewire\Relationship;

use App\Models\MoodState;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use App\Support\Relationships\RelationshipInteractions;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * CHG-195: diálogo de interacción con su propio límite de renderizado.
 * Abrir y cerrar ocurren en el navegador (ltFormEditor); solo cargar un
 * registro y guardar llaman al servidor, y nunca re-renderizan la lista.
 */
class InteractionEditor extends Component
{
    public const CHANGED_EVENT = 'relationship-interactions-changed';

    public const FORM_FIELDS = ['interactionPersonId', 'editingInteractionId', 'personName', 'interactionType', 'interactionMood', 'interactionNote', 'interactionDate'];

    public bool $showInteractionForm = false;

    public ?string $interactionPersonId = null;

    public ?string $editingInteractionId = null;

    public string $personName = '';

    public string $interactionDate = '';

    public string $interactionType = 'message';

    public string $interactionMood = '';

    public string $interactionNote = '';

    /** El tipo llega precargado desde el navegador; si la persona no lo admite, queda Mensaje. */
    public function openInteraction(string $id): void
    {
        $person = Relationship::findOrFail($id);
        $this->resetValidation();
        $this->interactionPersonId = $person->id;
        $this->editingInteractionId = null;
        $this->personName = $person->displayName();
        $this->interactionDate = today()->toDateString();
        $this->interactionType = isset(RelationshipInteractions::typesFor($person)[$this->interactionType]) ? $this->interactionType : 'message';
        $this->interactionMood = '';
        $this->interactionNote = '';
        $this->showInteractionForm = true;
    }

    /** CHG-193: editar tipo, ánimo, nota y fecha de una interacción desde el Historial. */
    public function editInteraction(string $id): void
    {
        $event = RelationshipEvent::query()->whereNotNull('interaction_type')->with(['mood', 'relationship'])->findOrFail($id);
        $this->resetValidation();
        $this->interactionPersonId = $event->relationship_id;
        $this->editingInteractionId = $event->id;
        $this->personName = (string) $event->relationship?->displayName();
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
        $this->dispatch(self::CHANGED_EVENT);
    }

    public function closeInteraction(): void
    {
        $this->showInteractionForm = false;
        $this->editingInteractionId = null;
        $this->resetValidation();
    }

    /** @return array<string, string> */
    #[Computed]
    public function interactionTypes(): array
    {
        $person = $this->interactionPersonId ? Relationship::query()->find($this->interactionPersonId) : null;

        return $person ? RelationshipInteractions::typesFor($person) : RelationshipInteractions::typesFor(new Relationship);
    }

    /** @return array<string, string> */
    #[Computed]
    public function interactionMoods(): array
    {
        return MoodState::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(fn (MoodState $state) => [$state->id => $state->emoji.' '.$state->text])->all();
    }

    public function render()
    {
        $defaults = array_intersect_key(get_class_vars(self::class), array_flip(self::FORM_FIELDS));
        $defaults['interactionDate'] = today()->toDateString();

        return view('livewire.relationship.interaction-editor', ['defaults' => $defaults]);
    }
}
