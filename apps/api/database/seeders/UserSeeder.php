<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identity\Models\User;
use Modules\Storage\Database\Seeders\FileSeeder;
use Modules\Storage\Database\Seeders\FolderSeeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::factory()->count(10)->create();

        $this->callWith(FolderSeeder::class, ['users' => $users]);
        $this->callWith(FileSeeder::class, ['users' => $users]);
    }
}
