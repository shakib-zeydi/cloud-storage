<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiController extends Controller
{
    use ApiResponser;

    /**
     * @param Builder<*>|QueryBuilder $query
     * @param class-string<JsonResource>|null $resource
     * @return array{data: mixed, meta: array<string, int|null>, links: array<string, string|null>}
     */
    protected function searchAndPaginate
    (
        Builder|QueryBuilder $query,
        ?string              $search = null,
        int                  $perPage = 15,
        string               $searchColumn = 'name',
        ?string              $resource = null,
    ): array
    {
        $query = clone $query;
        $search = trim($search ?? '');

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $baseQuery = $query instanceof Builder ? $query->getQuery() : $query;
            $column = $baseQuery->getGrammar()->wrap($searchColumn);
            $query->whereRaw("$column LIKE ? ESCAPE '!'", ['%' . $escaped . '%']);
        }

        $results = $query->paginate($perPage)->withQueryString();

        return [
            'data' => $resource ? $resource::collection($results->getCollection()) : $results->items(),
            'meta' => [
                'current_page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'last_page' => $results->lastPage(),
                'from' => $results->firstItem(),
                'to' => $results->lastItem(),
            ],
            'links' => [
                'first' => $results->url(1),
                'last' => $results->url($results->lastPage()),
                'prev' => $results->previousPageUrl(),
                'next' => $results->nextPageUrl(),
            ],
        ];
    }
}
