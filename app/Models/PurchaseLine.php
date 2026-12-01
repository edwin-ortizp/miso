<?php

namespace App\Models;

use App\Models\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PurchaseLine extends Model
{
    use BelongsToUser, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['packages' => 'float', 'content' => 'float', 'stock_added' => 'float', 'unit_price' => 'decimal:2',
            'unit_price_net' => 'decimal:2', 'unit_price_gross' => 'decimal:2', 'line_net' => 'decimal:2', 'line_tax' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    /** CHG-204: snapshot de los impuestos aplicados; no depende del catálogo actual. */
    public function taxes()
    {
        return $this->hasMany(PurchaseLineTax::class)->orderBy('position');
    }

    public function price()
    {
        return $this->hasOne(ShoppingItemPrice::class);
    }
}
