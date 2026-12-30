<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentStorageService
{
    public function store(UploadedFile $file, int $userId, Model $attachable): Attachment
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $storedName = Str::uuid()->toString().'.'.$ext;

        Storage::disk('local')->putFileAs('private/attachments', $file, $storedName);

        return Attachment::create([
            'user_id' => $userId,
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk('local')->delete('private/attachments/'.$attachment->stored_name);
        $attachment->delete();
    }
}
