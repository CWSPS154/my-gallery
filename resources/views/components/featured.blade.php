@props(['limit' => 6])

@php
    $featured = \CWSPS154\MyGallery\Models\Gallery::query()
        ->featured()
        ->public()
        ->withCard()
        ->limit((int) $limit)
        ->get();
@endphp

@if ($featured->isNotEmpty())
    <section {{ $attributes->class('mg-featured') }} data-mg-featured aria-labelledby="mg-featured-title">
        <h2 id="mg-featured-title">{{ __('my-gallery::public.featured') }}</h2>
        <x-my-gallery::gallery-grid :galleries="$featured" />
    </section>
@endif
