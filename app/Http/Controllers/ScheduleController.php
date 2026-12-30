<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleRequest;
use App\Models\Schedule;
use App\Services\CourseService;
use App\Services\ScheduleConflictService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, CourseService $courseService): Response
    {
        $schedules = Schedule::query()
            ->with('course:id,name,code')
            ->where('user_id', $request->user()->id)
            ->orderByRaw("CASE day WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get();

        return Inertia::render('Schedules/Index', [
            'schedules' => $schedules,
            'courses' => $courseService->options($request->user()),
        ]);
    }

    public function store(
        ScheduleRequest $request,
        ScheduleConflictService $conflictService,
        CourseService $courseService
    ): RedirectResponse {
        $data = $request->validated();

        if ($conflictService->hasConflict($request->user()->id, $data['day'], $data['start_time'], $data['end_time'])) {
            return back()->withErrors(['start_time' => 'Jadwal bentrok dengan jadwal lain pada hari yang sama.']);
        }

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null,
            ['lecturer' => $data['lecturer'] ?? null]
        );

        Schedule::create([
            'user_id' => $request->user()->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'lecturer' => array_key_exists('lecturer', $data) ? $data['lecturer'] : $course->lecturer,
            'day' => $data['day'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'room' => $data['room'] ?? null,
        ]);

        return back()->with('status', 'Jadwal berhasil ditambahkan.');
    }

    public function update(
        ScheduleRequest $request,
        Schedule $schedule,
        ScheduleConflictService $conflictService,
        CourseService $courseService
    ): RedirectResponse {
        $this->authorize('update', $schedule);

        $data = $request->validated();

        if ($conflictService->hasConflict($request->user()->id, $data['day'], $data['start_time'], $data['end_time'], $schedule->id)) {
            return back()->withErrors(['start_time' => 'Jadwal bentrok dengan jadwal lain pada hari yang sama.']);
        }

        $course = $courseService->resolve(
            $request->user(),
            $data['course_id'] ?? null,
            $data['course_name'] ?? null,
            ['lecturer' => $data['lecturer'] ?? null]
        );

        $schedule->update([
            'course_id' => $course->id,
            'course_name' => $course->name,
            'lecturer' => array_key_exists('lecturer', $data) ? $data['lecturer'] : $course->lecturer,
            'day' => $data['day'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'room' => $data['room'] ?? null,
        ]);

        return back()->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);
        $schedule->delete();

        return back()->with('status', 'Jadwal berhasil dihapus.');
    }
}
