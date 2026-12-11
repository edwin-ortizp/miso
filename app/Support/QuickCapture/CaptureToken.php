<?php

namespace App\Support\QuickCapture;

/** One recognised piece of a capture line. Offsets are in bytes of the parsed line. */
final class CaptureToken
{
    /**
     * @param  array<int, array{0:int,1:int}>|null  $spans  Several spans for dates ("mañana … a las 3").
     */
    public function __construct(
        public readonly string $type,
        public readonly string $raw,
        public readonly int $offset,
        public readonly int $length,
        public readonly string $name,
        public readonly ?string $id = null,
        public readonly mixed $value = null,
        public readonly ?array $spans = null,
    ) {}

    /** Stable key so the interface can dismiss or choose for this token across keystrokes. */
    public function key(): string
    {
        return $this->type.':'.SpanishDateExpression::fold($this->type === QuickCaptureParser::DATE ? 'date' : $this->name);
    }

    /** @return array<int, array{0:int,1:int}> */
    public function spans(): array
    {
        return $this->spans ?? [[$this->offset, $this->length]];
    }
}
