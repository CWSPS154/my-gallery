@props(['galleries'])

@php($linkable = \Illuminate\Support\Facades\Route::has('my-gallery.show'))

<div {{ $attributes->class('mg-grid') }} data-mg-grid>
    @forelse ($galleries as $gallery)
        @php($external = $gallery->external ? $gallery->externalUrl() : null)
        @continue($gallery->external && $external === null)
        @php($href = $external ?? ($linkable ? route('my-gallery.show', $gallery) : null))
        <article class="mg-card">
            @if ($href)
                <a class="mg-card-link" href="{{ $href }}"@if ($external) target="_blank" rel="noopener"@endif>
            @else
                <div class="mg-card-link">
            @endif
                <img src="{{ $gallery->publicUrl($gallery->getFirstMedia('cover-collection'), 'cover') }}" alt="{{ $gallery->formated_title }}" loading="lazy" width="384" height="384">
                <span class="mg-card-body">
                    <span class="mg-card-title">{{ $gallery->formated_title }}</span>
                    @if ($gallery->album)
                        <span class="mg-card-meta">{{ $gallery->album->name }}</span>
                    @endif
                    @if ($external)
                        <span class="mg-card-meta">&#8599; <span class="mg-sr">{{ __('my-gallery::public.external') }}</span></span>
                    @endif
                </span>
            @if ($href)
                </a>
            @else
                </div>
            @endif
        </article>
    @empty
        <p class="mg-empty">{{ __('my-gallery::public.no_galleries') }}</p>
    @endforelse
</div>

@if ($galleries instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $galleries->hasPages())
    <nav class="mg-pagination" aria-label="{{ __('my-gallery::public.page_of', ['current' => $galleries->currentPage(), 'last' => $galleries->lastPage()]) }}">
        @if ($galleries->previousPageUrl())
            <a rel="prev" href="{{ $galleries->previousPageUrl() }}">{{ __('my-gallery::public.previous') }}</a>
        @endif
        <span>{{ __('my-gallery::public.page_of', ['current' => $galleries->currentPage(), 'last' => $galleries->lastPage()]) }}</span>
        @if ($galleries->nextPageUrl())
            <a rel="next" href="{{ $galleries->nextPageUrl() }}">{{ __('my-gallery::public.next') }}</a>
        @endif
    </nav>
@endif
