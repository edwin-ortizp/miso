<?php

namespace App\Models;

use App\Models\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use BelongsToUser, HasUuids;

    public const DRAFT = 'draft';

    public const CONFIRMED = 'confirmed';

    public const VOIDED = 'voided';

    public const STATUS_LABELS = [self::DRAFT => 'Borrador', self::CONFIRMED => 'Confirmada', self::VOIDED => 'Anulada'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['purchased_at' => 'datetime', 'total_paid' => 'decimal:2', 'confirmed_at' => 'datetime', 'voided_at' => 'datetime',
            'subtotal' => 'decimal:2', 'tax_total' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::CONFIRMED;
    }

    public function scopeConfirmed($query)
    {
        return $query->where($query->qualifyColumn('status'), self::CONFIRMED);
    }

    /** Impuestos del documento agrupados por impuesto: [['code', 'name', 'value']]. */
    public function taxBreakdown(): array
    {
        return $this->lines->flatMap->taxes
            ->groupBy(fn ($tax) => $tax->tax_id ?? $tax->code ?? $tax->name)
            ->map(fn ($taxes) => ['code' => $taxes->first()->code, 'name' => $taxes->first()->name, 'label' => $taxes->first()->label(), 'value' => round($taxes->sum(fn ($tax) => (float) $tax->line_value), 2)])
            ->values()->all();
    }

    public function lines()
    {
        return $this->hasMany(PurchaseLine::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function summary(): array
    {
        return [
            'lines_total' => round($this->lines->sum(fn ($line) => $line->unit_price === null ? 0 : (float) $line->unit_price * (float) $line->packages), 2),
            'lines_total_complete' => $this->lines->every(fn ($line) => $line->unit_price !== null),
        ];
    }
}
