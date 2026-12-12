<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

return [
    'gallery-resource' => \CWSPS154\MyGallery\Filament\Resources\GalleryResource::class,
    'gallery-resource-pages' => [
        'list' => \CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\ListGalleries::class,
        'create' => \CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\CreateGallery::class,
        'edit' => \CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\EditGallery::class,
    ],

    'album-resource' => \CWSPS154\MyGallery\Filament\Resources\AlbumResource::class,
    'album-resource-pages' => [
        'list' => \CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\ListAlbums::class,
        'create' => \CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\CreateAlbum::class,
        'edit' => \CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\EditAlbum::class,
    ],

    /*
     * Upload limits. Sizes are in KB. Every key can be set from .env.
     * Lists are comma separated in .env (e.g. MY_GALLERY_IMAGE_TYPES="image/jpeg,image/png").
     * The effective limit is also capped by PHP, Livewire and media-library; run `php artisan my-gallery:check`.
     */
    'uploads' => [
        'image_max_file_size_kb' => (int) env('MY_GALLERY_IMAGE_MAX_FILE_SIZE_KB', 10240),
        'video_max_file_size_kb' => (int) env('MY_GALLERY_VIDEO_MAX_FILE_SIZE_KB', 51200),
        'cover_max_file_size_kb' => (int) env('MY_GALLERY_COVER_MAX_FILE_SIZE_KB', 10240),
        'max_files' => env('MY_GALLERY_MAX_FILES', 20) === null ? null : (int) env('MY_GALLERY_MAX_FILES', 20),
        'image_types' => array_values(array_filter(array_map('trim', explode(',', (string) env('MY_GALLERY_IMAGE_TYPES', 'image/jpeg,image/png,image/webp,image/gif'))))),
        'video_types' => array_values(array_filter(array_map('trim', explode(',', (string) env('MY_GALLERY_VIDEO_TYPES', 'video/mp4,video/webm,video/quicktime'))))),
        'cover_types' => array_values(array_filter(array_map('trim', explode(',', (string) env('MY_GALLERY_COVER_TYPES', 'image/jpeg,image/png,image/webp,image/gif'))))),
        'image_max_dimensions' => env('MY_GALLERY_IMAGE_MAX_DIMENSIONS') === null ? null : (int) env('MY_GALLERY_IMAGE_MAX_DIMENSIONS'),
        'youtube_max_links' => env('MY_GALLERY_YOUTUBE_MAX_LINKS') === null ? null : (int) env('MY_GALLERY_YOUTUBE_MAX_LINKS'),
    ],

    /*
     * Defaults applied to newly created galleries (editable per gallery in the admin).
     */
    'watermark' => [
        'default' => false,
    ],

    'downloads' => [
        'default' => false,
    ],

    /*
     * Public pages. Off until a path is set (MY_GALLERY_PATH in .env, written by my-gallery:install / my-gallery:upgrade).
     * layout: null = the package's own page; 'component-name' = render inside <x-component-name>;
     *         ['view' => 'layouts.app', 'section' => 'content'] = extend that view and fill that section
     *         (optionally with 'head' => 'stack-name', which overrides head_stack for that layout).
     * head_stack: with a site layout, the <title>, meta/canonical/Open Graph tags, JSON-LD and the CSS/JS tags
     *         are pushed to this Blade stack, so put @stack('<name>') inside your layout's <head>. Component layouts
     *         also receive them as a named `head` slot ({{ $head ?? '' }} in the component's <head>).
     *         Leave null and they are rendered at the top of the page content instead (search engines ignore
     *         a canonical link and title outside <head>, so set this when you use a site layout).
     */
    'public' => [
        'path' => env('MY_GALLERY_PATH'),
        'middleware' => ['web'],
        'domain' => null,
        'segments' => [
            'albums' => 'albums',
            'download' => 'download',
        ],
        'layout' => null,
        'head_stack' => null,
        'per_page' => 24,
    ],

    /*
     * Read-only JSON API for public galleries and albums. Off by default; opt in with MY_GALLERY_API=true.
     * Add your own middleware (e.g. 'auth:sanctum') to restrict it. per_page is capped at per_page_max.
     */
    'api' => [
        'enabled' => (bool) env('MY_GALLERY_API', false),
        'prefix' => 'api/gallery',
        'middleware' => ['api', 'throttle:60,1'],
        'per_page' => 24,
        'per_page_max' => 50,
    ],
];
