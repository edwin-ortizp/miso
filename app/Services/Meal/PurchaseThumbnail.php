<?php

namespace App\Services\Meal;

use App\Models\ShoppingItem;
use App\Models\ShoppingItemVariant;

final class PurchaseThumbnail
{
    /**
     * A general catalog card has no chosen purchase presentation.
     * Use the product photo, then a photographed preferred variant, then
     * the only photographed variant if there is no ambiguity.
     */
    public static function catalogUrl(ShoppingItem $item): ?string
    {
        if (($generic = $item->marketPhotoUrl()) !== null) {
            return $generic;
        }

        if (! $item->relationLoaded('variants')) {
            return null;
        }

        $photos = $item->variants
            ->map(fn (ShoppingItemVariant $variant) => [
                'preferred' => $variant->is_preferred,
                'url' => self::url($item, $variant),
            ])
            ->filter(fn (array $photo) => $photo['url'] !== null);

        return $photos->firstWhere('preferred', true)['url']
            ?? ($photos->count() === 1 ? $photos->first()['url'] : null);
    }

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
