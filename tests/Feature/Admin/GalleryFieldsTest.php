<?php

use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\CreateGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\EditGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\ListGalleries;
use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;

use function Pest\Livewire\livewire;

it('saves album, description, status, publish date, featured, watermark and download flags', function () {
    actingAsAdmin();
    $album = Album::factory()->create(['name' => 'Festivals']);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'Onam 2026',
        'date' => '2026-09-05',
        'album_id' => $album->id,
        'description' => 'Pookalam and sadya',
        'status' => 'published',
        'published_at' => '2026-09-06 10:00:00',
        'is_featured' => true,
        'featured_order' => 3,
        'watermark' => true,
        'allow_download' => true,
    ])->call('create')->assertHasNoFormErrors();

    $g = Gallery::sole();

    expect($g->album_id)->toBe($album->id)
        ->and($g->description)->toBe('Pookalam and sadya')
        ->and($g->status)->toBe(PublishStatus::Published)
        ->and($g->published_at->toDateString())->toBe('2026-09-06')
        ->and($g->is_featured)->toBeTrue()
        ->and($g->featured_order)->toBe(3)
        ->and($g->watermark)->toBeTrue()
        ->and($g->allow_download)->toBeTrue()
        ->and($g->slug)->toBe('onam-2026');
});

it('defaults watermark and allow_download from config on create', function () {
    config(['my-gallery.watermark.default' => true, 'my-gallery.downloads.default' => true]);
    actingAsAdmin();

    livewire(CreateGallery::class)
        ->assertFormSet(['watermark' => true, 'allow_download' => true, 'status' => 'draft']);

    config(['my-gallery.watermark.default' => false, 'my-gallery.downloads.default' => false]);

    livewire(CreateGallery::class)
        ->assertFormSet(['watermark' => false, 'allow_download' => false]);
});

it('validates the slug on edit', function () {
    actingAsAdmin();
    Gallery::factory()->create(['title' => 'Other', 'slug' => 'other']);
    $gallery = Gallery::factory()->create(['title' => 'Mine', 'slug' => 'mine']);

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->fillForm(['slug' => 'other'])->call('save')->assertHasFormErrors(['slug']);

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->fillForm(['slug' => 'Bad Slug!'])->call('save')->assertHasFormErrors(['slug' => 'regex']);

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->fillForm(['slug' => 'mine'])->call('save')->assertHasNoFormErrors();
});

it('computes the publish state', function () {
    expect(Gallery::factory()->make()->publishState())->toBe('draft')
        ->and(Gallery::factory()->published()->make()->publishState())->toBe('published')
        ->and(Gallery::factory()->published()->make(['published_at' => now()->subDay()])->publishState())->toBe('published')
        ->and(Gallery::factory()->published()->make(['published_at' => now()->addDay()])->publishState())->toBe('scheduled')
        ->and(Gallery::factory()->make(['published_at' => now()->addDay()])->publishState())->toBe('draft');
});

it('filters the list by album, status and featured and sorts by most viewed', function () {
    actingAsAdmin();
    $album = Album::factory()->create(['name' => 'Festivals']);
    Gallery::factory()->published()->create(['title' => 'In Album', 'album_id' => $album->id]);
    Gallery::factory()->published()->create(['title' => 'Plain Published']);
    Gallery::factory()->create(['title' => 'Plain Draft']);
    Gallery::factory()->published()->create(['title' => 'Later One', 'published_at' => now()->addWeek()]);
    Gallery::factory()->create(['title' => 'Star One', 'is_featured' => true]);

    livewire(ListGalleries::class)
        ->set('albumFilter', (string) $album->id)
        ->assertSee('In Album')->assertDontSee('Plain Published')
        ->set('albumFilter', '')
        ->set('statusFilter', 'draft')
        ->assertSee('Plain Draft')->assertSee('Star One')->assertDontSee('Plain Published')->assertDontSee('Later One')
        ->set('statusFilter', 'scheduled')
        ->assertSee('Later One')->assertDontSee('Plain Published')->assertDontSee('Plain Draft')
        ->set('statusFilter', 'published')
        ->assertSee('Plain Published')->assertSee('In Album')->assertDontSee('Later One')
        ->set('statusFilter', '')
        ->set('featuredFilter', true)
        ->assertSee('Star One')->assertDontSee('Plain Draft');

    Gallery::query()->where('title', 'Plain Draft')->update(['views_count' => 50]);
    Gallery::query()->where('title', 'Plain Published')->update(['views_count' => 10]);

    livewire(ListGalleries::class)
        ->set('sort', 'popular')
        ->assertSeeInOrder(['Plain Draft', 'Plain Published']);

    livewire(ListGalleries::class)
        ->set('sort', 'title')
        ->assertSeeInOrder(['In Album', 'Later One', 'Plain Draft']);
});

it('shows draft / scheduled / published badges and the views count on cards', function () {
    actingAsAdmin();
    $album = Album::factory()->create(['name' => 'Festivals']);
    Gallery::factory()->create(['title' => 'G Draft']);
    Gallery::factory()->published()->create(['title' => 'G Live', 'views_count' => 1234, 'album_id' => $album->id, 'is_featured' => true]);
    Gallery::factory()->published()->create(['title' => 'G Soon', 'published_at' => now()->addWeek()]);

    livewire(ListGalleries::class)
        ->assertSee('Draft')->assertSee('Scheduled')->assertSee('Published')
        ->assertSee('1234')
        ->assertSee('Festivals')
        ->assertSeeHtml('data-featured');
});
