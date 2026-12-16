<?php

namespace App\Models;

use Database\Factories\CompanyVideoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyVideo extends Model
{
    /** @use HasFactory<CompanyVideoFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'icon',
        'thumbnail',
        'video_url',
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

    public function youtubeId(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        $matched = preg_match(
            '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~',
            $this->video_url,
            $matches,
        );

        return $matched ? $matches[1] : null;
    }

    public function isDirectFile(): bool
    {
        return ! empty($this->video_url)
            && (bool) preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $this->video_url);
    }

    /**
     * URL to load inside an iframe player, or null when the video is a direct file or plain link.
     */
    public function embedUrl(): ?string
    {
        if ($youtubeId = $this->youtubeId()) {
            return 'https://www.youtube-nocookie.com/embed/'.$youtubeId.'?rel=0&autoplay=1';
        }

        if (! empty($this->video_url) && preg_match('~vimeo\.com/(?:video/)?(\d+)~', $this->video_url, $matches)) {
            return 'https://player.vimeo.com/video/'.$matches[1].'?autoplay=1';
        }

        return null;
    }

    public function thumbnailUrl(): ?string
    {
        if (! empty($this->thumbnail)) {
            if (str_starts_with($this->thumbnail, 'http://') || str_starts_with($this->thumbnail, 'https://')) {
                return $this->thumbnail;
            }

            return str_starts_with($this->thumbnail, 'images/')
                ? asset($this->thumbnail)
                : asset('storage/'.$this->thumbnail);
        }

        if ($youtubeId = $this->youtubeId()) {
            return 'https://i.ytimg.com/vi/'.$youtubeId.'/hqdefault.jpg';
        }

        return null;
    }
}
