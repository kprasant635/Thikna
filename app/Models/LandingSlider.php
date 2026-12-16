<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingSlider extends Model
{
    use HasFactory;

    /**
     * Promotional banner categories shown in the homepage carousel.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    public const CATEGORIES = [
        'courses' => ['label' => 'Courses', 'icon' => '🎓'],
        'company_benefits' => ['label' => 'Company Benefits', 'icon' => '🏢'],
        'employment' => ['label' => 'Employment Opportunities', 'icon' => '💼'],
        'employee_benefits' => ['label' => 'Employee Benefits', 'icon' => '🤝'],
        'training' => ['label' => 'Training & Development', 'icon' => '📘'],
        'consumer_services' => ['label' => 'Consumer Services', 'icon' => '🛎️'],
    ];

    protected $fillable = [
        'title',
        'eyebrow',
        'category',
        'description',
        'image',
        'button_text',
        'button_url',
        'order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    public function hasImage(): bool
    {
        return ! empty($this->image);
    }

    public function categoryLabel(): ?string
    {
        return self::CATEGORIES[$this->category]['label'] ?? null;
    }

    public function categoryIcon(): string
    {
        return self::CATEGORIES[$this->category]['icon'] ?? '⭐';
    }

    /**
     * Get the full URL for the slider image.
     */
    public function imageUrl(): string
    {
        if (empty($this->image)) {
            return asset('images/hero-female-learner.jpg');
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (str_starts_with($this->image, 'images/')) {
            return asset($this->image);
        }

        return asset('storage/'.$this->image);
    }
}
