<?php

namespace Modules\Storage\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Storage\Http\Requests\Explorer\IndexExplorerRequest;

class ExplorerController extends ApiController
{
    public function index(IndexExplorerRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $folder = isset($validated['folder'])
            ? $user->folders()->where('name', $validated['folder'])->firstOrFail()
            : null;

        $parent = $folder?->parent_id === null
            ? null
            : $user->folders()->find($folder->parent_id);

        $folders = DB::table('folders')
            ->selectRaw("id, name, created_at, updated_at, 'folder' as type, null as size, null as mime_type, null as extension")
            ->where('user_id', $user->id)
            ->where('parent_id', $folder?->id)
            ->whereNull('deleted_at');

        $files = DB::table('files')
            ->selectRaw("id, name, created_at, updated_at, 'file' as type, size, mime_type, extension")
            ->where('user_id', $user->id)
            ->where('folder_id', $folder?->id)
            ->whereNull('deleted_at');

        $entries = DB::query()
            ->fromSub($folders->unionAll($files), 'entries')
            ->orderByRaw("case when type = 'folder' then 0 else 1 end")
            ->orderBy('name')
            ->orderBy('id');

        $pagination = $this->searchAndPaginate(
            query: $entries,
            search: $validated['search'] ?? null,
            perPage: $validated['per_page'] ?? 15,
        );

        return $this->successResponse([
            'data' => $pagination['data'],
            'folder' => $folder === null ? null : ['name' => $folder->name, 'parent' => $parent?->name],
            'meta' => $pagination['meta'],
            'links' => $pagination['links'],
        ]);
    }
}
