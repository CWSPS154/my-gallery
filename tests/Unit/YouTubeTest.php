<?php

use CWSPS154\MyGallery\Support\YouTube;

it('extracts video ids', function (string $url, ?string $id) {
    expect(YouTube::videoId($url))->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://m.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/watch', null],
    ['https://vimeo.com/123', null],
    ['not a url', null],
    ['javascript://www.youtube.com/watch?v=dQw4w9WgXcQ&x=%0Aalert(1)', null],
    ['ftp://youtu.be/dQw4w9WgXcQ', null],
    ['//www.youtube.com/watch?v=dQw4w9WgXcQ', null],
    ['http://youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
]);

it('builds embed and thumbnail urls and validates', function () {
    $url = 'https://youtu.be/dQw4w9WgXcQ';

    expect(YouTube::embedUrl($url))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(YouTube::thumbnailUrl($url))->toBe('https://img.youtube.com/vi/dQw4w9WgXcQ/maxresdefault.jpg')
        ->and(YouTube::watchUrl($url))->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        ->and(YouTube::watchUrl('javascript://youtu.be/dQw4w9WgXcQ'))->toBeNull()
        ->and(YouTube::isValid($url))->toBeTrue()
        ->and(YouTube::embedUrl('https://vimeo.com/1'))->toBeNull()
        ->and(YouTube::thumbnailUrl('nope'))->toBeNull()
        ->and(YouTube::isValid('https://youtube.com/watch'))->toBeFalse();
});
