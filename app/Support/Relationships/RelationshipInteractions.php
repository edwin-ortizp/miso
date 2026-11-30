<?php

namespace App\Support\Relationships;

use App\Models\MoodEntry;
use App\Models\MoodState;
use App\Models\PlanVisit;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * CHG-192: lo que pasa con una persona es una interacción. Hablar (mensaje, llamada) cuenta como contacto;
 * verse (nos vimos, un plan juntos) cuenta además como la última vez que se vieron.
 */
final class RelationshipInteractions
{
    public const TYPES = [
        'message' => 'Mensaje',
        'call' => 'Llamada',
        'met' => 'Nos vimos',
        'special' => 'Momento especial',
    ];

    public const ICONS = [
        'message' => 'bi-chat-dots',
        'call' => 'bi-telephone',
        'met' => 'bi-people',
        'special' => 'bi-stars',
    ];

    /** Tipos que significan verse en persona. */
    public const IN_PERSON = ['met'];

    public static function record(Relationship $person, string $type, ?string $note = null, ?MoodState $mood = null, ?string $date = null): RelationshipEvent
    {
        abort_unless(isset(self::TYPES[$type]), 422, 'Tipo de interacción no válido.');
        $day = Carbon::parse($date ?? today())->toDateString();

        return DB::transaction(function () use ($person, $type, $note, $mood, $day): RelationshipEvent {
            $event = new RelationshipEvent([
                'relationship_id' => $person->id,
                'title' => self::TYPES[$type],
                'category' => $type === 'special' ? 'celebration' : 'conversation',
                'notes' => trim((string) $note) ?: null,
                'event_date' => $day,
                'starts_on' => $day,
                'ends_on' => $day,
                'date_precision' => 'day',
            ]);
            $event->interaction_type = $type;
            $event->user_id = $person->user_id;
            $event->save();

            if ($mood) {
                $entry = new MoodEntry([
                    'mood_state_id' => $mood->id,
                    'emoji' => $mood->emoji,
                    'text' => $mood->text,
                    'value' => $mood->value,
                    'date' => $day,
                    'time' => now()->format('H:i'),
                    'timestamp' => now()->timestamp,
                    'situation' => $event->notes,
                ]);
                $entry->user_id = $person->user_id;
                $entry->save();
                $entry->linkRelationship($person);
            }

            return $event;
        });
    }

    /** Recalcula las dos fechas a partir del historial; se llama cuando cambia cualquier registro de la persona. */
    public static function refresh(Relationship|string|null $person): void
    {
        $person = $person instanceof Relationship ? $person : Relationship::withoutGlobalScopes()->find($person);
        if (! $person) {
            return;
        }

        $events = RelationshipEvent::withoutGlobalScopes()
            ->where('relationship_id', $person->id)
            ->whereNotNull('interaction_type')
            ->where('is_archived', false);
        $visit = PlanVisit::withoutGlobalScopes()
            ->whereHas('relationships', fn (Builder $q) => $q->withoutGlobalScopes()->whereKey($person->id))
            ->max('visited_on');

        $contact = self::latest((clone $events)->max('starts_on'), $visit);
        $seen = self::latest((clone $events)->whereIn('interaction_type', self::IN_PERSON)->max('starts_on'), $visit);

        $person->forceFill([
            'last_contact_at' => self::keepTime($person->last_contact_at, $contact),
            'last_seen_at' => self::keepTime($person->last_seen_at, $seen),
        ])->saveQuietly();
    }

    private static function latest(?string ...$dates): ?Carbon
    {
        $dates = array_filter($dates);

        return $dates ? Carbon::parse(max(array_map(fn ($d) => Carbon::parse($d)->toDateString(), $dates))) : null;
    }

    /** Si el día no cambia conserva la hora guardada; si es hoy, usa la hora actual. */
    private static function keepTime(?Carbon $current, ?Carbon $day): ?Carbon
    {
        if (! $day) {
            return null;
        }
        if ($current && $current->isSameDay($day)) {
            return $current;
        }

        return $day->isToday() ? now() : $day->startOfDay();
    }
}
