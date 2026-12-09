<?php

namespace App\Services\Meal;

use App\Models\ShoppingItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PackageCount
{
    public function resolve(ShoppingItem $item, array $packages): array
    {
        Validator::make(['packages' => $packages], [
            'packages' => ['required', 'array', 'min:1', 'max:12'],
            'packages.*' => ['required', 'array'],
            'packages.*.variant_id' => ['required', 'uuid'],
            'packages.*.whole' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'packages.*.percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
        ])->validate();

        if (collect($packages)->every(fn ($package) => ! isset($package['whole']) && ! isset($package['percent']))) {
            throw ValidationException::withMessages(['packages' => 'Indica cuántos envases quedan o qué porcentaje queda.']);
        }

        $variants = $item->variants()->where('user_id', $item->user_id)
            ->whereKey(array_column($packages, 'variant_id'))->with('brand')->get()->keyBy('id');
        $total = 0;
        $estimated = false;
        $parts = [];
        foreach ($packages as $package) {
            $variant = $variants->get($package['variant_id']);
            if (! $item->base_unit || ! $variant?->isComparable()) {
                throw ValidationException::withMessages(['packages' => 'Elige una presentación de este ingrediente con contenido definido.']);
            }
            $whole = (int) ($package['whole'] ?? 0);
            $percent = (float) ($package['percent'] ?? 0);
            $packSize = max(1, $variant->units_per_pack ?? 1);
            $containerContent = $variant->content / $packSize;
            $total += ($whole + $percent / 100) * $containerContent;
            $estimated = $estimated || ($percent > 0 && $percent < 100);
            $parts[] = [
                'variant_id' => $variant->id,
                'label' => $variant->label($item->base_unit),
                'whole' => $whole,
                'percent' => $percent,
                'pack_size' => $packSize,
                'pack_content' => $variant->content,
                'unit' => $item->base_unit,
            ];
        }
        if ($total > 999999999.999) {
            throw ValidationException::withMessages(['packages' => 'El total contado supera el máximo permitido.']);
        }

        return ['quantity' => number_format($total, 3, '.', ''), 'estimated' => $estimated, 'packages' => $parts];
    }
}
