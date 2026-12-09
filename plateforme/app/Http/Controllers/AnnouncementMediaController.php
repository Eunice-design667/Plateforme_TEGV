<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementMediaType;
use App\Models\AnnouncementMedia;
use App\Support\ImageResizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Files of an information, sent one by one before the form itself.
 */
class AnnouncementMediaController extends Controller
{
    private const VIDEO_EXTENSIONS = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'];

    public function storePhoto(Request $request): JsonResponse
    {
        $request->validate(
            ['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144']],
            ['photo.*' => 'Cette photo n’est pas acceptée : choisissez une image JPG, PNG ou WebP de 6 Mo maximum.'],
        );

        $media = $request->user()->announcementMedia()->create([
            'type' => AnnouncementMediaType::Image,
            'path' => ImageResizer::storeJpeg($request->file('photo'), 'informations'),
        ]);

        return response()->json($media->toFormItem(), 201);
    }

    /**
     * Vercel refuses requests over 4.5 MB: the phone sends the video straight to the
     * storage, with a temporary address given here.
     */
    public function storeVideo(Request $request): JsonResponse
    {
        $maxMb = config('tegv.announcement_media.video_max_mb');

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::VIDEO_EXTENSIONS))],
            'size' => ['required', 'integer', 'min:1', 'max:'.$maxMb * 1024 * 1024],
        ], [
            'type.*' => 'Cette vidéo n’est pas acceptée : choisissez un fichier MP4, MOV ou WebM.',
            'size.*' => "Cette vidéo est trop lourde : la limite est de {$maxMb} Mo.",
        ]);

        $path = 'informations/'.Str::uuid().'.'.self::VIDEO_EXTENSIONS[$validated['type']];
        $upload = Storage::disk('media')->temporaryUploadUrl($path, now()->addMinutes(30), ['ContentType' => $validated['type']]);

        /** @var AnnouncementMedia $media */
        $media = $request->user()->announcementMedia()->create(['type' => AnnouncementMediaType::Video, 'path' => $path]);

        return response()->json([...$media->toFormItem(), 'uploadUrl' => $upload['url']], 201);
    }
}
