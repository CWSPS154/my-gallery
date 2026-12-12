<?php

use CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages\CreateGallery;
use CWSPS154\MyGallery\Support\UploadLimits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Storage::fake('public');
    UploadLimits::fakePhpIni(['upload_max_filesize' => '1G', 'post_max_size' => '1G']);
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:102400'],
        'media-library.max_file_size' => 1024 * 1024 * 200]);
    actingAsAdmin();
});

afterEach(fn () => UploadLimits::fakePhpIni(null));

it('rejects a video when video_types is empty', function () {
    config(['my-gallery.uploads.video_types' => []]);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4')],
    ])->call('create')->assertHasFormErrors(['items.media']);
});

it('rejects an image over image_max_file_size_kb but accepts a video under video_max_file_size_kb', function () {
    config(['my-gallery.uploads.image_max_file_size_kb' => 50, 'my-gallery.uploads.video_max_file_size_kb' => 500]);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->create('big.jpg', 100, 'image/jpeg')],
    ])->call('create')->assertHasFormErrors(['items.media']);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4')],
    ])->call('create')->assertHasNoFormErrors();
});

it('shows the effective limit in the helper text', function () {
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:12288']]);

    livewire(CreateGallery::class)->assertSee('12 MB');
});

it('rejects an image larger than image_max_dimensions', function () {
    config(['my-gallery.uploads.image_max_dimensions' => 100]);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->image('wide.jpg', 200, 50)],
    ])->call('create')->assertHasFormErrors(['items.media']);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->image('ok.jpg', 80, 80)],
    ])->call('create')->assertHasNoFormErrors();
});

it('enforces max_files and allows any number when it is null', function () {
    $files = fn () => [
        UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg'),
    ];

    config(['my-gallery.uploads.max_files' => 2]);
    livewire(CreateGallery::class)->fillForm(['title' => 'T', 'date' => '2026-09-05', 'items.media' => $files()])
        ->call('create')->assertHasFormErrors(['items.media']);

    config(['my-gallery.uploads.max_files' => null]);
    livewire(CreateGallery::class)->fillForm(['title' => 'T', 'date' => '2026-09-05', 'items.media' => $files()])
        ->call('create')->assertHasNoFormErrors();
});

it('enforces youtube_max_links and allows any number when it is null', function () {
    $links = [
        ['url' => 'https://youtu.be/dQw4w9WgXcQ'], ['url' => 'https://youtu.be/dQw4w9WgXcR'],
    ];

    config(['my-gallery.uploads.youtube_max_links' => 1]);
    livewire(CreateGallery::class)->fillForm(['title' => 'T', 'date' => '2026-09-05', 'youtubeVideos' => $links])
        ->call('create')->assertHasFormErrors(['youtubeVideos']);

    config(['my-gallery.uploads.youtube_max_links' => null]);
    livewire(CreateGallery::class)->fillForm(['title' => 'T', 'date' => '2026-09-05', 'youtubeVideos' => $links])
        ->call('create')->assertHasNoFormErrors();
});

it('applies cover_max_file_size_kb and cover_types to the cover', function () {
    config(['my-gallery.uploads.cover_max_file_size_kb' => 50, 'my-gallery.uploads.cover_types' => ['image/png']]);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'media' => [UploadedFile::fake()->create('c.png', 100, 'image/png')],
    ])->call('create')->assertHasFormErrors(['media']);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'media' => [UploadedFile::fake()->create('c.jpg', 10, 'image/jpeg')],
    ])->call('create')->assertHasFormErrors(['media']);

    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'media' => [UploadedFile::fake()->create('c.png', 10, 'image/png')],
    ])->call('create')->assertHasNoFormErrors();
});

it('rejects a file whose MIME is in neither list', function () {
    livewire(CreateGallery::class)->fillForm([
        'title' => 'T', 'date' => '2026-09-05',
        'items.media' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
    ])->call('create')->assertHasFormErrors(['items.media']);
});

it('shows the video limit in the helper text only when videos are allowed', function () {
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:30720'], 'my-gallery.uploads.video_max_file_size_kb' => 30720]);

    livewire(CreateGallery::class)->assertSee('30 MB per video');

    config(['my-gallery.uploads.video_types' => []]);
    livewire(CreateGallery::class)->assertDontSee('per video');
});
