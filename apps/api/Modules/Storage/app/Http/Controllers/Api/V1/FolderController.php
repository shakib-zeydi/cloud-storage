<?php

namespace Modules\Storage\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Models\User;
use Modules\Storage\Http\Requests\Folder\IndexFolderRequest;
use Modules\Storage\Http\Requests\Folder\StoreFolderRequest;
use Modules\Storage\Http\Requests\Folder\UpdateFolderRequest;
use Modules\Storage\Http\Resources\FolderResource;
use Modules\Storage\Models\Folder;
use Throwable;

class FolderController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index(IndexFolderRequest $request): JsonResponse
    {
        return $this->successResponse($this->searchAndPaginate(
            query: $request->user()->folders()->with(['parent', 'children', 'files'])->orderBy('name')->getQuery(),
            search: $request->validated('search'),
            perPage: $request->validated('per_page') ?? 15,
            resource: FolderResource::class,
        ));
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

        if (! $parent) {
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
