<?php

use CWSPS154\MyGallery\Support\UploadLimits;

afterEach(fn () => UploadLimits::fakePhpIni(null));

it('warns from my-gallery:check when a package limit exceeds an outer limit', function () {
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:12288'],
        'my-gallery.uploads.video_max_file_size_kb' => 51200]);

    $this->artisan('my-gallery:check')
        ->expectsOutputToContain('higher than Livewire')
        ->assertSuccessful();
});

it('prints no warning when every outer limit is high enough', function () {
    UploadLimits::fakePhpIni(['upload_max_filesize' => '1G', 'post_max_size' => '1G']);
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:102400'],
        'media-library.max_file_size' => 1024 * 1024 * 200]);

    $this->artisan('my-gallery:check')->doesntExpectOutputToContain('higher than')->assertSuccessful();
});

it('prints the translated limits table, warnings and environment lines', function () {
    config(['queue.default' => 'sync']);

    $this->artisan('my-gallery:check')
        ->expectsOutputToContain('Effective')
        ->expectsOutputToContain('Queue driver: sync')
        ->expectsOutputToContain('ffmpeg:')
        ->assertSuccessful();
});

it('warns about each outer limit separately', function () {
    UploadLimits::fakePhpIni(['upload_max_filesize' => '1M', 'post_max_size' => '1M']);
    config(['media-library.max_file_size' => 1024 * 1024]);

    $this->artisan('my-gallery:check')
        ->expectsOutputToContain('higher than PHP allows (1 MB)')
        ->expectsOutputToContain('higher than media-library allows (1 MB)')
        ->assertSuccessful();
});
