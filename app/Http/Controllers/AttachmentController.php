<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AttachmentStorageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    use AuthorizesRequests;

    public function show(Attachment $attachment, AttachmentStorageService $storage): StreamedResponse
    {
        $this->authorize('view', $attachment);

        $path = $storage->pathFor($attachment);
        abort_if($path === null, 404);

        return Storage::disk('local')->download($path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Attachment $attachment, AttachmentStorageService $storage): RedirectResponse
    {
        $this->authorize('delete', $attachment);
        $storage->delete($attachment);

        return back()->with('status', 'Lampiran berhasil dihapus.');
    }
}
