<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Filament\Forms;

use Closure;
use CWSPS154\MyGallery\Support\UploadLimits;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class UploadFields
{
    public static function galleryFiles(): SpatieMediaLibraryFileUpload
    {
        $image = UploadLimits::for('image');
        $video = UploadLimits::for('video');
        $videoTypes = UploadLimits::types('video');

        $largest = $videoTypes === [] ? $image['effective'] : max($image['effective'], $video['effective']);

        $helper = __('my-gallery::gallery.images.&.videos.helper.text').' '
            .__('my-gallery::gallery.max.size.image', ['size' => UploadLimits::format($image['effective'])]);
        if ($videoTypes !== []) {
            $helper .= ' '.__('my-gallery::gallery.max.size.video', ['size' => UploadLimits::format($video['effective'])]);
        }

        return SpatieMediaLibraryFileUpload::make('items.media')
            ->collection('gallery-collection')
            ->conversion('thumb')
            ->acceptedFileTypes([...UploadLimits::types('image'), ...$videoTypes])
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->panelLayout('grid')
            ->maxSize($largest)
            ->maxFiles(config('my-gallery.uploads.max_files'))
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($image, $video): void {
                if (! is_object($value) || ! method_exists($value, 'getMimeType')) {
                    return;
                }

                $mime = (string) $value->getMimeType();
                $sizeKb = $value->getSize() / 1024;

                if (in_array($mime, UploadLimits::types('video'), true)) {
                    if ($sizeKb > $video['effective']) {
                        $fail(__('my-gallery::gallery.file.too.large', ['size' => UploadLimits::format($video['effective'])]));
                    }

                    return;
                }

                if ($sizeKb > $image['effective']) {
                    $fail(__('my-gallery::gallery.file.too.large', ['size' => UploadLimits::format($image['effective'])]));

                    return;
                }

                $max = config('my-gallery.uploads.image_max_dimensions');
                if ($max && ($dims = @getimagesize($value->getRealPath())) && max($dims[0], $dims[1]) > $max) {
                    $fail(__('my-gallery::gallery.image.too.large.dimensions', ['px' => $max]));
                }
            })
            ->label(__('my-gallery::gallery.images.&.videos'))
            ->helperText($helper)
            ->columnSpanFull();
    }

    public static function cover(string $collection = 'cover-collection'): SpatieMediaLibraryFileUpload
    {
        $limit = UploadLimits::for('cover')['effective'];

        return SpatieMediaLibraryFileUpload::make('media')
            ->collection($collection)
            ->conversion('cover')
            ->acceptedFileTypes(UploadLimits::types('cover'))
            ->maxSize($limit)
            ->label(__('my-gallery::gallery.cover.image'))
            ->helperText(__('my-gallery::gallery.max.size.cover', ['size' => UploadLimits::format($limit)]))
            ->columnSpanFull();
    }
}
