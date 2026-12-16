<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing products moved into the client's certified-course categories.
     *
     * @var array<string, string>
     */
    private const CATEGORY_BY_PRODUCT = [
        'Product (Education / Training)' => 'Skill Development',
        'Yoga (Exercise)' => 'Zumba & Yoga',
        'Zumba (Exercise)' => 'Zumba & Yoga',
        'Fashion (Training)' => 'Relationships & Lifestyle',
        'Cultivation' => 'Skill Development',
        'Podcast' => 'Stories & Entertainment',
        'Cook (Home Delivery)' => 'Cooking & Food',
        'Cartoon (Kids)' => 'Stories & Entertainment',
        'Health' => 'And More',
        'Education' => 'Education',
        'Economic' => 'Finance & Economy',
        'Classification' => 'And More',
        'Devotion' => 'And More',
        'Entertainment' => 'Stories & Entertainment',
        'Sports (Local)' => 'And More',
        'Story (Billion/Story)' => 'Stories & Entertainment',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_video_id')->nullable()->constrained('course_videos')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });

        foreach (self::CATEGORY_BY_PRODUCT as $productName => $category) {
            DB::table('products')->where('name', $productName)->update([
                'category' => $category,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_enrollments');
    }
};
