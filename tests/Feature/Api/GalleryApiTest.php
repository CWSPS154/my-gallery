<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\Models\YouTubeLink;
use CWSPS154\MyGallery\Support\Routes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

it('is off by default', function () {
    Routes::registerApi();

    expect(Route::has('my-gallery.api.galleries.index'))->toBeFalse();
    $this->getJson('/api/gallery/galleries')->assertNotFound();
});

it('registers the routes under the configured prefix with route names', function () {
    enableApi(['prefix' => 'v1/pics']);

    expect(route('my-gallery.api.galleries.index', absolute: false))->toBe('/v1/pics/galleries')
        ->and(route('my-gallery.api.galleries.show', 'x', absolute: false))->toBe('/v1/pics/galleries/x')
        ->and(route('my-gallery.api.albums.index', absolute: false))->toBe('/v1/pics/albums')
        ->and(route('my-gallery.api.albums.show', 'x', absolute: false))->toBe('/v1/pics/albums/x');
});

it('refuses a prefix that collides with an existing route, but can register twice', function () {
    enableApi();
    Routes::registerApi();
    expect(Route::has('my-gallery.api.galleries.index'))->toBeTrue();

    Route::get('taken/x', fn () => 'x');
    config(['my-gallery.api.prefix' => 'taken']);

    expect(fn () => Routes::registerApi())->toThrow(RuntimeException::class, 'taken');
});

it('lists public galleries with filters and sorts', function () {
    enableApi();
    $kerala = Album::factory()->published()->create(['name' => 'Kerala']);
    Gallery::factory()->published()->create(['title' => 'Star', 'is_featured' => true, 'views_count' => 5, 'date' => '2026-01-01']);
    Gallery::factory()->published()->for($kerala)->create(['title' => 'Onam feast', 'views_count' => 50, 'date' => '2026-09-05']);
    Gallery::factory()->published()->create(['title' => 'Christmas', 'date' => '2026-12-24']);
    Gallery::factory()->draft()->create(['title' => 'Secret']);
    Gallery::factory()->published()->create(['title' => 'Future', 'published_at' => now()->addDay()]);
    Gallery::factory()->published()->for(Album::factory()->draft()->create())->create(['title' => 'Hidden album one']);

    $titles = fn (string $q = '') => collect($this->getJson('/api/gallery/galleries'.$q)->assertOk()->json('data'))->pluck('title')->all();

    expect($titles())->toBe(['Christmas', 'Onam feast', 'Star'])
        ->and($titles('?sort=oldest'))->toBe(['Star', 'Onam feast', 'Christmas'])
        ->and($titles('?sort=popular'))->toBe(['Onam feast', 'Star', 'Christmas'])
        ->and($titles('?sort=title'))->toBe(['Christmas', 'Onam feast', 'Star'])
        ->and($titles('?sort=bogus'))->toBe(['Christmas', 'Onam feast', 'Star'])
        ->and($titles('?featured=1'))->toBe(['Star'])
        ->and($titles('?featured=true'))->toBe(['Star'])
        ->and($titles('?featured=0'))->toBe(['Christmas', 'Onam feast', 'Star'])
        ->and($titles('?album='.$kerala->slug))->toBe(['Onam feast'])
        ->and($titles('?search=onam'))->toBe(['Onam feast']);

    $this->getJson('/api/gallery/galleries?featured=1')->assertJsonPath('data.0.is_featured', true);
});

it('caps per_page and falls back on invalid values', function () {
    enableApi(['per_page' => 2, 'per_page_max' => 3]);
    Gallery::factory()->published()->count(5)->create();

    $this->getJson('/api/gallery/galleries?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 3)->assertJsonCount(3, 'data');
    $this->getJson('/api/gallery/galleries?per_page=0')->assertOk()->assertJsonPath('meta.per_page', 2);
    $this->getJson('/api/gallery/galleries?per_page=abc')->assertOk()->assertJsonPath('meta.per_page', 2);
    $this->getJson('/api/gallery/galleries?per_page[]=1')->assertOk()->assertJsonPath('meta.per_page', 2);
    $this->getJson('/api/gallery/galleries')->assertOk()
        ->assertJsonStructure(['data', 'links' => ['first', 'next'], 'meta' => ['current_page', 'total', 'per_page']])
        ->assertJsonPath('meta.total', 5);
});

it('keeps detail fields off list cards', function () {
    enableApi();
    $g = Gallery::factory()->published()->create();
    $g->addMedia(UploadedFile::fake()->image('m.jpg'))->toMediaCollection('gallery-collection');
    $g->youtubeVideos()->create(['url' => 'https://youtu.be/dQw4w9WgXcQ']);

    $card = $this->getJson('/api/gallery/galleries')->assertOk()->json('data.0');

    expect($card)->not->toHaveKeys(['media', 'youtube', 'download_url'])->toHaveKey('cover_url');
});

it('does not 500 on array query params and keeps the query string in links', function () {
    enableApi(['per_page' => 1]);
    Gallery::factory()->published()->count(2)->create(['title' => 'Trip']);

    $this->getJson('/api/gallery/galleries?search[]=x&album[]=y&sort[]=z&featured[]=1')->assertOk();
    expect($this->getJson('/api/gallery/galleries?search=trip')->json('links.next'))->toContain('search=trip');
});

it('shows a gallery with media urls, caption, alt, youtube and no download url yet', function () {
    enableApi();
    $album = Album::factory()->published()->create(['name' => 'Kerala']);
    $gallery = Gallery::factory()->published()->for($album)->create(['title' => 'Onam', 'description' => 'Feast', 'views_count' => 7, 'allow_download' => true]);
    $image = $gallery->addMedia(UploadedFile::fake()->image('a.jpg', 20, 20))
        ->withCustomProperties(['caption' => 'A cap', 'alt' => 'An alt'])
        ->toMediaCollection('gallery-collection');
    $gallery->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('cover-collection');
    YouTubeLink::create(['gallery_id' => $gallery->id, 'url' => 'https://youtu.be/dQw4w9WgXcQ?si=tracking']);
    YouTubeLink::create(['gallery_id' => $gallery->id, 'url' => 'https://evil.example/watch?v=dQw4w9WgXcQ']);

    $response = $this->getJson('/api/gallery/galleries/'.$gallery->slug)->assertOk();

    $response->assertJsonPath('data.slug', $gallery->slug)
        ->assertJsonPath('data.title', 'Onam')
        ->assertJsonPath('data.description', 'Feast')
        ->assertJsonPath('data.views_count', 7)
        ->assertJsonPath('data.album.slug', $album->slug)
        ->assertJsonPath('data.album.name', 'Kerala')
        ->assertJsonPath('data.external', false)
        ->assertJsonPath('data.download_url', null)
        ->assertJsonCount(1, 'data.media')
        ->assertJsonPath('data.media.0.type', 'image')
        ->assertJsonPath('data.media.0.caption', 'A cap')
        ->assertJsonPath('data.media.0.alt', 'An alt')
        ->assertJsonPath('data.media.0.mime_type', 'image/jpeg')
        ->assertJsonPath('data.media.0.size', $image->size)
        ->assertJsonCount(1, 'data.youtube')
        ->assertJsonPath('data.youtube.0.url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        ->assertJsonPath('data.youtube.0.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->assertJsonPath('data.youtube.0.thumbnail_url', 'https://img.youtube.com/vi/dQw4w9WgXcQ/maxresdefault.jpg');

    expect($response->json('data.media.0'))->toHaveKeys(['thumb', 'preview', 'original'])
        ->and($response->json('data.media.0.thumb'))->toBeString()->not->toBeEmpty()
        ->and($response->json('data'))->toHaveKeys(['cover_url', 'date', 'is_featured', 'created_at', 'updated_at', 'published_at']);
    expect($response->json('data.date'))->toMatch('/^\d{4}-\d{2}-\d{2}/');
});

it('gives external-link galleries an external_url and no media', function () {
    enableApi();
    $ok = Gallery::factory()->published()->create(['external' => true, 'url' => 'https://example.com/x']);
    $bad = Gallery::factory()->published()->create(['external' => true, 'url' => 'javascript:alert(1)']);

    $this->getJson('/api/gallery/galleries/'.$ok->slug)->assertOk()
        ->assertJsonPath('data.external', true)
        ->assertJsonPath('data.external_url', 'https://example.com/x')
        ->assertJsonPath('data.media', [])
        ->assertJsonPath('data.youtube', []);
    $this->getJson('/api/gallery/galleries/'.$bad->slug)->assertOk()->assertJsonPath('data.external_url', null);
});

it('404s with JSON for non-public and missing galleries', function () {
    enableApi();
    $draft = Gallery::factory()->draft()->create();
    $scheduled = Gallery::factory()->published()->create(['published_at' => now()->addDay()]);
    $hidden = Gallery::factory()->published()->for(Album::factory()->draft()->create())->create();

    foreach ([$draft->slug, $scheduled->slug, $hidden->slug, 'missing'] as $slug) {
        $this->getJson('/api/gallery/galleries/'.$slug)->assertNotFound()->assertJsonStructure(['message']);
    }
});

it('applies configured middleware such as throttle', function () {
    enableApi(['middleware' => ['api', 'throttle:2,1']]);

    $this->getJson('/api/gallery/galleries')->assertOk();
    $this->getJson('/api/gallery/galleries')->assertOk();
    $this->getJson('/api/gallery/galleries')->assertStatus(429);
});

it('does not run a query per gallery', function () {
    enableApi();
    $album = Album::factory()->published()->create();
    $make = function () use ($album) {
        $g = Gallery::factory()->published()->for($album)->create();
        $g->addMedia(UploadedFile::fake()->image('c.jpg'))->toMediaCollection('cover-collection');
        $g->addMedia(UploadedFile::fake()->image('m.jpg'))->toMediaCollection('gallery-collection');
        YouTubeLink::create(['gallery_id' => $g->id, 'url' => 'https://youtu.be/dQw4w9WgXcQ']);

        return $g;
    };
    $count = function (string $url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();

        return count(DB::getQueryLog());
    };

    $first = $make();
    $make();
    $index = $count('/api/gallery/galleries');
    $show = $count('/api/gallery/galleries/'.$first->slug);

    $make();
    $make();
    $make();

    expect($count('/api/gallery/galleries'))->toBe($index);
    $other = $make();
    $first->addMedia(UploadedFile::fake()->image('m2.jpg'))->toMediaCollection('gallery-collection');
    $first->addMedia(UploadedFile::fake()->image('m3.jpg'))->toMediaCollection('gallery-collection');
    expect($count('/api/gallery/galleries/'.$first->slug))->toBe($show);
});
