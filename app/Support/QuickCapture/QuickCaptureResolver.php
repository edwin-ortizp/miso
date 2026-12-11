<?php

namespace App\Support\QuickCapture;

use App\Models\Relationship;
use App\Support\Relationships\ContactMatcher;
use Carbon\CarbonImmutable;

/**
 * Turns a capture line into chips and resolved values for one user. Nothing is
 * guessed: a name with several matches or none becomes a chip to confirm, and
 * only confirmed people and categories reach the form.
 */
final class QuickCaptureResolver
{
    private const PRIORITY_LABELS = [
        'urgent-important' => 'Urgente e importante',
        'not-urgent-important' => 'Importante',
        'urgent-not-important' => 'Urgente',
        'not-urgent-not-important' => 'Ni urgente ni importante',
    ];

    /**
     * @param  array{dismissed?: array<int, string>, picks?: array<string, string>, meridiem?: ?string}  $options
     */
    public static function resolve(string $line, CaptureSchema $schema, int $userId, array $options = [], ?CarbonImmutable $now = null): CaptureResult
    {
        $now ??= CarbonImmutable::now();
        $meridiem = in_array($options['meridiem'] ?? null, ['am', 'pm'], true) ? $options['meridiem'] : null;
        $parsed = QuickCaptureParser::parse(mb_substr($line, 0, 500), $schema->accepted(), $now, $meridiem);
        $dismissed = array_flip(array_map('strval', (array) ($options['dismissed'] ?? [])));
        $picks = [];
        foreach ((array) ($options['picks'] ?? []) as $pickKey => $pickValue) {
            if (is_scalar($pickValue) && count($picks) < 50) {
                $picks[SpanishDateExpression::fold((string) $pickKey)] = (string) $pickValue;
            }
        }

        $result = new CaptureResult;
        $replacements = [];
        $categories = null;

        foreach ($parsed->tokens as $index => $token) {
            $key = $token->key();
            if (isset($dismissed[$key])) {
                $replacements[$index] = null;

                continue;
            }

            switch ($token->type) {
                case QuickCaptureParser::PERSON:
                    $chip = self::person($token, $userId, $picks[$key] ?? $token->id);
                    if ($chip['state'] === 'ok' && ! in_array($chip['value'], $result->people, true)) {
                        $result->people[] = $chip['value'];
                    }
                    // People stay readable in the text: "Llamar a @ana" becomes "Llamar a Ana".
                    $replacements[$index] = $schema->consumes() ? ($chip['state'] === 'ok' ? $chip['label'] : $token->name) : null;
                    break;

                case QuickCaptureParser::CATEGORY:
                    $categories ??= $schema->categories($userId);
                    $chip = self::category($token, $categories, $picks[$key] ?? $token->id);
                    if ($chip['state'] === 'ok' && $result->category === null) {
                        $result->category = $chip['value'];
                    }
                    $replacements[$index] = $schema->consumes() ? '' : null;
                    break;

                case QuickCaptureParser::PRIORITY:
                    if ($token->value === null || $result->priority !== null) {
                        $replacements[$index] = null;

                        continue 2;
                    }
                    $result->priority = $token->value;
                    $chip = self::chip($token, 'ok', self::PRIORITY_LABELS[$token->value], $token->value);
                    $replacements[$index] = $schema->consumes() ? '' : null;
                    break;

                case QuickCaptureParser::DURATION:
                    if (! $token->value || $result->duration !== null) {
                        $replacements[$index] = null;

                        continue 2;
                    }
                    $result->duration = $token->value;
                    $chip = self::chip($token, 'ok', self::durationLabel($token->value), $token->value);
                    $replacements[$index] = $schema->consumes() ? '' : null;
                    break;

                case QuickCaptureParser::DATE:
                    /** @var DateMatch $date */
                    $date = $token->value;
                    $result->date = $date;
                    $chip = self::chip($token, 'ok', self::dateLabel($date, $now), $date->date) + [
                        'meridiem' => $date->assumedMeridiem ? ((int) substr((string) $date->startTime, 0, 2) >= 12 ? 'pm' : 'am') : null,
                    ];
                    $replacements[$index] = $schema->consumes() ? '' : null;
                    break;

                default:
                    $replacements[$index] = null;

                    continue 2;
            }

            $result->chips[] = $chip;
        }

        $result->text = $parsed->render(function (CaptureToken $token) use ($parsed, $replacements) {
            return $replacements[array_search($token, $parsed->tokens, true)] ?? null;
        });

        return $result;
    }

    private static function person(CaptureToken $token, int $userId, ?string $pickedId): array
    {
        if ($pickedId !== null && $pickedId !== '') {
            $person = Relationship::query()->withoutGlobalScope('user')->where('user_id', $userId)->whereKey($pickedId)->first();
            if ($person) {
                return self::chip($token, 'ok', $person->displayName(), $person->id);
            }
        }

        $matches = ContactMatcher::match($userId, $token->name, activeOnly: true);

        if ($matches->count() === 1) {
            $person = $matches->first();

            return self::chip($token, 'ok', $person->displayName(), $person->id);
        }

        if ($matches->isEmpty()) {
            return self::chip($token, 'unmatched', $token->name);
        }

        return self::chip($token, 'ambiguous', $token->name) + [
            'options' => $matches->sortBy('full_name')->take(6)->map(fn (Relationship $person) => [
                'id' => $person->id,
                'label' => $person->nickname && $person->nickname !== $person->full_name ? "{$person->full_name} ({$person->nickname})" : $person->full_name,
            ])->values()->all(),
        ];
    }

    /** @param array<string, string> $categories key => name */
    private static function category(CaptureToken $token, array $categories, ?string $pickedKey): array
    {
        if ($pickedKey !== null && isset($categories[$pickedKey])) {
            return self::chip($token, 'ok', $categories[$pickedKey], $pickedKey);
        }

        $term = SpanishDateExpression::fold($token->name);
        $exact = array_filter($categories, fn ($name, $key) => SpanishDateExpression::fold((string) $key) === $term || SpanishDateExpression::fold($name) === $term, ARRAY_FILTER_USE_BOTH);
        $matches = $exact ?: array_filter($categories, fn ($name) => str_starts_with(SpanishDateExpression::fold($name), $term)
            || str_contains(SpanishDateExpression::fold($name), ' '.$term));

        if (count($matches) === 1) {
            return self::chip($token, 'ok', reset($matches), (string) array_key_first($matches));
        }

        if ($matches === []) {
            return self::chip($token, 'unmatched', $token->name);
        }

        return self::chip($token, 'ambiguous', $token->name) + [
            'options' => array_map(fn ($key, $name) => ['id' => (string) $key, 'label' => $name], array_keys(array_slice($matches, 0, 6, true)), array_slice($matches, 0, 6, true)),
        ];
    }

    private static function chip(CaptureToken $token, string $state, string $label, mixed $value = null): array
    {
        return [
            'key' => $token->key(),
            'type' => $token->type,
            'state' => $state,
            'label' => $label,
            'raw' => $token->raw,
            'value' => $value,
            'options' => [],
        ];
    }

    private static function durationLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? "{$hours} h " : '').($rest ? "{$rest} min" : ''));
    }

    public static function dateLabel(DateMatch $date, CarbonImmutable $now): string
    {
        $day = CarbonImmutable::parse($date->date, $now->getTimezone())->locale('es');
        $diff = (int) $now->startOfDay()->diffInDays($day->startOfDay(), false);
        $label = match ($diff) {
            0 => 'hoy',
            1 => 'mañana',
            2 => 'pasado mañana',
            default => $day->isoFormat($day->year === $now->year ? 'ddd D MMM' : 'ddd D MMM YYYY'),
        };

        if ($date->startTime === null) {
            return $label;
        }
        $label .= ' · '.self::clock($date->startTime);

        return $date->endTime !== null ? $label.' – '.self::clock($date->endTime) : $label;
    }

    public static function clock(string $time): string
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $suffix = $hour >= 12 ? 'p. m.' : 'a. m.';
        $twelve = $hour % 12 ?: 12;

        return sprintf('%d:%02d %s', $twelve, $minute, $suffix);
    }
}
