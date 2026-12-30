<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use App\Services\AttachmentStorageService;
use App\Services\CourseService;
use App\Services\TaskProgressService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, CourseService $courseService): Response
    {
        $status = $request->query('status');
        $sort = $request->query('sort', 'deadline_asc');
        $courseId = $request->query('course_id');
        $search = $request->query('q');

        $tasks = Task::query()
            ->with(['attachments', 'course:id,name,code', 'logs', 'latestLog'])
            ->where('user_id', $request->user()->id)
            ->when(in_array($status, Task::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($courseId !== null && $courseId !== '', fn ($q) => $q->where('course_id', (int) $courseId))
            ->when($search !== null && $search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('course_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('deadline', $sort === 'deadline_desc' ? 'desc' : 'asc')
            ->orderBy('id')
            ->get();

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'filters' => [
                'status' => $status,
                'sort' => $sort,
                'course_id' => $courseId,
                'q' => $search,
            ],
            'courses' => $courseService->options($request->user()),
        ]);
    }

    public function store(
        TaskRequest $request,
        AttachmentStorageService $storage,
        CourseService $courseService,
        TaskProgressService $progressService
    ): RedirectResponse {
        $data = $request->validated();

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null
        );

        $progressAttributes = $progressService->createAttributes(
            $data['status'] ?? 'belum',
            (int) ($data['progress'] ?? 0)
        );

        DB::transaction(function () use ($request, $storage, $course, $data, $progressAttributes) {
            $task = Task::create([
                'user_id' => $request->user()->id,
                'course_id' => $course->id,
                'title' => $data['title'],
                'course_name' => $course->name,
                'description' => $data['description'] ?? null,
                'deadline' => $data['deadline'],
                ...$progressAttributes,
            ]);

            if ($request->hasFile('attachment')) {
                $storage->store($request->file('attachment'), $request->user()->id, $task);
            }
        });

        return back()->with('status', 'Tugas berhasil ditambahkan.');
    }

    public function update(
        TaskRequest $request,
        Task $task,
        AttachmentStorageService $storage,
        CourseService $courseService,
        TaskProgressService $progressService
    ): RedirectResponse {
        $this->authorize('update', $task);

        $data = $request->validated();

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null
        );

        $status = $data['status'] ?? $task->status;
        $progress = array_key_exists('progress', $data) && $data['progress'] !== null
            ? (int) $data['progress']
            : (int) $task->progress;

        $progressAttributes = $progressService->updateAttributes($task, $status, $progress);

        DB::transaction(function () use ($request, $storage, $task, $course, $data, $progressAttributes) {
            $task->update([
                'course_id' => $course->id,
                'title' => $data['title'],
                'course_name' => $course->name,
                'description' => $data['description'] ?? null,
                'deadline' => $data['deadline'],
                ...$progressAttributes,
            ]);

            if ($request->hasFile('attachment')) {
                $storage->store($request->file('attachment'), $request->user()->id, $task);
            }
        });

        return back()->with('status', 'Tugas berhasil diperbarui.');
    }

    public function toggleStatus(Task $task, TaskProgressService $progressService): RedirectResponse
    {
        $this->authorize('update', $task);

        $task->update($progressService->toggleAttributes($task));

        return back()->with('status', $task->status === 'selesai'
            ? 'Tugas ditandai selesai.'
            : 'Tugas dikembalikan ke belum dimulai.');
    }

    public function destroy(Task $task, AttachmentStorageService $storage): RedirectResponse
    {
        $this->authorize('delete', $task);

        foreach ($task->attachments as $attachment) {
            $storage->delete($attachment);
        }

        $task->delete();

        return back()->with('status', 'Tugas berhasil dihapus.');
    }
}
