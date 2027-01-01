<?php

namespace App\Services;

use App\Models\Attachment;
use App\Support\AttachmentRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AttachmentStorageService
{
    public const CANONICAL_DIRECTORY = 'attachments';

    public const LEGACY_DIRECTORY = 'private/attachments';

    public function store(UploadedFile $file, int $userId, Model $attachable): Attachment
    {
        $storedName = Str::uuid()->toString().'.'.$this->storedExtension($file);

        $stored = Storage::disk('local')->putFileAs(self::CANONICAL_DIRECTORY, $file, $storedName);

        if ($stored === false) {
            throw new RuntimeException('Gagal menyimpan lampiran.');
        }

        try {
            return Attachment::create([
                'user_id' => $userId,
                'attachable_type' => $attachable->getMorphClass(),
                'attachable_id' => $attachable->getKey(),
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => $storedName,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(self::CANONICAL_DIRECTORY.'/'.$storedName);

            throw $exception;
        }
    }

    /**
     * Derive the stored extension from the validated file content type when
     * possible, falling back to the client extension only if it is allowed.
     */
    private function storedExtension(UploadedFile $file): string
    {
        $allowed = AttachmentRules::allowedMimes();

        $guessed = strtolower((string) $file->guessExtension());
        if (in_array($guessed, $allowed, true)) {
            return $guessed;
        }

        $client = strtolower($file->getClientOriginalExtension());
        if (in_array($client, $allowed, true)) {
            return $client;
        }

        throw new RuntimeException('Tipe lampiran tidak diizinkan.');
    }

    /**
     * Resolve an attachment file path, keeping legacy uploads readable.
     */
    public function pathFor(Attachment $attachment): ?string
    {
        $disk = Storage::disk('local');

        foreach ($this->candidatePaths($attachment) as $path) {
            if ($disk->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public function delete(Attachment $attachment): void
    {
        $disk = Storage::disk('local');

        foreach ($this->candidatePaths($attachment) as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }

        $attachment->delete();
    }

    /**
     * @return array<int, string>
     */
    private function candidatePaths(Attachment $attachment): array
    {
        if ($attachment->stored_name === '') {
            return [];
        }

        $storedName = basename($attachment->stored_name);

        return [
            self::CANONICAL_DIRECTORY.'/'.$storedName,
            self::LEGACY_DIRECTORY.'/'.$storedName,
        ];
    }
}
