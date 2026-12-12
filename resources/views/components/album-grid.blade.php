@props(['albums'])

@php($linkable = \Illuminate\Support\Facades\Route::has('my-gallery.album'))

<div {{ $attributes->class('mg-grid') }} data-mg-album-grid>
    @forelse ($albums as $album)
        <article class="mg-card">
            @if ($linkable)
                <a class="mg-card-link" href="{{ route('my-gallery.album', $album) }}">
            @else
                <div class="mg-card-link">
            @endif
                <img src="{{ $album->coverUrl() }}" alt="{{ $album->name }}" loading="lazy" width="384" height="384">
                <span class="mg-card-body">
                    <span class="mg-card-title">{{ $album->name }}</span>
                    @if (filled($album->description))
                        <span class="mg-card-meta">{{ \Illuminate\Support\Str::limit($album->description, 90) }}</span>
                    @endif
                </span>
            @if ($linkable)
                </a>
            @else
                </div>
            @endif
        </article>
    @empty
        <p class="mg-empty">{{ __('my-gallery::public.no_albums') }}</p>
    @endforelse
</div>
