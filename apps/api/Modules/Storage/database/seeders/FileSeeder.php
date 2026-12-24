<?php

namespace Modules\Storage\Database\Seeders;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Models\User;
use Modules\Storage\Models\File;
use RuntimeException;
use Throwable;

class FileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @throws Throwable
     */
    public function run(?Collection $users = null): void
    {
        $disk = Storage::disk('ftp');
        $users ??= User::all();

        foreach ($users as $user) {
            $folders = $user->folders()->get();

            foreach ([null, ...$folders->modelKeys()] as $folderId) {
                $contents = 'این یک فایل متنی نمونه برای فضای ذخیره‌سازی شخصی است.'.PHP_EOL;

                if ($user->quota_bytes === null || $user->quota_bytes_used + strlen($contents) > $user->quota_bytes) {
                    continue;
                }

                $file = File::factory()->for($user)->make([
                    'folder_id' => $folderId,
                    'name' => 'یادداشت نمونه.txt',
                    'extension' => 'txt',
                    'mime_type' => 'text/plain',
                    'size' => strlen($contents),
                ]);

                if (! $disk->put($file->path, $contents)) {
                    throw new RuntimeException('ذخیره فایل نمونه ناموفق بود.');
                }

                try {
                    DB::transaction(function () use ($file, $user): void {
                        $file->save();
                        $user->increment('quota_bytes_used', $file->size);
                    });
                } catch (Throwable $exception) {
                    $disk->delete($file->path);
                    throw $exception;
                }
            }
        }
    }
}
