<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Impuesto del catálogo global (CHG-202). Porcentual sobre el neto o fijo por unidad. */
class Tax extends Model
{
    use HasFactory, HasUuids;

    public const PERCENT = 'percent';

    public const FIXED = 'fixed';

    protected $fillable = ['name', 'code', 'description', 'country_code', 'type', 'rate', 'amount', 'currency', 'active'];

    protected $casts = ['active' => 'boolean', 'rate' => 'float', 'amount' => 'float'];

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_code');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeForCountry(Builder $query, ?string $countryCode): Builder
    {
        return $query->where('country_code', $countryCode);
    }

    public function isPercent(): bool
    {
        return $this->type === self::PERCENT;
    }

    /** Etiqueta corta: «IVA 19 %» o «$73 COP». */
    public function valueLabel(): string
    {
        if ($this->isPercent()) {
            return rtrim(rtrim(number_format((float) $this->rate, 2, ',', '.'), '0'), ',').' %';
        }

        return '$'.number_format((float) $this->amount, 2, ',', '.').' '.$this->currency;
    }
}
