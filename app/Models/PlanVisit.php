<?php

namespace App\Models;

use App\Models\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PlanVisit extends Model
{
    use BelongsToUser, HasFactory, HasUuids;

    protected $fillable = [
        'plan_id',
        'visited_on',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'visited_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // CHG-192: al borrar una visita, las personas recalculan su último contacto.
        static::deleting(fn (self $visit) => $visit->setAttribute('_people', $visit->relationships()->pluck('relationships.id')->all()));
        static::deleted(function (self $visit): void {
            foreach ($visit->getAttribute('_people') ?? [] as $id) {
                \App\Support\Relationships\RelationshipInteractions::refresh($id);
            }
        });
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function relationships(): BelongsToMany
    {
        return $this->belongsToMany(Relationship::class, 'plan_visit_relationship');
    }
}
