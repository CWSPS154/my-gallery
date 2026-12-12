<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;

it('makes unique slugs with suffixes and a fallback for unsluggable titles', function () {
    expect(Gallery::factory()->create(['title' => 'Onam'])->slug)->toBe('onam')
        ->and(Gallery::factory()->create(['title' => 'Onam'])->slug)->toBe('onam-2')
        ->and(Gallery::factory()->create(['title' => 'Onam'])->slug)->toBe('onam-3')
        ->and(($g = Gallery::factory()->create(['title' => 'ഓണം']))->slug)->toBe("gallery-{$g->id}");
});

it('uses an album prefix for the fallback slug', function () {
    $a = Album::factory()->create(['name' => 'ഓണം']);

    expect($a->slug)->toBe("album-{$a->id}")
        ->and(Album::factory()->create(['name' => 'Trips'])->slug)->toBe('trips');
});

it('keeps an existing slug when the title changes and an explicit slug when given', function () {
    $g = Gallery::factory()->create(['title' => 'Onam']);
    $g->update(['title' => 'Vishu']);
    $custom = Gallery::factory()->create(['title' => 'Other', 'slug' => 'my-own']);

    expect($g->fresh()->slug)->toBe('onam')
        ->and($custom->slug)->toBe('my-own');
});

it('keeps the id fallback slug unique when a title already took it', function () {
    $taken = Gallery::factory()->create(['title' => 'Gallery 2']);
    $unsluggable = Gallery::factory()->create(['title' => 'ഓണം']);

    expect($taken->slug)->toBe('gallery-2')
        ->and($unsluggable->id)->toBe(2)
        ->and($unsluggable->fresh()->slug)->toBe('gallery-2-2');
});
