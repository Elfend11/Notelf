<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttachmentStorageTest extends TestCase
{
    use RefreshDatabase;

    private function taskPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Tugas Lampiran',
            'course_name' => 'Sistem Informasi',
            'deadline' => '2027-02-01',
        ], $overrides);
    }

    public function test_new_task_and_note_uploads_use_canonical_private_path(): void
    {
        Storage::fake('local');
        config(['attachments.max_size_kb' => 5120]);

        $owner = User::factory()->create();
        $other = User::factory()->create();

        $taskPdf = UploadedFile::fake()->create('tugas.pdf', 100, 'application/pdf');
        $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'attachment' => $taskPdf,
        ]))->assertSessionHasNoErrors();

        $taskAttachment = Attachment::where('attachable_type', (new Task)->getMorphClass())->firstOrFail();
        $taskPath = 'attachments/'.$taskAttachment->stored_name;
        Storage::disk('local')->assertExists($taskPath);
        Storage::disk('local')->assertMissing('private/attachments/'.$taskAttachment->stored_name);

        $this->actingAs($other)->get("/attachments/{$taskAttachment->id}")->assertForbidden();
        $this->actingAs($owner)
            ->get("/attachments/{$taskAttachment->id}")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $notePdf = UploadedFile::fake()->create('catatan.pdf', 100, 'application/pdf');
        $this->actingAs($owner)->post('/notes', [
            'title' => 'Catatan Lampiran',
            'course_name' => 'Sistem Informasi',
            'content' => 'Catatan dengan lampiran.',
            'attachment' => $notePdf,
        ])->assertSessionHasNoErrors();

        $noteAttachment = Attachment::where('attachable_type', 'App\\Models\\Note')->firstOrFail();
        Storage::disk('local')->assertExists('attachments/'.$noteAttachment->stored_name);
        Storage::disk('local')->assertMissing('private/attachments/'.$noteAttachment->stored_name);

        $this->actingAs($owner)->get('/notes')->assertInertia(fn (Assert $page) => $page
            ->where('attachmentLimits.maxSizeKb', 5120)
            ->where('attachmentLimits.maxSizeMb', 5)
            ->where('attachmentLimits.accept', '.jpg,.jpeg,.png,.webp,.pdf'));
    }

    public function test_stored_extension_is_derived_from_validated_content_type(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();

        // Content is image/png (so the mimes rule passes) but the client filename
        // extension is not in the allow-list; the stored name must use .png.
        $file = UploadedFile::fake()->create('foto.txt', 10, 'image/png');
        $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'title' => 'Tugas Ekstensi',
            'attachment' => $file,
        ]))->assertSessionHasNoErrors();

        $attachment = Attachment::firstOrFail();
        $this->assertStringEndsWith('.png', $attachment->stored_name);
        $this->assertStringNotContainsString('.txt', $attachment->stored_name);
        $this->assertSame('foto.txt', $attachment->original_name);
        Storage::disk('local')->assertExists('attachments/'.$attachment->stored_name);
    }

    public function test_legacy_attachment_remains_accessible_and_delete_is_scoped(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Tugas Legacy',
            'course_name' => 'Sistem Informasi',
            'deadline' => '2027-02-01',
            'status' => 'belum',
        ]);

        $legacyName = 'legacy-file.pdf';
        $legacyPath = 'private/attachments/'.$legacyName;
        Storage::disk('local')->put($legacyPath, 'legacy-content');
        Storage::disk('local')->put('attachments/unrelated.pdf', 'unrelated-content');
        Storage::disk('local')->put('private/attachments/unrelated-legacy.pdf', 'unrelated-legacy-content');

        $attachment = Attachment::create([
            'user_id' => $owner->id,
            'attachable_type' => $task->getMorphClass(),
            'attachable_id' => $task->id,
            'original_name' => 'Dokumen Lama.pdf',
            'stored_name' => $legacyName,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen('legacy-content'),
        ]);

        $this->actingAs($other)->get("/attachments/{$attachment->id}")->assertForbidden();
        $this->actingAs($owner)
            ->get("/attachments/{$attachment->id}")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($owner)->delete("/attachments/{$attachment->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($legacyPath);
        Storage::disk('local')->assertExists('attachments/unrelated.pdf');
        Storage::disk('local')->assertExists('private/attachments/unrelated-legacy.pdf');
    }

    public function test_upload_validation_boundaries_types_empty_files_and_php_errors(): void
    {
        Storage::fake('local');
        config(['attachments.max_size_kb' => 5120]);

        $owner = User::factory()->create();

        // A file at the configured 5 MB boundary is accepted by application validation.
        $nearLimit = UploadedFile::fake()->create('hampir-limit.pdf', 5120, 'application/pdf');
        $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'title' => 'Tugas Batas Ukuran',
            'attachment' => $nearLimit,
        ]))->assertSessionHasNoErrors();
        $accepted = Attachment::firstOrFail();
        $this->assertSame(5120 * 1024, (int) $accepted->size_bytes);
        Storage::disk('local')->assertExists('attachments/'.$accepted->stored_name);

        // A file above the application limit is rejected with an understandable message.
        $aboveLimit = UploadedFile::fake()->create('terlalu-besar.pdf', 5121, 'application/pdf');
        $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'title' => 'Tugas Terlalu Besar',
            'attachment' => $aboveLimit,
        ]))->assertSessionHasErrors(['attachment' => 'Ukuran lampiran maksimal 5 MB (5120 KB).']);
        $this->assertDatabaseCount('attachments', 1);

        // Unsupported type is rejected with the allow-list message.
        $phpFile = UploadedFile::fake()->create('evil.php', 10, 'application/x-php');
        $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'title' => 'Tugas Tipe Salah',
            'attachment' => $phpFile,
        ]))->assertSessionHasErrors(['attachment' => 'Lampiran harus berupa JPG, JPEG, PNG, WEBP, atau PDF.']);

        // Empty file is rejected safely.
        $emptyFile = UploadedFile::fake()->create('kosong.pdf', 0, 'application/x-empty');
        $response = $this->actingAs($owner)->post('/tasks', $this->taskPayload([
            'title' => 'Tugas Kosong',
            'attachment' => $emptyFile,
        ]));
        $response->assertSessionHasErrors('attachment');
        $this->assertSame('Lampiran tidak boleh kosong.', session('errors')->get('attachment')[0]);

        // Simulated PHP-level upload error (e.g. UPLOAD_ERR_INI_SIZE) gets a readable message.
        $tmpPath = tempnam(sys_get_temp_dir(), 'notelf-upload-');
        file_put_contents($tmpPath, 'oversized');

        try {
            $phpRejected = new UploadedFile($tmpPath, 'besar.pdf', 'application/pdf', UPLOAD_ERR_INI_SIZE, true);
            $this->actingAs($owner)->post('/tasks', $this->taskPayload([
                'title' => 'Tugas Ditolak PHP',
                'attachment' => $phpRejected,
            ]))->assertSessionHasErrors([
                'attachment' => 'Lampiran gagal diunggah. Pastikan ukuran file tidak melebihi batas unggah server.',
            ]);
        } finally {
            if (is_file($tmpPath)) {
                unlink($tmpPath);
            }
        }

        $this->assertDatabaseCount('attachments', 1);
    }
}
