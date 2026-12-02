<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_resources', function (Blueprint $table) {
            $table->id();

            $table->foreignId('course_id')
                ->constrained('courses')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title');
            $table->string('url', 2048);
            $table->string('category', 50)->default('artikel');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'created_at']);
        });

        Schema::create('learning_resource_reads', function (Blueprint $table) {
            $table->id();

            $table->foreignId('learning_resource_id')
                ->constrained('learning_resources')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['learning_resource_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_resource_reads');
        Schema::dropIfExists('learning_resources');
    }
};
