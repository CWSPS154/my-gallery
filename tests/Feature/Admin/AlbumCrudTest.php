<?php

use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Filament\Resources\AlbumResource;
use CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\CreateAlbum;
use CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\EditAlbum;
use CWSPS154\MyGallery\Filament\Resources\AlbumResource\Pages\ListAlbums;
use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

it('creates an album with a generated slug, status, publish date, sort order and cover', function () {
    Storage::fake('public');
    actingAsAdmin();

    livewire(CreateAlbum::class)->fillForm([
        'name' => 'Summer Trip',
        'status' => 'published',
        'published_at' => '2026-06-01 10:00:00',
        'sort_order' => 3,
        'media' => [UploadedFile::fake()->image('cover.jpg')],
    ])->call('create')->assertHasNoFormErrors();

    $album = Album::sole();

    expect($album->slug)->toBe('summer-trip')
        ->and($album->status)->toBe(PublishStatus::Published)
        ->and($album->published_at->toDateString())->toBe('2026-06-01')
        ->and($album->sort_order)->toBe(3)
        ->and($album->getMedia('album-cover'))->toHaveCount(1);
});

it('validates the slug on edit', function () {
    actingAsAdmin();
    Album::factory()->create(['name' => 'Other', 'slug' => 'other']);
    $album = Album::factory()->create(['name' => 'Mine', 'slug' => 'mine']);

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->fillForm(['slug' => 'other'])->call('save')->assertHasFormErrors(['slug']);

    foreach (['Not A Slug!', 'Abc', 'my_slug'] as $bad) {
        livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
            ->fillForm(['slug' => $bad])->call('save')->assertHasFormErrors(['slug' => 'regex']);
    }

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->fillForm(['slug' => 'my-slug-2'])->call('save')->assertHasNoFormErrors();

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->fillForm(['slug' => ''])->call('save')->assertHasFormErrors(['slug' => 'required']);

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->fillForm(['slug' => 'mine'])->call('save')->assertHasNoFormErrors();

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->fillForm(['slug' => 'renamed'])->call('save')->assertHasNoFormErrors();

    expect($album->refresh()->slug)->toBe('renamed');
});

it('shows albums with status label and gallery count', function () {
    actingAsAdmin();
    $album = Album::factory()->published()->create(['name' => 'Trips']);
    Gallery::create(['title' => 'A', 'date' => '2026-01-01', 'album_id' => $album->id]);
    Gallery::create(['title' => 'B', 'date' => '2026-01-02', 'album_id' => $album->id]);

    livewire(ListAlbums::class)
        ->assertCanSeeTableRecords([$album])
        ->assertTableColumnStateSet('galleries_count', 2, $album)
        ->assertTableColumnStateSet('status', PublishStatus::Published, $album)
        ->assertSee('Published');
});

it('sets galleries album_id to null when the album is deleted', function () {
    actingAsAdmin();
    $album = Album::factory()->create();
    $gallery = Gallery::create(['title' => 'A', 'date' => '2026-01-01', 'album_id' => $album->id]);

    livewire(EditAlbum::class, ['record' => $album->getRouteKey()])->callAction(DeleteAction::class);

    expect(Album::count())->toBe(0)
        ->and($gallery->refresh()->album_id)->toBeNull();
});

it('hides the resource when canViewAnyAlbums is false', function () {
    actingAsAdmin();
    filament()->getPanel('admin')->getPlugin('my-gallery')->canViewAnyAlbums(false);

    expect(AlbumResource::canViewAny())->toBeFalse();
    $this->get(AlbumResource::getUrl('index', panel: 'admin'))->assertForbidden();
});

it('evaluates album abilities lazily and fails closed', function () {
    actingAsAdmin();
    $plugin = filament()->getPanel('admin')->getPlugin('my-gallery');
    $flag = false;

    $closure = function () use (&$flag) {
        return $flag;
    };
    $plugin->canCreateAlbums($closure);

    expect($plugin->getCanCreateAlbums())->toBe($closure)
        ->and(AlbumResource::canCreate())->toBeFalse();

    $flag = true;
    expect(AlbumResource::canCreate())->toBeTrue();

    $plugin->canCreateAlbums(fn () => 'yes');
    expect(AlbumResource::canCreate())->toBeFalse();

    $plugin->canCreateAlbums(true);
    $plugin->canEditAlbums(false)->canDeleteAlbums(false);
    $album = Album::factory()->create();
    expect(AlbumResource::canEdit($album))->toBeFalse()
        ->and(AlbumResource::canDelete($album))->toBeFalse();
});

it('denies the album resource without a panel or plugin', function () {
    expect(AlbumResource::canViewAny())->toBeFalse();

    $panel = Panel::make()->id('other2')->path('other2');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(AlbumResource::canViewAny())->toBeFalse()
        ->and(AlbumResource::canCreate())->toBeFalse();
});

it('uses the album cover, then the newest public gallery cover, then the placeholder', function () {
    Storage::fake('public');
    $album = Album::factory()->published()->create();

    expect($album->coverUrl())->toBe(Gallery::placeholderUrl());

    $old = Gallery::create(['title' => 'Old', 'date' => '2026-01-01', 'album_id' => $album->id, 'status' => 'published']);
    $new = Gallery::create(['title' => 'New', 'date' => '2026-02-01', 'album_id' => $album->id, 'status' => 'published']);
    $draft = Gallery::create(['title' => 'Draft', 'date' => '2026-03-01', 'album_id' => $album->id, 'status' => 'draft']);
    $nocover = Gallery::create(['title' => 'NoCover', 'date' => '2026-04-01', 'album_id' => $album->id, 'status' => 'published']);

    foreach ([$old, $new, $draft] as $g) {
        $g->addMedia(UploadedFile::fake()->image($g->title.'.jpg'))->toMediaCollection('cover-collection');
    }

    expect($album->coverUrl())->toBe($new->publicUrl($new->fresh()->getFirstMedia('cover-collection'), 'cover'))
        ->and($album->coverUrl())->not->toBe(Gallery::placeholderUrl());

    $album->addMedia(UploadedFile::fake()->image('own.jpg'))->toMediaCollection('album-cover');

    $album = $album->fresh();

    $own = $album->getFirstMedia('album-cover');

    expect($album->coverUrl())->toBe($album->publicUrl($own, 'cover'))
        ->and($album->coverUrl())->toContain('own')
        ->and($album->coverUrl())->not->toBe($new->getFirstMediaUrl('cover-collection', 'cover'));

    // Set the conversion state explicitly: whether conversions run depends on the PHP build.
    $own->markAsConversionNotGenerated('cover');
    expect($album->fresh()->coverUrl())->toBe($own->getUrl());

    $own->markAsConversionGenerated('cover');
    expect($album->fresh()->coverUrl())->toBe($own->getUrl('cover'));
});

it('evaluates string abilities through Gate with the record by default', function () {
    actingAsAdmin();
    Gate::define('edit-album', fn ($user, $album) => $album->name === 'Ok');
    filament()->getPanel('admin')->getPlugin('my-gallery')->canEditAlbums('edit-album');

    $ok = Album::factory()->create(['name' => 'Ok']);
    $nope = Album::factory()->create(['name' => 'Nope']);

    expect(AlbumResource::canEdit($ok))->toBeTrue()
        ->and(AlbumResource::canEdit($nope))->toBeFalse();
});

it('passes explicit arguments to the Gate for string abilities', function () {
    actingAsAdmin();
    $received = [];
    Gate::define('view-albums', function ($user, $arg) use (&$received) {
        $received[] = $arg;

        return $arg === Album::class;
    });
    $plugin = filament()->getPanel('admin')->getPlugin('my-gallery');

    $plugin->canViewAnyAlbums('view-albums', Album::class);
    expect(AlbumResource::canViewAny())->toBeTrue();

    $plugin->canViewAnyAlbums('view-albums', 'something-else');
    expect(AlbumResource::canViewAny())->toBeFalse()
        ->and($received)->toBe([Album::class, 'something-else']);

    Gate::define('undefined-for-user', fn () => false);
    $plugin->canViewAnyAlbums('undefined-for-user');
    expect(AlbumResource::canViewAny())->toBeFalse();
});
