@props(['gallery' => null, 'title' => null, 'description' => null, 'url' => null, 'image' => null])

@php
    if ($gallery) {
        $title ??= $gallery->formated_title;
        $description ??= filled($gallery->description)
            ? $gallery->description
            : __('my-gallery::public.default_description', ['title' => $gallery->formated_title]);
        $url ??= route('my-gallery.show', $gallery);
        $image ??= $gallery->publicUrl($gallery->getFirstMedia('cover-collection'), 'cover');
    }

    $title ??= __('my-gallery::public.title');
    $description = \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', (string) $description)), 160);

    $jsonLd = $gallery ? array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'ImageGallery',
        'name' => $title,
        'description' => $description,
        'url' => $url,
        'image' => $image,
        'datePublished' => $gallery->date,
    ]) : null;
@endphp

<title>{{ $title }}</title>
@if ($description !== '')
<meta name="description" content="{{ $description }}">
@endif
@if ($url)
<link rel="canonical" href="{{ $url }}">
@endif
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $title }}">
@if ($description !== '')
<meta property="og:description" content="{{ $description }}">
@endif
@if ($url)
<meta property="og:url" content="{{ $url }}">
@endif
@if ($image)
<meta property="og:image" content="{{ $image }}">
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title }}">
@if ($image)
<meta name="twitter:image" content="{{ $image }}">
@endif
@if ($jsonLd)
{{-- JSON_HEX_TAG turns < and > into < / >, so no value can close the script element. --}}
<script type="application/ld+json">@json($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>
@endif
