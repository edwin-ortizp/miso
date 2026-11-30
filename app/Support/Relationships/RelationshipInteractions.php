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
        'intimacy' => 'Intimidad',
    ];

    public const ICONS = [
        'message' => 'bi-chat-dots',
        'call' => 'bi-telephone',
        'met' => 'bi-people',
        'special' => 'bi-stars',
        'intimacy' => 'bi-heart',
    ];

    /** CHG-193: tipos privados, que solo se ofrecen a la pareja y se guardan como sensibles. */
    public const PRIVATE = ['intimacy'];

    /** Tipos que significan verse en persona. */
    public const IN_PERSON = ['met', 'intimacy'];

    /** @return array<string, string> Tipos que se pueden registrar con esta persona. */
    public static function typesFor(Relationship $person): array
    {
        return $person->category === 'pareja'
            ? self::TYPES
            : array_diff_key(self::TYPES, array_flip(self::PRIVATE));
    }

    public static function record(Relationship $person, string $type, ?string $note = null, ?MoodState $mood = null, ?string $date = null): RelationshipEvent
    {
        abort_unless(isset(self::typesFor($person)[$type]), 422, 'Tipo de interacción no válido.');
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
            $event->is_sensitive = in_array($type, self::PRIVATE, true);
            $event->user_id = $person->user_id;
            $event->save();

            self::syncMood($event, $mood);

            return $event;
        });
    }

    /** Cambia tipo, nota, fecha y ánimo de una interacción existente. */
    public static function update(RelationshipEvent $event, string $type, ?string $note, ?MoodState $mood, ?string $date = null): RelationshipEvent
    {
        $person = $event->relationship;
        abort_unless($person && isset(self::typesFor($person)[$type]), 422, 'Tipo de interacción no válido.');
        $day = Carbon::parse($date ?? $event->starts_on)->toDateString();

        return DB::transaction(function () use ($event, $type, $note, $mood, $day): RelationshipEvent {
            $event->fill([
                'title' => self::TYPES[$type],
                'category' => $type === 'special' ? 'celebration' : 'conversation',
                'notes' => trim((string) $note) ?: null,
                'event_date' => $day,
                'starts_on' => $day,
                'ends_on' => $day,
            ]);
            $event->interaction_type = $type;
            $event->is_sensitive = in_array($type, self::PRIVATE, true);
            $event->save();

            self::syncMood($event, $mood);

            return $event;
        });
    }

    private static function syncMood(RelationshipEvent $event, ?MoodState $mood): void
    {
        $current = $event->mood()->first();
        if (! $mood) {
            $current?->delete();

            return;
        }
        if ($current) {
            $current->applyMoodState($mood);
            $current->update(['date' => $event->starts_on, 'situation' => $event->notes]);

            return;
        }
        $entry = new MoodEntry([
            'mood_state_id' => $mood->id,
            'emoji' => $mood->emoji,
            'text' => $mood->text,
            'value' => $mood->value,
            'date' => $event->starts_on->toDateString(),
            'time' => now()->format('H:i'),
            'timestamp' => now()->timestamp,
            'situation' => $event->notes,
            'relationship_event_id' => $event->id,
        ]);
        $entry->user_id = $event->user_id;
        $entry->save();
        $entry->linkRelationship($event->relationship);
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
