<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Aspiration;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use Throwable;

class PrivateAttachmentStorage
{
    public static function store(Aspiration $aspiration, UploadedFile $file, string $type): Attachment
    {
        $disk = (string) config('aspirasi.upload.disk', 'private');
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $year = now()->timezone($timezone)->year;

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = "aspirasi/{$year}/{$aspiration->ticket_code}";
        $path = "{$directory}/{$filename}";

        $storedSize = (int) $file->getSize();

        if (in_array($mime, ['image/jpeg', 'image/png'], true) && extension_loaded('gd')) {
            try {
                $maxWidth = (int) config('aspirasi.upload.compress_image_width', 1600);
                $manager = ImageManager::usingDriver(GdDriver::class);
                $image = $manager->decodePath($file->getRealPath())->scaleDown(width: $maxWidth);

                $encoded = $mime === 'image/jpeg'
                    ? $image->encodeUsingMediaType('image/jpeg', quality: 82)
                    : $image->encodeUsingMediaType('image/png');

                $bytes = (string) $encoded;
                Storage::disk($disk)->put($path, $bytes);
                $storedSize = strlen($bytes);
            } catch (Throwable) {
                Storage::disk($disk)->putFileAs($directory, $file, $filename);
            }
        } else {
            Storage::disk($disk)->putFileAs($directory, $file, $filename);
        }

        return Attachment::query()->create([
            'aspiration_id' => $aspiration->id,
            'type' => $type,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $storedSize,
        ]);
    }
}
