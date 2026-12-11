<?php

namespace App\Support\QuickCapture;

use Carbon\CarbonImmutable;

/**
 * Splits a capture line into tokens with the single MiSo syntax
 * (docs/QUICK-CAPTURE.md): @person, #category, !priority, ~duration, dates
 * and times in Spanish, and "\" to keep a symbol literal. Pure: it does not
 * touch the database; names are resolved later by QuickCaptureResolver.
 */
final class QuickCaptureParser
{
    public const PERSON = 'person';

    public const CATEGORY = 'category';

    public const PRIORITY = 'priority';

    public const DURATION = 'duration';

    public const DATE = 'date';

    /** Private-use characters that stand for escaped symbols while parsing. */
    private const ESCAPES = ['\\@' => "\u{E000}", '\\#' => "\u{E001}", '\\!' => "\u{E002}", '\\~' => "\u{E003}"];

    private const PRIORITIES = [
        '1' => 'urgent-important', 'urgente' => 'urgent-important',
        '2' => 'not-urgent-important', 'importante' => 'not-urgent-important',
        '3' => 'urgent-not-important',
        '4' => 'not-urgent-not-important',
    ];

    /**
     * @param  array<int, string>  $accepted  Token types the module accepts; the rest stay as text.
     */
    public static function parse(string $line, array $accepted, ?CarbonImmutable $now = null, ?string $meridiem = null): ParsedCapture
    {
        $text = strtr(str_replace(["\r", "\n"], ' ', $line), self::ESCAPES);
        $tokens = [];
        $taken = [];

        $symbolic = [
            self::PERSON => '/(?<![\p{L}\p{N}_@.])@(?:\[(?<label>[^\]\n]{1,120})\]\((?:rel|id):(?<id>[\w-]{1,64})\)|"(?<quoted>[^"\n]{1,120})"|(?<word>[\p{L}\p{N}_][\p{L}\p{N}_.\-]*(?<![.\-])))/u',
            self::CATEGORY => '/(?<![\p{L}\p{N}_#&])#(?:\[(?<label>[^\]\n]{1,120})\]\((?:cat|id):(?<id>[\w-]{1,64})\)|"(?<quoted>[^"\n]{1,120})"|(?<word>[\p{L}\p{N}_][\p{L}\p{N}_\-]*(?<!-)))/u',
            self::PRIORITY => '/(?<![\p{L}\p{N}_!])!(?<word>[1-4]|urgente|importante)(?![\p{L}\p{N}_])/iu',
            self::DURATION => '/(?<![\p{L}\p{N}_~])~(?<word>\d{1,3}\s?(?:h|hr|hrs|horas?)(?:\s?\d{1,2}\s?(?:m|min)?)?|\d{1,4}\s?(?:m|min|minutos?))(?![\p{L}\p{N}_])/iu',
        ];

        foreach ($symbolic as $type => $pattern) {
            if (! in_array($type, $accepted, true) || ! preg_match_all($pattern, $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL)) {
                continue;
            }
            foreach ($all as $set) {
                [$raw, $offset] = $set[0];
                $name = $set['label'][0] ?? $set['quoted'][0] ?? $set['word'][0];
                $tokens[] = new CaptureToken(
                    type: $type,
                    raw: self::restore($raw),
                    offset: $offset,
                    length: strlen($raw),
                    name: self::restore(trim($name)),
                    id: $set['id'][0] ?? null,
                    value: self::value($type, $name),
                );
                $taken[] = [$offset, strlen($raw)];
            }
        }

        if (in_array(self::DATE, $accepted, true)) {
            $date = SpanishDateExpression::find($text, $now ?? CarbonImmutable::now(), $taken, $meridiem);
            if ($date !== null) {
                [$offset] = $date->spans[0];
                $tokens[] = new CaptureToken(self::DATE, self::restore($date->raw), $offset, 0, $date->raw, null, $date, $date->spans);
            }
        }

        usort($tokens, fn (CaptureToken $a, CaptureToken $b) => $a->offset <=> $b->offset);

        return new ParsedCapture($text, $tokens);
    }

    private static function value(string $type, string $word): mixed
    {
        return match ($type) {
            self::PRIORITY => self::PRIORITIES[SpanishDateExpression::fold($word)] ?? null,
            self::DURATION => self::minutes($word),
            default => null,
        };
    }

    private static function minutes(string $word): ?int
    {
        $word = mb_strtolower(str_replace(' ', '', $word));
        if (preg_match('/^(\d+)(?:h|hr|hrs|horas?)(?:(\d+)(?:m|min)?)?$/', $word, $m)) {
            return (int) $m[1] * 60 + (int) ($m[2] ?? 0);
        }

        return preg_match('/^(\d+)/', $word, $m) ? (int) $m[1] : null;
    }

    public static function restore(string $text): string
    {
        return strtr($text, ["\u{E000}" => '@', "\u{E001}" => '#', "\u{E002}" => '!', "\u{E003}" => '~']);
    }
}
