<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\EncodedImage;
use Intervention\Image\Laravel\Facades\Image;

define('ALLOWED_IMAGE_TYPES', array_flip(['jpeg', 'png', 'webp', 'jpg', 'jfif', 'pjpeg', 'pjp'])); // Need to handle gif, svg in future

class FileUploadService
{
    /**
     * Upload root, resolved PER CALL.
     *
     * Was `define('ROOT_PATH', 'uploads/'.date('Y/m/d').'/')` - evaluated once
     * when the file was first autoloaded. In a long-running queue worker or
     * Octane process that freezes the date for the lifetime of the process, so
     * every upload keeps landing in the day the worker booted.
     */
    protected static function rootPath(): string
    {
        return 'uploads/'.date('Y/m/d').'/';
    }

    /**
     * Target disk, resolved PER CALL.
     *
     * Was a define() reading config('filesystems.default') at load time.
     * AppServiceProvider overwrites that value from the database at boot, and
     * under tenancy the disk is re-rooted per tenant, so a constant captured
     * once cannot follow either.
     */
    protected static function disk(): string
    {
        return config('filesystems.default') ?: 'public';
    }

    public static function image($image, string $folder, int $height = 800, int $width = 600, array $existingFilePath = []): string
    {
        // Delete the old file if it exists
        if ($existingFilePath) {
            self::delete($existingFilePath);
        }

        // Validate the image
        if (! $image || ! str_starts_with($image->getMimeType(), 'image/') || ! isset(ALLOWED_IMAGE_TYPES[$image->getClientOriginalExtension()])) {
            return '';
        }

        // Prepare the image using Intervention Image
        $processedImage = Image::read($image)
            ->scale($width, $height)
            ->toWebp(80);

        return self::storeImage($processedImage, $folder);
    }

    public static function delete(array $filePath): void
    {
        $disk = data_get($filePath, 'disk');
        $file = data_get($filePath, 'file');

        if ($disk && $file) {
            if (Storage::disk($disk)->exists($file)) {
                Storage::disk($disk)->delete($file);
            } else {
                Log::warning("File not found for deletion: {$disk}/{$file}");
            }
        } else {
            Log::error('Invalid file path structure: ');
        }
    }

    public static function storeImage($processedImage, string $folder): string
    {
        if (! $processedImage instanceof EncodedImage) {
            return '';
        }
        // Build the file path and name
        $imagePath = self::rootPath().trim($folder, '/').'/images/';
        $imageName = time().'-'.uniqid().'.webp';
        $fullPath = $imagePath.$imageName;

        // Ensure the directory exists for local storage
        if (self::disk() === 'local' || self::disk() === 'public') {
            if (! Storage::disk(self::disk())->exists($imagePath)) {
                Storage::disk(self::disk())->makeDirectory($imagePath);
            }
        }

        // Store the processed image
        Storage::disk(self::disk())->put($fullPath, $processedImage);

        // Return the appropriate path based on the storage driver
        if (self::disk() === 'local' || self::disk() === 'public') {
            return $fullPath; // Relative path for local storage
        }

        return Storage::disk(self::disk())->url($fullPath); // Full URL for cloud storage (e.g., S3, R2)
    }

    public static function storageDetector($existingFilePath): array
    {
        if (str_contains($existingFilePath, 's3')) {
            $disk = 's3';
        } elseif (str_contains($existingFilePath, 'storage/')) {
            $disk = 'public';
        } else {
            $disk = 'local';
        }

        $relativePath = $existingFilePath;
        if ($disk !== 's3') {
            $relativePath = Storage::disk($disk)->url('/');
            $relativePath = str_replace($relativePath, '', $existingFilePath);
        }

        return ['disk' => $disk, 'file' => $relativePath];
    }

    public static function generateAvatar($name = 'No Name', $gender = 'other', $size = 400): string
    {
        switch (strtolower($gender)) {
            case 'male':
                $backgroundColor = '#CEF2EF';
                $textColor = '#349286';

                break;

            case 'female':
                $backgroundColor = '#FFE6F0';
                $textColor = '#D63384';
                break;

            default:
                $backgroundColor = '#E6F0FF';
                $textColor = '#007BFF';
                break;
        }

        // Generate initials
        $words = collect(explode(' ', trim($name)))
            ->filter() // Remove empty parts
            ->slice(-2); // Take last two words

        $initials = $words->map(function ($part) {
            return mb_substr($part, 0, 1);
        })->join('');

        $initials = mb_strtoupper($initials);

        $avatar = Image::create($size, $size)->fill($backgroundColor);

        // Font size calculation (adjust as needed)
        $fontSize = intval($size * 0.45);

        $avatar = $avatar->text($initials, $size / 2, $size / 2, function ($font) use ($fontSize, $textColor) {
            $font->file(app_path('Services/Avatar/fonts/arial_unicode_ms.otf')); // Universal font
            $font->size($fontSize);
            $font->color($textColor);
            $font->align('center');
            $font->valign('center');
        })->toWebp(80);

        return self::storeImage($avatar, 'avatar');
    }

    public static function file($file, string $folder, $existingFilePath = null): string
    {
        if (! $file || $file->getSize() === 0) {
            return '';
        }

        // Delete the old file if it exists
        if ($existingFilePath) {
            self::delete($existingFilePath);
        }

        $filePath = self::rootPath().$folder.'/';
        $fileName = time().'-'.uniqid().'.'.$file->getClientOriginalExtension();

        Storage::disk(self::disk())->putFileAs($filePath, $file, $fileName);

        if (self::disk() === 'local' || self::disk() === 'public') {
            return $filePath.$fileName; // Relative path for local storage
        }

        return Storage::disk(self::disk())->url($filePath.$fileName);
    }
}
