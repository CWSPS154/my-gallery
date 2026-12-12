<?php

use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** The install command publishes migrations into the skeleton app; remove them so later runs stay clean. */
function publishedMigrations(): array
{
    return glob(database_path('migrations/*.php')) ?: [];
}

function stub(string $name): object
{
    return require __DIR__.'/../../database/migrations/'.$name.'.php.stub';
}

it('upgrades v1 rows: slug, published, downloads off, nothing public without a path', function () {
    Schema::dropIfExists('gallery_views');
    Schema::dropIfExists('you_tube_links');
    Schema::dropIfExists('galleries');
    Schema::dropIfExists('albums');
    stub('create_galleries_table')->up();

    foreach ([['Onam', '2024-08-01'], ['Onam', '2024-09-01']] as [$title, $date]) {
        DB::table('galleries')->insert(['title' => $title, 'date' => $date, 'created_at' => now(), 'updated_at' => now()]);
    }

    stub('create_albums_table')->up();
    stub('upgrade_galleries_table_for_v2')->up();
    stub('create_gallery_views_table')->up();

    expect(Gallery::orderBy('id')->pluck('slug')->all())->toBe(['onam', 'onam-2'])
        ->and(Gallery::pluck('status')->unique()->all())->toBe([PublishStatus::Published])
        ->and(Gallery::where('allow_download', true)->count())->toBe(0)
        ->and(Gallery::where('views_count', '!=', 0)->count())->toBe(0)
        ->and(Route::has('my-gallery.index'))->toBeFalse();
});

it('asks for a public path in my-gallery:upgrade and writes MY_GALLERY_PATH to .env', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "APP_NAME=Test\nMY_GALLERY_PATH=old\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');

    $this->artisan('my-gallery:upgrade', ['--skip-migrations' => true])
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'yes')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'photos')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("APP_NAME=Test\nMY_GALLERY_PATH=photos\n");

    File::deleteDirectory($dir);
});

it('appends MY_GALLERY_PATH when missing and re-asks while the path collides', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "APP_NAME=Test\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');
    Route::get('/taken/page', fn () => 'x');

    $this->artisan('my-gallery:upgrade', ['--skip-migrations' => true])
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'yes')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), '/taken/')
        ->expectsOutputToContain(__('my-gallery::gallery.console.path_taken', ['path' => 'taken']))
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'gallery')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("APP_NAME=Test\nMY_GALLERY_PATH=gallery\n");

    File::deleteDirectory($dir);
});

it('leaves .env alone when public pages are declined', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "APP_NAME=Test\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');

    $this->artisan('my-gallery:upgrade', ['--skip-migrations' => true])
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'no')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("APP_NAME=Test\n");

    File::deleteDirectory($dir);
});

it('rejects unsafe paths and writes replacement-looking paths literally', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "MY_GALLERY_PATH=old\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');

    $this->artisan('my-gallery:upgrade', ['--skip-migrations' => true])
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'yes')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'my photos')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'a#b')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), '$1\\x')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'photos/2024')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("MY_GALLERY_PATH=photos/2024\n");

    File::deleteDirectory($dir);
});

it('asks for the public path during my-gallery:install and writes MY_GALLERY_PATH', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "APP_NAME=Test\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');

    $before = publishedMigrations();
    $this->beforeApplicationDestroyed(fn () => File::delete(array_diff(publishedMigrations(), $before)));

    $this->artisan('my-gallery:install')
        ->expectsConfirmation('Would you like to run the migrations now?', 'no')
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'yes')
        ->expectsQuestion(__('my-gallery::gallery.console.ask_path'), 'pics')
        ->expectsConfirmation('Are you using cwsps154/users-roles-permissions in this project?', 'no')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("APP_NAME=Test\nMY_GALLERY_PATH=pics\n");

    File::deleteDirectory($dir);
});

it('writes nothing during my-gallery:install when public pages are declined', function () {
    $dir = sys_get_temp_dir().'/mg-env-'.uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir.'/.env', "APP_NAME=Test\n");
    $this->app->useEnvironmentPath($dir);
    $this->app->loadEnvironmentFrom('.env');

    $before = publishedMigrations();
    $this->beforeApplicationDestroyed(fn () => File::delete(array_diff(publishedMigrations(), $before)));

    $this->artisan('my-gallery:install')
        ->expectsConfirmation('Would you like to run the migrations now?', 'no')
        ->expectsConfirmation(__('my-gallery::gallery.console.turn_on'), 'no')
        ->expectsConfirmation('Are you using cwsps154/users-roles-permissions in this project?', 'no')
        ->assertSuccessful();

    expect(File::get($dir.'/.env'))->toBe("APP_NAME=Test\n");

    File::deleteDirectory($dir);
});
