<?php

namespace Workbench\App\Providers;

use CWSPS154\MyGallery\MyGalleryPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->plugin(MyGalleryPlugin::make());
    }
}
