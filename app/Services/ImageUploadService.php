<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    private const DEFAULT_SIZE = 800;
    private const TARGET_MAX_BYTES = 184320;
    private const VARIANTS = [
        400 => 92160,
        800 => self::TARGET_MAX_BYTES,
        1200 => 245760,
    ];

    public function storeOriginalUpload(
        UploadedFile $image,
        string $disk,
        string $directory,
        string $baseName
    ): string {
        $safeBase = $this->normalizeBaseName($baseName);
        $extension = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'bin');
        $directory = trim($directory, '/');
        $originalDirectory = $directory . '/originals';
        $fileName = sprintf('%s-%s.%s', $safeBase, Str::uuid(), $extension);

        return $image->storeAs($originalDirectory, $fileName, $disk);
    }

    public function processStagedUpload(string $sourceDisk, string $sourcePath, string $targetDisk): ?string
    {
        $stagedPath = ltrim($sourcePath, '/');
        if ($stagedPath === '' || ! Storage::disk($sourceDisk)->exists($stagedPath)) {
            return null;
        }

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            Log::warning('GD/WebP unavailable. Keeping staged image without responsive variants.', [
                'source_disk' => $sourceDisk,
                'source_path' => $stagedPath,
                'target_disk' => $targetDisk,
                'gd_loaded' => extension_loaded('gd'),
                'imagewebp_available' => function_exists('imagewebp'),
            ]);

            return $stagedPath;
        }

        $temporaryPath = $this->downloadToTemporaryPath($sourceDisk, $stagedPath);

        if ($temporaryPath === null) {
            return null;
        }

        try {
            return $this->storeResponsiveVariantsFromPath(
                $temporaryPath,
                $targetDisk,
                $this->processedDirectoryFromStagedPath($stagedPath),
                $this->processedBaseNameFromStagedPath($stagedPath)
            );
        } finally {
            @unlink($temporaryPath);
        }
    }

    public function deleteImageSet(string $disk, ?string $path): void
    {
        $normalizedPath = ltrim((string) ($path ?? ''), '/');
        if ($normalizedPath === '') {
            return;
        }

        $paths = [$normalizedPath];

        if (strtolower(pathinfo($normalizedPath, PATHINFO_EXTENSION)) === 'webp') {
            foreach ([400, 1200] as $width) {
                $paths[] = $this->variantPath($normalizedPath, $width);
            }
        }

        foreach (array_unique($paths) as $candidate) {
            if (Storage::disk($disk)->exists($candidate)) {
                Storage::disk($disk)->delete($candidate);
            }
        }
    }

    public function storeSquareWebp(
        UploadedFile $image,
        string $disk,
        string $directory,
        string $baseName,
        int $size = self::DEFAULT_SIZE,
        int $targetMaxBytes = self::TARGET_MAX_BYTES
    ): string {
        $safeBase = $this->normalizeBaseName($baseName);
        $directory = trim($directory, '/');

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            $fallbackExt = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'bin');
            $fallbackName = sprintf('%s-%s.%s', $safeBase, Str::uuid(), $fallbackExt);

            return $image->storeAs($directory, $fallbackName, $disk);
        }

        $sourcePath = $image->getRealPath();
        if ($sourcePath === false || $sourcePath === '') {
            $fallbackExt = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'bin');
            $fallbackName = sprintf('%s-%s.%s', $safeBase, Str::uuid(), $fallbackExt);

            return $image->storeAs($directory, $fallbackName, $disk);
        }

        $targetBaseName = sprintf('%s-%s', $safeBase, Str::uuid());

        return $this->storeResponsiveVariantsFromPath(
            $sourcePath,
            $disk,
            $directory,
            $targetBaseName,
            $size,
            $targetMaxBytes,
            fn() => $image->storeAs(
                $directory,
                sprintf('%s.%s', $targetBaseName, strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'bin')),
                $disk
            )
        );
    }

    private function storeResponsiveVariantsFromPath(
        string $sourcePath,
        string $disk,
        string $directory,
        string $baseFileName,
        int $size = self::DEFAULT_SIZE,
        int $targetMaxBytes = self::TARGET_MAX_BYTES,
        ?callable $fallback = null
    ): string {
        $directory = trim($directory, '/');

        $sourceInfo = @getimagesize($sourcePath);
        if (! is_array($sourceInfo) || ! isset($sourceInfo['mime'], $sourceInfo[0], $sourceInfo[1])) {
            return $fallback ? (string) $fallback() : '';
        }

        $mime = strtolower((string) $sourceInfo['mime']);
        $sourceWidth = (int) $sourceInfo[0];
        $sourceHeight = (int) $sourceInfo[1];

        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if ($source === false) {
            return $fallback ? (string) $fallback() : '';
        }

        $cropSize = min($sourceWidth, $sourceHeight);
        $srcX = (int) floor(($sourceWidth - $cropSize) / 2);
        $srcY = (int) floor(($sourceHeight - $cropSize) / 2);

        $canvas = $this->createTransparentCanvas($size, $size);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            $size,
            $size,
            $cropSize,
            $cropSize
        );

        $variants = $this->buildVariants($canvas, $size, $targetMaxBytes);

        imagedestroy($canvas);
        imagedestroy($source);

        if ($variants === []) {
            return $fallback ? (string) $fallback() : '';
        }

        $expectedVariants = array_keys(self::VARIANTS);
        $generatedVariants = array_map('intval', array_keys($variants));
        $missingVariants = array_values(array_diff($expectedVariants, $generatedVariants));

        if ($missingVariants !== []) {
            Log::warning('Image variants missing during processing.', [
                'disk' => $disk,
                'directory' => $directory,
                'base_file_name' => $baseFileName,
                'missing_variants' => $missingVariants,
            ]);

            return $fallback ? (string) $fallback() : '';
        }

        $path = $directory . '/' . $baseFileName . '.webp';
        $writtenPaths = [];

        foreach ($variants as $variantSize => $binary) {
            $variantPath = $variantSize === 800
                ? $path
                : sprintf('%s/%s-%d.webp', $directory, $baseFileName, $variantSize);

            $stored = Storage::disk($disk)->put($variantPath, $binary, [
                'visibility' => 'public',
                'ContentType' => 'image/webp',
                'CacheControl' => 'public, max-age=31536000, immutable',
            ]);

            if (! $stored) {
                foreach ($writtenPaths as $writtenPath) {
                    if (Storage::disk($disk)->exists($writtenPath)) {
                        Storage::disk($disk)->delete($writtenPath);
                    }
                }

                Log::warning('Image variant failed to persist to disk.', [
                    'disk' => $disk,
                    'directory' => $directory,
                    'base_file_name' => $baseFileName,
                    'variant_size' => $variantSize,
                ]);

                return $fallback ? (string) $fallback() : '';
            }

            $writtenPaths[] = $variantPath;
        }

        Log::info('Responsive image variants persisted.', [
            'disk' => $disk,
            'paths' => $writtenPaths,
        ]);

        return $path;
    }

    private function downloadToTemporaryPath(string $disk, string $path): ?string
    {
        $stream = Storage::disk($disk)->readStream($path);

        if (! is_resource($stream)) {
            return null;
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'loj-img-');

        if ($temporaryPath === false) {
            fclose($stream);

            return null;
        }

        $target = fopen($temporaryPath, 'wb');

        if (! is_resource($target)) {
            fclose($stream);
            @unlink($temporaryPath);

            return null;
        }

        stream_copy_to_stream($stream, $target);
        fclose($stream);
        fclose($target);

        return $temporaryPath;
    }

    private function processedDirectoryFromStagedPath(string $sourcePath): string
    {
        $stagedDirectory = trim((string) pathinfo($sourcePath, PATHINFO_DIRNAME), '/');

        if (str_ends_with($stagedDirectory, '/originals')) {
            return substr($stagedDirectory, 0, -10);
        }

        return $stagedDirectory;
    }

    private function processedBaseNameFromStagedPath(string $sourcePath): string
    {
        return pathinfo($sourcePath, PATHINFO_FILENAME);
    }

    private function normalizeBaseName(string $baseName): string
    {
        $safeBase = Str::slug($baseName);

        return $safeBase !== '' ? $safeBase : 'image';
    }

    private function variantPath(string $basePath, int $width): string
    {
        $extension = pathinfo($basePath, PATHINFO_EXTENSION);
        $withoutExtension = substr($basePath, 0, -1 * (strlen($extension) + 1));

        return sprintf('%s-%d.%s', $withoutExtension, $width, $extension);
    }

    /**
     * @return array<int, string>
     */
    private function buildVariants(\GdImage $source, int $sourceSize, int $defaultTargetMaxBytes): array
    {
        $variants = [];

        foreach (self::VARIANTS as $variantSize => $targetMaxBytes) {
            $targetBytes = $variantSize === self::DEFAULT_SIZE ? $defaultTargetMaxBytes : $targetMaxBytes;
            $canvas = $source;

            if ($variantSize !== $sourceSize) {
                $canvas = $this->createTransparentCanvas($variantSize, $variantSize);
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $variantSize, $variantSize, $sourceSize, $sourceSize);
            }

            $binary = $this->encodeWebpWithinTarget($canvas, $targetBytes);

            if ($variantSize !== $sourceSize) {
                imagedestroy($canvas);
            }

            if ($binary === '') {
                continue;
            }

            $variants[$variantSize] = $binary;
        }

        return $variants;
    }

    private function encodeWebpWithinTarget(\GdImage $image, int $targetMaxBytes): string
    {
        $quality = 82;
        $binary = '';

        do {
            ob_start();
            imagewebp($image, null, $quality);
            $content = ob_get_clean();
            $binary = is_string($content) ? $content : '';

            if (strlen($binary) <= $targetMaxBytes || $quality <= 58) {
                break;
            }

            $quality -= 6;
        } while (true);

        return $binary;
    }

    private function createTransparentCanvas(int $width, int $height): \GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);

        return $canvas;
    }
}
