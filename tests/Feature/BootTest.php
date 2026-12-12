<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use Illuminate\Support\Facades\Artisan;

it('boots the package and registers the gallery resource on the admin panel', function () {
    expect(filament()->getPanel('admin')->hasPlugin('my-gallery'))->toBeTrue()
        ->and(filament()->getPanel('admin')->getResources())
        ->toContain(GalleryResource::class);
});

it('caches config, routes and views without errors', function () {
    expect(Artisan::call('optimize'))->toBe(0);
    Artisan::call('optimize:clear');
});
