<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExplorerController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'folder' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $folder = isset($validated['folder'])
            ? $user->folders()->where('name', $validated['folder'])->firstOrFail()
            : null;

        $parent = $folder?->parent_id === null
            ? null
            : $user->folders()->find($folder->parent_id);

        $search = trim($validated['search'] ?? '');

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

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            foreach ([$folders, $files] as $query) {
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            }
        }

        $entries = DB::query()
            ->fromSub($folders->unionAll($files), 'entries')
            ->orderByRaw("case when type = 'folder' then 0 else 1 end")
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $entries->items(),
            'folder' => $folder === null ? null : [
                'name' => $folder->name,
                'parent' => $parent?->name,
            ],
            'meta' => [
                'current_page' => $entries->currentPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
                'last_page' => $entries->lastPage(),
                'from' => $entries->firstItem(),
                'to' => $entries->lastItem(),
            ],
            'links' => [
                'first' => $entries->url(1),
                'last' => $entries->url($entries->lastPage()),
                'prev' => $entries->previousPageUrl(),
                'next' => $entries->nextPageUrl(),
            ],
        ]);
    }
}
