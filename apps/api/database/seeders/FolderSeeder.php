<?php

namespace Database\Seeders;

use App\Models\Folder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Modules\Identity\Models\User;

class FolderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(?Collection $users = null): void
    {
        $users ??= User::all();

        foreach ($users as $user) {
            $folders = Folder::factory()->count(2)->for($user)->create();
            Folder::factory()->for($user)->create(['parent_id' => $folders->first()->id]);
        }
    }
}
