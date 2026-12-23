<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Folder\StoreFolderRequest;
use App\Http\Requests\Folder\UpdateFolderRequest;
use App\Http\Resources\FolderResource;
use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class FolderController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');
        $folders = $request->user()->folders()
            ->with(['parent', 'children', 'files'])
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%' . $escaped . '%']);
            })
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => FolderResource::collection($folders->getCollection()),
            'meta' => [
                'current_page' => $folders->currentPage(),
                'per_page' => $folders->perPage(),
                'total' => $folders->total(),
                'last_page' => $folders->lastPage(),
                'from' => $folders->firstItem(),
                'to' => $folders->lastItem(),
            ],
            'links' => [
                'first' => $folders->url(1),
                'last' => $folders->url($folders->lastPage()),
                'prev' => $folders->previousPageUrl(),
                'next' => $folders->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @throws Throwable
     */
    public function store(StoreFolderRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request): void {
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $data = $request->validated();

            $this->validateParent($user, $data['parent_id'] ?? null);

            $user->folders()->create($data);
        });

        return $this->successResponse(message: 'پوشه موردنظر با موفقیت ذخیره شد.', code: 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Folder $folder): JsonResponse
    {
        $belongedUserFolder = $request->user()
            ->folders()
            ->whereKey($folder->id)
            ->with(['parent', 'children', 'files'])
            ->firstOrFail();

        return $this->successResponse(new FolderResource($belongedUserFolder));
    }

    /**
     * Update the specified resource in storage.
     *
     * @throws Throwable
     */
    public function update(UpdateFolderRequest $request, Folder $folder): JsonResponse
    {
        DB::transaction(function () use ($request, $folder): void {
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ownedFolder = $user->folders()->findOrFail($folder->id);
            $data = $request->validated();

            if (array_key_exists('parent_id', $data)) {
                $this->validateParent($user, $data['parent_id'], $ownedFolder);
            }

            $ownedFolder->update($data);
        });

        return $this->successResponse(message: 'پوشه موردنظر با موفقیت ذخیره شد.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @throws Throwable
     */
    public function destroy(Request $request, Folder $folder): JsonResponse
    {
        DB::transaction(function () use ($request, $folder): void {
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ownedFolder = $user->folders()->findOrFail($folder->id);

            if ($ownedFolder->children()->withTrashed()->exists() || $ownedFolder->files()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'folder' => 'پوشه دارای فایل یا زیرپوشه است و قابل حذف نیست.',
                ]);
            }

            $ownedFolder->delete();
        });

        return $this->successResponse(message: 'پوشه موردنظر با موفقیت حذف شد.');
    }

    private function validateParent(User $user, int|string|null $parentId, ?Folder $folder = null): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = $user->folders()->find($parentId);
        $visited = [];

        if (!$parent) {
            throw ValidationException::withMessages([
                'parent_id' => 'پوشه والد معتبر نیست.',
            ]);
        }

        while ($parent) {
            if ($parent->is($folder) || isset($visited[$parent->id])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'این پوشه نمی‌تواند والد انتخاب‌شده را داشته باشد.',
                ]);
            }

            $visited[$parent->id] = true;

            $parent = $parent->parent_id === null
                ? null
                : $user->folders()->find($parent->parent_id);
        }
    }
}
