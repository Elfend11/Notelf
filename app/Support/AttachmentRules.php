<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;

class AttachmentRules
{
    public static function maxSizeKb(): int
    {
        return max(1, (int) config('attachments.max_size_kb', 5120));
    }

    public static function maxSizeMb(): int|float
    {
        $megabytes = self::maxSizeKb() / 1024;

        return floor($megabytes) === $megabytes ? (int) $megabytes : round($megabytes, 2);
    }

    public static function maxSizeLabel(): string
    {
        return rtrim(rtrim(number_format(self::maxSizeKb() / 1024, 2, '.', ''), '0'), '.');
    }

    /**
     * @return array<int, string>
     */
    public static function allowedMimes(): array
    {
        $mimes = config('attachments.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);

        if (! is_array($mimes) || $mimes === []) {
            return ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        }

        return array_values(array_filter($mimes, 'is_string'));
    }

    public static function acceptAttribute(): string
    {
        return implode(',', array_map(
            fn (string $extension): string => '.'.$extension,
            self::allowedMimes(),
        ));
    }

    /**
     * @return array<int, mixed>
     */
    public static function rules(): array
    {
        return [
            'nullable',
            'file',
            function (string $attribute, mixed $value, Closure $fail): void {
                if ($value instanceof UploadedFile && $value->getSize() === 0) {
                    $fail('Lampiran tidak boleh kosong.');
                }
            },
            'mimes:'.implode(',', self::allowedMimes()),
            'max:'.self::maxSizeKb(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $maxKb = self::maxSizeKb();
        $maxLabel = self::maxSizeLabel();

        return [
            'attachment.file' => 'Lampiran harus berupa file yang valid.',
            'attachment.uploaded' => 'Lampiran gagal diunggah. Pastikan ukuran file tidak melebihi batas unggah server.',
            'attachment.mimes' => 'Lampiran harus berupa JPG, JPEG, PNG, WEBP, atau PDF.',
            'attachment.max' => "Ukuran lampiran maksimal {$maxLabel} MB ({$maxKb} KB).",
        ];
    }
}
