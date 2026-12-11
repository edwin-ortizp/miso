<?php

namespace App\Support\Relationships;

use App\Models\Relationship;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds a user's contacts by name, nickname or alias. Shared by the MCP tools
 * and quick capture so both understand "@ana" the same way.
 */
final class ContactMatcher
{
    /**
     * Three levels, returning only the first that has results:
     *  1. exact (case-insensitive) alias, nickname or full name;
     *  2. a word of the name, nickname or alias starts with the text;
     *  3. the text appears anywhere.
     * So "Ali" finds whoever has the alias "ali" and not "Aliria" or "Natalia".
     *
     * @return Collection<int, Relationship>
     */
    public static function match(int $userId, string $name, bool $activeOnly = false): Collection
    {
        $term = mb_strtolower(trim($name));

        if ($term === '') {
            return new Collection;
        }

        $base = fn () => Relationship::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->when($activeOnly, fn ($query) => $query->active());

        $exact = $base()
            ->where(fn ($query) => $query
                ->whereRaw('lower(full_name) = ?', [$term])
                ->orWhereRaw('lower(nickname) = ?', [$term])
                ->orWhereHas('aliases', fn ($aliases) => $aliases->whereRaw('lower(alias) = ?', [$term])))
            ->get();

        if ($exact->isNotEmpty()) {
            return $exact;
        }

        $like = addcslashes($term, '%_');

        $wordStart = $base()
            ->where(fn ($query) => $query
                ->where('full_name', 'like', "{$like}%")
                ->orWhere('full_name', 'like', "% {$like}%")
                ->orWhere('nickname', 'like', "{$like}%")
                ->orWhereHas('aliases', fn ($aliases) => $aliases->where('alias', 'like', "{$like}%")))
            ->get();

        if ($wordStart->isNotEmpty()) {
            return $wordStart;
        }

        return $base()
            ->where(fn ($query) => $query
                ->where('full_name', 'like', "%{$like}%")
                ->orWhere('nickname', 'like', "%{$like}%")
                ->orWhereHas('aliases', fn ($aliases) => $aliases->where('alias', 'like', "%{$like}%")))
            ->get();
    }
}
