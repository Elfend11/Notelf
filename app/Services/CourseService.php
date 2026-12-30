<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CourseService
{
    /**
     * Resolve course milik user dari course_id, atau cari/buat berdasarkan nama
     * (kompatibilitas input lama yang hanya mengirim course_name).
     */
    public function resolve(User $user, ?int $courseId, ?string $courseName, array $defaults = []): Course
    {
        if ($courseId) {
            return Course::query()
                ->where('user_id', $user->id)
                ->findOrFail($courseId);
        }

        $name = trim((string) $courseName);

        $course = Course::query()
            ->where('user_id', $user->id)
            ->where('name', $name)
            ->first();

        if (! $course) {
            $course = Course::create([
                'user_id' => $user->id,
                'name' => $name,
                'lecturer' => $defaults['lecturer'] ?? null,
            ]);
        }

        return $course;
    }

    /**
     * Sinkronkan snapshot course_name agar data lama tetap konsisten setelah rename.
     */
    public function syncCourseName(Course $course): void
    {
        DB::transaction(function () use ($course) {
            foreach (['schedules', 'tasks', 'notes'] as $tableName) {
                DB::table($tableName)
                    ->where('course_id', $course->id)
                    ->update(['course_name' => $course->name]);
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function options(User $user): array
    {
        return Course::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'lecturer'])
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'name' => $course->name,
                'code' => $course->code,
                'lecturer' => $course->lecturer,
            ])
            ->all();
    }
}
