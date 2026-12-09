<?php

namespace App\Services\Meal;

use App\Models\ShoppingItemVariant;
use Illuminate\Support\Collection;

class CatalogBarcode
{
    /** Return candidates by exact text or an equivalent, checksum-verified GTIN. */
    public function find(int $owner, string $input): Collection
    {
        $values = self::equivalents($input);

        if ($values === [] || $owner < 1) {
            return collect();
        }

        return ShoppingItemVariant::query()
            ->where('user_id', $owner)
            ->whereIn('barcode', $values)
            ->whereHas('shoppingItem', fn ($item) => $item->where('user_id', $owner))
            ->with(['shoppingItem' => fn ($item) => $item->where('user_id', $owner),
                'brand' => fn ($brand) => $brand->where('user_id', $owner)])
            ->orderBy('id')->limit(26)->get();
    }

    public static function equivalents(string $raw): array
    {
        $code = trim($raw);
        if (! preg_match('/\A[0-9]{4,30}\z/', $code)) {
            return [];
        }

        $length = strlen($code);
        if (! in_array($length, [8, 12, 13, 14], true)) {
            // Non-GTIN inventory labels are never zero-padded or interpreted.
            return [$code];
        }

        $gtin = str_pad($code, 14, '0', STR_PAD_LEFT);
        $sum = 0;
        for ($i = 0; $i < $length - 1; $i++) {
            $sum += (int) $code[$length - 2 - $i] * ($i % 2 === 0 ? 3 : 1);
        }
        if ((10 - ($sum % 10)) % 10 !== (int) $code[$length - 1]) {
            return [];
        }

        if (preg_match('/\A0(?:0[24]|2[0-9])/', $gtin)) {
            // Regional restricted distribution labels, including variable-weight products.
            return [$code];
        }

        return array_values(array_filter(array_map(
            function ($size) use ($gtin) {
                return trim(substr($gtin, 0, 14 - $size), '0') === '' ? substr($gtin, -$size) : null;
            },
            [8, 12, 13, 14]
        )));
    }
}
