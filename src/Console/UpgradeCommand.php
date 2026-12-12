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
            $this->info('Published the v2 migrations.');

            if ($this->confirm('Run the migrations now?', true)) {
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
        if (! $command->confirm('Turn on public gallery pages?', false)) {
            $command->line('Public pages stay off. Set MY_GALLERY_PATH in .env later to turn them on.');

            return;
        }

        do {
            $path = trim((string) $command->ask('Which URL path should the gallery use?', 'gallery'), '/ ');

            if ($path === '' || Routes::collides($path)) {
                $command->error("The path '{$path}' is empty or already used by another route. Choose another.");
                $path = null;
            }
        } while ($path === null);

        self::writeEnv($command->getLaravel()->environmentFilePath(), 'MY_GALLERY_PATH', $path);
        $command->info("Public gallery pages will be served at /{$path}.");
    }

    protected static function writeEnv(string $file, string $key, string $value): void
    {
        $contents = File::exists($file) ? File::get($file) : '';
        $line = "{$key}={$value}";

        if (preg_match("/^{$key}=.*$/m", $contents)) {
            $contents = preg_replace("/^{$key}=.*$/m", $line, $contents);
        } else {
            $contents .= ($contents !== '' && ! str_ends_with($contents, "\n") ? "\n" : '').$line."\n";
        }

        File::put($file, $contents);
    }
}
