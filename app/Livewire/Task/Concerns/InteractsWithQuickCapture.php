<?php

namespace App\Livewire\Task\Concerns;

use App\Support\QuickCapture\QuickCaptureResolver;
use App\Support\QuickCapture\TaskCaptureSchema;
use Livewire\Attributes\Locked;

/**
 * Quick capture in the task editor (CHG-221): the line fills the same draft the
 * form edits. Only the fields the line set are tracked, so removing a token
 * clears its field without touching what the person typed in the form.
 */
trait InteractsWithQuickCapture
{
    /** Field => value the capture line last wrote. */
    #[Locked]
    public array $captureApplied = [];

    /**
     * @param  array{dismissed?: array<int, string>, picks?: array<string, string>, meridiem?: ?string}  $options
     * @return array{chips: array<int, array<string, mixed>>}
     */
    public function previewCapture(string $text, array $options = []): array
    {
        abort_unless(auth()->check(), 403);
        if ($this->editingId) {
            return ['chips' => []];
        }

        $result = QuickCaptureResolver::resolve($text, new TaskCaptureSchema, (int) auth()->id(), $options);

        $fields = [
            'title' => mb_substr($result->text, 0, 255),
            'category' => $result->category,
            'priority' => $result->priority,
        ];
        if ($result->date !== null) {
            $fields['startDate'] = $result->date->date;
            $fields['startTime'] = $result->date->startTime;
            if ($result->date->endTime !== null) {
                $fields['endDate'] = $result->date->date;
                $fields['endTime'] = $result->date->endTime;
            }
        }
        if ($result->duration !== null) {
            $fields['estimatedTime'] = $result->duration;
            $fields['size'] = self::captureSize($result->duration);
            if ($result->date?->startTime !== null && $result->date->endTime === null) {
                $end = \Carbon\Carbon::createFromFormat('!Y-m-d H:i', $result->date->date.' '.$result->date->startTime)->addMinutes($result->duration);
                $fields['endDate'] = $end->toDateString();
                $fields['endTime'] = $end->format('H:i');
            }
        } elseif ($result->date?->endTime !== null) {
            [$sh, $sm] = array_map('intval', explode(':', $result->date->startTime));
            [$eh, $em] = array_map('intval', explode(':', $result->date->endTime));
            $fields['estimatedTime'] = ($eh * 60 + $em) - ($sh * 60 + $sm);
            $fields['size'] = self::captureSize($fields['estimatedTime']);
        }
        $fields = array_filter($fields, fn ($value) => $value !== null && $value !== '');

        $defaults = $this->formDefaults();
        foreach ($this->captureApplied as $field => $value) {
            // A field the line set earlier goes back to empty when its token disappears,
            // unless the person has since changed it by hand.
            if ($field !== 'relations' && ! array_key_exists($field, $fields) && $this->{$field} === $value) {
                $this->{$field} = $defaults[$field] ?? null;
            }
        }
        foreach ($fields as $field => $value) {
            $this->{$field} = $value;
        }

        $this->syncCapturePeople($result->people);
        $this->captureApplied = [...$fields, 'relations' => $result->people];
        $this->resetErrorBag(array_keys($fields));

        return ['chips' => $result->chips];
    }

    private static function captureSize(int $minutes): string
    {
        return match (true) {
            $minutes < 30 => 'XS',
            $minutes < 60 => 'S',
            $minutes < 120 => 'M',
            $minutes < 240 => 'L',
            default => 'XL',
        };
    }

    /** @param array<int, string> $people */
    private function syncCapturePeople(array $people): void
    {
        $previous = $this->captureApplied['relations'] ?? [];
        $rows = array_values(array_filter($this->relations, fn ($row) => ! (
            ($row['type'] ?? '') === 'relationship' && in_array($row['id'] ?? '', $previous, true) && ! in_array($row['id'], $people, true)
        ) && ($row['id'] ?? '') !== ''));
        $present = array_column(array_filter($rows, fn ($row) => ($row['type'] ?? '') === 'relationship'), 'id');
        foreach ($people as $id) {
            if (! in_array($id, $present, true)) {
                $rows[] = ['type' => 'relationship', 'id' => $id];
            }
        }
        $this->relations = [...$rows, ['type' => '', 'id' => '']];
    }
}
