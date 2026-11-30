<?php

namespace App\Support\Relationships;

use App\Models\PlanVisit;
use App\Models\Relationship;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * CHG-193: cómo va la relación en el tiempo: interacciones por semana y tipo, y cómo te sientes.
 * Por defecto un año, porque los patrones de una relación se ven en meses, no en días.
 */
final class RelationshipTrends
{
    public const RANGES = [12 => '3 meses', 26 => '6 meses', 52 => '1 año', 104 => '2 años'];

    public const DEFAULT_WEEKS = 52;

    /** @return array<string, mixed> */
    public static function for(Relationship $person, int $weeks = self::DEFAULT_WEEKS, ?Carbon $reference = null): array
    {
        $weeks = isset(self::RANGES[$weeks]) ? $weeks : self::DEFAULT_WEEKS;
        $today = ($reference ?? Carbon::today())->copy()->startOfDay();
        $start = $today->copy()->startOfWeek()->subWeeks($weeks - 1);
        $types = RelationshipInteractions::typesFor($person);

        $keys = [];
        for ($week = $start->copy(); $week->lte($today); $week->addWeek()) {
            $keys[] = $week->toDateString();
        }
        // En periodos largos solo se rotula la semana en la que empieza cada mes.
        $labels = array_map(function (string $d, int $i) use ($weeks) {
            $week = Carbon::parse($d);
            if ($weeks <= 12) {
                return $week->translatedFormat('j M');
            }
            $monthStarts = $i === 0 || $week->copy()->endOfWeek()->month !== $week->month || $week->day === 1;

            return $monthStarts ? ucfirst($week->copy()->endOfWeek()->translatedFormat($week->copy()->endOfWeek()->month === 1 ? 'M Y' : 'M')) : '';
        }, $keys, array_keys($keys));
        $weekOf = fn ($date) => Carbon::parse($date)->startOfWeek()->toDateString();

        $events = $person->relationshipEvents()->whereNotNull('interaction_type')->where('is_archived', false)
            ->whereBetween('starts_on', [$start->toDateString(), $today->toDateString()])
            ->with('mood')->get()
            ->filter(fn ($event) => isset($types[$event->interaction_type]));
        $visits = PlanVisit::query()
            ->whereHas('relationships', fn (Builder $q) => $q->whereKey($person->id))
            ->whereBetween('visited_on', [$start->toDateString(), $today->toDateString()])
            ->pluck('visited_on');

        $empty = array_fill_keys($keys, 0);
        $series = [];
        foreach ($types as $type => $label) {
            $counts = $empty;
            foreach ($events->where('interaction_type', $type) as $event) {
                $counts[$weekOf($event->starts_on)]++;
            }
            $series[] = ['key' => $type, 'name' => $label, 'data' => array_values($counts)];
        }
        $planCounts = $empty;
        foreach ($visits as $day) {
            $planCounts[$weekOf($day)]++;
        }
        $series[] = ['key' => 'plan', 'name' => 'Planes', 'data' => array_values($planCounts)];

        $moods = $person->moodEntries()->whereBetween('date', [$start->toDateString(), $today->toDateString()])->get(['mood_entries.date', 'mood_entries.value']);
        $moodWeeks = [];
        foreach ($moods as $mood) {
            $moodWeeks[$weekOf($mood->date)][] = (int) $mood->value;
        }
        $moodLine = array_map(fn (string $k) => isset($moodWeeks[$k]) ? round(array_sum($moodWeeks[$k]) / count($moodWeeks[$k]), 1) : null, $keys);

        // En periodos largos la semana suelta es ruido: se suaviza con el promedio de las últimas 4 semanas.
        $smoothed = $weeks >= 26;
        if ($smoothed) {
            $raw = array_map(fn (string $k) => $moodWeeks[$k] ?? [], $keys);
            $moodLine = [];
            foreach ($raw as $i => $_) {
                $window = array_merge(...array_slice($raw, max(0, $i - 3), min(4, $i + 1)));
                $moodLine[] = $window ? round(array_sum($window) / count($window), 1) : null;
            }
        }

        $byType = [];
        foreach ($types as $type => $label) {
            $values = $events->where('interaction_type', $type)->map(fn ($e) => $e->mood?->value)->filter()->values();
            if ($values->isNotEmpty()) {
                $byType[] = ['name' => $label, 'average' => round($values->avg(), 1), 'count' => $values->count()];
            }
        }

        // CHG-194: tarjetas al estilo de un rastreador: hace cuánto, cada cuánto y cuántas en 30 días.
        $allDays = $person->relationshipEvents()->whereNotNull('interaction_type')->where('is_archived', false)
            ->whereDate('starts_on', '<=', $today->toDateString())
            ->get(['interaction_type', 'starts_on'])
            ->groupBy('interaction_type')
            ->map(fn ($rows) => $rows->map(fn ($e) => $e->starts_on->toDateString())->unique()->sort()->values());
        $cards = [];
        $gapLines = [];
        foreach ($types as $type => $label) {
            $days = $allDays[$type] ?? collect();
            $inRange = $days->filter(fn ($d) => $d >= $start->toDateString())->values();
            $gaps = [];
            $gapByWeek = [];
            foreach ($inRange as $i => $day) {
                $previous = $i > 0 ? $inRange[$i - 1] : $days->filter(fn ($d) => $d < $day)->last();
                if ($previous) {
                    $gap = (int) Carbon::parse($previous)->diffInDays(Carbon::parse($day));
                    $gaps[] = $gap;
                    $gapByWeek[$weekOf($day)][] = $gap;
                }
            }
            $avgGap = $gaps ? round(array_sum($gaps) / count($gaps), 1) : null;
            $lastDays = $days->isNotEmpty() ? (int) Carbon::parse($days->last())->diffInDays($today) : null;
            $cards[] = [
                'key' => $type,
                'label' => $label,
                'icon' => RelationshipInteractions::ICONS[$type],
                'lastDays' => $lastDays,
                'avgGap' => $avgGap,
                'last30' => $days->filter(fn ($d) => $d > $today->copy()->subDays(30)->toDateString())->count(),
                'stretched' => $avgGap !== null && $lastDays !== null && $avgGap >= 1 && $lastDays > max(2, $avgGap * 1.5),
            ];
            $gapLines[$type] = array_map(fn (string $k) => isset($gapByWeek[$k]) ? round(array_sum($gapByWeek[$k]) / count($gapByWeek[$k]), 1) : null, $keys);
        }
        $gapKeys = array_values(array_intersect(isset($types['intimacy']) ? ['met', 'intimacy'] : ['met', 'call'], array_keys($types)));
        $gapSeries = [];
        foreach ($gapKeys as $type) {
            $line = $gapLines[$type];
            if ($weeks >= 26) {
                $line = array_map(function (int $i) use ($line) {
                    $window = array_values(array_filter(array_slice($line, max(0, $i - 3), min(4, $i + 1)), fn ($v) => $v !== null));

                    return $window ? round(array_sum($window) / count($window), 1) : null;
                }, array_keys($line));
            }
            if (array_filter($line, fn ($v) => $v !== null)) {
                $gapSeries[] = ['key' => $type, 'name' => $types[$type], 'data' => $line];
            }
        }

        $total = $events->count() + $visits->count();
        $seen = $events->whereIn('interaction_type', RelationshipInteractions::IN_PERSON)->count() + $visits->count();

        return [
            'weeks' => $weeks,
            'labels' => $labels,
            'series' => array_values(array_filter($series, fn ($s) => array_sum($s['data']) > 0)),
            'moodLine' => $moodLine,
            'smoothed' => $smoothed,
            'moodByType' => $byType,
            'cards' => $cards,
            'gapSeries' => $gapSeries,
            'total' => $total,
            'seen' => $seen,
            'moodAverage' => $moods->isNotEmpty() ? round($moods->avg('value'), 1) : null,
            'intimacy' => isset($types['intimacy']) ? $events->where('interaction_type', 'intimacy')->count() : null,
            'perWeek' => round($total / max(1, count($keys)), 1),
        ];
    }
}
