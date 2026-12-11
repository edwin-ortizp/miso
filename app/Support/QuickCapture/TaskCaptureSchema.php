<?php

namespace App\Support\QuickCapture;

use App\Models\TaskCategory;

final class TaskCaptureSchema implements CaptureSchema
{
    public function accepted(): array
    {
        return [
            QuickCaptureParser::PERSON,
            QuickCaptureParser::CATEGORY,
            QuickCaptureParser::PRIORITY,
            QuickCaptureParser::DURATION,
            QuickCaptureParser::DATE,
        ];
    }

    public function consumes(): bool
    {
        return true;
    }

    public function categories(int $userId): array
    {
        return TaskCategory::query()->withoutGlobalScope('user')->where('user_id', $userId)
            ->orderBy('sort_order')->orderBy('name')->pluck('name', 'key')->all();
    }
}
