<?php

namespace CWSPS154\MyGallery\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use CWSPS154\MyGallery\MyGalleryServiceProvider;
use CWSPS154\MyGallery\Tests\Support\MarkingFileManipulator;
use CWSPS154\MyGallery\Tests\Support\NullFileManipulator;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Workbench\App\Providers\TestPanelProvider;

class TestCase extends Orchestra
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        // A crashed optimize run must never leave a stale cache that breaks every later test.
        $cache = __DIR__.'/../vendor/orchestra/testbench-core/laravel/bootstrap/cache';

        foreach (array_merge(glob($cache.'/config.php') ?: [], glob($cache.'/routes-*.php') ?: []) as $file) {
            @unlink($file);
        }

        parent::setUp();
    }

    protected function getPackageProviders($app)
    {
        $providers = [
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            MediaLibraryServiceProvider::class,
            MyGalleryServiceProvider::class,
            TestPanelProvider::class,
        ];

        sort($providers);

        return $providers;
    }

    public function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('queue.default', 'sync');

        if (getenv('MY_GALLERY_TEST_FAKE_CONVERSIONS')) {
            // Emulate an environment where conversions run (CI) without needing GD WebP locally.
            $app->bind(FileManipulator::class, MarkingFileManipulator::class);
        } elseif (! function_exists('imagewebp') && ! extension_loaded('imagick')) {
            $app->bind(FileManipulator::class, NullFileManipulator::class);
        }
    }

    protected function defineDatabaseMigrations(): void
    {
        // Testbench's loadMigrationsFrom() ignores *.php.stub files, so run them directly.
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $stubs = [
            __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub',
            __DIR__.'/../database/migrations/create_galleries_table.php.stub',
            __DIR__.'/../database/migrations/create_you_tube_links_table.php.stub',
            __DIR__.'/../database/migrations/create_albums_table.php.stub',
            __DIR__.'/../database/migrations/upgrade_galleries_table_for_v2.php.stub',
            __DIR__.'/../database/migrations/create_gallery_views_table.php.stub',
        ];

        foreach ($stubs as $stub) {
            (require $stub)->up();
        }
    }
}
