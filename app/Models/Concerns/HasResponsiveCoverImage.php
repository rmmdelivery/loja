<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasResponsiveCoverImage
{
    private ?array $responsiveCoverCache = null;

    protected function resolveResponsiveCoverData(?string $imagePath, ?string $imageUrl, string $fallbackUrl, ?callable $legacyResolver = null): array
    {
        if ($this->responsiveCoverCache !== null) {
            return $this->responsiveCoverCache;
        }

        $path = ltrim((string) ($imagePath ?? ''), '/');

        if ($path !== '' && $this->shouldUseR2Path($path)) {
            $src = $this->r2PublicUrl($path);
            $srcset = $this->buildR2Srcset($path);

            return $this->responsiveCoverCache = [
                'src' => $src,
                'srcset' => $srcset,
            ];
        }

        if ($path !== '' && $legacyResolver !== null && Storage::disk('public')->exists($path)) {
            return $this->responsiveCoverCache = [
                'src' => (string) $legacyResolver($path),
                'srcset' => '',
            ];
        }

        $normalizedUrl = trim((string) ($imageUrl ?? ''));
        if ($normalizedUrl !== '') {
            if (str_starts_with(strtolower($normalizedUrl), 'www.')) {
                $normalizedUrl = 'https://' . $normalizedUrl;
            }

            return $this->responsiveCoverCache = [
                'src' => $normalizedUrl,
                'srcset' => '',
            ];
        }

        return $this->responsiveCoverCache = [
            'src' => $fallbackUrl,
            'srcset' => '',
        ];
    }

    protected function buildR2Srcset(string $basePath): string
    {
        $extension = strtolower(pathinfo($basePath, PATHINFO_EXTENSION));
        if ($extension !== 'webp') {
            return '';
        }

        $variants = [];

        foreach ([400, 800, 1200] as $width) {
            $variantPath = $this->r2VariantPath($basePath, $width);
            $variants[] = $this->r2PublicUrl($variantPath) . ' ' . $width . 'w';
        }

        return implode(', ', $variants);
    }

    protected function shouldUseR2Path(string $path): bool
    {
        if (
            trim((string) config('filesystems.disks.r2.url', '')) === ''
            && trim((string) config('filesystems.disks.r2.endpoint', '')) === ''
        ) {
            return false;
        }

        return ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://');
    }

    protected function r2PublicUrl(string $path): string
    {
        $configuredBaseUrl = trim((string) config('filesystems.disks.r2.url', ''));
        if ($configuredBaseUrl !== '') {
            return rtrim($configuredBaseUrl, '/') . '/' . ltrim($path, '/');
        }

        $endpoint = trim((string) config('filesystems.disks.r2.endpoint', ''));
        $bucket = trim((string) config('filesystems.disks.r2.bucket', ''));
        if ($endpoint !== '' && $bucket !== '') {
            return rtrim($endpoint, '/') . '/' . $bucket . '/' . ltrim($path, '/');
        }

        return $path;
    }

    protected function r2VariantPath(string $basePath, int $width): string
    {
        if ($width === 800) {
            return $basePath;
        }

        $extension = pathinfo($basePath, PATHINFO_EXTENSION);
        $withoutExtension = substr($basePath, 0, -1 * (strlen($extension) + 1));

        return sprintf('%s-%d.%s', $withoutExtension, $width, $extension);
    }
}
