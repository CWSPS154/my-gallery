@props(['gallery'])

@php
    $items = $gallery->getMedia('gallery-collection');
    $videos = $gallery->youtubeVideos
        ->map(fn ($link) => [
            'href' => \CWSPS154\MyGallery\Support\YouTube::watchUrl($link->url),
            'embed' => \CWSPS154\MyGallery\Support\YouTube::embedUrl($link->url),
            'thumb' => \CWSPS154\MyGallery\Support\YouTube::thumbnailUrl($link->url),
        ])
        ->filter(fn ($video) => $video['embed'] !== null);
@endphp

<div {{ $attributes->class('mg-gallery') }} data-mg-gallery>
    @if ($items->isEmpty() && $videos->isEmpty())
        <p class="mg-empty">{{ __('my-gallery::public.no_items') }}</p>
    @else
        <ul class="mg-grid mg-media-grid">
            @foreach ($items as $media)
                @php
                    $isVideo = str_starts_with((string) $media->mime_type, 'video/');
                    $alt = filled($media->getCustomProperty('alt')) ? $media->getCustomProperty('alt') : $gallery->formated_title;
                    $caption = $media->getCustomProperty('caption');
                    $thumb = $gallery->publicUrl($media, 'thumb');
                    $preview = $gallery->publicUrl($media, 'preview');
                    $src = $isVideo ? $gallery->publicUrl($media, 'original') : $preview;
                @endphp
                <li class="mg-item">
                    <a class="mg-item-link" href="{{ $src }}" data-mg-item data-type="{{ $isVideo ? 'video' : 'image' }}" data-src="{{ $src }}" data-alt="{{ $alt }}"@if (filled($caption)) data-caption="{{ $caption }}"@endif>
                        <img src="{{ $thumb }}" srcset="{{ $thumb }} 384w, {{ $preview }} 1920w" sizes="(min-width: 640px) 25vw, 50vw" alt="{{ $alt }}" loading="lazy" width="384" height="384">
                        @if ($isVideo)
                            <span class="mg-play" aria-hidden="true">&#9654;</span>
                            <span class="mg-sr">{{ __('my-gallery::public.video') }}</span>
                        @endif
                    </a>
                    @if (filled($caption))
                        <p class="mg-caption">{{ $caption }}</p>
                    @endif
                </li>
            @endforeach
            @foreach ($videos as $video)
                <li class="mg-item">
                    <a class="mg-item-link" href="{{ $video['href'] }}" data-mg-item data-type="youtube" data-src="{{ $video['embed'] }}" data-alt="{{ __('my-gallery::public.youtube') }}">
                        <img src="{{ $video['thumb'] }}" alt="{{ __('my-gallery::public.youtube') }}" loading="lazy" width="384" height="216">
                        <span class="mg-play" aria-hidden="true">&#9654;</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <dialog class="mg-lightbox" data-mg-lightbox aria-label="{{ __('my-gallery::public.lightbox') }}">
            <div class="mg-lightbox-stage" data-mg-stage></div>
            <p class="mg-lightbox-caption" data-mg-caption aria-live="polite" hidden></p>
            <button type="button" class="mg-btn mg-btn-prev" data-mg-prev aria-label="{{ __('my-gallery::public.previous') }}">&#8249;</button>
            <button type="button" class="mg-btn mg-btn-next" data-mg-next aria-label="{{ __('my-gallery::public.next') }}">&#8250;</button>
            <div class="mg-lightbox-tools">
                <button type="button" class="mg-btn" data-mg-fullscreen aria-label="{{ __('my-gallery::public.fullscreen') }}">&#x26F6;</button>
                <button type="button" class="mg-btn" data-mg-close aria-label="{{ __('my-gallery::public.close') }}">&#215;</button>
            </div>
        </dialog>
    @endif
</div>
