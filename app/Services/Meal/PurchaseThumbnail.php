<?php

namespace App\Services\Meal;

use App\Models\ShoppingItem;
use App\Models\ShoppingItemVariant;

final class PurchaseThumbnail
{
    public static function url(?ShoppingItem $item, ?ShoppingItemVariant $variant = null): ?string
    {
        if (! $item) {
            return null;
        }

        if ($variant && ($variant->shopping_item_id !== $item->id || (int) $variant->user_id !== (int) $item->user_id)) {
            return null;
        }

        return ($item->photo_path || $variant?->photo_path)
            ? route('meals.purchase-thumbnails', ['item' => $item->id, 'variant' => $variant?->id])
            : null;
    }
}
