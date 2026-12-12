<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Support\Facades\Gate;

function galleryPlugin()
{
    return filament()->getPanel('admin')->getPlugin('my-gallery');
}

it('allows downloads by default', function () {
    actingAsAdmin();

    expect(GalleryResource::canDownload())->toBeTrue();
});

it('denies download when the closure returns false', function () {
    actingAsAdmin();
    galleryPlugin()->canDownload(fn () => false);

    expect(GalleryResource::canDownload())->toBeFalse();
});

it('passes the download ability and arguments to the Gate', function () {
    actingAsAdmin();
    $received = [];
    Gate::define('have-access', function ($user, $arg) use (&$received) {
        $received[] = $arg;

        return $arg === Gallery::DOWNLOAD_GALLERY;
    });

    galleryPlugin()->canDownload('have-access', Gallery::DOWNLOAD_GALLERY);
    expect(GalleryResource::canDownload())->toBeTrue()
        ->and(galleryPlugin()->getCanDownload())->toBe('have-access')
        ->and(galleryPlugin()->getGalleryAbilityArguments('download'))->toBe(Gallery::DOWNLOAD_GALLERY);

    galleryPlugin()->canDownload('have-access', 'other');
    expect(GalleryResource::canDownload())->toBeFalse()
        ->and($received)->toBe([Gallery::DOWNLOAD_GALLERY, 'other']);
});

it('evaluates gallery closures lazily at check time, not at registration', function () {
    actingAsAdmin();
    $allowed = false;
    $closure = function () use (&$allowed) {
        return $allowed;
    };

    galleryPlugin()->canViewAny($closure)->canCreate($closure)->canEdit($closure)->canDelete($closure)->canDownload($closure);
    $gallery = Gallery::create(['title' => 'A', 'date' => '2026-01-01']);

    expect(GalleryResource::canViewAny())->toBeFalse()
        ->and(GalleryResource::canDownload($gallery))->toBeFalse()
        ->and(galleryPlugin()->getCanViewAny())->toBe($closure);

    $allowed = true;

    expect(GalleryResource::canViewAny())->toBeTrue()
        ->and(GalleryResource::canCreate())->toBeTrue()
        ->and(GalleryResource::canEdit($gallery))->toBeTrue()
        ->and(GalleryResource::canDelete($gallery))->toBeTrue()
        ->and(GalleryResource::canDownload($gallery))->toBeTrue();
});

it('honours auth()->user() inside a gallery closure', function () {
    galleryPlugin()->canViewAny(fn () => auth()->user()?->email === 'admin@example.com');

    expect(GalleryResource::canViewAny())->toBeFalse();

    actingAsAdmin();

    expect(GalleryResource::canViewAny())->toBe(auth()->user()->email === 'admin@example.com');
});

it('passes the record to gallery closures and Gate string abilities', function () {
    actingAsAdmin();
    $ok = Gallery::create(['title' => 'Ok', 'date' => '2026-01-01']);
    $nope = Gallery::create(['title' => 'Nope', 'date' => '2026-01-01']);
    Gate::define('edit-it', fn ($user, $g) => $g->title === 'Ok');

    galleryPlugin()->canEdit('edit-it');
    expect(GalleryResource::canEdit($ok))->toBeTrue()
        ->and(GalleryResource::canEdit($nope))->toBeFalse();

    galleryPlugin()->canDelete(fn (?Gallery $record) => $record?->title === 'Ok');
    expect(GalleryResource::canDelete($ok))->toBeTrue()
        ->and(GalleryResource::canDelete($nope))->toBeFalse();
});

it('denies when a gallery closure returns a truthy non-true value', function () {
    actingAsAdmin();

    foreach (['yes', 1] as $value) {
        galleryPlugin()->canViewAny(fn () => $value);

        expect(GalleryResource::canViewAny())->toBeFalse();
    }
});
