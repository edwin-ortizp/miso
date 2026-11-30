<?php

namespace Tests\Feature\Relationship;

use App\Livewire\Relationship\RelationshipIndex;
use App\Models\Relationship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** CHG-199: editar un contacto desde su ficha vuelve a la ficha, no al listado. */
class EditFromShowReturnsTest extends TestCase
{
    use RefreshDatabase;

    private Relationship $person;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->person = Relationship::create(['full_name' => 'Adriana Poloche', 'category' => 'familia']);
    }

    public function test_saving_from_show_returns_to_show(): void
    {
        Livewire::withQueryParams(['edit' => $this->person->id, 'from' => 'show'])
            ->test(RelationshipIndex::class)
            ->set('fullName', 'Adriana P.')
            ->call('save')
            ->assertRedirect(route('relationships.show', $this->person->id));

        $this->assertSame('Adriana P.', $this->person->fresh()->full_name);
    }

    public function test_cancelling_from_show_returns_to_show(): void
    {
        Livewire::withQueryParams(['edit' => $this->person->id, 'from' => 'show'])
            ->test(RelationshipIndex::class)
            ->call('closeForm')
            ->assertRedirect(route('relationships.show', $this->person->id));
    }

    public function test_editing_from_index_stays_on_index(): void
    {
        Livewire::withQueryParams(['edit' => $this->person->id])
            ->test(RelationshipIndex::class)
            ->call('save')
            ->assertNoRedirect()
            ->assertSet('showForm', false);
    }
}
