<?php

namespace Database\Factories;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Folder>
 */
class FolderFactory extends Factory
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
            'parent_id' => null,
            'name' => fake('en_US')->unique()->lexify(fake('fa_IR')->randomElement([
                'اسناد', 'تصاویر', 'پروژه', 'آرشیو', 'گزارش', 'شخصی',
            ]).'-????????????'),
        ];
    }
}
