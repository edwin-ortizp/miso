<?php

namespace App\Support;

use App\Models\Task;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Tareas pendientes de un día (planificadas para la fecha o vencidas) en orden Eisenhower.
 * Mi día y el Panel de pared (CHG-189) comparten este orden para que las prioridades coincidan.
 */
class DayTaskPriority
{
    /** @return array{tasks: Collection<int, Task>, total: int} */
    public static function top(CarbonInterface|string $date, int $limit): array
    {
        $query = Task::where('completed', false)
            ->where(fn ($q) => $q
                ->whereDate('start_date', $date)
                ->orWhereDate('end_date', $date)
                ->orWhere(fn ($q2) => $q2->where('end_date', '<', now()))
            );

        return [
            'total' => (clone $query)->count(),
            'tasks' => $query
                ->orderByRaw('CASE WHEN priority = "urgent-important" THEN 1 WHEN priority = "not-urgent-important" THEN 2 WHEN priority = "urgent-not-important" THEN 3 ELSE 4 END')
                ->orderBy('end_date')
                ->take($limit)
                ->get(),
        ];
    }
}
