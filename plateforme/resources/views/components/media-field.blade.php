@props(['media'])

{{-- Photos et vidéos d'une information : envoyées une par une, avant le formulaire --}}
<div x-data="mediaUploader(@js([
    'files' => $media->map->toFormItem()->values(),
    'maxFiles' => config('tegv.announcement_media.max_files'),
    'videoMaxMb' => config('tegv.announcement_media.video_max_mb'),
    'photoUrl' => route('announcement-media.photos.store', absolute: false),
    'videoUrl' => route('announcement-media.videos.store', absolute: false),
]))">
    <p class="label">Photos et vidéos <span class="font-normal text-muted">(facultatif)</span></p>
    <input type="hidden" name="media[]" value="">

    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
        <template x-for="file in files" :key="file.key">
            <div class="relative aspect-square overflow-hidden rounded-2xl bg-navy-900 ring-1 ring-sand">
                <template x-if="file.id"><input type="hidden" name="media[]" :value="file.id"></template>
                <template x-if="file.type === 'image'"><img :src="file.url" alt="Photo jointe" class="size-full object-cover"></template>
                <template x-if="file.type === 'video'"><video :src="`${file.url}#t=0.1`" preload="metadata" muted playsinline class="size-full object-cover" aria-label="Vidéo jointe"></video></template>
                <span x-show="file.type === 'video'" class="chip absolute bottom-1.5 left-1.5 bg-navy-900/80 text-white">Vidéo</span>
                <div x-show="!file.id" class="absolute inset-0 flex flex-col justify-end bg-navy-900/55 p-2" role="progressbar" aria-label="Envoi" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="file.progress">
                    <span class="mb-1 text-center text-xs font-bold text-white" x-text="`${file.progress} %`"></span>
                    <span class="block h-1.5 overflow-hidden rounded-full bg-white/30"><span class="block h-full bg-gold-400 transition-all" :style="`width: ${file.progress}%`"></span></span>
                </div>
                <button type="button" @click="remove(file.key)" class="absolute top-0 right-0 flex size-11 items-center justify-center" :aria-label="file.type === 'video' ? 'Retirer cette vidéo' : 'Retirer cette photo'">
                    <span class="flex size-7 items-center justify-center rounded-full bg-white text-navy-900 shadow"><x-icon name="x" class="size-4" /></span>
                </button>
            </div>
        </template>

        <label x-show="files.length < maxFiles" class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-gold-400 bg-gold-50 p-2 text-center text-xs font-semibold text-navy-900 focus-within:outline-2 focus-within:outline-navy-500">
            <x-icon name="camera" class="size-6 text-gold-600" />
            Ajouter
            <input type="file" accept="image/*,video/*" multiple class="sr-only" aria-label="Ajouter des photos ou des vidéos" @change="add($event)">
        </label>
    </div>

    <p class="mt-1.5 text-xs text-muted">{{ config('tegv.announcement_media.max_files') }} fichiers au maximum, {{ config('tegv.announcement_media.video_max_mb') }} Mo par vidéo.</p>
    @foreach (['media', 'media.*'] as $key)
        @error($key)<p class="mt-1.5 text-xs font-semibold text-crimson-600">{{ $message }}</p>@enderror
    @endforeach
</div>
