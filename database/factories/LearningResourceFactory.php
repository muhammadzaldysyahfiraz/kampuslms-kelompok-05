<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\LearningResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningResource>
 */
class LearningResourceFactory extends Factory
{
    protected $model = LearningResource::class;

    public function definition(): array
    {
        return [
            'course_id' => fn () => Course::inRandomOrder()->value('id') ?? Course::factory()->create()->id,
            'created_by' => fn () => User::where('role', 'dosen')->inRandomOrder()->value('id') ?? User::factory()->create(['role' => 'dosen'])->id,
            'title' => fake()->sentence(4),
            'url' => fake()->url(),
            'category' => fake()->randomElement(array_keys(LearningResource::CATEGORIES)),
            'description' => fake()->sentence(10),
        ];
    }
}
