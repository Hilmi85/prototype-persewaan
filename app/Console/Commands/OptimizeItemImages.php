<?php

namespace App\Console\Commands;

use App\Support\ItemImage;
use Illuminate\Console\Command;

class OptimizeItemImages extends Command
{
    protected $signature = 'images:optimize {--force : Regenerate existing WebP derivatives}';

    protected $description = 'Create compressed WebP derivatives for uploaded catalog images';

    public function handle(): int
    {
        $directory = public_path('img_item_upload');
        if (! is_dir($directory)) {
            $this->error('Direktori gambar tidak ditemukan.');

            return self::FAILURE;
        }

        $optimized = 0;
        $skipped = 0;
        $failed = 0;
        $force = (bool) $this->option('force');

        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $sourcePath) {
            if (! is_file($sourcePath)) {
                continue;
            }

            if (str_ends_with(strtolower($sourcePath), '.optimized.webp')) {
                continue;
            }

            $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }

            $derivative = $sourcePath.'.optimized.webp';
            $smallDerivative = $sourcePath.'.'.ItemImage::RESPONSIVE_DIMENSION.'.optimized.webp';
            $mainDerivativeIsCurrent = collect([
                $derivative,
                $sourcePath.'.v2.optimized.webp',
            ])->contains(fn ($candidate) => is_file($candidate)
                && is_readable($candidate)
                && filemtime($candidate) >= filemtime($sourcePath));
            $smallDerivativeIsCurrent = is_file($smallDerivative)
                && is_readable($smallDerivative)
                && filemtime($smallDerivative) >= filemtime($sourcePath);
            $currentDerivativeExists = $mainDerivativeIsCurrent && $smallDerivativeIsCurrent;

            if (! $force && $currentDerivativeExists) {
                $skipped++;

                continue;
            }

            $smallResult = ItemImage::optimizeFile(
                $sourcePath,
                $force,
                ItemImage::RESPONSIVE_DIMENSION
            );
            $mainResult = ItemImage::optimizeFile($sourcePath, $force);
            if ($smallResult === null && $mainResult === null) {
                $failed++;

                continue;
            }

            $optimized++;
        }

        $this->info("Selesai: {$optimized} dioptimalkan, {$skipped} sudah terbaru, {$failed} dilewati.");

        return self::SUCCESS;
    }
}
