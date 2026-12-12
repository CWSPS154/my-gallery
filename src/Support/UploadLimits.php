<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Support;

class UploadLimits
{
    /** Stand-in for "no limit". */
    public const UNLIMITED = PHP_INT_MAX;

    /** Livewire's own default when no rule is configured. */
    private const LIVEWIRE_DEFAULT_KB = 12288;

    /** @var array<string, string>|null */
    private static ?array $fakeIni = null;

    /** Test seam: override PHP ini values (pass null to restore). */
    public static function fakePhpIni(?array $values): void
    {
        self::$fakeIni = $values;
    }

    /**
     * @return array{package:int,php:int,livewire:int,medialibrary:int,effective:int} sizes in KB
     */
    public static function for(string $type): array
    {
        $package = (int) config("my-gallery.uploads.{$type}_max_file_size_kb");
        $php = self::phpLimit();
        $livewire = self::livewireLimit();
        $medialibrary = self::mediaLibraryLimit();

        return [
            'package' => $package,
            'php' => $php,
            'livewire' => $livewire,
            'medialibrary' => $medialibrary,
            'effective' => min($package, $php, $livewire, $medialibrary),
        ];
    }

    /** @return array<string> */
    public static function types(string $type): array
    {
        return array_values((array) config("my-gallery.uploads.{$type}_types", []));
    }

    public static function parseIniToKb(string|int|false|null $value): int
    {
        if ($value === false || $value === null || trim((string) $value) === '') {
            return self::UNLIMITED;
        }

        $value = strtolower(trim((string) $value));
        $number = (float) $value;
        $kb = match (substr($value, -1)) {
            'g' => $number * 1024 * 1024,
            'm' => $number * 1024,
            'k' => $number,
            default => $number / 1024,
        };

        return $kb <= 0 ? self::UNLIMITED : (int) floor($kb);
    }

    public static function format(int $kb): string
    {
        if ($kb >= self::UNLIMITED) {
            return __('my-gallery::gallery.unlimited');
        }

        $trim = fn (float $n): string => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');

        return match (true) {
            $kb >= 1024 * 1024 => $trim($kb / 1024 / 1024).' GB',
            $kb >= 1024 => $trim($kb / 1024).' MB',
            default => $kb.' KB',
        };
    }

    private static function phpLimit(): int
    {
        return min(
            self::parseIniToKb(self::ini('post_max_size')),
            self::parseIniToKb(self::ini('upload_max_filesize')),
        );
    }

    private static function ini(string $key): string|false
    {
        return self::$fakeIni !== null ? (self::$fakeIni[$key] ?? false) : ini_get($key);
    }

    private static function livewireLimit(): int
    {
        $rules = config('livewire.temporary_file_upload.rules');

        if ($rules === null) {
            return self::LIVEWIRE_DEFAULT_KB;
        }

        $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;

        foreach ($rules as $rule) {
            if (is_string($rule) && preg_match('/^max:(\d+)$/', $rule, $m)) {
                return (int) $m[1];
            }
        }

        // Assumption: only a plain `max:<kb>` string rule is understood. Rule objects or any other way of
        // expressing a maximum cannot be read here, so Livewire is reported as having no cap.
        return self::UNLIMITED;
    }

    private static function mediaLibraryLimit(): int
    {
        $bytes = config('media-library.max_file_size');

        return $bytes ? (int) floor($bytes / 1024) : self::UNLIMITED;
    }
}
