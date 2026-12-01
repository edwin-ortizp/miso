<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\TaxCatalog;
use App\Models\Tax;
use App\Models\User;
use Database\Seeders\ColombiaTaxCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaxCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['id' => 1]);
    }

    public function test_only_user_one_can_open_the_catalog(): void
    {
        $this->actingAs($this->admin)->get(route('admin.taxes'))->assertOk()->assertSee('IVA19');
        $this->actingAs(User::factory()->create())->get(route('admin.taxes'))->assertForbidden();
    }

    public function test_colombian_catalog_is_seeded_and_idempotent_without_overwriting_edits(): void
    {
        $this->assertSame(count(ColombiaTaxCatalog::TAXES), Tax::forCountry('CO')->count());
        $this->assertSame(73.0, Tax::where('code', 'INCBOL')->first()->amount);
        $this->assertSame(19.0, Tax::where('code', 'IVA19')->first()->rate);

        Tax::where('code', 'IVA19')->update(['name' => 'IVA editado']);
        ColombiaTaxCatalog::seed();

        $this->assertSame(count(ColombiaTaxCatalog::TAXES), Tax::forCountry('CO')->count());
        $this->assertSame('IVA editado', Tax::where('code', 'IVA19')->first()->name);
    }

    public function test_admin_creates_percent_and_fixed_taxes_with_validation(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(TaxCatalog::class)->call('openForm')
            ->set('form.name', 'Tasa X')->set('form.code', 'tx')->set('form.type', 'percent')->set('form.rate', 150)
            ->call('save')->assertHasErrors('form.rate')
            ->set('form.rate', 12.5)->call('save')->assertHasNoErrors();
        $this->assertSame(12.5, Tax::where('code', 'TX')->first()->rate);

        Livewire::test(TaxCatalog::class)->call('openForm')
            ->set('form.name', 'Fijo')->set('form.code', 'FX')->set('form.type', 'fixed')->set('form.amount', '')
            ->call('save')->assertHasErrors('form.amount')
            ->set('form.amount', 300)->call('save')->assertHasNoErrors();
        $fixed = Tax::where('code', 'FX')->first();
        $this->assertSame([Tax::FIXED, 300.0, 'COP', null], [$fixed->type, $fixed->amount, $fixed->currency, $fixed->rate]);
    }

    public function test_duplicate_code_in_same_country_is_rejected_and_toggle_deactivates(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(TaxCatalog::class)->call('openForm')
            ->set('form.name', 'Otro')->set('form.code', 'IVA19')->set('form.rate', 1)->call('save')->assertHasErrors('form.code');

        $tax = Tax::where('code', 'IVA5')->first();
        Livewire::test(TaxCatalog::class)->call('toggle', $tax->id);
        $this->assertFalse($tax->fresh()->active);
        $this->assertFalse(Tax::active()->forCountry('CO')->pluck('code')->contains('IVA5'));
    }

    public function test_non_admin_cannot_call_actions(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(TaxCatalog::class)->assertForbidden();
    }
}
