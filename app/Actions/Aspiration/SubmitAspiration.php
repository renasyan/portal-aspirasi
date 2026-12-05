<?php

declare(strict_types=1);

namespace App\Actions\Aspiration;

use App\Enums\AspirationStatus;
use App\Events\AspirationSubmitted;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\User;
use App\Support\TicketCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use Throwable;

class SubmitAspiration
{
    /**
     * @param  array{category_id: int, memo: string, location?: ?string}  $data
     */
    public function handle(User $user, array $data, ?UploadedFile $attachment = null): Aspiration
    {
        $aspiration = DB::transaction(function () use ($user, $data, $attachment): Aspiration {
            $now = now();
            $ticketCode = TicketCode::generate($now);

            $aspiration = Aspiration::query()->create([
                'ticket_code' => $ticketCode,
                'user_id' => $user->id,
                'category_id' => (int) $data['category_id'],
                'memo' => trim($data['memo']),
                'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
                'status' => AspirationStatus::Pending,
            ]);

            AspirationLog::query()->create([
                'aspiration_id' => $aspiration->id,
                'from_status' => null,
                'to_status' => AspirationStatus::Pending,
                'actor_id' => $user->id,
                'note' => __('portal.log_submitted'),
            ]);

            if ($attachment !== null) {
                $this->storeSubmitterAttachment($aspiration, $attachment);
            }

            return $aspiration;
        });

        AspirationSubmitted::dispatch($aspiration);

        return $aspiration;
    }

    private function storeSubmitterAttachment(Aspiration $aspiration, UploadedFile $file): Attachment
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
            'type' => Attachment::TYPE_EVIDENCE_SUBMITTER,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $storedSize,
        ]);
    }
}
