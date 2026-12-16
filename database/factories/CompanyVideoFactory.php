<?php

namespace Database\Factories;

use App\Models\CompanyVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyVideo>
 */
class CompanyVideoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'icon' => '🎬',
            'thumbnail' => null,
            'video_url' => null,
            'order' => fake()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }

    public function youtube(string $videoId = 'dQw4w9WgXcQ'): static
    {
        return $this->state(fn (): array => ['video_url' => 'https://www.youtube.com/watch?v='.$videoId]);
    }
}
