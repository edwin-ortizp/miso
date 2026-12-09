<?php

namespace App\Console\Commands;

use App\Models\MealCategory;
use App\Models\ShoppingItem;
use App\Models\ShoppingItemVariant;
use App\Models\Store;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrepareMarketImage extends Command
{
    protected $signature = 'market:image {kind : category, product, variant or store} {owner : Account ID}
        {record : Exact record ID} {source : Local JPEG, PNG or WebP file}
        {--apply : Publish the optimized file and link it to the record} {--replace : Replace an existing image reference}';

    protected $description = 'Validate and optimize a local market image; without --apply, preview only';

    public function handle(): int
    {
        $config = match ($this->argument('kind')) {
            'category' => [MealCategory::class, 'image_path', 560],
            'product' => [ShoppingItem::class, 'photo_path', 480],
            'variant' => [ShoppingItemVariant::class, 'photo_path', 480],
            'store' => [Store::class, 'logo_path', 256],
            default => null,
        };
        if (! $config || ! ctype_digit((string) $this->argument('owner'))) {
            $this->error('Especifica un tipo y un ID de cuenta válidos.');

            return self::INVALID;
        }

        [$model, $field, $max] = $config;
        $record = $model::withoutGlobalScopes()->where('user_id', $this->argument('owner'))->find($this->argument('record'));
        $file = realpath($this->argument('source'));
        if (! $record || ! $file || ! is_file($file) || ! is_readable($file) || filesize($file) > 8_000_000 || ! function_exists('imagewebp')) {
            $this->error('Se requiere un registro de la cuenta y una imagen local de hasta 8 MB; PHP debe tener GD con WebP.');

            return self::FAILURE;
        }

        $info = @getimagesize($file);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 20_000_000) {
            $this->error('Usa JPEG, PNG o WebP de hasta 20 megapíxeles.');

            return self::INVALID;
        }
        $original = @imagecreatefromstring(file_get_contents($file));
        if (! $original) {
            $this->error('No se pudo abrir la imagen.');

            return self::FAILURE;
        }
        $scale = min(1, $max / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $original, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        ob_start();
        imagewebp($canvas, null, 82);
        $bytes = ob_get_clean();
        if (! $bytes || substr($bytes, 8, 4) !== 'WEBP') {
            $this->error('No se pudo generar el WebP.');

            return self::FAILURE;
        }

        $path = sprintf('market/%s/%s/%s.webp', $record->user_id, $this->argument('kind'), hash('sha256', $bytes));
        $this->line(sprintf('%s · %dx%d px · %d bytes', ($record instanceof ShoppingItemVariant ? $record->id : $record->name), $width, $height, strlen($bytes)));

        if (! $this->option('apply')) {
            $this->info('Vista previa; no se guardó ni vinculó nada.');

            return self::SUCCESS;
        }
        if ($record->$field && $record->$field !== $path && ! $this->option('replace')) {
            $this->error('El registro ya tiene imagen. No se reemplazó.');

            return self::FAILURE;
        }

        $disk = $record instanceof ShoppingItemVariant ? 'local' : 'public';
        if (! Storage::disk($disk)->put($path, $bytes)) {
            $this->error('No se pudo publicar la imagen.');

            return self::FAILURE;
        }
        $record->update([$field => $path]);
        $this->info('Imagen vinculada.');

        return self::SUCCESS;
    }
}
