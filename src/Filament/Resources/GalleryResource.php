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
use CWSPS154\MyGallery\Filament\Resources\GalleryResource\RelationManagers\MediaRelationManager;
use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\MyGallery\MyGalleryPlugin;
use CWSPS154\MyGallery\Support\AbilityResolver;
use CWSPS154\MyGallery\Support\YouTube;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                UploadFields::galleryFiles(),
                                Repeater::make('youtubeVideos')
                                    ->label(__('my-gallery::gallery.youtube.links'))
                                    ->relationship('youtubeVideos')
                                    ->schema([
                                        Forms\Components\TextInput::make('url')
                                            ->label(__('my-gallery::gallery.links'))
                                            ->url()
                                            ->maxLength(255)
                                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                                if (filled($value) && ! YouTube::isValid((string) $value)) {
                                                    $fail(__('my-gallery::gallery.invalid.youtube.link'));
                                                }
                                            }),
                                    ])->defaultItems(0)
                                    ->maxItems(config('my-gallery.uploads.youtube_max_links')),
                            ])->visible(function (Get $get) {
                                if ($get('external')) {
                                    return false;
                                }

                                return true;
                            }),
                        Section::make()
                            ->schema([
                                Forms\Components\TextInput::make('url')
                                    ->label(__('my-gallery::gallery.url'))
                                    ->url()
                                    ->required()
                                    ->maxLength(255),
                            ])->visible(function (Get $get) {
                                if ($get('external')) {
                                    return true;
                                }

                                return false;
                            }),
                    ])->columnSpan(['lg' => 2]),
                Group::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                Forms\Components\Toggle::make('external')
                                    ->label(__('my-gallery::gallery.external.link'))
                                    ->helperText(__('my-gallery::gallery.external.link.helper.text'))
                                    ->live()
                                    ->default(false),
                                Forms\Components\TextInput::make('title')
                                    ->label(__('my-gallery::gallery.title'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\DatePicker::make('date')
                                    ->label(__('my-gallery::gallery.date'))
                                    ->native(false)
                                    ->placeholder('DD/MM/YY')
                                    ->displayFormat('d/m/Y')
                                    ->weekStartsOnSunday()
                                    ->closeOnDateSelection()
                                    ->default(now())
                                    ->required(),
                                Forms\Components\TextInput::make('slug')
                                    ->label(__('my-gallery::gallery.slug'))
                                    ->helperText(__('my-gallery::gallery.slug.helper.text'))
                                    ->maxLength(255)
                                    ->required(fn (string $operation): bool => $operation === 'edit')
                                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                    ->validationMessages(['regex' => __('my-gallery::gallery.slug.invalid')])
                                    ->unique('galleries', 'slug', ignoreRecord: true),
                                Forms\Components\Select::make('album_id')
                                    ->label(__('my-gallery::gallery.album'))
                                    ->relationship('album', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->label(__('my-gallery::albums.name'))
                                            ->required()
                                            ->maxLength(255),
                                    ]),
                                Forms\Components\Textarea::make('description')
                                    ->label(__('my-gallery::gallery.description')),
                                Forms\Components\Select::make('status')
                                    ->label(__('my-gallery::gallery.status'))
                                    ->options(collect(PublishStatus::cases())->mapWithKeys(fn (PublishStatus $s) => [$s->value => $s->label()]))
                                    ->default(PublishStatus::Draft->value)
                                    ->required()
                                    ->native(false),
                                Forms\Components\DateTimePicker::make('published_at')
                                    ->label(__('my-gallery::gallery.published_at'))
                                    ->helperText(__('my-gallery::gallery.published_at.helper.text'))
                                    ->native(false),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label(__('my-gallery::gallery.featured'))
                                    ->live()
                                    ->default(false),
                                Forms\Components\TextInput::make('featured_order')
                                    ->label(__('my-gallery::gallery.featured_order'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->visible(fn (Get $get): bool => (bool) $get('is_featured')),
                                Forms\Components\Toggle::make('watermark')
                                    ->label(__('my-gallery::gallery.watermark'))
                                    ->default(fn (): bool => (bool) config('my-gallery.watermark.default', false)),
                                Forms\Components\Toggle::make('allow_download')
                                    ->label(__('my-gallery::gallery.allow_download'))
                                    ->default(fn (): bool => (bool) config('my-gallery.downloads.default', false)),
                                UploadFields::cover(),
                                Flex::make([
                                    Forms\Components\Toggle::make('show_date_in_title')
                                        ->label(__('my-gallery::gallery.date.show'))
                                        ->live()
                                        ->afterStateUpdated(function (Get $get, $state, Set $set) {
                                            if (! $get('show_date_in_title')) {
                                                $set('title_invert', false);
                                            }
                                        })
                                        ->default(true),
                                    Forms\Components\Toggle::make('title_invert')
                                        ->label(__('my-gallery::gallery.title.invert'))
                                        ->helperText(__('my-gallery::gallery.title.invert.helper.text'))
                                        ->live()
                                        ->afterStateUpdated(function (Get $get, $state, Set $set) {
                                            if ($get('title_invert')) {
                                                $set('show_date_in_title', true);
                                            }
                                        }),
                                ]),
                            ]),
                    ])->columnSpan(['lg' => 1]),
            ])->columns(3);
    }

    public static function getRelations(): array
    {
        return [
            MediaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => config('my-gallery.gallery-resource-pages.list')::route('/'),
            'create' => config('my-gallery.gallery-resource-pages.create')::route('/create'),
            'edit' => config('my-gallery.gallery-resource-pages.edit')::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('my-gallery::gallery.gallery');
    }

    public static function getBreadcrumb(): string
    {
        return __('my-gallery::gallery.gallery');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('my-gallery::gallery.group');
    }

    public static function getNavigationSort(): ?int
    {
        return 100;
    }

    /**
     * @param  string  $method  plugin getter, e.g. getCanViewAny
     */
    public static function checkAccess(string $method, ?Model $record = null): bool
    {
        $key = lcfirst(substr($method, strlen('getCan')));

        return AbilityResolver::allows(
            fn (MyGalleryPlugin $plugin) => [
                $plugin->$method(),
                $plugin->getGalleryAbilityArguments($key),
            ],
            $record,
            Gallery::class,
        );
    }

    public static function canViewAny(): bool
    {
        return self::checkAccess('getCanViewAny');
    }

    public static function canCreate(): bool
    {
        return self::checkAccess('getCanCreate');
    }

    public static function canEdit(Model $record): bool
    {
        return self::checkAccess('getCanEdit', $record);
    }

    public static function canDelete(Model $record): bool
    {
        return self::checkAccess('getCanDelete', $record);
    }

    public static function canDownload(?Model $record = null): bool
    {
        return self::checkAccess('getCanDownload', $record);
    }
}
