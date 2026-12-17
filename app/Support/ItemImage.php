<?php

namespace App\Support;

use Throwable;

class ItemImage
{
    private const MAX_DIMENSION = 1200;

    public const RESPONSIVE_DIMENSION = 640;

    private const MAX_PIXELS = 12000000;

    private const WEBP_QUALITY = 78;

    private const RESPONSIVE_WEBP_QUALITY = 74;

    public static function url(?string $filename): string
    {
        $filename = $filename ? basename($filename) : 'default.jpg';
        $original = 'img_item_upload/'.$filename;
        $optimized = 'img_item_upload/'.self::optimizedFilename($filename);
        $alternateOptimized = 'img_item_upload/'.self::optimizedFilename($filename, true);

        if (is_file(public_path($optimized)) && is_readable(public_path($optimized))) {
            return asset($optimized);
        }

        if (is_file(public_path($alternateOptimized)) && is_readable(public_path($alternateOptimized))) {
            return asset($alternateOptimized);
        }

        if (is_file(public_path($original))) {
            return asset($original);
        }

        return asset('img_item_upload/default.jpg');
    }

    public static function srcset(?string $filename): ?string
    {
        $filename = $filename ? basename($filename) : 'default.jpg';
        $paths = [
            'img_item_upload/'.basename($filename.'.'.self::RESPONSIVE_DIMENSION.'.optimized.webp'),
            'img_item_upload/'.self::optimizedFilename($filename),
            'img_item_upload/'.self::optimizedFilename($filename, true),
            'img_item_upload/'.$filename,
        ];
        $sources = [];

        foreach ($paths as $path) {
            $absolutePath = public_path($path);
            if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
                continue;
            }

            $imageInfo = @getimagesize($absolutePath);
            $width = (int) ($imageInfo[0] ?? 0);
            if ($width < 1 || isset($sources[$width])) {
                continue;
            }

            $sources[$width] = asset($path).' '.$width.'w';
        }

        ksort($sources, SORT_NUMERIC);

        return $sources ? implode(', ', $sources) : null;
    }

    public static function dimensions(?string $filename): array
    {
        $filename = $filename ? basename($filename) : 'default.jpg';
        $paths = [
            'img_item_upload/'.self::optimizedFilename($filename),
            'img_item_upload/'.self::optimizedFilename($filename, true),
            'img_item_upload/'.$filename,
        ];

        foreach ($paths as $path) {
            $absolutePath = public_path($path);
            if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
                continue;
            }

            $imageInfo = @getimagesize($absolutePath);
            if (is_array($imageInfo) && ! empty($imageInfo[0]) && ! empty($imageInfo[1])) {
                return [
                    'width' => (int) $imageInfo[0],
                    'height' => (int) $imageInfo[1],
                ];
            }
        }

        return ['width' => self::MAX_DIMENSION, 'height' => self::MAX_DIMENSION];
    }

    public static function optimizedFilename(string $filename, bool $alternate = false): string
    {
        return basename($filename).($alternate ? '.v2' : '').'.optimized.webp';
    }

    public static function optimizeFile(
        string $sourcePath,
        bool $force = false,
        ?int $maxDimension = null
    ): ?string
    {
        if (
            ! is_file($sourcePath)
            || ! function_exists('imagecreatefromstring')
            || ! function_exists('imagewebp')
        ) {
            return null;
        }

        $maxDimension ??= self::MAX_DIMENSION;
        $outputPath = $maxDimension === self::MAX_DIMENSION
            ? $sourcePath.'.optimized.webp'
            : $sourcePath.'.'.$maxDimension.'.optimized.webp';

        if ($maxDimension === self::MAX_DIMENSION) {
            $directoryEntries = @scandir(dirname($outputPath)) ?: [];
            if (
                ! is_readable($outputPath)
                && in_array(basename($outputPath), $directoryEntries, true)
            ) {
                $outputPath = $sourcePath.'.v2.optimized.webp';
            }
        }

        if (
            ! $force
            && is_file($outputPath)
            && is_readable($outputPath)
            && filemtime($outputPath) >= filemtime($sourcePath)
        ) {
            return $outputPath;
        }

        $info = @getimagesize($sourcePath);
        if (
            ! is_array($info)
            || empty($info[0])
            || empty($info[1])
            || ($info[0] * $info[1]) > self::MAX_PIXELS
        ) {
            return null;
        }

        $contents = @file_get_contents($sourcePath);
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        unset($contents);

        if ($source === false) {
            return null;
        }

        if (
            function_exists('exif_read_data')
            && ($info['mime'] ?? null) === 'image/jpeg'
        ) {
            $exif = @exif_read_data($sourcePath);
            $angle = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $background = imagecolorallocatealpha($source, 0, 0, 0, 127);
                $rotated = imagerotate($source, $angle, $background);

                if ($rotated !== false) {
                    imagedestroy($source);
                    $source = $rotated;
                    imagesavealpha($source, true);
                }
            }
        }

        imagealphablending($source, false);
        imagesavealpha($source, true);

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $destination = $source;
        $ownsDestination = false;

        try {
            if ($targetWidth !== $width || $targetHeight !== $height) {
                $destination = imagecreatetruecolor($targetWidth, $targetHeight);
                if ($destination === false) {
                    return null;
                }

                imagealphablending($destination, false);
                imagesavealpha($destination, true);
                $transparent = imagecolorallocatealpha($destination, 0, 0, 0, 127);
                imagefill($destination, 0, 0, $transparent);
                imagecopyresampled(
                    $destination,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $width,
                    $height
                );
                $ownsDestination = true;
            }

            $temporaryPath = tempnam(dirname($outputPath), '.item-image-');
            if ($temporaryPath === false) {
                return null;
            }

            $quality = $maxDimension === self::RESPONSIVE_DIMENSION
                ? self::RESPONSIVE_WEBP_QUALITY
                : self::WEBP_QUALITY;

            if (! @imagewebp($destination, $temporaryPath, $quality)) {
                @unlink($temporaryPath);

                return null;
            }

            if (filesize($temporaryPath) >= filesize($sourcePath)) {
                @unlink($temporaryPath);
                @unlink($outputPath);

                return null;
            }

            @chmod($temporaryPath, 0644);
            @unlink($outputPath);

            if (! @rename($temporaryPath, $outputPath)) {
                @unlink($temporaryPath);

                return null;
            }

            return $outputPath;
        } catch (Throwable) {
            return null;
        } finally {
            if ($ownsDestination) {
                imagedestroy($destination);
            }

            imagedestroy($source);
        }
    }
}
