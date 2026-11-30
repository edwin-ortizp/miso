<?php

namespace Tests\Feature\Relationship;

use App\Livewire\Relationship\RelationshipIndex;
use App\Models\Relationship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** CHG-200: barrio y detalles de la dirección, y abrirla en Google Maps o Waze. */
class ContactAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_saves_neighborhood_and_address_details(): void
    {
        $person = Relationship::create(['full_name' => 'Adriana Poloche', 'category' => 'familia']);

        Livewire::test(RelationshipIndex::class)
            ->call('openForm', $person->id)
            ->set('address', 'Calle 5 # 10-20')
            ->set('neighborhood', 'El Recuerdo')
            ->set('addressDetails', 'Torre 2, apto 301')
            ->set('city', 'Popayán')
            ->call('save')
            ->assertHasNoErrors();

        $person->refresh();
        $this->assertSame('El Recuerdo', $person->neighborhood);
        $this->assertSame('Torre 2, apto 301', $person->address_details);
        $this->assertSame('Calle 5 # 10-20, El Recuerdo, Popayán', $person->mapQuery());
    }

    public function test_show_offers_google_maps_and_waze(): void
    {
        $person = Relationship::create([
            'full_name' => 'Adriana Poloche', 'category' => 'familia',
            'address' => 'Calle 5 # 10-20', 'neighborhood' => 'El Recuerdo', 'address_details' => 'Torre 2', 'city' => 'Popayán',
        ]);
        $query = rawurlencode('Calle 5 # 10-20, El Recuerdo, Popayán');

        $this->get(route('relationships.show', $person))
            ->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false)
            ->assertSee('https://waze.com/ul?utm_source=miso&amp;q='.$query, false)
            ->assertSee('Torre 2');
    }
}
