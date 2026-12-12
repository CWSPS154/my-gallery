<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages;

use CWSPS154\MyGallery\Models\Gallery;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Route;

class EditGallery extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            self::viewOnSiteAction(fn (): Gallery => $this->getRecord()),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Opens the public gallery page in a new tab; only when public pages are on and the gallery is public.
     */
    public static function viewOnSiteAction(\Closure $gallery): Actions\Action
    {
        return Actions\Action::make('viewOnSite')
            ->label(__('my-gallery::public.view_on_site'))
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->url(fn (): ?string => Route::has('my-gallery.show') ? route('my-gallery.show', $gallery()) : null, shouldOpenInNewTab: true)
            ->visible(fn (): bool => Route::has('my-gallery.show') && $gallery()->isPublic());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public static function getResource(): string
    {
        return static::$resource = config('my-gallery.gallery-resource');
    }
}
