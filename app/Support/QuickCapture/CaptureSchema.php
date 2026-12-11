<?php

namespace App\Support\QuickCapture;

/**
 * What a module accepts from the shared syntax. Adding quick capture to a module
 * means writing one of these, never a new syntax (docs/QUICK-CAPTURE.md).
 */
interface CaptureSchema
{
    /** @return array<int, string> Token types from QuickCaptureParser. */
    public function accepted(): array;

    /** True when tokens leave the text and fill fields (Tasks, Plans); false when they stay (Journal). */
    public function consumes(): bool;

    /** @return array<string, string> Category key => name the "#" token resolves against. */
    public function categories(int $userId): array;
}
