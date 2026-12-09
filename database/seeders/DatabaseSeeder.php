<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan master database seeder.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CourseSeeder::class,
            AssignmentSeeder::class,
            SubmissionSeeder::class,
            LearningResourceSeeder::class,
        ]);
    }
}
