<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;

it('treats draft, scheduled and album-hidden galleries as not public', function () {
    $draftAlbum = Album::factory()->draft()->create();
    $visible = Gallery::factory()->published()->create();
    Gallery::factory()->draft()->create();
    Gallery::factory()->published()->create(['published_at' => now()->addDay()]);
    Gallery::factory()->published()->for($draftAlbum)->create();

    expect(Gallery::public()->pluck('id')->all())->toBe([$visible->id]);
});

it('keeps drafts out when search and album filters are combined', function () {
    $a = Album::factory()->published()->create();
    Gallery::factory()->draft()->for($a)->create(['title' => 'Alpha']);
    $ok = Gallery::factory()->published()->for($a)->create(['title' => 'Alpha 2']);

    expect(Gallery::public()->where('album_id', $a->id)->search('Alpha')->pluck('id')->all())->toBe([$ok->id]);
});

it('treats a past published_at as public and exposes isPublic on galleries and albums', function () {
    $past = Gallery::factory()->published()->create(['published_at' => now()->subDay()]);
    $future = Gallery::factory()->published()->create(['published_at' => now()->addDay()]);
    $album = Album::factory()->published()->create(['published_at' => now()->addDay()]);
    $inScheduledAlbum = Gallery::factory()->published()->for($album)->create();

    expect($past->isPublic())->toBeTrue()
        ->and($future->isPublic())->toBeFalse()
        ->and($album->isPublic())->toBeFalse()
        ->and($inScheduledAlbum->isPublic())->toBeFalse()
        ->and(Album::public()->count())->toBe(0);
});

it('ignores an empty search term', function () {
    Gallery::factory()->published()->count(2)->create();

    expect(Gallery::search(null)->count())->toBe(2)
        ->and(Gallery::search('')->count())->toBe(2);
});

it('searches title and description', function () {
    $a = Gallery::factory()->create(['title' => 'Beach', 'description' => 'x']);
    $b = Gallery::factory()->create(['title' => 'Other', 'description' => 'sunny beach']);
    Gallery::factory()->create(['title' => 'Hills', 'description' => 'y']);

    expect(Gallery::search('beach')->orderBy('id')->pluck('id')->all())->toBe([$a->id, $b->id]);
});

it('sorts by latest, oldest, popular and title', function () {
    $old = Gallery::factory()->create(['title' => 'B', 'date' => '2020-01-01', 'views_count' => 5]);
    $new = Gallery::factory()->create(['title' => 'A', 'date' => '2024-01-01', 'views_count' => 1]);

    expect(Gallery::sorted('latest')->pluck('id')->all())->toBe([$new->id, $old->id])
        ->and(Gallery::sorted('oldest')->pluck('id')->all())->toBe([$old->id, $new->id])
        ->and(Gallery::sorted('popular')->pluck('id')->all())->toBe([$old->id, $new->id])
        ->and(Gallery::sorted('title')->pluck('id')->all())->toBe([$new->id, $old->id]);
});

it('orders featured galleries by featured_order then date', function () {
    Gallery::factory()->create(['is_featured' => false]);
    $second = Gallery::factory()->create(['is_featured' => true, 'featured_order' => 2, 'date' => '2024-01-01']);
    $first = Gallery::factory()->create(['is_featured' => true, 'featured_order' => 1, 'date' => '2020-01-01']);
    $unordered = Gallery::factory()->create(['is_featured' => true, 'featured_order' => null, 'date' => '2025-01-01']);

    expect(Gallery::featured()->pluck('id')->all())->toBe([$first->id, $second->id, $unordered->id]);
});

it('relates galleries to albums and nulls the album on delete', function () {
    $album = Album::factory()->published()->create();
    $gallery = Gallery::factory()->for($album)->create();

    expect($album->galleries->pluck('id')->all())->toBe([$gallery->id])
        ->and($gallery->album->is($album))->toBeTrue()
        ->and($gallery->status->value)->toBe('draft');

    $album->delete();
    expect($gallery->fresh()->album_id)->toBeNull();
});
