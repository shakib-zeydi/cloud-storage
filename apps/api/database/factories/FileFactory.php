<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'path' => 'files/'.fake()->uuid(),
            'extension' => fake()->fileExtension(),
            'mime_type' => 'application/octet-stream',
            'size' => fake()->numberBetween(1000000, 10737418240), // 1 MB to 10 GB
        ];
    }
}
