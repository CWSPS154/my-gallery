<?php

use CWSPS154\MyGallery\Tests\TestCase;
use Filament\Facades\Filament;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;

uses(TestCase::class)->in(__DIR__);

function actingAsAdmin(): User
{
    $user = User::create([
        'name' => 'Admin',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]);

    actingAs($user);
    Filament::setCurrentPanel('admin');

    return $user;
}

function enablePublicRoutes(string $path = 'photos', array $config = []): void
{
    config(['my-gallery.public.path' => $path] + collect($config)->mapWithKeys(fn ($v, $k) => ['my-gallery.public.'.$k => $v])->all());
    \CWSPS154\MyGallery\Support\Routes::registerPublic();
}

function enableApi(array $config = []): void
{
    config(['my-gallery.api.enabled' => true] + collect($config)->mapWithKeys(fn ($v, $k) => ['my-gallery.api.'.$k => $v])->all());
    \CWSPS154\MyGallery\Support\Routes::registerApi();
}
