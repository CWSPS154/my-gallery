<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;

it('defines the permission constants', function () {
    expect(Album::ALBUM)->toBe('album')
        ->and(Album::VIEW_ALBUM)->toBe('view-album')
        ->and(Album::CREATE_ALBUM)->toBe('create-album')
        ->and(Album::EDIT_ALBUM)->toBe('edit-album')
        ->and(Album::DELETE_ALBUM)->toBe('delete-album')
        ->and(Gallery::DOWNLOAD_GALLERY)->toBe('download-gallery');
});

it('lists the album tree and the download permission in the permissions config', function () {
    $config = require __DIR__.'/../../config/cwsps-permissions.php';

    expect($config)->toHaveKeys([Gallery::GALLERY, Album::ALBUM])
        ->and($config[Gallery::GALLERY]['children'])->toHaveKey(Gallery::DOWNLOAD_GALLERY)
        ->and($config[Gallery::GALLERY]['children'][Gallery::DOWNLOAD_GALLERY]['route'])->toBeNull();

    $children = $config[Album::ALBUM]['children'];

    expect($config[Album::ALBUM]['route'])->toBeNull()
        ->and(array_keys($children))->toBe([Album::VIEW_ALBUM, Album::CREATE_ALBUM, Album::EDIT_ALBUM, Album::DELETE_ALBUM])
        ->and($children[Album::VIEW_ALBUM]['route'])->toBe('resources.albums.index')
        ->and($children[Album::CREATE_ALBUM]['route'])->toBe('resources.albums.create')
        ->and($children[Album::EDIT_ALBUM]['route'])->toBe('resources.albums.edit')
        ->and($children[Album::DELETE_ALBUM]['route'])->toBeNull();
});
