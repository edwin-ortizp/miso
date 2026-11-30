<?php

namespace App\Livewire\Relationship;

use App\Livewire\Relationship\Concerns\RecordsInteractions;
use App\Livewire\Relationship\Concerns\ResolvesRelationship;
use App\Support\Relationships\RelationshipInteractions;
use App\Support\Relationships\RelationshipTrends as Trends;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** CHG-193: tendencias de una relación: registro en un toque y gráficas de al menos un año. */
#[Layout('layouts.app')]
#[Title('Tendencias del contacto')]
class RelationshipTrends extends Component
{
    use RecordsInteractions;
    use ResolvesRelationship;

    #[Url(as: 'weeks', history: true, except: Trends::DEFAULT_WEEKS)]
    public int $weeks = Trends::DEFAULT_WEEKS;

    public function setWeeks(int $weeks): void
    {
        $this->weeks = isset(Trends::RANGES[$weeks]) ? $weeks : Trends::DEFAULT_WEEKS;
    }

    public function render()
    {
        $relationship = $this->relationship();

        return view('livewire.relationship.relationship-trends', [
            'relationship' => $relationship,
            'trends' => Trends::for($relationship, $this->weeks),
            'types' => RelationshipInteractions::typesFor($relationship),
        ]);
    }
}
