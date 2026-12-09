<?php

namespace App\Http\Controllers;

use App\Models\ShoppingItem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseThumbnailController
{
    public function __invoke(string $item, ?string $variant = null): StreamedResponse
    {
        $owner = (int) auth()->id();
        $product = ShoppingItem::where('user_id', $owner)->findOrFail($item);
        $presentation = $variant === null ? null : $product->variants()->where('user_id', $owner)->findOrFail($variant);
        $exact = filled($presentation?->photo_path);
        $kind = $exact ? 'variant' : 'product';
        $path = $exact ? $presentation->photo_path : $product->photo_path;
        $disk = Storage::disk($exact ? 'local' : 'public');

        abort_unless(is_string($path) && preg_match("~^market/{$owner}/{$kind}/[a-f0-9]{64}\\.webp$~D", $path) && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
