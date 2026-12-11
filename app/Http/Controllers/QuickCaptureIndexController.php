<?php

namespace App\Http\Controllers;

use App\Models\Relationship;
use App\Models\RelationshipAlias;
use App\Support\QuickCapture\TaskCaptureSchema;
use App\Support\Relationships\ContactMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Compact index for the "@" and "#" suggestions of quick capture
 * (docs/QUICK-CAPTURE.md). The browser loads it once and filters locally, so
 * typing never waits for the server. An ETag built from cheap aggregates lets
 * repeated loads answer 304 without reading the lists.
 */
class QuickCaptureIndexController extends Controller
{
    /** Above this many contacts the browser searches remotely instead of holding the whole list. */
    public const LOCAL_LIMIT = 2000;

    public function __invoke(Request $request): JsonResponse|Response
    {
        $userId = (int) $request->user()->id;

        if (filled($query = $request->query('q'))) {
            return response()->json(['contacts' => $this->contacts(
                ContactMatcher::match($userId, mb_substr((string) $query, 0, 80), activeOnly: true)->take(8)->pluck('id')->all(),
            )])->header('Cache-Control', 'private, no-store');
        }

        $etag = '"'.$this->version($userId).'"';
        if (in_array($etag, $request->getETags(), true)) {
            return response('', 304)->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
        }

        $total = Relationship::query()->withoutGlobalScope('user')->where('user_id', $userId)->active()->count();
        $remote = $total > self::LOCAL_LIMIT;

        return response()->json([
            'remote' => $remote,
            'contacts' => $remote ? [] : $this->contacts(null, $userId),
            'categories' => collect((new TaskCaptureSchema)->categories($userId))
                ->map(fn (string $name, string $key) => ['key' => $key, 'name' => $name])->values()->all(),
        ])->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
    }

    /** @param array<int, string>|null $ids */
    private function contacts(?array $ids, ?int $userId = null): array
    {
        return Relationship::query()
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
            ->when($userId !== null, fn ($query) => $query->withoutGlobalScope('user')->where('user_id', $userId))
            ->active()
            ->with('aliases:id,relationship_id,alias')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'nickname'])
            ->map(fn (Relationship $person) => [
                'id' => $person->id,
                'name' => $person->full_name,
                'nickname' => $person->nickname,
                'aliases' => $person->aliases->pluck('alias')->values()->all(),
            ])->all();
    }

    private function version(int $userId): string
    {
        $people = Relationship::query()->withoutGlobalScope('user')->where('user_id', $userId)
            ->selectRaw('count(*) as total, max(updated_at) as changed')->first();
        $aliases = RelationshipAlias::query()->whereIn('relationship_id', Relationship::query()->withoutGlobalScope('user')->where('user_id', $userId)->select('id'))
            ->selectRaw('count(*) as total, max(updated_at) as changed')->first();
        $categories = \App\Models\TaskCategory::query()->withoutGlobalScope('user')->where('user_id', $userId)
            ->selectRaw('count(*) as total, max(updated_at) as changed')->first();

        return hash('xxh128', implode('|', [
            $userId,
            $people?->total, $people?->changed,
            $aliases?->total, $aliases?->changed,
            $categories?->total, $categories?->changed,
        ]));
    }
}
