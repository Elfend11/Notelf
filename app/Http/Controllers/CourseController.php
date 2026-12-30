<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Services\AcademicStatsService;
use App\Services\CourseService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $courses = Course::query()
            ->where('user_id', $request->user()->id)
            ->withCount(['schedules', 'tasks', 'notes'])
            ->withCount(['tasks as completed_tasks_count' => fn ($query) => $query->where('status', 'selesai')])
            ->withAvg('tasks', 'progress')
            ->orderBy('name')
            ->get()
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'lecturer' => $course->lecturer,
                'sks' => $course->sks,
                'semester' => $course->semester,
                'description' => $course->description,
                'schedules_count' => (int) $course->schedules_count,
                'tasks_count' => (int) $course->tasks_count,
                'completed_tasks_count' => (int) $course->completed_tasks_count,
                'notes_count' => (int) $course->notes_count,
                'completion_rate' => $course->tasks_count > 0
                    ? (int) round(($course->completed_tasks_count / $course->tasks_count) * 100)
                    : 0,
                'avg_progress' => round((float) ($course->tasks_avg_progress ?? 0), 1),
            ]);

        return Inertia::render('Courses/Index', [
            'courses' => $courses,
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = Course::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('courses.show', $course)
            ->with('status', 'Mata kuliah berhasil ditambahkan.');
    }

    public function show(
        Request $request,
        Course $course,
        CourseService $courseService,
        AcademicStatsService $statsService
    ): Response {
        $this->authorize('view', $course);

        $schedules = $course->schedules()
            ->orderByRaw("CASE day WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get();

        $tasks = $course->tasks()
            ->with(['latestLog', 'attachments'])
            ->orderBy('deadline')
            ->get();

        $notes = $course->notes()
            ->with('attachments')
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Courses/Show', [
            'course' => $course,
            'schedules' => $schedules,
            'tasks' => $tasks,
            'notes' => $notes,
            'summary' => $statsService->summarize($tasks),
            'courses' => $courseService->options($request->user()),
        ]);
    }

    public function update(CourseRequest $request, Course $course, CourseService $courseService): RedirectResponse
    {
        $this->authorize('update', $course);

        DB::transaction(function () use ($request, $course, $courseService) {
            $oldName = $course->name;
            $course->update($request->validated());

            if ($oldName !== $course->name) {
                $courseService->syncCourseName($course);
            }
        });

        return redirect()
            ->route('courses.show', $course)
            ->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorize('delete', $course);

        DB::transaction(function () use ($course) {
            foreach (['schedules', 'tasks', 'notes'] as $tableName) {
                DB::table($tableName)
                    ->where('course_id', $course->id)
                    ->update(['course_id' => null]);
            }

            $course->delete();
        });

        return redirect()
            ->route('courses.index')
            ->with('status', 'Mata kuliah berhasil dihapus. Data terkait tetap tersimpan sebagai snapshot.');
    }
}
