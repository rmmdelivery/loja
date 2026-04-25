<?php

namespace App\Jobs;

use App\Models\PlatformSetting;
use App\Services\ImageUploadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessResponsiveImageVariantsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly string $sourceDisk,
        private readonly string $sourcePath,
        private readonly string $targetDisk,
        private readonly ?string $modelClass = null,
        private readonly int|string|null $modelId = null,
        private readonly ?string $attribute = null,
        private readonly ?string $settingKey = null,
    ) {}

    public static function forModel(
        string $sourceDisk,
        string $sourcePath,
        string $targetDisk,
        string $modelClass,
        int|string $modelId,
        string $attribute = 'image_path'
    ): self {
        return new self($sourceDisk, $sourcePath, $targetDisk, $modelClass, $modelId, $attribute);
    }

    public static function forSetting(
        string $sourceDisk,
        string $sourcePath,
        string $targetDisk,
        string $settingKey
    ): self {
        return new self($sourceDisk, $sourcePath, $targetDisk, null, null, null, $settingKey);
    }

    public function handle(ImageUploadService $imageUploadService): void
    {
        $processedPath = $imageUploadService->processStagedUpload(
            $this->sourceDisk,
            $this->sourcePath,
            $this->targetDisk
        );

        if ($processedPath === null || $processedPath === '') {
            return;
        }

        if (! $this->applyProcessedPath($processedPath)) {
            $imageUploadService->deleteImageSet($this->targetDisk, $processedPath);
            $imageUploadService->deleteImageSet($this->sourceDisk, $this->sourcePath);

            return;
        }

        if ($processedPath !== $this->sourcePath) {
            $imageUploadService->deleteImageSet($this->sourceDisk, $this->sourcePath);
        }
    }

    private function applyProcessedPath(string $processedPath): bool
    {
        if ($this->settingKey !== null) {
            $currentPath = (string) PlatformSetting::getValue($this->settingKey, '');

            if ($currentPath !== $this->sourcePath) {
                return false;
            }

            PlatformSetting::setValue($this->settingKey, $processedPath);

            return true;
        }

        if ($this->modelClass === null || $this->modelId === null) {
            return false;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;
        $model = $modelClass::query()->find($this->modelId);

        if (! $model instanceof Model) {
            return false;
        }

        $attribute = $this->attribute ?? 'image_path';
        $currentPath = (string) ($model->getAttribute($attribute) ?? '');

        if ($currentPath !== $this->sourcePath) {
            return false;
        }

        $payload = [$attribute => $processedPath];

        if (
            $this->targetDisk === 'r2'
            && $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), 'image_url')
        ) {
            $payload['image_url'] = rtrim((string) config('filesystems.disks.r2.url', ''), '/') . '/' . ltrim($processedPath, '/');
        }

        $model->forceFill($payload);
        $model->saveQuietly();

        return true;
    }
}
