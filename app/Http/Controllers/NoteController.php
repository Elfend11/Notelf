<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoteRequest;
use App\Models\Note;
use App\Services\AttachmentStorageService;
use App\Services\CourseService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, CourseService $courseService): Response
    {
        $search = $request->query('q');
        $course = $request->query('course');
        $courseId = $request->query('course_id');

        $notes = Note::query()
            ->with(['attachments', 'course:id,name,code'])
            ->where('user_id', $request->user()->id)
            ->when($courseId !== null && $courseId !== '', fn ($q) => $q->where('course_id', (int) $courseId))
            ->when($course, fn ($q) => $q->where('course_name', $course))
            ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            }))
            ->orderBy('course_name')
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Notes/Index', [
            'notes' => $notes,
            'filters' => ['q' => $search, 'course' => $course, 'course_id' => $courseId],
            'courses' => $courseService->options($request->user()),
        ]);
    }

    public function store(
        NoteRequest $request,
        AttachmentStorageService $storage,
        CourseService $courseService
    ): RedirectResponse {
        $data = $request->validated();

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null
        );

        DB::transaction(function () use ($request, $storage, $course, $data) {
            $note = Note::create([
                'user_id' => $request->user()->id,
                'course_id' => $course->id,
                'title' => $data['title'],
                'course_name' => $course->name,
                'content' => $data['content'],
                'note_date' => $data['note_date'] ?? now('Asia/Makassar')->toDateString(),
            ]);

            if ($request->hasFile('attachment')) {
                $storage->store($request->file('attachment'), $request->user()->id, $note);
            }
        });

        return back()->with('status', 'Catatan berhasil disimpan.');
    }

    public function update(
        NoteRequest $request,
        Note $note,
        AttachmentStorageService $storage,
        CourseService $courseService
    ): RedirectResponse {
        $this->authorize('update', $note);

        $data = $request->validated();

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null
        );

        // note_date sengaja dipertahankan saat update (kompatibilitas H-12).
        DB::transaction(function () use ($request, $storage, $note, $course, $data) {
            $note->update([
                'course_id' => $course->id,
                'title' => $data['title'],
                'course_name' => $course->name,
                'content' => $data['content'],
            ]);

            if ($request->hasFile('attachment')) {
                $storage->store($request->file('attachment'), $request->user()->id, $note);
            }
        });

        return back()->with('status', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Note $note, AttachmentStorageService $storage): RedirectResponse
    {
        $this->authorize('delete', $note);

        foreach ($note->attachments as $attachment) {
            $storage->delete($attachment);
        }

        $note->delete();

        return back()->with('status', 'Catatan berhasil dihapus.');
    }
}
