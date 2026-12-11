<?php

namespace App\Support\QuickCapture;

use Carbon\CarbonImmutable;

/**
 * Interprets Spanish date and time expressions inside a line of free text
 * (docs/QUICK-CAPTURE.md). It is pure: it reads no database, and the reference
 * moment comes from the caller so the rules can be tested with a fixed clock.
 *
 * A bare number is never a time: only explicit markers count ("3pm", "15:30",
 * "a las 3", "de 3 a 5"). Without a.m./p.m., 1–7 reads as p.m. and 8–12 as a.m.;
 * that guess is reported so the interface can offer to flip it.
 */
final class SpanishDateExpression
{
    private const L = '(?<![\p{L}\p{N}_])';

    private const R = '(?![\p{L}\p{N}_])';

    private const HOUR = '(?:[01]?\d|2[0-3])';

    private const MERIDIEM = '(?:\s?(?:a\.\s?m\.|p\.\s?m\.|am|pm))';

    private const DAYPART = '(?:\s+(?:de|en|por)\s+la\s+(?:ma[nñ]ana|tarde|noche)|\s+del\s+mediod[ií]a)';

    /** Words after which a number is a reference (task 9, chapter 12), never a date or time. */
    private const BLOCKERS = ['tarea', 'tareas', 'numero', 'número', 'nº', 'n°', 'no.', '#', 'capitulo', 'capítulo', 'cap', 'cap.', 'punto', 'paso', 'version', 'versión', 'v', 'x', 'item', 'ítem', 'pagina', 'página', 'pag', 'pág'];

    private const MONTHS = [
        'ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'ago' => 8, 'sep' => 9, 'set' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12,
    ];

    private const WEEKDAYS = ['lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5, 'sab' => 6, 'dom' => 7];

    private const NUMBER_WORDS = ['un' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5];

    /**
     * @param  array<int, array{0:int,1:int}>  $exclude  Byte spans already taken by other tokens.
     */
    public static function find(string $text, CarbonImmutable $now, array $exclude = [], ?string $meridiemOverride = null): ?DateMatch
    {
        $time = self::firstMatch($text, self::timePatterns(), $exclude);
        if ($time !== null) {
            $exclude[] = [$time['offset'], $time['length']];
        }
        $date = self::firstMatch($text, self::datePatterns(), $exclude);

        if ($time === null && $date === null) {
            return null;
        }

        $day = $date !== null ? self::resolveDate($date, $now) : null;
        if ($date !== null && $day === null) {
            $date = null; // An impossible day such as 31/02 stays as text.
            if ($time === null) {
                return null;
            }
        }

        [$start, $end, $assumed] = $time !== null ? self::resolveTime($time, $meridiemOverride) : [null, null, false];

        if ($day === null) {
            // Time without a date: today if it is still ahead, otherwise tomorrow.
            [$hour, $minute] = array_map('intval', explode(':', $start));
            $candidate = $now->setTime($hour, $minute);
            $day = $candidate->lessThan($now) ? $now->addDay()->startOfDay() : $now->startOfDay();
        }

        $spans = [];
        foreach ([$date, $time] as $match) {
            if ($match !== null) {
                $spans[] = [$match['offset'], $match['length']];
            }
        }
        usort($spans, fn ($a, $b) => $a[0] <=> $b[0]);
        $raw = implode(' ', array_map(fn ($span) => substr($text, $span[0], $span[1]), $spans));

        return new DateMatch($day->toDateString(), $start, $end, $assumed, $spans, trim($raw));
    }

    /** @return array<string, string> name => regex */
    private static function timePatterns(): array
    {
        $h = self::HOUR;
        $m = self::MERIDIEM;
        $d = self::DAYPART;

        return [
            'range' => '/'.self::L."de\s+(?:las\s+|la\s+)?(?<h1>{$h})(?::(?<m1>[0-5]\d))?(?<mer1>{$m})?\s+a\s+(?:las\s+|la\s+)?(?<h2>{$h})(?::(?<m2>[0-5]\d))?(?<mer2>{$m})?(?<part>{$d})?".self::R.'/iu',
            'at' => '/'.self::L."a\s+las?\s+(?<h1>{$h})(?::(?<m1>[0-5]\d))?(?<mer1>{$m})?(?<part>{$d})?".self::R.'/iu',
            'clock' => '/'.self::L."(?<h1>{$h}):(?<m1>[0-5]\d)(?<mer1>{$m})?(?<part>{$d})?".self::R.'/iu',
            'meridiem' => '/'.self::L."(?<h1>{$h})(?<mer1>{$m})".self::R.'/iu',
        ];
    }

    /** @return array<string, string> */
    private static function datePatterns(): array
    {
        $months = '(?<month>ene(?:ro)?|feb(?:rero)?|mar(?:zo)?|abr(?:il)?|may(?:o)?|jun(?:io)?|jul(?:io)?|ago(?:sto)?|sep(?:t(?:iembre)?)?|set(?:iembre)?|oct(?:ubre)?|nov(?:iembre)?|dic(?:iembre)?)\.?';
        $weekdays = '(?<weekday>lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo|lun|mi[eé]|jue|vie|s[aá]b|dom)\.?';

        return [
            'after_tomorrow' => '/'.self::L.'pasado\s+ma[nñ]ana'.self::R.'/iu',
            // "mañana" after "la" is the morning ("de la mañana"), not tomorrow.
            'relative' => '/'.self::L.'(?<!la\s)(?<word>hoy|ma[nñ]ana)'.self::R.'/iu',
            'month_day' => '/'.self::L.'(?:el\s+)?(?<day>[0-3]?\d)(?:\s+de)?\s+'.$months.'(?:\s+(?:de\s+)?(?<year>\d{4}))?'.self::R.'/iu',
            'numeric' => '/'.self::L.'(?<day>[0-3]?\d)\/(?<monthnum>[01]?\d)(?:\/(?<year>\d{2}|\d{4}))?'.self::R.'/u',
            'weekday' => '/'.self::L.'(?:(?:el|este|esta)\s+)?(?:pr[oó]xim[oa]\s+)?'.$weekdays.self::R.'/iu',
            // "mar" alone is also the sea: only a weekday right before a time.
            'tuesday_short' => '/'.self::L.'(?:(?:el|este)\s+)?(?<weekday>mar)\.?(?=\s+(?:a\s+las?\s+)?\d)'.self::R.'/iu',
            'day_of_month' => '/'.self::L.'el\s+(?<day>[0-3]?\d)(?![\p{L}\p{N}_]|[\/:.,]\d)/iu',
            'in' => '/'.self::L.'en\s+(?<amount>\d{1,2}|un|una|dos|tres|cuatro|cinco)\s+(?<unit>d[ií]as?|semanas?|mes(?:es)?)'.self::R.'/iu',
        ];
    }

    /**
     * Earliest candidate across all patterns (longest on ties), skipping excluded
     * spans and numbers that follow a blocker word.
     *
     * @return array<string, mixed>|null
     */
    private static function firstMatch(string $text, array $patterns, array $exclude): ?array
    {
        $best = null;
        foreach ($patterns as $kind => $pattern) {
            if (! preg_match_all($pattern, $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL)) {
                continue;
            }
            foreach ($all as $set) {
                [$raw, $offset] = $set[0];
                $length = strlen($raw);
                if (self::overlaps($offset, $length, $exclude) || self::blocked($text, $offset, $kind)) {
                    continue;
                }
                $groups = [];
                foreach ($set as $name => $value) {
                    if (is_string($name)) {
                        $groups[$name] = $value[0];
                    }
                }
                $candidate = ['kind' => $kind, 'offset' => $offset, 'length' => $length, 'groups' => $groups];
                if ($best === null || $offset < $best['offset'] || ($offset === $best['offset'] && $length > $best['length'])) {
                    $best = $candidate;
                }
            }
        }

        return $best;
    }

    private static function overlaps(int $offset, int $length, array $spans): bool
    {
        foreach ($spans as [$start, $size]) {
            if ($offset < $start + $size && $start < $offset + $length) {
                return true;
            }
        }

        return false;
    }

    /** Numbers written right after "tarea", "número", "cap"… (or glued to "#") are references. */
    private static function blocked(string $text, int $offset, string $kind): bool
    {
        if (! in_array($kind, ['clock', 'meridiem', 'numeric', 'month_day', 'day_of_month'], true)) {
            return false;
        }
        $before = substr($text, 0, $offset);
        if (str_ends_with($before, '#')) {
            return true;
        }
        if (! preg_match('/(\S+)\s+$/u', $before, $word)) {
            return false;
        }

        return in_array(mb_strtolower($word[1]), self::BLOCKERS, true);
    }

    private static function resolveDate(array $match, CarbonImmutable $now): ?CarbonImmutable
    {
        $today = $now->startOfDay();
        $g = $match['groups'];

        return match ($match['kind']) {
            'after_tomorrow' => $today->addDays(2),
            'relative' => self::fold($g['word']) === 'hoy' ? $today : $today->addDay(),
            'weekday', 'tuesday_short' => self::nextWeekday($today, self::WEEKDAYS[mb_substr(self::fold($g['weekday']), 0, 3)]),
            'month_day' => self::calendarDate($today, (int) $g['day'], self::MONTHS[mb_substr(self::fold($g['month']), 0, 3)], $g['year']),
            'numeric' => self::calendarDate($today, (int) $g['day'], (int) $g['monthnum'], $g['year']),
            'day_of_month' => self::dayOfMonth($today, (int) $g['day']),
            'in' => self::addAmount($today, $g['amount'], $g['unit']),
            default => null,
        };
    }

    private static function nextWeekday(CarbonImmutable $today, int $isoDay): CarbonImmutable
    {
        return $today->addDays(($isoDay - $today->dayOfWeekIso + 7) % 7);
    }

    private static function calendarDate(CarbonImmutable $today, int $day, int $month, ?string $year): ?CarbonImmutable
    {
        $explicitYear = $year !== null;
        $y = $explicitYear ? (int) (strlen($year) === 2 ? '20'.$year : $year) : $today->year;
        if (! checkdate($month, $day, $y)) {
            if ($explicitYear || ! checkdate($month, $day, $y + 1)) {
                return null;
            }
            $y++;
        }
        $date = CarbonImmutable::create($y, $month, $day, 0, 0, 0, $today->getTimezone());
        if (! $explicitYear && $date->lessThan($today)) {
            $date = checkdate($month, $day, $y + 1) ? $date->setDate($y + 1, $month, $day) : null;
        }

        return $date;
    }

    private static function dayOfMonth(CarbonImmutable $today, int $day): ?CarbonImmutable
    {
        if ($day < 1 || $day > 31) {
            return null;
        }
        $cursor = $today->startOfMonth();
        for ($i = 0; $i < 13; $i++, $cursor = $cursor->addMonthNoOverflow()) {
            if (checkdate($cursor->month, $day, $cursor->year)) {
                $date = $cursor->setDate($cursor->year, $cursor->month, $day);
                if ($date->greaterThanOrEqualTo($today)) {
                    return $date;
                }
            }
        }

        return null;
    }

    private static function addAmount(CarbonImmutable $today, string $amount, string $unit): CarbonImmutable
    {
        $n = ctype_digit($amount) ? (int) $amount : self::NUMBER_WORDS[self::fold($amount)];
        $unit = self::fold($unit);

        return match (true) {
            str_starts_with($unit, 'dia') => $today->addDays($n),
            str_starts_with($unit, 'semana') => $today->addWeeks($n),
            default => $today->addMonthsNoOverflow($n),
        };
    }

    /** @return array{0:string,1:?string,2:bool} start "H:i", end "H:i"|null, whether a.m./p.m. was assumed */
    private static function resolveTime(array $match, ?string $override): array
    {
        $g = $match['groups'];
        $part = self::meridiemOf($g['part'] ?? null);
        $mer1 = self::meridiemOf($g['mer1'] ?? null);
        $h1 = $g['h1'];
        $m1 = (int) ($g['m1'] ?? 0);

        if ($match['kind'] !== 'range') {
            [$hour, $assumed] = self::hour($h1, $mer1 ?? $part, $override);

            return [sprintf('%02d:%02d', $hour, $m1), null, $assumed];
        }

        $mer2 = self::meridiemOf($g['mer2'] ?? null) ?? $part;
        $h2 = $g['h2'];
        $m2 = (int) ($g['m2'] ?? 0);

        if ($mer1 === null && $mer2 !== null && (int) $h1 <= 12) {
            // "de 3 a 5pm": the start shares the end's half of the day unless that would invert the range.
            [$start] = self::hour($h1, $mer2, null);
            [$end] = self::hour($h2, $mer2, null);
            if ($start * 60 + $m1 > $end * 60 + $m2) {
                [$start] = self::hour($h1, $mer2 === 'pm' ? 'am' : 'pm', null);
            }
            $assumed = false;
        } else {
            [$start, $assumed] = self::hour($h1, $mer1, $override);
            [$end, $endAssumed] = self::hour($h2, $mer2, null);
            if ($endAssumed && $end * 60 + $m2 <= $start * 60 + $m1 && $end + 12 < 24) {
                $end += 12;
            }
        }
        if ($end * 60 + $m2 < $start * 60 + $m1) {
            return [sprintf('%02d:%02d', $start, $m1), null, $assumed];
        }

        return [sprintf('%02d:%02d', $start, $m1), sprintf('%02d:%02d', $end, $m2), $assumed];
    }

    /** @return array{0:int,1:bool} */
    private static function hour(string $raw, ?string $meridiem, ?string $override): array
    {
        $hour = (int) $raw;
        if ($hour > 12 || $hour === 0 || (strlen($raw) === 2 && $raw[0] === '0')) {
            return [$hour, false]; // 24-hour clock ("15:30", "08:00").
        }
        if ($meridiem !== null) {
            return [self::apply($hour, $meridiem), false];
        }
        $guess = $override ?? ($hour <= 7 ? 'pm' : 'am');

        return [self::apply($hour, $guess), true];
    }

    private static function apply(int $hour, string $meridiem): int
    {
        if ($meridiem === 'am') {
            return $hour === 12 ? 0 : $hour;
        }

        return $hour === 12 ? 12 : $hour + 12;
    }

    private static function meridiemOf(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $value = self::fold(preg_replace('/[\s.]/u', '', $raw));

        return match (true) {
            str_contains($value, 'manana'), $value === 'am' => 'am',
            str_contains($value, 'mediodia') => 'pm',
            default => 'pm',
        };
    }

    public static function fold(string $value): string
    {
        return strtr(mb_strtolower($value), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
