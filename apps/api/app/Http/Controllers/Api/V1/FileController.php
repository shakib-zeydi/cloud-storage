<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use App\Http\Requests\File\StoreFileRequest;
use App\Http\Requests\File\UpdateFileRequest;
use App\Http\Resources\FileResource;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileController extends ApiController
{
    /**
     * @throws Throwable
     */
    public function store(StoreFileRequest $request): JsonResponse
    {
        $upload = $request->file('file');
        $name = $upload->getClientOriginalName();
        Validator::make(['name' => $name], ['name' => StoreFileRequest::nameRules()])->validate();

        $size = $upload->getSize();
        $path = 'files/' . $request->user()->id . '/' . Str::uuid();
        $disk = Storage::disk('ftp');
        $written = false;

        try {
            $file = DB::transaction(function () use ($request, $upload, $name, $size, $path, $disk, &$written) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $folder = $this->findFolder($user, $request->validated('folder'));

                if ($user->quota_bytes === null || $size > $user->quota_bytes - $user->quota_bytes_used) {
                    throw ValidationException::withMessages([
                        'file' => 'فضای ذخیره‌سازی کافی نیست. امکان ارتقای پلن در آینده ارائه می‌شود.',
                    ]);
                }

                $written = true;
                if (!$disk->putFileAs(dirname($path), $upload, basename($path))) {
                    throw new RuntimeException('ذخیره فایل ناموفق بود.');
                }

                $file = $user->files()->create([
                    'folder_id' => $folder?->id,
                    'name' => $name,
                    'path' => $path,
                    'extension' => $upload->getClientOriginalExtension() ?: null,
                    'mime_type' => $upload->getMimeType(),
                    'size' => $size,
                ]);
                $user->increment('quota_bytes_used', $size);

                return $file;
            });
        } catch (Throwable $exception) {
            if ($written) {
                $disk->delete($path);
            }

            throw $exception;
        }

        return $this->successResponse(new FileResource($file), 'فایل با موفقیت بارگذاری شد.', 201);
    }

    public function show(Request $request, int $file): JsonResponse
    {
        $ownedFile = $request->user()->files()->with('folder')->findOrFail($file);

        return $this->successResponse(new FileResource($ownedFile));
    }

    public function download(Request $request, int $file): StreamedResponse
    {
        $ownedFile = $request->user()->files()->findOrFail($file);
        $disk = Storage::disk('ftp');
        abort_unless($disk->exists($ownedFile->path), 404);

        return $disk->download($ownedFile->path, $ownedFile->name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @throws Throwable
     */
    public function update(UpdateFileRequest $request, int $file): JsonResponse
    {
        $updated = DB::transaction(function () use ($request, $file) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $ownedFile = $user->files()->findOrFail($file);
            $data = $request->validated();

            if (array_key_exists('name', $data)) {
                $ownedFile->name = $data['name'];
                $ownedFile->extension = pathinfo($data['name'], PATHINFO_EXTENSION) ?: null;
            }

            if (array_key_exists('folder', $data)) {
                $ownedFile->folder_id = $this->findFolder($user, $data['folder'])?->id;
            }

            $ownedFile->save();

            return $ownedFile;
        });

        return $this->successResponse(new FileResource($updated), 'فایل با موفقیت ویرایش شد.');
    }

    /**
     * @throws Throwable
     */
    public function destroy(Request $request, int $file): JsonResponse
    {
        DB::transaction(function () use ($request, $file): void {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $user->files()->findOrFail($file)->delete();
        });

        return $this->successResponse(message: 'فایل به سطل زباله منتقل شد.');
    }

    public function trash(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $files = $request->user()->files()->onlyTrashed()->with('folder')
            ->orderByDesc('deleted_at')->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 15)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => FileResource::collection($files->getCollection()),
            'meta' => [
                'current_page' => $files->currentPage(),
                'per_page' => $files->perPage(),
                'total' => $files->total(),
                'last_page' => $files->lastPage(),
                'from' => $files->firstItem(),
                'to' => $files->lastItem(),
            ],
            'links' => [
                'first' => $files->url(1),
                'last' => $files->url($files->lastPage()),
                'prev' => $files->previousPageUrl(),
                'next' => $files->nextPageUrl(),
            ],
        ]);
    }

    /**
     * @throws Throwable
     */
    public function restore(Request $request, int $file): JsonResponse
    {
        $restored = DB::transaction(function () use ($request, $file) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $ownedFile = $user->files()->onlyTrashed()->findOrFail($file);
            if ($ownedFile->folder_id !== null && !$user->folders()->whereKey($ownedFile->folder_id)->exists()) {
                throw ValidationException::withMessages(['folder' => 'پوشه فایل وجود ندارد یا حذف شده است.']);
            }
            $ownedFile->restore();

            return $ownedFile;
        });

        return $this->successResponse(new FileResource($restored), 'فایل بازیابی شد.');
    }

    /**
     * @throws Throwable
     */
    public function forceDestroy(Request $request, int $file): JsonResponse
    {
        DB::transaction(function () use ($request, $file): void {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $ownedFile = $user->files()->onlyTrashed()->findOrFail($file);
            $disk = Storage::disk('ftp');

            if ($disk->exists($ownedFile->path) && !$disk->delete($ownedFile->path)) {
                throw new RuntimeException('حذف فایل از فضای ذخیره‌سازی ناموفق بود.');
            }

            $user->quota_bytes_used = max(0, $user->quota_bytes_used - $ownedFile->size);
            $user->save();
            $ownedFile->forceDelete();
        });

        return $this->successResponse(message: 'فایل برای همیشه حذف شد.');
    }

    private function findFolder(User $user, ?string $name): ?Folder
    {
        if ($name === null) {
            return null;
        }

        $folder = $user->folders()->where('name', $name)->first();
        if (!$folder) {
            throw ValidationException::withMessages(['folder' => 'پوشه انتخاب‌شده معتبر نیست.']);
        }

        return $folder;
    }
}
