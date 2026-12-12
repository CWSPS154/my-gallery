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
