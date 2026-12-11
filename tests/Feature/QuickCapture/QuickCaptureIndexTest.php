<?php

namespace Tests\Feature\QuickCapture;

use App\Models\Relationship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickCaptureIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_only_the_users_contacts_and_categories(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);
        $ana = $this->person($user, 'Ana Gómez');
        $ana->aliases()->create(['alias' => 'Anita']);
        $this->person($other, 'Ana Ajena');
        $user->taskCategories()->create(['key' => 'trabajo', 'name' => 'Trabajo']);

        $response = $this->actingAs($user)->getJson(route('quick-capture.index'))->assertOk();

        $response->assertJsonPath('remote', false)
            ->assertJsonPath('contacts.0.name', 'Ana Gómez')
            ->assertJsonPath('contacts.0.aliases', ['Anita'])
            ->assertJsonCount(1, 'contacts')
            ->assertJsonFragment(['key' => 'trabajo', 'name' => 'Trabajo']);
        $this->assertNotEmpty($response->headers->get('ETag'));
    }

    public function test_answers_304_until_something_changes(): void
    {
        $user = User::factory()->create();
        $this->person($user, 'Ana Gómez');

        $etag = $this->actingAs($user)->getJson(route('quick-capture.index'))->headers->get('ETag');

        $this->getJson(route('quick-capture.index'), ['If-None-Match' => $etag])->assertStatus(304);

        $this->person($user, 'Beto Ruiz');
        $this->getJson(route('quick-capture.index'), ['If-None-Match' => $etag])->assertOk()->assertJsonCount(2, 'contacts');
    }

    public function test_remote_search_finds_by_name_within_the_user(): void
    {
        $user = User::factory()->create();
        $this->person($user, 'Ana Gómez');
        $this->person(User::factory()->create(), 'Ana Ajena');

        $this->actingAs($user)->getJson(route('quick-capture.index', ['q' => 'ana']))
            ->assertOk()->assertJsonCount(1, 'contacts')->assertJsonPath('contacts.0.name', 'Ana Gómez');
    }

    public function test_requires_authentication(): void
    {
        $this->getJson(route('quick-capture.index'))->assertRedirect(); // La app redirige al login también en peticiones JSON.
    }

    private function person(User $user, string $name): Relationship
    {
        $circle = $user->circles()->create(['name' => 'Amistades']);

        return $user->relationships()->create(['circle_id' => $circle->id, 'full_name' => $name, 'category' => 'amistad']);
    }
}
