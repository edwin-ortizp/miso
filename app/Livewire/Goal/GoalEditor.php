<?php

namespace App\Livewire\Goal;

/**
 * CHG-195: el formulario de Objetivos con su propio límite de renderizado.
 * Reutiliza las operaciones validadas de GoalIndex; abrir y cerrar ocurren en
 * el navegador (ltFormEditor) y los recordatorios solo re-renderizan el diálogo.
 */
class GoalEditor extends GoalIndex
{
    public const CHANGED_EVENT = 'goal-records-changed';

    public const FORM_FIELDS = ['editingId', 'title', 'description', 'formStatus', 'startDate', 'dueDate', 'kpiEnabled', 'kpiName', 'kpiUnit', 'kpiDirection', 'kpiStartValue', 'kpiTargetValue', 'reminders'];

    // Sin #[Url]: el estado de la página es del componente padre.
    public string $statusFilter = 'active';

    public string $sort = 'recent';

    public int $perPage = 25;

    public function mount(): void {}

    public function openForm(?string $id = null)
    {
        if ($id) {
            \App\Models\Goal::query()->findOrFail($id);
        }

        return parent::openForm($id);
    }

    public function save()
    {
        $id = parent::save();
        $this->dispatch(self::CHANGED_EVENT);

        return $id;
    }

    // Sin #[On]: el editor no se re-renderiza por su propio aviso.
    public function goalRecordsChanged(): void {}

    public function render()
    {
        return view('livewire.goal.goal-editor', [
            'defaults' => array_intersect_key(get_class_vars(self::class), array_flip(self::FORM_FIELDS)),
        ]);
    }
}
