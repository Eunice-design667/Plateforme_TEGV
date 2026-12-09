@props(['media', 'title'])

@php($single = $media->count() === 1)
<div {{ $attributes->merge(['class' => 'grid gap-2 '.($single ? 'grid-cols-1' : 'grid-cols-2')]) }}>
    @foreach ($media as $file)
        @if ($file->isVideo())
            {{-- #t=0.1 : le téléphone affiche la première image sans télécharger toute la vidéo --}}
            <video src="{{ $file->url }}#t=0.1" controls preload="metadata" playsinline aria-label="Vidéo : {{ $title }}" class="col-span-full max-h-[32rem] min-h-40 w-full rounded-2xl bg-navy-900"></video>
        @else
            <a href="{{ $file->url }}" target="_blank" rel="noopener" aria-label="Agrandir la photo : {{ $title }}" class="block overflow-hidden rounded-2xl bg-cream">
                <img src="{{ $file->url }}" alt="" loading="lazy" @class(['w-full object-cover', 'max-h-[28rem]' => $single, 'aspect-square' => ! $single])>
            </a>
        @endif
    @endforeach
</div>
