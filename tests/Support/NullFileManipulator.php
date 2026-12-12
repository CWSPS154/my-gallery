<?php

namespace CWSPS154\MyGallery\Tests\Support;

use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Used only when the PHP GD build has no WebP support (e.g. a minimal local Docker image),
 * so media is still stored but conversions are skipped. CI runs the real manipulator.
 */
class NullFileManipulator extends FileManipulator
{
    public function createDerivedFiles(
        Media $media,
        array $onlyConversionNames = [],
        bool $onlyMissing = false,
        bool $withResponsiveImages = false,
        bool $queueAll = false,
    ): void {
        //
    }
}
