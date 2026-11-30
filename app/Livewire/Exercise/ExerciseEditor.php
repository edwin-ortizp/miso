<?php

namespace App\Livewire\Exercise;

use App\Models\ExerciseLog;
use App\Models\ExerciseType;
use App\Support\ExerciseMetrics;

/**
 * CHG-195: el formulario de Ejercicio con su propio límite de renderizado.
 * Reutiliza las operaciones validadas de ExerciseDaily; abrir y cerrar
 * ocurren en el navegador (ltFormEditor) y elegir un tipo solo re-renderiza
 * el diálogo, no la lista, el calendario ni la racha.
 */
class ExerciseEditor extends ExerciseDaily
{
    public const CHANGED_EVENT = 'exercise-records-changed';

    public const FORM_FIELDS = ['editingId', 'exerciseTypeId', 'seriesMode', 'total_reps', 'sets', 'reps', 'duration', 'distance', 'weight', 'calories', 'steps', 'notes'];

    // Sin #[Url]: el estado de la página es del componente padre. La fecha
    // llega en el prefill de cada apertura (ltFormEditor) para seguir el día visible.
    public string $selectedDate = '';

    public string $sort = 'recent';

    public string $search = '';

    public string $typeFilter = '';

    public string $calendarMonth = '';

    public string $dateScope = 'day';

    public int $perPage = 25;

    // El navegador lo reinicia al abrir un alta (ltFormEditor); guardar lo
    // vuelve a buscar con el alcance del usuario, como HealthEditor.
    public ?string $editingId = null;

    public function mount(string $selectedDate = ''): void
    {
        // normalizeUrlDate() es privado del trait en el padre.
        $this->selectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) ? $selectedDate : today()->toDateString();
    }

    public function openForm(?string $id = null): void
    {
        if ($id) {
            ExerciseLog::findOrFail($id);
        }
        parent::openForm($id);
    }

    /** Desde el chat del compañero o un atajo: abre con el tipo ya elegido. */
    public function openWithType(string $exerciseTypeId): void
    {
        $type = ExerciseType::findOrFail($exerciseTypeId);
        parent::openForm();
        $this->exerciseTypeId = $type->id;
    }

    /** El editor abre el formulario él mismo en lugar de avisarse con un evento. */
    public function openQuickExercise(string $exerciseTypeId): array
    {
        if (! ExerciseType::find($exerciseTypeId)) {
            return ['ok' => false, 'message' => 'No encontré ese ejercicio.'];
        }
        $this->openWithType($exerciseTypeId);

        return ['ok' => true, 'pending' => true];
    }

    // Sin #[On]: el editor no se re-renderiza por su propio aviso.
    public function exerciseRecordsChanged(): void {}

    public function save(): void
    {
        parent::save();
        if (! $this->getErrorBag()->isEmpty()) {
            return;
        }
        $this->dispatch(self::CHANGED_EVENT);
    }

    public function render()
    {
        $defaults = array_intersect_key(get_class_vars(self::class), array_flip(self::FORM_FIELDS));
        $exerciseTypes = app(\App\Services\Catalog\CatalogPicker::class)->ordered('exercise');
        $formType = $exerciseTypes->firstWhere('id', $this->exerciseTypeId);

        return view('livewire.exercise.exercise-editor', [
            'defaults' => $defaults,
            'exerciseTypes' => $exerciseTypes,
            'exerciseProfile' => $formType ? ExerciseMetrics::profile($formType) : null,
        ]);
    }
}
