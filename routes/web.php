<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

/*
 * Loaded by Routes::registerPublic() inside the configured prefix, name, middleware and domain group.
 * Order matters: the albums routes come before /{gallery:slug} so a gallery slugged "albums" cannot shadow them.
 */

use CWSPS154\MyGallery\Http\Controllers\Web\AlbumIndexController;
use CWSPS154\MyGallery\Http\Controllers\Web\AlbumShowController;
use CWSPS154\MyGallery\Http\Controllers\Web\GalleryIndexController;
use CWSPS154\MyGallery\Http\Controllers\Web\GalleryShowController;
use CWSPS154\MyGallery\Support\Routes;
use Illuminate\Support\Facades\Route;

$albums = Routes::segment('albums');

Route::get('/', GalleryIndexController::class)->name('index');
Route::get($albums, AlbumIndexController::class)->name('albums');
Route::get($albums.'/{album:slug}', AlbumShowController::class)->name('album');

// Downloads (Task 12): Route::get('{gallery:slug}/'.Routes::segment('download'), ...)->name('download');

Route::get('{gallery:slug}', GalleryShowController::class)->name('show');
