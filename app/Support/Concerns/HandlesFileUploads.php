<?php

namespace App\Support\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

trait HandlesFileUploads
{
    /**
     * @return array<string, mixed>
     */
    protected function uploadFile(
        UploadedFile $file,
        string $directory,
        ?string $disk = null,
        ?string $fileName = null
    ): array {
        $disk ??= config('filesystems.default', 'local');
        $directory = trim($directory, '/');
        $extension = $file->getClientOriginalExtension();
        $storedFileName = $this->buildUploadFileName($fileName, $extension);

        $path = $file->storeAs($directory, $storedFileName, $disk);

        if ($path === false) {
            throw new RuntimeException('File upload failed.');
        }

        return [
            'disk' => $disk,
            'directory' => $directory,
            'path' => $path,
            'file_name' => basename($path),
            'original_name' => $file->getClientOriginalName(),
            'extension' => $file->extension(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'url' => $this->resolveFileUrl($disk, $path),
        ];
    }

    protected function deleteFile(?string $path, ?string $disk = null): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $disk ??= config('filesystems.default', 'local');

        return Storage::disk($disk)->delete($path);
    }

    protected function buildUploadFileName(?string $fileName, ?string $extension = null): string
    {
        if ($fileName === null || trim($fileName) === '') {
            $fileName = (string) Str::uuid();
        }

        $fileName = Str::slug(pathinfo($fileName, PATHINFO_FILENAME), '-');
        $fileName = $fileName !== '' ? $fileName : (string) Str::uuid();
        $extension = $extension !== null ? trim($extension, '.') : '';

        return $extension !== '' ? $fileName.'.'.$extension : $fileName;
    }

    protected function resolveFileUrl(string $disk, string $path): ?string
    {
        try {
            return Storage::disk($disk)->url($path);
        } catch (Throwable) {
            return null;
        }
    }
}
