<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** CHG-204: impuesto aplicado a una línea, copiado del catálogo en el momento de guardar. */
class PurchaseLineTax extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rate' => 'float', 'amount' => 'float', 'unit_value' => 'decimal:2', 'line_value' => 'decimal:2'];
    }

    public function line()
    {
        return $this->belongsTo(PurchaseLine::class, 'purchase_line_id');
    }

    public function label(): string
    {
        if ($this->type === 'percent') {
            return $this->name.' ('.rtrim(rtrim(number_format((float) $this->rate, 2, ',', '.'), '0'), ',').' %)';
        }

        return $this->name;
    }
}
