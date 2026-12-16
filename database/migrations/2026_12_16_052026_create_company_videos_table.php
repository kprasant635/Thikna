<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('company_videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description', 255)->nullable();
            $table->string('icon', 16)->default('🎬');
            $table->string('thumbnail')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->unsignedInteger('order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        $videos = [
            ['Why Choose SKOPX?', 'What makes SKOPX the right place to build your career.', '⭐'],
            ['How Does SKOPX Work?', 'From registration to training to employment — step by step.', '⚙️'],
            ['Salary Opportunities', 'Understand the salary opportunities available at SKOPX.', '💰'],
            ['Benefits of Joining SKOPX', 'Employee benefits, support services and workplace culture.', '🎁'],
            ['How to Start Your Journey with SKOPX', 'Register, complete training and get started.', '🚀'],
            ['Employee Promotion Stories', 'Employees who grew to higher designations.', '📈'],
            ['Successful Employee Stories', 'Real SKOPX employees share their experience.', '🏅'],
            ['Career Growth and Promotion Opportunities', 'How performance leads to promotion at SKOPX.', '🧭'],
            ['Employee Designations and Salary Structure', 'Designation levels and their salary ranges explained.', '🗂️'],
        ];

        DB::table('company_videos')->insert(array_map(fn (array $video, int $index): array => [
            'title' => $video[0],
            'description' => $video[1],
            'icon' => $video[2],
            'thumbnail' => null,
            'video_url' => null,
            'order' => $index + 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $videos, array_keys($videos)));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_videos');
    }
};
