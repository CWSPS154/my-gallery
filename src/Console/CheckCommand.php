<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Console;

use CWSPS154\MyGallery\Support\UploadLimits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class CheckCommand extends Command
{
    protected $signature = 'my-gallery:check';

    protected $description = 'Show the effective upload limits and environment checks for my-gallery';

    public function handle(): int
    {
        $rows = [];
        $warnings = [];
        $outer = [
            'php' => 'PHP',
            'livewire' => 'Livewire',
            'medialibrary' => 'media-library',
        ];

        foreach (['image', 'video', 'cover'] as $type) {
            $l = UploadLimits::for($type);
            $rows[] = [$type, ...array_map(UploadLimits::format(...), [$l['package'], $l['php'], $l['livewire'], $l['medialibrary'], $l['effective']])];

            foreach ($outer as $key => $name) {
                if ($l['package'] > $l[$key]) {
                    $warnings[] = __('my-gallery::gallery.check.warning', [
                        'type' => $type,
                        'package' => UploadLimits::format($l['package']),
                        'outer' => $name,
                        'limit' => UploadLimits::format($l[$key]),
                    ]);
                }
            }
        }

        $this->table([
            __('my-gallery::gallery.check.type'),
            __('my-gallery::gallery.check.package'),
            'PHP',
            'Livewire',
            'media-library',
            __('my-gallery::gallery.check.effective'),
        ], $rows);

        foreach ($warnings as $warning) {
            $this->warn($warning);
        }

        $this->line(__('my-gallery::gallery.check.queue', ['driver' => config('queue.default')]));
        $this->line(__('my-gallery::gallery.check.media.disk', ['disk' => config('media-library.disk_name')]));
        $this->line(__('my-gallery::gallery.check.default.disk', ['disk' => config('filesystems.default')]));

        $ffmpeg = false;
        try {
            $ffmpeg = Process::run('ffmpeg -version')->successful();
        } catch (\Throwable) {
        }
        $this->line($ffmpeg
            ? __('my-gallery::gallery.check.ffmpeg.available')
            : __('my-gallery::gallery.check.ffmpeg.missing'));

        return self::SUCCESS;
    }
}
