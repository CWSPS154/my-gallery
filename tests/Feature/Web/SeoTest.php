<?php

use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;

beforeEach(function () {
    Storage::fake('public');
    enablePublicRoutes();
});

it('outputs title, description, canonical, og:image and ImageGallery JSON-LD', function () {
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam feast', 'description' => 'Sadya and pookalam', 'show_date_in_title' => false]);
    $cover = $gallery->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('cover-collection');
    $canonical = route('my-gallery.show', $gallery);
    // fresh(): conversions may have run after upload (queued), which updates the stored row only.
    $image = $gallery->publicUrl($cover->fresh(), 'cover');

    $html = get('/photos/'.$gallery->slug)->assertOk()
        ->assertSee('<title>Onam feast</title>', false)
        ->assertSee('<meta name="description" content="Sadya and pookalam">', false)
        ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
        ->assertSee('<meta property="og:title" content="Onam feast">', false)
        ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
        ->assertSee('<meta property="og:image" content="'.$image.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:image" content="'.$image.'">', false)
        ->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $ld = json_decode($m[1], true);

    expect($ld)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'ImageGallery',
        'name' => 'Onam feast',
        'description' => 'Sadya and pookalam',
        'url' => $canonical,
        'image' => $image,
    ])->and($m[1])->toContain('"url":"'.$canonical.'"');
});

it('uses a translated default description', function () {
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam feast', 'description' => null, 'show_date_in_title' => false]);

    get('/photos/'.$gallery->slug)->assertOk()
        ->assertSee('<meta name="description" content="'.e(__('my-gallery::public.default_description', ['title' => 'Onam feast'])).'">', false);
});

it('cannot be broken out of with a hostile title', function () {
    $gallery = Gallery::factory()->published()->create([
        'title' => '</script><script>alert(1)</script>',
        'show_date_in_title' => false,
        'description' => '"><img src=x onerror=alert(2)>',
    ]);

    $html = get('/photos/'.$gallery->slug)->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(2)>', false)
        ->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

    expect(json_decode($m[1], true)['name'])->toBe('</script><script>alert(1)</script>');
});

it('gives list pages a title and canonical too', function () {
    get('/photos')->assertOk()
        ->assertSee('<title>'.e(__('my-gallery::public.title')).'</title>', false)
        ->assertSee('<link rel="canonical" href="'.route('my-gallery.index').'">', false)
        ->assertDontSee('application/ld+json', false);
});
