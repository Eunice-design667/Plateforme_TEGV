<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementMedia;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Photos and videos chosen in the forms that propose or review an information.
 */
class AnnouncementAttachments
{
    /**
     * The form always sends an empty "media[]", so removing every file is seen as a choice.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'media' => ['sometimes', 'array', 'max:50'],
            'media.*' => ['nullable', 'integer'],
        ];
    }

    /**
     * Files the member may use: their own pending ones, and those already in the information.
     *
     * @param  array<int, mixed>  $ids
     * @return Collection<int, AnnouncementMedia>
     */
    public function available(array $ids, User $member, ?Announcement $announcement = null): Collection
    {
        $ids = array_values(array_unique(array_map(intval(...), array_filter($ids, is_numeric(...)))));

        return AnnouncementMedia::query()
            ->whereKey($ids)
            ->where(fn ($query) => $query
                ->where(fn ($pending) => $pending->pending()->whereBelongsTo($member))
                ->when($announcement, fn ($query) => $query->orWhereBelongsTo($announcement)))
            ->get()
            ->sortBy(fn (AnnouncementMedia $media) => array_search($media->id, $ids, true))
            ->values();
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return Collection<int, AnnouncementMedia>
     *
     * @throws ValidationException
     */
    public function validated(array $ids, User $member, ?Announcement $announcement = null): Collection
    {
        $ids = array_unique(array_filter($ids));
        $maxFiles = config('tegv.announcement_media.max_files');

        if (count($ids) > $maxFiles) {
            throw ValidationException::withMessages(['media' => "Vous pouvez joindre {$maxFiles} photos ou vidéos au maximum."]);
        }

        $files = $this->available($ids, $member, $announcement);

        if ($files->count() !== count($ids)) {
            throw ValidationException::withMessages(['media' => 'Une photo ou une vidéo n’est plus disponible : ajoutez-la de nouveau.']);
        }

        // Videos go straight to the storage: check here that they arrived and respect the limit.
        $files->filter(fn (AnnouncementMedia $media) => $media->isVideo() && $media->announcement_id === null)
            ->each(function (AnnouncementMedia $media) {
                $disk = Storage::disk('media');
                $maxMb = config('tegv.announcement_media.video_max_mb');

                if (! $disk->exists($media->path)) {
                    throw ValidationException::withMessages(['media' => 'L’envoi d’une vidéo n’est pas allé au bout : ajoutez-la de nouveau.']);
                }

                if ($disk->size($media->path) > $maxMb * 1024 * 1024) {
                    throw ValidationException::withMessages(['media' => "Une vidéo dépasse la limite de {$maxMb} Mo."]);
                }
            });

        return $files;
    }

    /**
     * @param  Collection<int, AnnouncementMedia>  $files
     */
    public function sync(Announcement $announcement, Collection $files): void
    {
        $announcement->media()->whereKeyNot($files->modelKeys())->get()->each->delete();

        $files->each(function (AnnouncementMedia $media, int $position) use ($announcement) {
            $media->position = $position;
            $media->announcement()->associate($announcement)->save();
        });
    }
}
