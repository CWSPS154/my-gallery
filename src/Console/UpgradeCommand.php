<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Console;

use CWSPS154\MyGallery\Support\Routes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class UpgradeCommand extends Command
{
    protected $signature = 'my-gallery:upgrade {--skip-migrations : Do not publish or run the v2 migrations}';

    protected $description = 'Upgrade my-gallery from 1.x: publish the v2 migrations and choose a public gallery path';

    public function handle(): int
    {
        if (! $this->option('skip-migrations')) {
            $this->callSilently('vendor:publish', ['--tag' => 'my-gallery-migrations']);
            $this->info(__('my-gallery::gallery.console.published'));

            if ($this->confirm(__('my-gallery::gallery.console.run_migrations'), true)) {
                $this->call('migrate');
            }
        }

        self::askForPublicPath($this);

        return self::SUCCESS;
    }

    /**
     * Shared by my-gallery:install and my-gallery:upgrade so new and upgraded installs behave the same.
     */
    public static function askForPublicPath(Command $command): void
    {
        if (! $command->confirm(__('my-gallery::gallery.console.turn_on'), false)) {
            $command->line(__('my-gallery::gallery.console.stay_off'));

            return;
        }

        do {
            $path = trim((string) $command->ask(__('my-gallery::gallery.console.ask_path'), 'gallery'), '/ ');

            if (! preg_match('/^[A-Za-z0-9_\-]+(\/[A-Za-z0-9_\-]+)*$/', $path)) {
                $command->error(__('my-gallery::gallery.console.invalid_path', ['path' => $path]));
                $path = null;
            } elseif (Routes::collides($path)) {
                $command->error(__('my-gallery::gallery.console.path_taken', ['path' => $path]));
                $path = null;
            }
        } while ($path === null);

        self::writeEnv($command->getLaravel()->environmentFilePath(), 'MY_GALLERY_PATH', $path);
        $command->info(__('my-gallery::gallery.console.enabled', ['path' => $path]));
    }

    protected static function writeEnv(string $file, string $key, string $value): void
    {
        $contents = File::exists($file) ? File::get($file) : '';
        $line = "{$key}={$value}";

        if (preg_match("/^{$key}=.*$/m", $contents)) {
            $contents = preg_replace_callback("/^{$key}=.*$/m", fn () => $line, $contents);
        } else {
            $contents .= ($contents !== '' && ! str_ends_with($contents, "\n") ? "\n" : '').$line."\n";
        }

        File::put($file, $contents);
    }
}
