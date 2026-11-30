<?php

namespace App\Livewire\Relationship\Concerns;

use App\Livewire\Relationship\InteractionEditor;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use App\Support\Relationships\RelationshipInteractions;
use Livewire\Attributes\On;

/**
 * CHG-192: contacto rápido con Deshacer. El diálogo de interacción vive en
 * InteractionEditor (CHG-195) para que abrirlo no re-renderice la lista.
 */
trait RecordsInteractions
{
    /** @var array{id: string, name: string}|null */
    public ?array $lastInteraction = null;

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

    /** Cambia el contacto rápido por el diálogo completo de la misma persona. */
    public function detailInteraction(): void
    {
        $event = $this->lastInteraction ? RelationshipEvent::query()->find($this->lastInteraction['id']) : null;
        $this->lastInteraction = null;
        if (! $event) {
            return;
        }
        $personId = $event->relationship_id;
        $type = $event->interaction_type;
        $event->delete();
        $this->dispatch('interaction-editor', action: 'openInteraction', id: $personId, prefill: ['interactionType' => $type]);
    }

    /** El editor guardó: la lista y las tarjetas vuelven a leer el historial. */
    #[On(InteractionEditor::CHANGED_EVENT)]
    public function interactionsChanged(): void
    {
        $this->lastInteraction = null;
    }
}
