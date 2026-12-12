<?php

use CWSPS154\MyGallery\Support\UploadLimits;

afterEach(fn () => UploadLimits::fakePhpIni(null));

it('takes the smallest of package, php, livewire and media-library limits', function () {
    config(['my-gallery.uploads.video_max_file_size_kb' => 51200,
        'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:12288'],
        'media-library.max_file_size' => 1024 * 1024 * 100]);
    UploadLimits::fakePhpIni(['upload_max_filesize' => '64M', 'post_max_size' => '64M']);

    expect(UploadLimits::for('video'))->toMatchArray(['package' => 51200, 'livewire' => 12288, 'effective' => 12288]);
});

it('parses php ini sizes and takes the smaller of post_max_size and upload_max_filesize', function () {
    config(['livewire.temporary_file_upload.rules' => null, 'media-library.max_file_size' => 1024 * 1024 * 1024]);
    UploadLimits::fakePhpIni(['upload_max_filesize' => '2G', 'post_max_size' => '512K']);

    expect(UploadLimits::for('image')['php'])->toBe(512)
        ->and(UploadLimits::for('image')['livewire'])->toBe(12288);
});

it('treats 0 and unlimited php values as no php limit and reads string livewire rules', function () {
    config(['livewire.temporary_file_upload.rules' => 'required|file|max:2048']);
    UploadLimits::fakePhpIni(['upload_max_filesize' => '0', 'post_max_size' => '0']);

    $limits = UploadLimits::for('image');

    expect($limits['php'])->toBe(UploadLimits::UNLIMITED)
        ->and($limits['livewire'])->toBe(2048)
        ->and($limits['effective'])->toBe(2048);
});

it('formats sizes in human units', function () {
    expect(UploadLimits::format(12288))->toBe('12 MB')
        ->and(UploadLimits::format(512))->toBe('512 KB')
        ->and(UploadLimits::format(1536))->toBe('1.5 MB');
});

it('formats unlimited and gigabyte sizes', function () {
    expect(UploadLimits::format(PHP_INT_MAX))->toBe('Unlimited')
        ->and(UploadLimits::format(2 * 1024 * 1024))->toBe('2 GB');
});

it('parses -1, plain byte and empty ini values', function () {
    expect(UploadLimits::parseIniToKb('-1'))->toBe(UploadLimits::UNLIMITED)
        ->and(UploadLimits::parseIniToKb('1048576'))->toBe(1024)
        ->and(UploadLimits::parseIniToKb(false))->toBe(UploadLimits::UNLIMITED)
        ->and(UploadLimits::parseIniToKb(''))->toBe(UploadLimits::UNLIMITED);
});

it('treats livewire rules it cannot parse as unlimited', function () {
    config(['livewire.temporary_file_upload.rules' => ['required', new class {
        public function __toString(): string
        {
            return 'max:1';
        }
    }]]);

    expect(UploadLimits::for('image')['livewire'])->toBe(UploadLimits::UNLIMITED);

    config(['livewire.temporary_file_upload.rules' => 'required|file']);
    expect(UploadLimits::for('image')['livewire'])->toBe(UploadLimits::UNLIMITED);
});

it('treats a media-library limit of 0 or null as unlimited', function () {
    config(['media-library.max_file_size' => 0]);
    expect(UploadLimits::for('image')['medialibrary'])->toBe(UploadLimits::UNLIMITED);

    config(['media-library.max_file_size' => null]);
    expect(UploadLimits::for('image')['medialibrary'])->toBe(UploadLimits::UNLIMITED);
});

it('reads accepted types from config', function () {
    config(['my-gallery.uploads.cover_types' => ['image/png']]);

    expect(UploadLimits::types('cover'))->toBe(['image/png']);
});
