<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\EditGallery;
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\ListGalleries;
use CWSPS154\MyGallery\Models\Gallery;

use function Pest\Livewire\livewire;

it('shows a View on site action for public galleries when public routes exist', function () {
    enablePublicRoutes();
    actingAsAdmin();
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam feast']);

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->assertActionVisible('viewOnSite')
        ->assertActionHasUrl('viewOnSite', route('my-gallery.show', $gallery))
        ->assertActionShouldOpenUrlInNewTab('viewOnSite');

    livewire(ListGalleries::class)
        ->assertSee(route('my-gallery.show', $gallery))
        ->assertSee(__('my-gallery::public.view_on_site'));
});

it('hides View on site for drafts', function () {
    enablePublicRoutes();
    actingAsAdmin();
    $gallery = Gallery::factory()->draft()->create();

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->assertActionHidden('viewOnSite');

    livewire(ListGalleries::class)->assertDontSee(__('my-gallery::public.view_on_site'));
});

it('hides View on site when no public path is set', function () {
    actingAsAdmin();
    $gallery = Gallery::factory()->published()->create();

    livewire(EditGallery::class, ['record' => $gallery->getRouteKey()])
        ->assertActionHidden('viewOnSite');

    livewire(ListGalleries::class)->assertDontSee(__('my-gallery::public.view_on_site'));
});
