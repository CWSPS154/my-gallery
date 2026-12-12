<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\CreateGallery;
use CWSPS154\MyGallery\Models\Gallery;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

it('registers distinct image and video conversions and a local fallback', function () {
    $gallery = new Gallery;
    $gallery->registerMediaConversions();

    $conversions = collect((fn () => $this->mediaConversions)->call($gallery));

    expect($conversions->map->getName()->all())->toBe(['thumb', 'preview', 'cover', 'video-poster'])
        ->and($conversions->map->getName()->unique()->count())->toBe(4);

    $byName = $conversions->keyBy->getName();
    expect($byName['thumb']->shouldBeQueued())->toBeFalse()
        ->and($byName['preview']->shouldBeQueued())->toBeTrue()
        ->and($byName['video-poster']->shouldBePerformedOn('gallery-collection'))->toBeTrue()
        ->and($byName['video-poster']->shouldBePerformedOn('cover-collection'))->toBeFalse();

    foreach (['cover-collection', 'gallery-collection'] as $name) {
        expect($gallery->getFallbackMediaUrl($name))->toBe(asset('vendor/my-gallery/placeholder.webp'))
            ->and($gallery->getFallbackMediaUrl($name))->toEndWith('placeholder.webp')
            ->and($gallery->getFallbackMediaPath($name))->toBe(public_path('vendor/my-gallery/placeholder.webp'))
            ->and($gallery->getFirstMediaUrl($name))->toBe(asset('vendor/my-gallery/placeholder.webp'));
    }
});

it('ships the placeholder asset with a publish tag', function () {
    expect(file_exists(__DIR__.'/../../resources/dist/placeholder.webp'))->toBeTrue();
});

it('rejects an invalid YouTube link in the admin form', function () {
    actingAsAdmin();

    livewire(CreateGallery::class)->fillForm([
        'title' => 'Trip',
        'date' => '2026-09-05',
        'youtubeVideos' => [['url' => 'https://youtube.com/watch']],
    ])->call('create')->assertHasFormErrors();

    expect(Gallery::count())->toBe(0);
});

it('keeps deprecated Gallery youtube wrappers working', function () {
    expect(Gallery::convertToEmbedUrl('https://youtu.be/dQw4w9WgXcQ'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(Gallery::getYouTubeThumbnail('https://vimeo.com/1'))->toBeNull();
});

it('fails closed when plugin access config is malformed', function () {
    actingAsAdmin();
    $plugin = Filament::getCurrentPanel()->getPlugin('my-gallery');
    $plugin->canViewAny(fn () => ['unexpected' => 'shape']);

    expect(GalleryResource::checkAccess('viewAny'))->toBeFalse();
});
