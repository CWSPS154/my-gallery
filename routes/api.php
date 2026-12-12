<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

/*
 * Loaded by Routes::registerApi() inside the configured prefix, name and middleware group.
 */

use CWSPS154\MyGallery\Http\Controllers\Api\AlbumController;
use CWSPS154\MyGallery\Http\Controllers\Api\GalleryController;
use Illuminate\Support\Facades\Route;

Route::get('galleries', [GalleryController::class, 'index'])->name('galleries.index');
Route::get('galleries/{gallery:slug}', [GalleryController::class, 'show'])->name('galleries.show');
Route::get('albums', [AlbumController::class, 'index'])->name('albums.index');
Route::get('albums/{album:slug}', [AlbumController::class, 'show'])->name('albums.show');
