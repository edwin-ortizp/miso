<?php

namespace App\Support\QuickCapture;

/** What a capture line resolved to: the remaining text, confirmed values and the chips to show. */
final class CaptureResult
{
    public string $text = '';

    /** @var array<int, string> Confirmed relationship ids. */
    public array $people = [];

    public ?string $category = null;

    public ?string $priority = null;

    public ?int $duration = null;

    public ?DateMatch $date = null;

    /** @var array<int, array<string, mixed>> */
    public array $chips = [];
}
