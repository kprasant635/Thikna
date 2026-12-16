<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'title',
        'slug',
        'description',
        'thumbnail',
        'img_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(CourseVideo::class)->orderBy('sort_order', 'asc');
    }

    public function activeVideos(): HasMany
    {
        return $this->hasMany(CourseVideo::class)->where('is_active', true)->orderBy('sort_order', 'asc');
    }

    public function courseProgress(): HasMany
    {
        return $this->hasMany(UserCourseProgress::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * Best available cover image: uploaded thumbnail, bundled image, then the first YouTube video's thumbnail.
     */
    public function imageUrl(): ?string
    {
        if ($this->thumbnail) {
            return str_starts_with($this->thumbnail, 'http') ? $this->thumbnail : asset('storage/'.$this->thumbnail);
        }

        if ($this->img_url && is_file(public_path(ltrim($this->img_url, '/')))) {
            return asset(ltrim($this->img_url, '/'));
        }

        $firstVideoUrl = $this->relationLoaded('activeVideos')
            ? $this->activeVideos->first()?->video_url
            : $this->activeVideos()->value('video_url');

        if ($firstVideoUrl && preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $firstVideoUrl, $matches)) {
            return 'https://i.ytimg.com/vi/'.$matches[1].'/hqdefault.jpg';
        }

        return null;
    }

    /**
     * The certified-course category this course is listed under.
     *
     * @return array{name: string, icon: string, from: string, to: string}
     */
    public function categoryMeta(): array
    {
        $categories = collect(config('skopx.course_categories'));
        $productCategory = $this->product?->category;

        return $categories->firstWhere('name', $productCategory) ?? $categories->last();
    }

    public function icon(): string
    {
        return $this->product?->icon ?: $this->categoryMeta()['icon'];
    }
}
