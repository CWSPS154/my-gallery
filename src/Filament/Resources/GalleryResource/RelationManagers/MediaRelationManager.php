<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Filament\Resources\GalleryResource\RelationManagers;

use CWSPS154\MyGallery\Filament\Resources\GalleryResource;
use CWSPS154\MyGallery\Models\Gallery;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('my-gallery::gallery.photos');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return GalleryResource::canEdit($ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('caption')
                ->label(__('my-gallery::gallery.caption'))
                ->maxLength(255),
            Forms\Components\TextInput::make('alt')
                ->label(__('my-gallery::gallery.alt'))
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('collection_name', 'gallery-collection'))
            ->recordTitleAttribute('file_name')
            ->defaultSort('order_column')
            ->reorderable('order_column')
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail')
                    ->label(__('my-gallery::gallery.photo'))
                    ->state(fn (Media $record): string => $this->thumbnailUrl($record)),
                Tables\Columns\TextColumn::make('caption')
                    ->label(__('my-gallery::gallery.caption'))
                    ->state(fn (Media $record): ?string => $record->getCustomProperty('caption')),
                Tables\Columns\TextColumn::make('alt')
                    ->label(__('my-gallery::gallery.alt'))
                    ->state(fn (Media $record): ?string => $record->getCustomProperty('alt')),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('my-gallery::gallery.media.type'))
                    ->badge()
                    ->state(fn (Media $record): string => str_starts_with((string) $record->mime_type, 'video/')
                        ? __('my-gallery::gallery.media.video')
                        : __('my-gallery::gallery.media.image')),
            ])
            ->recordActions([
                Actions\EditAction::make()
                    ->mountUsing(fn (Schema $schema, Media $record) => $schema->fill([
                        'caption' => $record->getCustomProperty('caption'),
                        'alt' => $record->getCustomProperty('alt'),
                    ]))
                    ->using(function (Media $record, array $data): Media {
                        $record->setCustomProperty('caption', filled($data['caption'] ?? null) ? $data['caption'] : null);
                        $record->setCustomProperty('alt', filled($data['alt'] ?? null) ? $data['alt'] : null);
                        $record->save();

                        return $record;
                    }),
                Actions\DeleteAction::make(),
            ]);
    }

    protected function thumbnailUrl(Media $media): string
    {
        if (str_starts_with((string) $media->mime_type, 'video/')) {
            return $media->hasGeneratedConversion('video-poster')
                ? $media->getUrl('video-poster')
                : Gallery::placeholderUrl();
        }

        return $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
    }
}
