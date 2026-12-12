<?php

use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\Models\YouTubeLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

use function Pest\Laravel\get;

// Fake uploads have no real video bytes, so set the mime type a real upload would get.
function fakeVideo(Gallery $gallery)
{
    $video = $gallery->addMedia(UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'))->toMediaCollection('gallery-collection');
    $video->forceFill(['mime_type' => 'video/mp4'])->save();

    return $video;
}

beforeEach(function () {
    Storage::fake('public');
});

it('lists only public galleries with featured first, search and album filter', function () {
    enablePublicRoutes();
    $kerala = Album::factory()->published()->create(['name' => 'Kerala']);
    $hidden = Album::factory()->draft()->create(['name' => 'Hidden']);

    Gallery::factory()->published()->create(['title' => 'Star gallery', 'is_featured' => true]);
    Gallery::factory()->published()->for($kerala)->create(['title' => 'Onam feast', 'date' => '2026-09-05']);
    Gallery::factory()->published()->create(['title' => 'Christmas eve', 'date' => '2026-12-24']);
    Gallery::factory()->draft()->create(['title' => 'Secret draft']);
    Gallery::factory()->published()->create(['title' => 'Future one', 'published_at' => now()->addDay()]);
    Gallery::factory()->published()->for($hidden)->create(['title' => 'In hidden album']);

    get('/photos')->assertOk()
        ->assertSee('data-mg-featured', false)
        ->assertSeeInOrder(['data-mg-featured', 'Star gallery', 'data-mg-grid'], false)
        ->assertSee(['Onam feast', 'Christmas eve'])
        ->assertDontSee(['Secret draft', 'Future one', 'In hidden album'])
        ->assertSee('Kerala')
        ->assertDontSee('Hidden');

    get('/photos?search=onam')->assertOk()
        ->assertSee('Onam feast')
        ->assertDontSee('Christmas eve');

    get('/photos?album='.$kerala->slug)->assertOk()
        ->assertSee('Onam feast')
        ->assertDontSee('Christmas eve');

    get('/photos?sort=oldest')->assertOk()->assertSeeInOrder(['Onam feast', 'Christmas eve']);
    get('/photos?sort=nonsense')->assertOk()->assertSeeInOrder(['Christmas eve', 'Onam feast']);
});

it('paginates and keeps the query string', function () {
    enablePublicRoutes('photos', ['per_page' => 2]);
    Gallery::factory()->published()->count(3)->sequence(
        ['title' => 'Trip one', 'date' => '2026-01-01'],
        ['title' => 'Trip two', 'date' => '2026-01-02'],
        ['title' => 'Trip three', 'date' => '2026-01-03'],
    )->create();

    get('/photos?search=trip')->assertOk()
        ->assertSee('Trip three')->assertDontSee('Trip one')
        ->assertSee('search=trip&amp;page=2', false);

    get('/photos?search=trip&page=2')->assertOk()->assertSee('Trip one')->assertDontSee('Trip three');
});

it('does not run a query per gallery or album', function () {
    enablePublicRoutes();
    $album = Album::factory()->published()->create();
    $make = function () use ($album) {
        $g = Gallery::factory()->published()->for($album)->create();
        $g->addMedia(UploadedFile::fake()->image('c.jpg'))->toMediaCollection('cover-collection');
        Album::factory()->published()->create();
    };

    $count = function (string $url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        get($url)->assertOk();

        return count(DB::getQueryLog());
    };

    $make();
    $make();
    $index = $count('/photos');
    $albums = $count('/photos/albums');

    $make();
    $make();
    $make();

    expect($count('/photos'))->toBe($index)
        ->and($count('/photos/albums'))->toBe($albums);
});

it('returns 404 for draft, scheduled and album-hidden galleries and albums', function () {
    enablePublicRoutes();
    $hidden = Album::factory()->draft()->create();
    $scheduledAlbum = Album::factory()->published()->create(['published_at' => now()->addDay()]);

    $draft = Gallery::factory()->draft()->create();
    $scheduled = Gallery::factory()->published()->create(['published_at' => now()->addDay()]);
    $inHidden = Gallery::factory()->published()->for($hidden)->create();

    get('/photos/'.$draft->slug)->assertNotFound();
    get('/photos/'.$scheduled->slug)->assertNotFound();
    get('/photos/'.$inHidden->slug)->assertNotFound();
    get('/photos/missing-slug')->assertNotFound();
    get('/photos/albums/'.$hidden->slug)->assertNotFound();
    get('/photos/albums/'.$scheduledAlbum->slug)->assertNotFound();
});

it('shows an album page with only its public galleries', function () {
    enablePublicRoutes();
    $album = Album::factory()->published()->create(['name' => 'Kerala', 'description' => 'God own country']);
    Gallery::factory()->published()->for($album)->create(['title' => 'Onam feast']);
    Gallery::factory()->draft()->for($album)->create(['title' => 'Draft feast']);
    Gallery::factory()->published()->create(['title' => 'Elsewhere']);

    get('/photos/albums/'.$album->slug)->assertOk()
        ->assertSee(['Kerala', 'God own country', 'Onam feast'])
        ->assertDontSee(['Draft feast', 'Elsewhere']);
});

it('redirects external-link galleries to their url and links out from grids', function () {
    enablePublicRoutes();
    $gallery = Gallery::factory()->published()->create([
        'title' => 'Drive photos', 'external' => true, 'url' => 'https://drive.example.com/folder',
    ]);

    get('/photos/'.$gallery->slug)->assertRedirect('https://drive.example.com/folder');

    get('/photos')->assertOk()
        ->assertSee('href="https://drive.example.com/folder" target="_blank" rel="noopener"', false);
});

it('never links to a non-http external url', function () {
    enablePublicRoutes();
    $gallery = Gallery::factory()->published()->create([
        'title' => 'Bad link', 'external' => true, 'url' => 'javascript:alert(1)',
    ]);

    get('/photos')->assertOk()->assertDontSee('javascript:alert(1)', false);
    get('/photos/'.$gallery->slug)->assertNotFound();
});

it('renders captions, alt text, YouTube embeds and the lightbox markup', function () {
    enablePublicRoutes();
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam <b>feast</b>', 'show_date_in_title' => false]);
    $a = $gallery->addMedia(UploadedFile::fake()->image('a.jpg'))
        ->withCustomProperties(['caption' => 'Pookalam <i>caption</i>', 'alt' => 'Flower carpet'])
        ->toMediaCollection('gallery-collection');
    $b = $gallery->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('gallery-collection');
    $video = fakeVideo($gallery);
    YouTubeLink::create(['gallery_id' => $gallery->id, 'url' => 'https://youtu.be/dQw4w9WgXcQ']);

    get('/photos/'.$gallery->slug)->assertOk()
        ->assertSee('Onam &lt;b&gt;feast&lt;/b&gt;', false)
        ->assertDontSee('<b>feast</b>', false)
        ->assertSee('Pookalam &lt;i&gt;caption&lt;/i&gt;', false)
        ->assertSee('alt="Flower carpet"', false)
        ->assertSee('alt="Onam &lt;b&gt;feast&lt;/b&gt;"', false)
        ->assertSee('loading="lazy"', false)
        ->assertSee('srcset="'.e($gallery->publicUrl($a->fresh(), 'thumb')).' 384w, '.e($gallery->publicUrl($a->fresh(), 'preview')).' 1920w"', false)
        ->assertSee('data-type="video"', false)
        ->assertSee('data-src="'.e($gallery->publicUrl($video, 'original')).'"', false)
        ->assertSee('data-type="youtube"', false)
        ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
        ->assertDontSee('<iframe', false)
        ->assertSee('<dialog', false)
        ->assertSee('data-mg-prev', false)
        ->assertSee('data-mg-next', false)
        ->assertSee('data-mg-close', false)
        ->assertSee('data-mg-fullscreen', false);
});

it('falls back to the original image when a conversion is not generated, and to the placeholder for videos', function () {
    $gallery = Gallery::factory()->published()->create();
    $image = $gallery->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('gallery-collection');
    $video = fakeVideo($gallery);

    // Set the conversion state explicitly: whether conversions run depends on the PHP build.
    $image->markAsConversionGenerated('preview')->markAsConversionNotGenerated('thumb');
    $video->markAsConversionNotGenerated('thumb');

    expect($gallery->publicConversion($image, 'preview'))->toBe('preview')
        ->and($gallery->publicUrl($image, 'preview'))->toBe($image->getUrl('preview'))
        ->and($gallery->publicConversion($image, 'thumb'))->toBe('')
        ->and($gallery->publicUrl($image, 'thumb'))->toBe($image->getUrl())
        ->and($gallery->publicUrl($video, 'thumb'))->toBe(Gallery::placeholderUrl())
        ->and($gallery->publicUrl($video, 'original'))->toBe($video->getUrl())
        ->and($gallery->publicUrl(null, 'cover'))->toBe(Gallery::placeholderUrl());
});

it('renders inside a site layout view and section when public.layout is an array', function () {
    View::addLocation(__DIR__.'/../../Support/views');
    enablePublicRoutes('photos', ['layout' => ['view' => 'site-layout', 'section' => 'main']]);
    Gallery::factory()->published()->create(['title' => 'Onam feast']);

    get('/photos')->assertOk()
        ->assertSeeInOrder(['<div id="site-shell">', 'Onam feast', '</div>'], false)
        ->assertSee('vendor/my-gallery/my-gallery.css', false);
});

it('renders inside a site layout component when public.layout is a string', function () {
    View::addLocation(__DIR__.'/../../Support/views');
    enablePublicRoutes('photos', ['layout' => 'site-shell']);
    Gallery::factory()->published()->create(['title' => 'Onam feast']);

    get('/photos')->assertOk()
        ->assertSeeInOrder(['<main id="component-shell">', 'Onam feast', '</main>'], false);
});

function headOf(string $html): string
{
    return substr($html, 0, (int) strpos($html, '</head>'));
}

it('puts SEO and assets in the site head when the array layout names a head stack', function () {
    View::addLocation(__DIR__.'/../../Support/views');
    enablePublicRoutes('photos', ['layout' => ['view' => 'site-layout', 'section' => 'main', 'head' => 'head']]);
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam feast', 'show_date_in_title' => false]);

    $html = get('/photos/'.$gallery->slug)->assertOk()->getContent();

    expect(headOf($html))->toContain('<title>Onam feast</title>')
        ->toContain('rel="canonical"')
        ->toContain('vendor/my-gallery/my-gallery.css')
        ->and(substr_count($html, '<title>'))->toBe(1)
        ->and(substr_count($html, 'rel="canonical"'))->toBe(1);
});

it('puts SEO and assets in the head slot of a component layout when public.head_stack is set', function () {
    View::addLocation(__DIR__.'/../../Support/views');
    enablePublicRoutes('photos', ['layout' => 'site-shell', 'head_stack' => 'head']);
    $gallery = Gallery::factory()->published()->create(['title' => 'Onam feast', 'show_date_in_title' => false]);

    $html = get('/photos/'.$gallery->slug)->assertOk()->getContent();

    expect(headOf($html))->toContain('<title>Onam feast</title>')
        ->toContain('rel="canonical"')
        ->toContain('vendor/my-gallery/my-gallery.js')
        ->and(substr_count($html, '<title>'))->toBe(1);
});

it('pushes to public.head_stack for array layouts without a head key', function () {
    View::addLocation(__DIR__.'/../../Support/views');
    enablePublicRoutes('photos', ['layout' => ['view' => 'site-layout', 'section' => 'main'], 'head_stack' => 'head']);

    expect(headOf(get('/photos')->assertOk()->getContent()))
        ->toContain('<title>')
        ->toContain('rel="canonical"');
});

it('ignores array query parameters instead of failing', function () {
    enablePublicRoutes();
    Gallery::factory()->published()->create(['title' => 'Onam feast']);

    get('/photos?search[]=x&album[]=y&sort[]=z')->assertOk()->assertSee('Onam feast');
});

it('never renders a javascript: YouTube link', function () {
    enablePublicRoutes();
    $gallery = Gallery::factory()->published()->create();
    YouTubeLink::create(['gallery_id' => $gallery->id, 'url' => 'javascript://www.youtube.com/watch?v=dQw4w9WgXcQ&x=%0Aalert(document.domain)']);
    YouTubeLink::create(['gallery_id' => $gallery->id, 'url' => 'https://youtu.be/dQw4w9WgXcQ?si=abc']);

    get('/photos/'.$gallery->slug)->assertOk()
        ->assertDontSee('javascript:', false)
        ->assertSee('href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"', false);
});

it('renders the package layout by default', function () {
    enablePublicRoutes();

    get('/photos')->assertOk()
        ->assertSee('<!DOCTYPE html>', false)
        ->assertSee('<html lang="en">', false);
});

it('emits versioned asset tags', function () {
    $html = Blade::render('<x-my-gallery::assets />');
    $version = filemtime(__DIR__.'/../../../resources/dist/my-gallery.js');

    expect($html)->toContain('<link rel="stylesheet" href="'.asset('vendor/my-gallery/my-gallery.css').'?v=')
        ->and($html)->toContain('<script defer src="'.asset('vendor/my-gallery/my-gallery.js').'?v='.$version.'"');
});

it('ships no Tailwind/Alpine dependency', function () {
    $js = file_get_contents(__DIR__.'/../../../resources/dist/my-gallery.js');
    $css = file_get_contents(__DIR__.'/../../../resources/dist/my-gallery.css');

    expect($js)->not->toContain('Alpine')->not->toContain('Livewire')
        ->and($css)->not->toContain('@tailwind')
        ->and($js)->toContain('showModal')->toContain('requestFullscreen')->toContain('pointerup');
});
