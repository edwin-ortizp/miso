<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\Tax;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** CHG-202: administración del catálogo global de impuestos (solo administrador). */
#[Layout('layouts.app')]
#[Title('Impuestos')]
class TaxCatalog extends Component
{
    #[Url(as: 'pais', except: 'CO')]
    public string $country = 'CO';

    public bool $showForm = false;

    public ?string $editingId = null;

    public array $form = [];

    public string $message = '';

    public function mount(): void
    {
        Gate::authorize('admin');
        $this->form = $this->blankForm();
    }

    private function blankForm(): array
    {
        return ['name' => '', 'code' => '', 'description' => '', 'country_code' => $this->country, 'type' => Tax::PERCENT,
            'rate' => '', 'amount' => '', 'currency' => 'COP', 'active' => true];
    }

    public function openForm(?string $id = null): void
    {
        Gate::authorize('admin');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->blankForm();
        if ($id && $tax = Tax::find($id)) {
            $this->editingId = $tax->id;
            $this->form = [
                'name' => $tax->name, 'code' => $tax->code, 'description' => (string) $tax->description,
                'country_code' => $tax->country_code, 'type' => $tax->type,
                'rate' => $tax->rate === null ? '' : (string) $tax->rate, 'amount' => $tax->amount === null ? '' : (string) $tax->amount,
                'currency' => $tax->currency ?? 'COP', 'active' => $tax->active,
            ];
        }
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        Gate::authorize('admin');
        $percent = ($this->form['type'] ?? null) === Tax::PERCENT;
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.code' => ['required', 'string', 'max:20', Rule::unique('taxes', 'code')->where('country_code', $this->form['country_code'] ?? null)->ignore($this->editingId)],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.country_code' => ['required', 'exists:countries,code'],
            'form.type' => ['required', Rule::in([Tax::PERCENT, Tax::FIXED])],
            'form.rate' => $percent ? ['required', 'numeric', 'min:0', 'max:100'] : ['nullable'],
            'form.amount' => $percent ? ['nullable'] : ['required', 'numeric', 'gt:0'],
            'form.currency' => $percent ? ['nullable'] : ['required', 'string', 'size:3'],
            'form.active' => ['boolean'],
        ], [], [
            'form.name' => 'nombre', 'form.code' => 'código', 'form.country_code' => 'país', 'form.type' => 'tipo',
            'form.rate' => 'tarifa', 'form.amount' => 'valor por unidad', 'form.currency' => 'moneda',
        ])['form'];

        $attributes = [
            'name' => trim($data['name']), 'code' => strtoupper(trim($data['code'])), 'description' => $data['description'] ?: null,
            'country_code' => $data['country_code'], 'type' => $data['type'],
            'rate' => $percent ? (float) $data['rate'] : null,
            'amount' => $percent ? null : (float) $data['amount'],
            'currency' => $percent ? null : strtoupper($data['currency']),
            'active' => (bool) ($data['active'] ?? true),
        ];

        $this->editingId ? Tax::findOrFail($this->editingId)->update($attributes) : Tax::create($attributes);
        $this->showForm = false;
        $this->message = 'Impuesto guardado';
    }

    public function toggle(string $id): void
    {
        Gate::authorize('admin');
        $tax = Tax::findOrFail($id);
        $tax->update(['active' => ! $tax->active]);
    }

    public function render()
    {
        return view('livewire.admin.tax-catalog', [
            'taxes' => Tax::forCountry($this->country)->orderBy('type')->orderBy('code')->get(),
            'countries' => Country::orderBy('name')->pluck('name', 'code')->all(),
            'usedCountries' => Country::whereIn('code', Tax::select('country_code')->distinct())->orderBy('name')->pluck('name', 'code')->all() ?: ['CO' => 'Colombia'],
        ]);
    }
}
