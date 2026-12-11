<?php

namespace App\Support\QuickCapture;

/** A date and/or time found in a capture line. Times are "H:i" on a 24-hour clock. */
final class DateMatch
{
    /**
     * @param  array<int, array{0:int,1:int}>  $spans  Byte spans of the date and time words in the line.
     */
    public function __construct(
        public readonly string $date,
        public readonly ?string $startTime,
        public readonly ?string $endTime,
        public readonly bool $assumedMeridiem,
        public readonly array $spans,
        public readonly string $raw,
    ) {}
}
