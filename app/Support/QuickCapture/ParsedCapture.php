<?php

namespace App\Support\QuickCapture;

/** Result of QuickCaptureParser: the line (with escapes masked) and its tokens in order. */
final class ParsedCapture
{
    /**
     * @param  array<int, CaptureToken>  $tokens
     */
    public function __construct(
        private readonly string $text,
        public readonly array $tokens,
    ) {}

    /**
     * Rebuild the line replacing each token span: the callback returns the text that
     * stays in its place (an empty string consumes it, null keeps the original).
     *
     * @param  callable(CaptureToken): ?string  $replacement
     */
    public function render(callable $replacement): string
    {
        $cuts = [];
        foreach ($this->tokens as $token) {
            $value = $replacement($token);
            if ($value === null) {
                continue;
            }
            foreach ($token->spans() as $i => [$offset, $length]) {
                $cuts[] = [$offset, $length, $i === 0 ? $value : ''];
            }
        }
        usort($cuts, fn ($a, $b) => $b[0] <=> $a[0]);
        $text = $this->text;
        foreach ($cuts as [$offset, $length, $value]) {
            $text = substr_replace($text, $value, $offset, $length);
        }
        $text = QuickCaptureParser::restore($text);
        $text = preg_replace('/\s+([,.;:])/u', '$1', preg_replace('/\s{2,}/u', ' ', $text));

        return trim($text, " \t,;");
    }

    /** @return array<int, CaptureToken> */
    public function ofType(string $type): array
    {
        return array_values(array_filter($this->tokens, fn (CaptureToken $token) => $token->type === $type));
    }
}
