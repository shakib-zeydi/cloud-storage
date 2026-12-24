<?php

namespace Modules\Storage\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Identity\Models\User;
use Modules\Storage\Models\File;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    protected $model = File::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileType = fake('fa_IR')->randomElement([
            ['name' => 'گزارش پروژه.pdf', 'extension' => 'pdf', 'mime_type' => 'application/pdf'],
            ['name' => 'یادداشت.txt', 'extension' => 'txt', 'mime_type' => 'text/plain'],
            ['name' => 'تصویر نمونه.jpg', 'extension' => 'jpg', 'mime_type' => 'image/jpeg'],
            ['name' => 'جدول اطلاعات.csv', 'extension' => 'csv', 'mime_type' => 'text/csv'],
        ]);

        return [
            'user_id' => User::factory(),
            'name' => $fileType['name'],
            'path' => 'files/'.fake()->uuid(),
            'extension' => $fileType['extension'],
            'mime_type' => $fileType['mime_type'],
            'size' => fake()->numberBetween(1024, 10 * 1024 ** 2),
        ];
    }
}
