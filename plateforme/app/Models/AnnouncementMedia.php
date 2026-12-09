<?php

namespace App\Models;

use App\Enums\AnnouncementMediaType;
use Database\Factories\AnnouncementMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo or a video shown with an information.
 */
#[Fillable(['type', 'path'])]
class AnnouncementMedia extends Model
{
    /** @use HasFactory<AnnouncementMediaFactory> */
    use HasFactory;

    protected $table = 'announcement_media';

    protected static function booted(): void
    {
        // Delete through the model, never with a mass delete, so the file goes too.
        static::deleted(fn (AnnouncementMedia $media) => Storage::disk('media')->delete($media->path));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => AnnouncementMediaType::class];
    }

    /**
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Sent, but not (yet) part of an information.
     *
     * @param  Builder<AnnouncementMedia>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('announcement_id');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk('media')->url($this->path));
    }

    public function isVideo(): bool
    {
        return $this->type === AnnouncementMediaType::Video;
    }

    /**
     * @return array{id: int, type: string, url: string}
     */
    public function toFormItem(): array
    {
        return ['id' => $this->id, 'type' => $this->type->value, 'url' => $this->url];
    }
}
