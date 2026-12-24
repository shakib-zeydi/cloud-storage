<?php

namespace Modules\Storage\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use Modules\Storage\Models\Folder;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileService
{
    public function upload(User $user, UploadedFile $upload, ?string $folderName): File
    {
        $name = $upload->getClientOriginalName();
        $size = $upload->getSize();
        $path = 'files/'.$user->id.'/'.Str::uuid();
        $disk = Storage::disk('ftp');
        $written = false;

        try {
            return DB::transaction(function () use ($user, $upload, $folderName, $name, $size, $path, $disk, &$written): File {
                $user = $this->lockUser($user);
                $folder = $this->findFolder($user, $folderName);

                if ($user->quota_bytes === null || $size > $user->quota_bytes - $user->quota_bytes_used) {
                    throw ValidationException::withMessages([
                        'file' => 'فضای ذخیره‌سازی کافی نیست. امکان ارتقای پلن در آینده ارائه می‌شود.',
                    ]);
                }

                $written = true;
                if (! $disk->putFileAs(dirname($path), $upload, basename($path))) {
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
    }

    public function download(User $user, int $fileId): StreamedResponse
    {
        $file = $user->files()->findOrFail($fileId);
        $disk = Storage::disk('ftp');
        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param array{name?: string, folder?: string|null} $data
     * @throws Throwable
     */
    public function update(User $user, int $fileId, array $data): File
    {
        return DB::transaction(function () use ($user, $fileId, $data): File {
            $user = $this->lockUser($user);
            $file = $user->files()->findOrFail($fileId);

            if (array_key_exists('name', $data)) {
                $file->name = $data['name'];
                $file->extension = pathinfo($data['name'], PATHINFO_EXTENSION) ?: null;
            }

            if (array_key_exists('folder', $data)) {
                $file->folder_id = $this->findFolder($user, $data['folder'])?->id;
            }

            $file->save();

            return $file;
        });
    }

    /**
     * @throws Throwable
     */
    public function trash(User $user, int $fileId): void
    {
        DB::transaction(function () use ($user, $fileId): void {
            $this->lockUser($user)->files()->findOrFail($fileId)->delete();
        });
    }

    /**
     * @throws Throwable
     */
    public function restore(User $user, int $fileId): File
    {
        return DB::transaction(function () use ($user, $fileId): File {
            $user = $this->lockUser($user);
            $file = $user->files()->onlyTrashed()->findOrFail($fileId);

            if ($file->folder_id !== null && ! $user->folders()->whereKey($file->folder_id)->exists()) {
                throw ValidationException::withMessages(['folder' => 'پوشه فایل وجود ندارد یا حذف شده است.']);
            }

            $file->restore();

            return $file;
        });
    }

    /**
     * @throws Throwable
     */
    public function deletePermanently(User $user, int $fileId): void
    {
        DB::transaction(function () use ($user, $fileId): void {
            $user = $this->lockUser($user);
            $file = $user->files()->onlyTrashed()->findOrFail($fileId);
            $disk = Storage::disk('ftp');

            if ($disk->exists($file->path) && ! $disk->delete($file->path)) {
                throw new RuntimeException('حذف فایل از فضای ذخیره‌سازی ناموفق بود.');
            }

            $user->quota_bytes_used = max(0, $user->quota_bytes_used - $file->size);
            $user->save();
            $file->forceDelete();
        });
    }

    private function lockUser(User $user): User
    {
        return User::whereKey($user->id)->lockForUpdate()->firstOrFail();
    }

    private function findFolder(User $user, ?string $name): ?Folder
    {
        if ($name === null) {
            return null;
        }

        $folder = $user->folders()->where('name', $name)->first();

        if (! $folder) {
            throw ValidationException::withMessages(['folder' => 'پوشه انتخاب‌شده معتبر نیست.']);
        }

        return $folder;
    }
}
