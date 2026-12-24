<?php

namespace Modules\Storage\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Identity\Models\User;
use Modules\Storage\Models\Folder;

/**
 * @extends Factory<Folder>
 */
class FolderFactory extends Factory
{
    protected $model = Folder::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'parent_id' => null,
            'name' => fake('en_US')->unique()->lexify(fake('fa_IR')->randomElement([
                'اسناد', 'تصاویر', 'پروژه', 'آرشیو', 'گزارش', 'شخصی',
            ]).'-????????????'),
        ];
    }
}
