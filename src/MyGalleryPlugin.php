<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;

class MyGalleryPlugin implements Plugin
{
    public function getId(): string
    {
        return MyGalleryServiceProvider::$name;
    }

    public function register(Panel $panel): void
    {
        $panel->discoverResources(
            in: __DIR__.'/Filament/Resources',
            for: 'CWSPS154\\MyGallery\\Filament\\Resources'
        );
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Raw gallery abilities, evaluated lazily at check time by GalleryResource.
     *
     * @var array<string, array{ability: bool|Closure|string, arguments: mixed}>
     */
    protected array $galleryAbilities = [];

    protected function setGalleryAbility(string $key, bool|Closure|string $ability, mixed $arguments): static
    {
        $this->galleryAbilities[$key] = ['ability' => $ability, 'arguments' => $arguments];

        return $this;
    }

    public function getGalleryAbilityArguments(string $key): mixed
    {
        return $this->galleryAbilities[$key]['arguments'] ?? null;
    }

    public function canViewAny(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setGalleryAbility('viewAny', $ability, $arguments);
    }

    public function getCanViewAny(): bool|Closure|string
    {
        return $this->galleryAbilities['viewAny']['ability'] ?? true;
    }

    public function canCreate(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setGalleryAbility('create', $ability, $arguments);
    }

    public function getCanCreate(): bool|Closure|string
    {
        return $this->galleryAbilities['create']['ability'] ?? true;
    }

    public function canEdit(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setGalleryAbility('edit', $ability, $arguments);
    }

    public function getCanEdit(): bool|Closure|string
    {
        return $this->galleryAbilities['edit']['ability'] ?? true;
    }

    public function canDelete(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setGalleryAbility('delete', $ability, $arguments);
    }

    public function getCanDelete(): bool|Closure|string
    {
        return $this->galleryAbilities['delete']['ability'] ?? true;
    }

    public function canDownload(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setGalleryAbility('download', $ability, $arguments);
    }

    public function getCanDownload(): bool|Closure|string
    {
        return $this->galleryAbilities['download']['ability'] ?? true;
    }

    /**
     * Raw album abilities, evaluated lazily at check time by AlbumResource.
     *
     * @var array<string, array{ability: bool|Closure|string, arguments: mixed}>
     */
    protected array $albumAbilities = [];

    protected function setAlbumAbility(string $key, bool|Closure|string $ability, mixed $arguments): static
    {
        $this->albumAbilities[$key] = ['ability' => $ability, 'arguments' => $arguments];

        return $this;
    }

    public function getAlbumAbilityArguments(string $key): mixed
    {
        return $this->albumAbilities[$key]['arguments'] ?? null;
    }

    public function canViewAnyAlbums(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setAlbumAbility('viewAny', $ability, $arguments);
    }

    public function getCanViewAnyAlbums(): bool|Closure|string
    {
        return $this->albumAbilities['viewAny']['ability'] ?? true;
    }

    public function canCreateAlbums(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setAlbumAbility('create', $ability, $arguments);
    }

    public function getCanCreateAlbums(): bool|Closure|string
    {
        return $this->albumAbilities['create']['ability'] ?? true;
    }

    public function canEditAlbums(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setAlbumAbility('edit', $ability, $arguments);
    }

    public function getCanEditAlbums(): bool|Closure|string
    {
        return $this->albumAbilities['edit']['ability'] ?? true;
    }

    public function canDeleteAlbums(bool|Closure|string $ability = true, $arguments = null): static
    {
        return $this->setAlbumAbility('delete', $ability, $arguments);
    }

    public function getCanDeleteAlbums(): bool|Closure|string
    {
        return $this->albumAbilities['delete']['ability'] ?? true;
    }
}
