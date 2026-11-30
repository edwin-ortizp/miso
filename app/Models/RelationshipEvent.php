<?php

namespace App\Models;

use App\Models\Traits\BelongsToUser;
use App\Support\EventDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RelationshipEvent extends Model
{
    use \App\Models\Traits\ResolvesCategoryCatalog;

    use BelongsToUser, HasFactory, HasUuids;

    public const CATEGORIES = [
        'milestone' => 'Hito personal',
        'education-work' => 'Educación o trabajo',
        'health' => 'Salud',
        'family' => 'Familia',
        'travel' => 'Viaje',
        'conversation' => 'Conversación',
        'celebration' => 'Celebración',
        'other' => 'Otro',
    ];

    protected $fillable = [
        'relationship_id',
        'title',
        'category',
        'interaction_type',
        'notes',
        'event_type',
        'event_date',
        'starts_on',
        'ends_on',
        'date_precision',
        'is_sensitive',
        'is_archived',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_sensitive' => 'boolean',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // `event_type` predates categories and is still NOT NULL in the legacy schema.
        static::saving(fn (self $event) => $event->event_type = $event->category ?: 'other');

        // CHG-192: las interacciones mueven el último contacto y la última vez que se vieron.
        $refresh = function (self $event): void {
            if ($event->interaction_type || $event->getOriginal('interaction_type')) {
                \App\Support\Relationships\RelationshipInteractions::refresh($event->relationship_id);
                if ($event->wasChanged('relationship_id') && $event->getOriginal('relationship_id')) {
                    \App\Support\Relationships\RelationshipInteractions::refresh($event->getOriginal('relationship_id'));
                }
            }
        };
        // CHG-193: el ánimo de una interacción se va con ella.
        static::deleting(fn (self $event) => $event->interaction_type ? $event->mood()->get()->each->delete() : null);
        static::saved($refresh);
        static::deleted($refresh);
    }

    public function mood(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MoodEntry::class, 'relationship_event_id');
    }

    public function relationship(): BelongsTo
    {
        return $this->belongsTo(Relationship::class);
    }

    /** Global surfaces never show sensitive entries unless the user asks for them. */
    public function scopeVisibleGlobally(Builder $query, bool $includeSensitive = false): Builder
    {
        return $includeSensitive ? $query : $query->where('is_sensitive', false);
    }

    /** CHG-192: acontecimientos de vida, sin las interacciones del día a día. */
    public function scopeLifeEvents(Builder $query): Builder
    {
        return $query->whereNull('interaction_type');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('is_archived', true);
    }

    public function scopeUpcoming(Builder $query, ?Carbon $reference = null): Builder
    {
        return $query->whereDate('ends_on', '>=', ($reference ?? Carbon::today())->toDateString());
    }

    public function scopePast(Builder $query, ?Carbon $reference = null): Builder
    {
        return $query->whereDate('ends_on', '<', ($reference ?? Carbon::today())->toDateString());
    }

    public function scopeChronological(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy('starts_on', $direction)
            ->orderBy('ends_on', $direction)
            ->orderBy('title');
    }

    public function date(): EventDate
    {
        return EventDate::fromWindow(
            $this->date_precision ?? EventDate::DAY,
            $this->starts_on?->toDateString() ?? $this->event_date?->toDateString(),
            $this->ends_on?->toDateString(),
        );
    }

    public function dateLabel(): string
    {
        return $this->date()->label();
    }

    public function interactionLabel(): ?string
    {
        return \App\Support\Relationships\RelationshipInteractions::TYPES[$this->interaction_type] ?? null;
    }

    public function categoryLabel(): string
    {
        return $this->category_label;
    }

    public function isUpcoming(?Carbon $reference = null): bool
    {
        return $this->ends_on !== null
            && $this->ends_on->gte(($reference ?? Carbon::today())->copy()->startOfDay());
    }
}
