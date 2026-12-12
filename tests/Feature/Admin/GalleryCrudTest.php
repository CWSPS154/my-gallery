<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\CreateGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\EditGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\ListGalleries;
use CWSPS154\MyGallery\Models\Gallery;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

it('creates a gallery with cover and files stored by media-library, not a job', function () {
    Queue::fake();
    Storage::fake('public');
    actingAsAdmin();

    livewire(CreateGallery::class)->fillForm([
        'title' => 'Onam 2026',
        'date' => '2026-09-05',
        'media' => [UploadedFile::fake()->image('cover.jpg')],
        'items.media' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ])->call('create')->assertHasNoFormErrors();

    $g = Gallery::sole();

    expect($g->getMedia('cover-collection'))->toHaveCount(1)
        ->and($g->getMedia('gallery-collection'))->toHaveCount(2);
});

it('edits and deletes a gallery', function () {
    actingAsAdmin();
    $gallery = Gallery::create(['title' => 'Old title', 'date' => '2026-09-05']);

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->fillForm(['title' => 'New title'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($gallery->refresh()->title)->toBe('New title');

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect(Gallery::count())->toBe(0);
});

it('lists galleries on the card page and searches by title', function () {
    actingAsAdmin();
    Gallery::create(['title' => 'Onam 2026', 'date' => '2026-09-05']);
    Gallery::create(['title' => 'Christmas 2026', 'date' => '2026-12-25']);

    livewire(ListGalleries::class)
        ->assertSee('Onam 2026')
        ->assertSee('Christmas 2026')
        ->set('tableSearch', 'Onam')
        ->assertSee('Onam 2026')
        ->assertDontSee('Christmas 2026');
});

it('denies the resource when canViewAny is false', function () {
    actingAsAdmin();
    filament()->getPanel('admin')->getPlugin('my-gallery')->canViewAny(false);

    expect(GalleryResource::canViewAny())->toBeFalse();

    $this->get(GalleryResource::getUrl('index', panel: 'admin'))->assertForbidden();
});

it('denies the resource when there is no current panel', function () {
    expect(GalleryResource::canViewAny())->toBeFalse();
});

it('denies the resource when the current panel lacks the plugin', function () {
    $panel = Panel::make()->id('other')->path('other');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect($panel->hasPlugin('my-gallery'))->toBeFalse()
        ->and(GalleryResource::canViewAny())->toBeFalse()
        ->and(GalleryResource::canCreate())->toBeFalse();
});
