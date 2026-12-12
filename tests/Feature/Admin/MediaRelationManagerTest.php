<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\EditGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\RelationManagers\MediaRelationManager;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

function galleryWithPhotos(): array
{
    Storage::fake('public');
    $gallery = Gallery::factory()->create();
    $a = $gallery->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('gallery-collection');
    $b = $gallery->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('gallery-collection');
    $cover = $gallery->addMedia(UploadedFile::fake()->image('c.jpg'))->toMediaCollection('cover-collection');

    return [$gallery, $a, $b, $cover];
}

function mediaManager(Gallery $gallery)
{
    return livewire(MediaRelationManager::class, ['ownerRecord' => $gallery, 'pageClass' => EditGallery::class]);
}

it('lists only gallery-collection media', function () {
    actingAsAdmin();
    [$gallery, $a, $b, $cover] = galleryWithPhotos();

    mediaManager($gallery)
        ->assertCanSeeTableRecords([$a, $b])
        ->assertCanNotSeeTableRecords([$cover]);
});

it('edits caption and alt per media item and reorders', function () {
    actingAsAdmin();
    [$gallery, $a, $b] = galleryWithPhotos();

    mediaManager($gallery)
        ->callTableAction('edit', $a, ['caption' => 'Pookalam', 'alt' => 'Flower carpet'])
        ->assertHasNoTableActionErrors();

    expect($a->fresh()->getCustomProperty('caption'))->toBe('Pookalam')
        ->and($a->fresh()->getCustomProperty('alt'))->toBe('Flower carpet');

    mediaManager($gallery)->call('reorderTable', [$b->getKey(), $a->getKey()]);

    expect($b->fresh()->order_column)->toBeLessThan($a->fresh()->order_column);
});

it('has no create action but can delete a photo', function () {
    actingAsAdmin();
    [$gallery, $a] = galleryWithPhotos();

    mediaManager($gallery)
        ->assertTableActionDoesNotExist('create')
        ->callTableAction('delete', $a);

    expect($gallery->getMedia('gallery-collection'))->toHaveCount(1);
});

it('is hidden when the user cannot edit the gallery', function () {
    actingAsAdmin();
    [$gallery] = galleryWithPhotos();
    filament()->getPanel('admin')->getPlugin('my-gallery')->canEdit(false);

    expect(MediaRelationManager::canViewForRecord($gallery, EditGallery::class))->toBeFalse();
});
