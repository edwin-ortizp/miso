<?php

namespace App\Services\Meal;

use App\Models\Country;
use App\Models\ShoppingItem;
use App\Models\Tax;

/** CHG-203: impuestos habituales de un producto (valores por defecto para la factura). */
class ProductTaxes
{
    /** Solo se pueden agregar impuestos activos; los inactivos ya asociados se conservan si siguen marcados. */
    public static function sync(ShoppingItem $item, array $taxIds): void
    {
        $current = $item->taxes()->pluck('taxes.id')->all();
        $allowed = Tax::whereIn('id', $taxIds)->where(fn ($q) => $q->where('active', true)->orWhereIn('id', $current))->pluck('id')->all();
        $item->taxes()->sync($allowed);
    }

    /** Opciones agrupadas por país: ['Colombia' => [id => 'IVA19 · IVA general (19 %)']]. */
    public static function options(array $keepIds = []): array
    {
        $countries = Country::pluck('name', 'code');

        return Tax::where(fn ($q) => $q->where('active', true)->orWhereIn('id', $keepIds))
            ->orderBy('country_code')->orderBy('type')->orderBy('code')->get()
            ->groupBy(fn (Tax $tax) => $countries[$tax->country_code] ?? $tax->country_code)
            ->map(fn ($taxes) => $taxes->mapWithKeys(fn (Tax $tax) => [$tax->id => $tax->code.' · '.$tax->name.' ('.$tax->valueLabel().')'])->all())
            ->all();
    }
}
