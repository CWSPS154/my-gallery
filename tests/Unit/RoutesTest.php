<?php

use CWSPS154\MyGallery\Support\Routes;
use Illuminate\Support\Facades\Route;

it('detects colliding paths', function () {
    Route::get('/blog/{post}', fn () => 'x');
    Route::get('about', fn () => 'x');

    expect(Routes::collides('about'))->toBeTrue()
        ->and(Routes::collides('/blog/'))->toBeTrue()
        ->and(Routes::collides('abou'))->toBeFalse()
        ->and(Routes::collides('gallery'))->toBeFalse()
        ->and(Routes::collides(''))->toBeTrue()
        ->and(Routes::collides('/'))->toBeTrue();
});
