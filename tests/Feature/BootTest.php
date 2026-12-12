<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use Illuminate\Support\Facades\Artisan;

it('boots the package and registers the gallery resource on the admin panel', function () {
    expect(filament()->getPanel('admin')->hasPlugin('my-gallery'))->toBeTrue()
        ->and(filament()->getPanel('admin')->getResources())
        ->toContain(GalleryResource::class);
});

it('caches config, routes and views without errors', function () {
    try {
        expect(Artisan::call('optimize'))->toBe(0);
    } finally {
        Artisan::call('optimize:clear');
    }
})->skip(
    fn () => version_compare(app()->version(), '13.0.0', '<'),
    'Testbench 10 config:cache builds from a skeleton app without package providers',
);

it('keeps the package config serialisable so it can be cached', function () {
    $assertCacheable = function (mixed $value, string $path) use (&$assertCacheable): void {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $assertCacheable($item, $path.'.'.$key);
            }

            return;
        }

        expect(is_scalar($value) || $value === null)->toBeTrue("{$path} is not cacheable");
    };

    $config = config('my-gallery');

    expect($config)->toBeArray();
    $assertCacheable($config, 'my-gallery');
    expect(eval('return '.var_export($config, true).';'))->toBe($config);
});
