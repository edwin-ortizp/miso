<?php

namespace App\Models;

use App\Models\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RelationshipContactMethod extends Model
{
    use BelongsToUser, HasFactory, HasUuids;

    public const TYPES = [
        'phone' => 'Teléfono',
        'whatsapp' => 'WhatsApp',
        'email' => 'Correo',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'linkedin' => 'LinkedIn',
        'x' => 'X',
        'social' => 'Otra red social',
        'website' => 'Sitio web',
        'other' => 'Otro',
    ];

    public const ICONS = [
        'phone' => 'bi-telephone',
        'whatsapp' => 'bi-whatsapp',
        'email' => 'bi-envelope',
        'instagram' => 'bi-instagram',
        'facebook' => 'bi-facebook',
        'tiktok' => 'bi-tiktok',
        'linkedin' => 'bi-linkedin',
        'x' => 'bi-twitter-x',
        'social' => 'bi-person-badge',
        'website' => 'bi-globe',
        'other' => 'bi-three-dots',
    ];

    protected $fillable = [
        'relationship_id',
        'type',
        'label',
        'value',
        'is_primary',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $method): void {
            $method->value_normalized = static::normalize($method->value);
        });

        static::saved(function (self $method): void {
            if ($method->is_primary) {
                $method->demoteSiblings();
            }
        });
    }

    /** Search and uniqueness ignore the formatting a phone or handle was typed with. */
    public static function normalize(?string $value): string
    {
        return Str::of((string) $value)->lower()->replaceMatches('/[\s()\-\.]/', '')->value();
    }

    public function relationship(): BelongsTo
    {
        return $this->belongsTo(Relationship::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['other'];
    }

    /**
     * Acciones rápidas de un medio de contacto (CHG-201): un teléfono se puede llamar
     * o abrir en WhatsApp; un correo, escribir.
     *
     * @return array<int, array{label: string, icon: string, href: string, external: bool}>
     */
    public function quickActions(): array
    {
        return match ($this->type) {
            'phone', 'whatsapp' => array_values(array_filter([
                ($tel = $this->telValue()) ? ['label' => 'Llamar', 'icon' => 'bi-telephone', 'href' => 'tel:'.$tel, 'external' => false] : null,
                ($wa = $this->whatsAppNumber()) ? ['label' => 'Abrir en WhatsApp', 'icon' => 'bi-whatsapp', 'href' => 'https://wa.me/'.$wa, 'external' => true] : null,
            ])),
            'email' => filter_var($this->value, FILTER_VALIDATE_EMAIL)
                ? [['label' => 'Escribir correo', 'icon' => 'bi-envelope', 'href' => 'mailto:'.$this->value, 'external' => false]]
                : [],
            default => [],
        };
    }

    /** Número para tel: conserva el «+» internacional y descarta el formato. */
    private function telValue(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->value);
        if (strlen($digits) < 7) {
            return null;
        }

        return (str_starts_with(trim((string) $this->value), '+') ? '+' : '').$digits;
    }

    /**
     * Número en formato internacional para wa.me. Un celular colombiano de 10 dígitos
     * (empieza por 3) recibe el indicativo 57; un número con «+» o «00» se usa tal cual.
     */
    private function whatsAppNumber(): ?string
    {
        $raw = trim((string) $this->value);
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($raw, '+')) {
            return strlen($digits) >= 8 ? $digits : null;
        }
        if (str_starts_with($digits, '00')) {
            return strlen($digits) >= 10 ? substr($digits, 2) : null;
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            return '57'.$digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    public function icon(): string
    {
        return self::ICONS[$this->type] ?? self::ICONS['other'];
    }

    private function demoteSiblings(): void
    {
        static::query()
            ->where('relationship_id', $this->relationship_id)
            ->where('type', $this->type)
            ->whereKeyNot($this->getKey())
            ->update(['is_primary' => false]);
    }
}
