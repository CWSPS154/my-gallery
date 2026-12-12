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
