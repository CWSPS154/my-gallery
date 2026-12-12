<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\Support\Routes;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;

it('registers no public routes when path is null', function () {
    Routes::registerPublic();

    expect(Route::has('my-gallery.index'))->toBeFalse()
        ->and(Route::has('my-gallery.show'))->toBeFalse();
});

it('registers routes under the configured path', function () {
    enablePublicRoutes('photos');

    expect(route('my-gallery.index', absolute: false))->toBe('/photos')
        ->and(route('my-gallery.albums', absolute: false))->toBe('/photos/albums')
        ->and(route('my-gallery.album', 'kerala', absolute: false))->toBe('/photos/albums/kerala')
        ->and(route('my-gallery.show', 'onam', absolute: false))->toBe('/photos/onam')
        ->and(Route::has('my-gallery.download'))->toBeFalse();
});

it('uses the configured albums segment, middleware and domain', function () {
    enablePublicRoutes('gallery/pics', [
        'segments' => ['albums' => 'collections', 'download' => 'download'],
        'middleware' => ['web'],
        'domain' => 'media.example.com',
    ]);

    $route = Route::getRoutes()->getByName('my-gallery.albums');

    expect($route->uri())->toBe('gallery/pics/collections')
        ->and($route->getDomain())->toBe('media.example.com')
        ->and($route->middleware())->toContain('web');
});

it('refuses a path that collides with an existing route', function () {
    Route::get('photos', fn () => 'x');
    config(['my-gallery.public.path' => 'photos']);

    expect(fn () => Routes::registerPublic())->toThrow(\RuntimeException::class, 'photos');
});

it('can be registered twice without colliding with itself', function () {
    enablePublicRoutes('photos');
    Routes::registerPublic();

    expect(Route::has('my-gallery.index'))->toBeTrue();
});

it('keeps the albums routes reachable even when a gallery is slugged albums', function () {
    enablePublicRoutes('photos');
    Gallery::factory()->published()->create(['title' => 'Albums', 'slug' => 'albums']);
    $album = Album::factory()->published()->create(['name' => 'Kerala']);

    get('/photos/albums')->assertOk()->assertSee('Kerala');
    get('/photos/albums/'.$album->slug)->assertOk();
});

it('registers the routes at boot from MY_GALLERY_PATH', function () {
    putenv('MY_GALLERY_PATH=photos');
    $_ENV['MY_GALLERY_PATH'] = $_SERVER['MY_GALLERY_PATH'] = 'photos';

    try {
        $this->refreshApplication();

        expect(Route::has('my-gallery.show'))->toBeTrue()
            ->and(route('my-gallery.index', absolute: false))->toBe('/photos');
    } finally {
        putenv('MY_GALLERY_PATH');
        unset($_ENV['MY_GALLERY_PATH'], $_SERVER['MY_GALLERY_PATH']);
    }
});
