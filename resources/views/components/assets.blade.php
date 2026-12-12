@php
    $dist = dirname((new \ReflectionClass(\CWSPS154\MyGallery\MyGalleryServiceProvider::class))->getFileName(), 2).'/resources/dist/';
    $version = function (string $file) use ($dist): string {
        foreach ([public_path('vendor/my-gallery/'.$file), $dist.$file] as $path) {
            if (is_file($path)) {
                return (string) filemtime($path);
            }
        }

        return '';
    };
@endphp
<link rel="stylesheet" href="{{ asset('vendor/my-gallery/my-gallery.css') }}?v={{ $version('my-gallery.css') }}">
<script defer src="{{ asset('vendor/my-gallery/my-gallery.js') }}?v={{ $version('my-gallery.js') }}"></script>
