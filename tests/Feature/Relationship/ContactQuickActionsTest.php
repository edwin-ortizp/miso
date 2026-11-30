<?php

namespace Tests\Feature\Relationship;

use App\Models\Relationship;
use App\Models\RelationshipContactMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CHG-201: llamar o abrir WhatsApp desde un teléfono; escribir desde un correo. */
class ContactQuickActionsTest extends TestCase
{
    use RefreshDatabase;

    private Relationship $person;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->person = Relationship::create(['full_name' => 'Adriana Poloche', 'category' => 'familia']);
    }

    private function method(string $type, string $value): RelationshipContactMethod
    {
        return $this->person->contactMethods()->create(['type' => $type, 'value' => $value]);
    }

    public function test_colombian_mobile_gets_call_and_whatsapp_with_57(): void
    {
        $hrefs = array_column($this->method('phone', '310 555 1234')->quickActions(), 'href');

        $this->assertSame(['tel:3105551234', 'https://wa.me/573105551234'], $hrefs);
    }

    public function test_international_number_keeps_its_country_code(): void
    {
        $hrefs = array_column($this->method('whatsapp', '+1 (415) 555-0100')->quickActions(), 'href');

        $this->assertSame(['tel:+14155550100', 'https://wa.me/14155550100'], $hrefs);
    }

    public function test_landline_without_country_code_only_calls(): void
    {
        $hrefs = array_column($this->method('phone', '8 2345678')->quickActions(), 'href');

        $this->assertSame(['tel:82345678'], $hrefs);
    }

    public function test_email_offers_mailto_and_show_renders_actions(): void
    {
        $this->assertSame('mailto:ana@example.com', $this->method('email', 'ana@example.com')->quickActions()[0]['href']);
        $this->method('phone', '3105551234');

        $this->get(route('relationships.show', $this->person))
            ->assertOk()
            ->assertSee('href="tel:3105551234"', false)
            ->assertSee('href="https://wa.me/573105551234"', false)
            ->assertSee('Abrir en WhatsApp a Adriana Poloche');
    }
}
