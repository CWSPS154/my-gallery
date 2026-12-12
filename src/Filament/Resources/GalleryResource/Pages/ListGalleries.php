<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\MyGallery\Filament\Resources\GalleryResource\Pages;

use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\Models\Album;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class ListGalleries extends ListRecords
{
    protected string $view = 'my-gallery::filament.pages.list-galleries';

    public int|string $itemsPerPage = 20;

    #[Url(as: 'album')]
    public string $albumFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'featured')]
    public bool $featuredFilter = false;

    #[Url(as: 'sort')]
    public string $sort = 'latest';

    public const SORTS = ['latest', 'oldest', 'popular', 'title'];

    public function updated(string $property): void
    {
        if (in_array($property, ['albumFilter', 'statusFilter', 'featuredFilter', 'sort'], true)) {
            $this->resetPage();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getViewData(): array
    {
        return [
            'galleries' => $this->getGalleries(),
            'albumOptions' => $this->getAlbumOptions(),
        ];
    }

    public function getGalleries(): LengthAwarePaginator
    {
        return Gallery::query()
            ->with(['album', 'media' => fn ($query) => $query->where('collection_name', 'cover-collection')])
            ->withCount(['media as files_count' => fn ($query) => $query->where('collection_name', 'gallery-collection')])
            ->search($this->tableSearch)
            ->when($this->albumFilter !== '', fn ($query) => $query->where('album_id', $this->albumFilter))
            ->publishState($this->statusFilter)
            ->when($this->featuredFilter, fn ($query) => $query->where('is_featured', true))
            ->sorted(in_array($this->sort, self::SORTS, true) ? $this->sort : 'latest')
            ->paginate($this->itemsPerPage);
    }

    public function getAlbumOptions(): array
    {
        return Album::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function getEditAction($record): Actions\EditAction
    {
        return Actions\EditAction::make()
            ->url($this->getResource()::getUrl('edit', [$record->id]))
            ->visible($this->getResource()::canEdit($record));
    }

    public function getViewOnSiteAction(Gallery $record): Actions\Action
    {
        return EditGallery::viewOnSiteAction(fn (): Gallery => $record)
            ->name('viewOnSite'.$record->getKey())
            ->iconButton();
    }

    public function getTitle(): string|Htmlable
    {
        return __('my-gallery::gallery.gallery');
    }

    public static function getResource(): string
    {
        return static::$resource = config('my-gallery.gallery-resource');
    }
}
