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

        $exact = CatalogPhotoUrl::display($variant?->photo_url);
        if ($exact !== null) {
            return $exact;
        }
        if (! $variant?->photo_path && ($generic = CatalogPhotoUrl::display($item->photo_url)) !== null) {
            return $generic;
        }

        return ($item->photo_path || $variant?->photo_path)
            ? route('meals.purchase-thumbnails', ['item' => $item->id, 'variant' => $variant?->id])
            : null;
    }
}
