<?php

namespace CWSPS154\MyGallery\Tests\Support;

use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Opt-in (MY_GALLERY_TEST_FAKE_CONVERSIONS=1) stand-in for environments without GD WebP:
 * marks image conversions as generated the way a real run does, without writing files.
 * Non-queued conversions are marked on the same Media instance, queued ones on a fresh copy
 * (as the serialized PerformConversionsJob does), so tests see the same model state as in CI.
 */
class MarkingFileManipulator extends FileManipulator
{
    public function createDerivedFiles(
        Media $media,
        array $onlyConversionNames = [],
        bool $onlyMissing = false,
        bool $withResponsiveImages = false,
        bool $queueAll = false,
    ): void {
        if (! str_starts_with((string) $media->mime_type, 'image/')) {
            return; // videos need ffmpeg
        }

        $conversions = ConversionCollection::createForMedia($media)
            ->filter(fn (Conversion $c) => $onlyConversionNames === [] || in_array($c->getName(), $onlyConversionNames, true))
            ->filter(fn (Conversion $c) => $c->shouldBePerformedOn($media->collection_name));

        [$queued, $immediate] = $conversions->partition(fn (Conversion $c) => $queueAll || $c->shouldBeQueued());

        $immediate->each(fn (Conversion $c) => $media->markAsConversionGenerated($c->getName()));

        if ($queued->isNotEmpty() && $fresh = $media->fresh()) {
            $queued->each(fn (Conversion $c) => $fresh->markAsConversionGenerated($c->getName()));
        }
    }
}
