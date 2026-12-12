<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\MyGallery\Filament\Resources;

use BackedEnum;
use Closure;
use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Filament\Forms\UploadFields;
use CWSPS154\MyGallery\Models\Album;
use CWSPS154\MyGallery\MyGalleryServiceProvider;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AlbumResource extends Resource
{
    protected static ?string $model = Album::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->label(__('my-gallery::albums.name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->label(__('my-gallery::albums.slug'))
                    ->helperText(__('my-gallery::albums.slug.helper.text'))
                    ->maxLength(255)
                    ->required(fn (string $operation): bool => $operation === 'edit')
                    ->alphaDash()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (filled($value) && $value !== strtolower((string) $value)) {
                            $fail(__('validation.lowercase', ['attribute' => $attribute]));
                        }
                    })
                    ->unique('albums', 'slug', ignoreRecord: true),
                Forms\Components\Textarea::make('description')
                    ->label(__('my-gallery::albums.description'))
                    ->columnSpanFull(),
                Forms\Components\Select::make('status')
                    ->label(__('my-gallery::albums.status'))
                    ->options(collect(PublishStatus::cases())->mapWithKeys(fn (PublishStatus $s) => [$s->value => $s->label()]))
                    ->default(PublishStatus::Draft->value)
                    ->required()
                    ->native(false),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label(__('my-gallery::albums.published_at'))
                    ->helperText(__('my-gallery::albums.published_at.helper.text'))
                    ->native(false),
                Forms\Components\TextInput::make('sort_order')
                    ->label(__('my-gallery::albums.sort_order'))
                    ->numeric()
                    ->integer()
                    ->default(0)
                    ->required(),
                UploadFields::cover(Album::COVER_COLLECTION)
                    ->label(__('my-gallery::albums.cover')),
            ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('galleries'))
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('my-gallery::albums.name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('my-gallery::albums.status'))
                    ->badge()
                    ->formatStateUsing(fn (PublishStatus|string|null $state): string => $state instanceof PublishStatus ? $state->label() : (string) $state)
                    ->color(fn (PublishStatus|string|null $state): string => ($state instanceof PublishStatus ? $state : PublishStatus::tryFrom((string) $state)) === PublishStatus::Published ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('published_at')
                    ->label(__('my-gallery::albums.published_at'))
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(__('my-gallery::albums.sort_order'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('galleries_count')
                    ->label(__('my-gallery::albums.galleries_count'))
                    ->sortable(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => config('my-gallery.album-resource-pages.list')::route('/'),
            'create' => config('my-gallery.album-resource-pages.create')::route('/create'),
            'edit' => config('my-gallery.album-resource-pages.edit')::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('my-gallery::albums.albums');
    }

    public static function getBreadcrumb(): string
    {
        return __('my-gallery::albums.albums');
    }

    public static function getModelLabel(): string
    {
        return __('my-gallery::albums.album');
    }

    public static function getPluralModelLabel(): string
    {
        return __('my-gallery::albums.albums');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('my-gallery::gallery.group');
    }

    public static function getNavigationSort(): ?int
    {
        return 110;
    }

    /**
     * Evaluate the plugin's raw ability lazily; fail closed on anything but an explicit grant.
     */
    public static function checkAccess(string $key, ?Model $record = null): bool
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel?->hasPlugin(MyGalleryServiceProvider::$name)) {
            return false;
        }

        $plugin = $panel->getPlugin(MyGalleryServiceProvider::$name);
        $ability = $plugin->{'getCan'.ucfirst($key).'Albums'}();

        if (is_bool($ability)) {
            return $ability;
        }

        if ($ability instanceof Closure) {
            return app()->call($ability, ['record' => $record]) === true;
        }

        $arguments = $plugin->getAlbumAbilityArguments($key) ?? $record ?? Album::class;

        return Gate::allows($ability, $arguments);
    }

    public static function canViewAny(): bool
    {
        return self::checkAccess('viewAny');
    }

    public static function canCreate(): bool
    {
        return self::checkAccess('create');
    }

    public static function canEdit(Model $record): bool
    {
        return self::checkAccess('edit', $record);
    }

    public static function canDelete(Model $record): bool
    {
        return self::checkAccess('delete', $record);
    }
}
