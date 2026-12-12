<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

it('lists public albums with public gallery counts only', function () {
    enableApi();
    $kerala = Album::factory()->published()->create(['name' => 'Kerala', 'sort_order' => 1]);
    $goa = Album::factory()->published()->create(['name' => 'Goa', 'sort_order' => 2]);
    Album::factory()->draft()->create(['name' => 'Hidden']);
    Album::factory()->published()->create(['name' => 'Later', 'published_at' => now()->addDay()]);
    Gallery::factory()->published()->for($kerala)->count(2)->create();
    Gallery::factory()->draft()->for($kerala)->create();
    Gallery::factory()->published()->for($kerala)->create(['published_at' => now()->addDay()]);

    $response = $this->getJson('/api/gallery/albums')->assertOk();

    expect(collect($response->json('data'))->pluck('name')->all())->toBe(['Kerala', 'Goa'])
        ->and($response->json('data.0.galleries_count'))->toBe(2)
        ->and($response->json('data.1.galleries_count'))->toBe(0)
        ->and($response->json('data.0'))->toHaveKeys(['slug', 'description', 'cover_url'])
        ->and($response->json())->toHaveKeys(['links', 'meta']);
});

it('paginates the album list with a capped per_page', function () {
    enableApi(['per_page' => 2, 'per_page_max' => 3]);
    Album::factory()->published()->count(5)->create();

    $this->getJson('/api/gallery/albums')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 5);
    $this->getJson('/api/gallery/albums?per_page=99')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.per_page', 3);
    expect($this->getJson('/api/gallery/albums?per_page=1')->json('links.next'))->toContain('per_page=1');
});

it('shows an album with its paginated public galleries', function () {
    enableApi(['per_page' => 2]);
    $album = Album::factory()->published()->create(['name' => 'Kerala']);
    Gallery::factory()->published()->for($album)->count(3)->create();
    Gallery::factory()->draft()->for($album)->create(['title' => 'Secret']);
    Gallery::factory()->published()->create(['title' => 'Elsewhere']);

    $this->getJson('/api/gallery/albums/'.$album->slug)->assertOk()
        ->assertJsonPath('data.name', 'Kerala')
        ->assertJsonPath('data.galleries_count', 3)
        ->assertJsonCount(2, 'galleries.data')
        ->assertJsonPath('galleries.meta.total', 3)
        ->assertJsonPath('galleries.meta.per_page', 2);
    $this->getJson('/api/gallery/albums/'.$album->slug.'?per_page=1&page=3')->assertOk()->assertJsonCount(1, 'galleries.data');
});

it('404s for non-public and missing albums', function () {
    enableApi();
    $draft = Album::factory()->draft()->create();
    $scheduled = Album::factory()->published()->create(['published_at' => now()->addDay()]);

    foreach ([$draft->slug, $scheduled->slug, 'missing'] as $slug) {
        $this->getJson('/api/gallery/albums/'.$slug)->assertNotFound()->assertJsonStructure(['message']);
    }
});

it('does not run a query per album or gallery', function () {
    enableApi();
    $make = function () {
        $album = Album::factory()->published()->create();
        $g = Gallery::factory()->published()->for($album)->create();
        $g->addMedia(UploadedFile::fake()->image('c.jpg'))->toMediaCollection('cover-collection');

        return $album;
    };
    $count = function (string $url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();

        return count(DB::getQueryLog());
    };

    $first = $make();
    $make();
    $list = $count('/api/gallery/albums');
    $show = $count('/api/gallery/albums/'.$first->slug);

    $make();
    $make();
    Gallery::factory()->published()->for($first)->count(2)->create();

    expect($count('/api/gallery/albums'))->toBe($list)
        ->and($count('/api/gallery/albums/'.$first->slug))->toBe($show);
});
