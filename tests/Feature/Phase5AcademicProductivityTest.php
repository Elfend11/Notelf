<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase5AcademicProductivityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_phase5_pages(): void
    {
        foreach (['/courses', '/calendar', '/recap', '/insights'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_course_crud_rename_sync_and_delete_preserves_snapshot(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($owner)->post('/courses', [
            'name' => 'Basis Data',
            'code' => 'IF-304',
            'lecturer' => 'Dosen A',
            'sks' => 3,
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Perancangan dan query basis data relasional.',
        ]);

        $course = Course::where('user_id', $owner->id)->firstOrFail();
        $response->assertRedirect(route('courses.show', $course))->assertSessionHasNoErrors();

        // Nama mata kuliah unik per user, tetapi user lain boleh memakai nama yang sama.
        $this->actingAs($owner)->post('/courses', ['name' => 'Basis Data'])
            ->assertSessionHasErrors('name');
        $this->actingAs($other)->post('/courses', ['name' => 'Basis Data'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Course::where('name', 'Basis Data')->count());

        $this->actingAs($owner)->post('/schedules', [
            'course_id' => $course->id,
            'day' => 'Senin',
            'start_time' => '08:00',
            'end_time' => '09:40',
            'room' => 'R.201',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Laporan Normalisasi',
            'deadline' => '2026-12-20',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/notes', [
            'course_id' => $course->id,
            'title' => 'Ringkasan Normalisasi',
            'content' => '1NF, 2NF, 3NF, BCNF',
            'note_date' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $schedule = Schedule::where('user_id', $owner->id)->firstOrFail();
        $task = Task::where('user_id', $owner->id)->firstOrFail();
        $note = Note::where('user_id', $owner->id)->firstOrFail();

        $this->assertSame($course->id, $schedule->course_id);
        $this->assertSame($course->id, $task->course_id);
        $this->assertSame($course->id, $note->course_id);
        $this->assertSame('Basis Data', $schedule->course_name);
        $this->assertSame('Basis Data', $task->course_name);
        $this->assertSame('Basis Data', $note->course_name);

        $this->actingAs($owner)->put("/courses/{$course->id}", [
            'name' => 'Basis Data Lanjut',
            'code' => 'IF-304',
            'lecturer' => 'Dosen A',
            'sks' => 3,
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Perancangan dan query basis data relasional.',
        ])->assertSessionHasNoErrors()->assertRedirect(route('courses.show', $course));

        $this->assertSame('Basis Data Lanjut', $course->fresh()->name);
        $this->assertSame('Basis Data Lanjut', $schedule->fresh()->course_name);
        $this->assertSame('Basis Data Lanjut', $task->fresh()->course_name);
        $this->assertSame('Basis Data Lanjut', $note->fresh()->course_name);

        // User lain tidak boleh melihat, mengubah, atau menghapus course ini.
        $this->actingAs($other)->get("/courses/{$course->id}")->assertForbidden();
        $this->actingAs($other)->put("/courses/{$course->id}", ['name' => 'Bajak'])->assertForbidden();
        $this->actingAs($other)->delete("/courses/{$course->id}")->assertForbidden();

        $this->actingAs($owner)->get('/courses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Courses/Index'));
        $indexProps = $this->actingAs($owner)->get('/courses')->inertiaProps();
        $this->assertCount(1, $indexProps['courses']);
        $this->assertSame('Basis Data Lanjut', $indexProps['courses'][0]['name']);
        $this->assertSame(1, $indexProps['courses'][0]['schedules_count']);
        $this->assertSame(1, $indexProps['courses'][0]['tasks_count']);
        $this->assertSame(1, $indexProps['courses'][0]['notes_count']);

        $this->actingAs($owner)->get("/courses/{$course->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Courses/Show'));
        $showProps = $this->actingAs($owner)->get("/courses/{$course->id}")->inertiaProps();
        $this->assertCount(1, $showProps['schedules']);
        $this->assertCount(1, $showProps['tasks']);
        $this->assertCount(1, $showProps['notes']);
        $this->assertSame(1, $showProps['summary']['total']);

        // Hapus course: data terkait tetap ada sebagai snapshot dengan course_id null.
        $this->actingAs($owner)->delete("/courses/{$course->id}")
            ->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'course_id' => null,
            'course_name' => 'Basis Data Lanjut',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'course_id' => null,
            'course_name' => 'Basis Data Lanjut',
        ]);
        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'course_id' => null,
            'course_name' => 'Basis Data Lanjut',
        ]);
    }

    public function test_schedule_task_and_note_resolve_course_and_reject_foreign_course_ids(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        // Input lama (hanya course_name) tetap kompatibel dan membuat satu course per user.
        $this->actingAs($owner)->post('/schedules', [
            'course_name' => 'Algoritma',
            'lecturer' => 'Dosen B',
            'day' => 'Selasa',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/tasks', [
            'course_name' => 'Algoritma',
            'title' => 'Tugas Sorting',
            'deadline' => '2026-12-22',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/notes', [
            'course_name' => 'Algoritma',
            'title' => 'Catatan Sorting',
            'content' => 'Merge sort dan quick sort',
        ])->assertSessionHasNoErrors();

        $course = Course::where('user_id', $owner->id)->where('name', 'Algoritma')->firstOrFail();
        $this->assertSame(1, Course::where('user_id', $owner->id)->where('name', 'Algoritma')->count());
        $this->assertSame('Dosen B', $course->lecturer);
        $this->assertSame($course->id, Schedule::where('user_id', $owner->id)->firstOrFail()->course_id);
        $this->assertSame($course->id, Task::where('user_id', $owner->id)->firstOrFail()->course_id);
        $this->assertSame($course->id, Note::where('user_id', $owner->id)->firstOrFail()->course_id);

        // Jika course_id dikirim, nama snapshot mengikuti course dan bukan input course_name yang basi.
        $this->actingAs($owner)->post('/tasks', [
            'course_id' => $course->id,
            'course_name' => 'Nama Basi',
            'title' => 'Tugas Graph',
            'deadline' => '2026-12-23',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tasks', [
            'title' => 'Tugas Graph',
            'course_id' => $course->id,
            'course_name' => 'Algoritma',
        ]);

        // User lain tidak boleh memakai course_id milik user ini pada modul mana pun.
        $foreignCourse = Course::create([
            'user_id' => $other->id,
            'name' => 'Milik Orang Lain',
        ]);

        $this->actingAs($owner)->post('/schedules', [
            'course_id' => $foreignCourse->id,
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ])->assertSessionHasErrors('course_id');

        $this->actingAs($owner)->post('/tasks', [
            'course_id' => $foreignCourse->id,
            'title' => 'Tugas Terlarang',
            'deadline' => '2026-12-24',
        ])->assertSessionHasErrors('course_id');

        $this->actingAs($owner)->post('/notes', [
            'course_id' => $foreignCourse->id,
            'title' => 'Catatan Terlarang',
            'content' => 'Tidak boleh tersimpan',
        ])->assertSessionHasErrors('course_id');

        $this->assertDatabaseMissing('tasks', ['title' => 'Tugas Terlarang']);
        $this->assertDatabaseMissing('notes', ['title' => 'Catatan Terlarang']);
        $this->assertDatabaseMissing('schedules', ['day' => 'Rabu', 'user_id' => $owner->id]);
    }

    public function test_notes_can_be_filtered_and_moved_between_courses_without_changing_date(): void
    {
        $user = User::factory()->create();
        $courseA = Course::create(['user_id' => $user->id, 'name' => 'Basis Data']);
        $courseB = Course::create(['user_id' => $user->id, 'name' => 'Jaringan']);

        $this->actingAs($user)->post('/notes', [
            'course_id' => $courseA->id,
            'title' => 'Catatan Basis Data',
            'content' => 'Isi basis data',
            'note_date' => '2026-12-01',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post('/notes', [
            'course_id' => $courseB->id,
            'title' => 'Catatan Jaringan',
            'content' => 'Isi jaringan',
            'note_date' => '2026-12-02',
        ])->assertSessionHasNoErrors();

        $noteA = Note::where('title', 'Catatan Basis Data')->firstOrFail();

        $this->actingAs($user)->get("/notes?course_id={$courseA->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Notes/Index'));
        $filtered = $this->actingAs($user)->get("/notes?course_id={$courseA->id}")->inertiaProps();
        $this->assertCount(1, $filtered['notes']);
        $this->assertSame('Catatan Basis Data', $filtered['notes'][0]['title']);

        $this->actingAs($user)->put("/notes/{$noteA->id}", [
            'course_id' => $courseB->id,
            'title' => 'Catatan Basis Data Dipindah',
            'content' => 'Isi dipindah',
            'note_date' => '2026-12-20',
        ])->assertSessionHasNoErrors();

        $noteA->refresh();
        $this->assertSame($courseB->id, $noteA->course_id);
        $this->assertSame('Jaringan', $noteA->course_name);
        $this->assertSame('2026-12-01', $noteA->note_date->format('Y-m-d'));
    }

    public function test_task_progress_invariants_status_transitions_and_filters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $course = Course::create(['user_id' => $user->id, 'name' => 'Pemrograman Web']);

        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Tugas Progress',
            'deadline' => '2026-12-25',
            'status' => 'belum',
            'progress' => 40,
        ])->assertSessionHasNoErrors();

        $task = Task::where('title', 'Tugas Progress')->firstOrFail();
        $this->assertSame('sedang', $task->status);
        $this->assertSame(40, $task->progress);
        $this->assertNull($task->completed_at);

        // Progress 100 memaksa status selesai dan mengisi completed_at.
        $this->actingAs($user)->put("/tasks/{$task->id}", [
            'course_id' => $course->id,
            'title' => 'Tugas Progress',
            'deadline' => '2026-12-25',
            'status' => 'sedang',
            'progress' => 100,
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertNotNull($task->completed_at);
        $completedAt = $task->completed_at->toDateTimeString();

        // Status selesai memaksa progress 100 dan mempertahankan completed_at.
        $this->actingAs($user)->put("/tasks/{$task->id}", [
            'course_id' => $course->id,
            'title' => 'Tugas Progress',
            'deadline' => '2026-12-25',
            'status' => 'selesai',
            'progress' => 20,
        ])->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertSame($completedAt, $task->completed_at->toDateTimeString());

        // Toggle: selesai -> belum (progress 0), lalu belum -> selesai (progress 100).
        $this->actingAs($user)->patch("/tasks/{$task->id}/toggle")->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertSame('belum', $task->status);
        $this->assertSame(0, $task->progress);
        $this->assertNull($task->completed_at);

        $this->actingAs($user)->patch("/tasks/{$task->id}/toggle")->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertNotNull($task->completed_at);

        // Create dengan status selesai juga dipaksa 100%.
        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Langsung Selesai',
            'deadline' => '2026-12-26',
            'status' => 'selesai',
            'progress' => 0,
        ])->assertSessionHasNoErrors();
        $done = Task::where('title', 'Langsung Selesai')->firstOrFail();
        $this->assertSame('selesai', $done->status);
        $this->assertSame(100, $done->progress);
        $this->assertNotNull($done->completed_at);

        // Validasi rentang progress dan status.
        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Progress Invalid',
            'deadline' => '2026-12-27',
            'progress' => 101,
        ])->assertSessionHasErrors('progress');

        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Status Invalid',
            'deadline' => '2026-12-27',
            'status' => 'entah',
        ])->assertSessionHasErrors('status');

        // Filter status + course_id dan urutan tenggat.
        $pending = Task::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'title' => 'Tugas Menunggu',
            'deadline' => '2026-12-18',
            'status' => 'menunggu',
            'progress' => 30,
        ]);
        $otherCourse = Course::create(['user_id' => $user->id, 'name' => 'Lain']);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $otherCourse->id,
            'course_name' => $otherCourse->name,
            'title' => 'Tugas Course Lain',
            'deadline' => '2026-12-17',
            'status' => 'menunggu',
            'progress' => 10,
        ]);
        Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas User Lain',
            'deadline' => '2026-12-17',
            'status' => 'menunggu',
            'progress' => 10,
        ]);

        $filtered = $this->actingAs($user)
            ->get("/tasks?status=menunggu&course_id={$course->id}&sort=deadline_desc")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Tasks/Index'))
            ->inertiaProps();

        $this->assertCount(1, $filtered['tasks']);
        $this->assertSame($pending->id, $filtered['tasks'][0]['id']);
        $this->assertSame('menunggu', $filtered['tasks'][0]['status']);
    }

    public function test_progress_log_is_append_only_updates_task_and_enforces_ownership(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 10:00:00', 'Asia/Makassar'));

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::create([
            'user_id' => $owner->id,
            'course_name' => 'Skripsi',
            'title' => 'Bab 1',
            'deadline' => '2027-01-10',
            'status' => 'belum',
            'progress' => 10,
        ]);

        $this->actingAs($owner)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-30',
            'progress' => 45,
            'activity' => 'Menulis latar belakang',
            'result' => 'Dua halaman selesai',
            'obstacle' => 'Referensi kurang',
            'next_plan' => 'Cari referensi tambahan',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $log = TaskProgressLog::firstOrFail();
        $this->assertSame($task->id, $log->task_id);
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame('2026-12-30', $log->log_date->format('Y-m-d'));
        $this->assertSame(45, $log->progress);
        $this->assertSame('Menulis latar belakang', $log->activity);
        $this->assertSame('Dua halaman selesai', $log->result);
        $this->assertSame('Referensi kurang', $log->obstacle);
        $this->assertSame('Cari referensi tambahan', $log->next_plan);

        $task->refresh();
        $this->assertSame('sedang', $task->status);
        $this->assertSame(45, $task->progress);
        $this->assertNull($task->completed_at);

        // Tanggal log di masa depan ditolak.
        $this->actingAs($owner)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-31',
            'progress' => 50,
            'activity' => 'Log masa depan',
        ])->assertSessionHasErrors('log_date');
        $this->assertSame(1, TaskProgressLog::count());

        // Progress 100 pada log menandai tugas selesai.
        $this->actingAs($owner)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-30',
            'progress' => 100,
            'activity' => 'Revisi selesai',
            'next_plan' => 'Kumpulkan',
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertNotNull($task->completed_at);
        $this->assertSame(2, TaskProgressLog::where('task_id', $task->id)->count());

        $this->actingAs($owner)->get('/tasks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Tasks/Index'));
        $props = $this->actingAs($owner)->get('/tasks')->inertiaProps();
        $this->assertCount(1, $props['tasks']);
        $this->assertCount(2, $props['tasks'][0]['logs']);
        $this->assertSame('Kumpulkan', $props['tasks'][0]['latest_log']['next_plan']);

        // User lain tidak boleh menulis log pada tugas milik orang lain.
        $this->actingAs($other)->post("/tasks/{$task->id}/progress-logs", [
            'progress' => 55,
            'activity' => 'Akses tidak sah',
        ])->assertForbidden();
        $this->assertSame(2, TaskProgressLog::where('task_id', $task->id)->count());
        $this->assertSame(100, $task->fresh()->progress);
    }

    public function test_monthly_recap_groups_by_course_uses_deadline_period_and_isolates_users(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Makassar'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        $courseA = Course::create(['user_id' => $user->id, 'name' => 'Basis Data']);
        $courseB = Course::create(['user_id' => $user->id, 'name' => 'Algoritma']);

        Task::create([
            'user_id' => $user->id,
            'course_id' => $courseA->id,
            'course_name' => $courseA->name,
            'title' => 'Tugas Selesai',
            'deadline' => '2026-12-05',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-04 10:00:00',
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $courseA->id,
            'course_name' => $courseA->name,
            'title' => 'Tugas Sedang',
            'deadline' => '2026-12-20',
            'status' => 'sedang',
            'progress' => 50,
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $courseB->id,
            'course_name' => $courseB->name,
            'title' => 'Tugas Terlambat',
            'deadline' => '2026-12-10',
            'status' => 'belum',
            'progress' => 0,
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $courseB->id,
            'course_name' => $courseB->name,
            'title' => 'Tugas Bulan Depan',
            'deadline' => '2027-01-05',
            'status' => 'belum',
            'progress' => 0,
        ]);
        Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas User Lain',
            'deadline' => '2026-12-12',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $response = $this->actingAs($user)->get('/recap?month=2026-12');
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Recap/Index'));

        $props = $response->inertiaProps();
        $recap = $props['recap'];

        $this->assertSame('2026-12', $recap['period']);
        $this->assertSame(3, $recap['summary']['total']);
        $this->assertSame(1, $recap['summary']['selesai']);
        $this->assertSame(1, $recap['summary']['sedang']);
        $this->assertSame(1, $recap['summary']['belum']);
        $this->assertSame(0, $recap['summary']['menunggu']);
        $this->assertSame(1, $recap['summary']['terlambat']);
        $this->assertSame(33, $recap['summary']['completion_rate']);
        $this->assertEquals(50.0, $recap['summary']['avg_progress']);

        $this->assertCount(2, $recap['by_course']);
        $this->assertSame('Basis Data', $recap['by_course'][0]['course_name']);
        $this->assertSame(2, $recap['by_course'][0]['total']);
        $this->assertSame(1, $recap['by_course'][0]['selesai']);
        $this->assertEquals(75.0, $recap['by_course'][0]['avg_progress']);
        $this->assertSame('Algoritma', $recap['by_course'][1]['course_name']);
        $this->assertSame(1, $recap['by_course'][1]['terlambat']);

        $this->assertCount(6, $recap['trend']);
        $this->assertSame('2026-07', $recap['trend'][0]['month']);
        $this->assertSame('2026-12', $recap['trend'][5]['month']);
        $this->assertSame(3, $recap['trend'][5]['total']);
        $this->assertSame(1, $recap['trend'][5]['selesai']);

        $this->assertCount(3, $props['tasks']);
        $titles = array_column($props['tasks'], 'title');
        $this->assertContains('Tugas Selesai', $titles);
        $this->assertContains('Tugas Terlambat', $titles);
        $this->assertContains('Tugas Sedang', $titles);
        $this->assertNotContains('Tugas Bulan Depan', $titles);
        $this->assertNotContains('Tugas User Lain', $titles);

        // Bulan tidak valid fallback ke bulan berjalan (Desember 2026).
        $fallback = $this->actingAs($user)->get('/recap?month=2026-13')->inertiaProps();
        $this->assertSame('2026-12', $fallback['recap']['period']);
    }

    public function test_monthly_recap_handles_empty_all_completed_and_legacy_course_months(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Makassar'));
        $user = User::factory()->create();

        // Belum ada tugas dan belum ada mata kuliah sama sekali.
        $empty = $this->actingAs($user)->get('/recap?month=2025-01');
        $empty->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Recap/Index')
            ->where('recap.period', '2025-01')
            ->where('recap.label', 'Januari 2025')
            ->where('recap.summary.total', 0)
            ->where('recap.summary.selesai', 0)
            ->where('recap.summary.belum', 0)
            ->where('recap.summary.sedang', 0)
            ->where('recap.summary.menunggu', 0)
            ->where('recap.summary.terlambat', 0)
            ->where('recap.summary.completion_rate', 0)
            ->where('recap.summary.avg_progress', 0)
            ->has('recap.by_course', 0)
            ->has('recap.trend', 6)
            ->has('tasks', 0)
        );

        // Semua tugas selesai pada bulan yang dipilih.
        $course = Course::create(['user_id' => $user->id, 'name' => 'Basis Data']);
        foreach (['Tugas Satu', 'Tugas Dua'] as $title) {
            Task::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'course_name' => $course->name,
                'title' => $title,
                'deadline' => '2026-11-20',
                'status' => 'selesai',
                'progress' => 100,
                'completed_at' => '2026-11-18 10:00:00',
            ]);
        }

        $this->actingAs($user)->get('/recap?month=2026-11')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recap.summary.total', 2)
                ->where('recap.summary.selesai', 2)
                ->where('recap.summary.belum', 0)
                ->where('recap.summary.sedang', 0)
                ->where('recap.summary.menunggu', 0)
                ->where('recap.summary.terlambat', 0)
                ->where('recap.summary.completion_rate', 100)
                ->where('recap.summary.avg_progress', fn ($value) => (float) $value === 100.0)
                ->where('recap.by_course.0.course_name', 'Basis Data')
                ->where('recap.by_course.0.total', 2)
                ->where('recap.by_course.0.selesai', 2)
                ->where('recap.trend.5.month', '2026-11')
                ->where('recap.trend.5.total', 2)
                ->where('recap.trend.5.selesai', 2)
                ->has('tasks', 2)
            );

        // Tugas legacy tanpa course_id tetap dikelompokkan berdasarkan course_name.
        Task::create([
            'user_id' => $user->id,
            'course_id' => null,
            'course_name' => 'Kuliah Umum',
            'title' => 'Esai Etika',
            'deadline' => '2026-10-10',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $this->actingAs($user)->get('/recap?month=2026-10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recap.summary.total', 1)
                ->where('recap.summary.belum', 1)
                ->where('recap.summary.selesai', 0)
                ->where('recap.by_course.0.course_id', null)
                ->where('recap.by_course.0.course_name', 'Kuliah Umum')
                ->where('recap.by_course.0.total', 1)
                ->where('recap.by_course.0.terlambat', 1)
                ->has('tasks', 1)
            );

        // Tidak ada aktivitas pada bulan lain.
        $this->actingAs($user)->get('/recap?month=2026-09')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('recap.summary.total', 0)
                ->has('recap.by_course', 0)
                ->has('tasks', 0)
            );
    }

    public function test_academic_calendar_builds_schedule_deadline_and_completed_events(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Makassar'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        Schedule::create([
            'user_id' => $user->id,
            'course_name' => 'Basis Data',
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '09:40',
            'room' => 'R.201',
        ]);

        Task::create([
            'user_id' => $user->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Deadline',
            'deadline' => '2026-12-10',
            'status' => 'sedang',
            'progress' => 40,
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Selesai',
            'deadline' => '2026-12-11',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-11 09:00:00',
        ]);
        Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas User Lain',
            'deadline' => '2026-12-12',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $response = $this->actingAs($user)->get('/calendar?month=2026-12');
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Calendar/Index'));

        $props = $response->inertiaProps();
        $this->assertSame('2026-12', $props['month']);
        $this->assertSame('2026-11-30', $props['gridStart']);
        $this->assertSame('2027-01-03', $props['gridEnd']);
        $this->assertSame('2026-12-15', $props['today']);

        $events = collect($props['events']);
        $scheduleEvents = $events->where('type', 'schedule')->values();
        $deadlineEvents = $events->where('type', 'deadline')->values();
        $completedEvents = $events->where('type', 'completed')->values();

        // Rabu di dalam grid: 2, 9, 16, 23, 30 Desember + 30 November? (grid mulai Senin 30 Nov, Rabu pertama 2 Des).
        $this->assertCount(5, $scheduleEvents);
        $this->assertSame(
            ['2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23', '2026-12-30'],
            $scheduleEvents->pluck('date')->all()
        );
        $this->assertSame('08:00', $scheduleEvents[0]['start_time']);
        $this->assertSame('09:40', $scheduleEvents[0]['end_time']);

        $this->assertCount(2, $deadlineEvents);
        $this->assertSame(['2026-12-10', '2026-12-11'], $deadlineEvents->pluck('date')->all());
        $this->assertCount(1, $completedEvents);
        $this->assertSame('2026-12-11', $completedEvents[0]['date']);
        $this->assertSame('Tugas Selesai', $completedEvents[0]['title']);

        $this->assertSame(['schedule' => 5, 'deadline' => 2, 'completed' => 1], $props['summary']);
        $this->assertNotContains('Tugas User Lain', $events->pluck('title')->all());

        // Bulan tidak valid fallback ke bulan berjalan.
        $fallback = $this->actingAs($user)->get('/calendar?month=invalid')->inertiaProps();
        $this->assertSame('2026-12', $fallback['month']);
    }

    public function test_academic_insights_are_derived_from_user_data(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Makassar'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        $courseA = Course::create(['user_id' => $user->id, 'name' => 'Basis Data']);
        $courseB = Course::create(['user_id' => $user->id, 'name' => 'Algoritma']);

        $onTime = Task::create([
            'user_id' => $user->id,
            'course_id' => $courseA->id,
            'course_name' => $courseA->name,
            'title' => 'Selesai Tepat Waktu',
            'deadline' => '2026-12-05',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-04 12:00:00',
        ]);
        $late = Task::create([
            'user_id' => $user->id,
            'course_id' => $courseA->id,
            'course_name' => $courseA->name,
            'title' => 'Selesai Terlambat',
            'deadline' => '2026-12-08',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-10 12:00:00',
        ]);
        $overdue = Task::create([
            'user_id' => $user->id,
            'course_id' => $courseB->id,
            'course_name' => $courseB->name,
            'title' => 'Terlambat Aktif',
            'deadline' => '2026-12-01',
            'status' => 'sedang',
            'progress' => 50,
        ]);
        $upcoming = Task::create([
            'user_id' => $user->id,
            'course_id' => $courseB->id,
            'course_name' => $courseB->name,
            'title' => 'Tenggat Minggu Ini',
            'deadline' => '2026-12-20',
            'status' => 'belum',
            'progress' => 0,
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $courseB->id,
            'course_name' => $courseB->name,
            'title' => 'Tenggat Nanti',
            'deadline' => '2027-01-10',
            'status' => 'menunggu',
            'progress' => 20,
        ]);

        Schedule::create([
            'user_id' => $user->id,
            'course_name' => 'Basis Data',
            'day' => 'Senin',
            'start_time' => '08:00',
            'end_time' => '09:40',
        ]);
        Note::create([
            'user_id' => $user->id,
            'course_name' => 'Basis Data',
            'title' => 'Catatan 1',
            'content' => 'Isi 1',
            'note_date' => '2026-12-01',
        ]);
        Note::create([
            'user_id' => $user->id,
            'course_name' => 'Algoritma',
            'title' => 'Catatan 2',
            'content' => 'Isi 2',
            'note_date' => '2026-12-02',
        ]);

        TaskProgressLog::create([
            'task_id' => $overdue->id,
            'user_id' => $user->id,
            'log_date' => '2026-12-14',
            'activity' => 'Aktivitas 1',
            'progress' => 40,
        ]);
        TaskProgressLog::create([
            'task_id' => $overdue->id,
            'user_id' => $user->id,
            'log_date' => '2026-12-14',
            'activity' => 'Aktivitas 2',
            'progress' => 50,
        ]);
        TaskProgressLog::create([
            'task_id' => $upcoming->id,
            'user_id' => $user->id,
            'log_date' => '2026-12-01',
            'activity' => 'Aktivitas 3',
            'progress' => 10,
        ]);
        TaskProgressLog::create([
            'task_id' => $onTime->id,
            'user_id' => $user->id,
            'log_date' => '2026-10-01',
            'activity' => 'Aktivitas lama',
            'progress' => 100,
        ]);

        // Data user lain tidak boleh ikut terhitung.
        $otherTask = Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas Orang Lain',
            'deadline' => '2026-12-02',
            'status' => 'belum',
            'progress' => 0,
        ]);
        TaskProgressLog::create([
            'task_id' => $otherTask->id,
            'user_id' => $other->id,
            'log_date' => '2026-12-14',
            'activity' => 'Log orang lain',
            'progress' => 5,
        ]);

        $response = $this->actingAs($user)->get('/insights');
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Insights/Index'));

        $props = $response->inertiaProps();
        $insights = $props['insights'];
        $totals = $insights['totals'];

        $this->assertSame(5, $totals['tasks']);
        $this->assertSame(2, $totals['completed']);
        $this->assertSame(3, $totals['active']);
        $this->assertSame(1, $totals['overdue']);
        $this->assertSame(1, $totals['upcoming_week']);
        $this->assertSame(40, $totals['completion_rate']);
        $this->assertEquals(54.0, $totals['avg_progress']);
        $this->assertSame(1, $totals['on_time_completions']);
        $this->assertSame(1, $totals['late_completions']);
        $this->assertSame(2, $totals['courses']);
        $this->assertSame(1, $totals['schedules']);
        $this->assertSame(2, $totals['notes']);
        $this->assertSame(4, $totals['logs']);
        $this->assertSame(3, $totals['logs_last_30_days']);
        $this->assertSame(2, $totals['active_log_days_30']);

        $this->assertCount(8, $insights['weekly_activity']);
        $currentWeek = collect($insights['weekly_activity'])->firstWhere('week_start', '2026-12-14');
        $this->assertNotNull($currentWeek);
        $this->assertSame(2, $currentWeek['logs']);
        $this->assertSame(0, $currentWeek['completed']);

        $this->assertCount(2, $insights['per_course']);
        $this->assertSame('Basis Data', $insights['per_course'][0]['course_name']);
        $this->assertEquals(100.0, $insights['per_course'][0]['avg_progress']);
        $this->assertSame('Algoritma', $insights['per_course'][1]['course_name']);
        $this->assertEquals(23.3, $insights['per_course'][1]['avg_progress']);

        $this->assertSame(4, $insights['monthly_summary']['total']);
        $this->assertSame(2, $insights['monthly_summary']['selesai']);
        $this->assertContains('Dari 5 tugas, 2 sudah selesai (40%).', $insights['statements']);
        $this->assertContains('1 tugas belum selesai dan sudah melewati tenggat.', $insights['statements']);
        $this->assertContains('1 dari 2 tugas selesai pada atau sebelum tenggat.', $insights['statements']);
        $this->assertContains('Kamu mencatat progres pada 2 hari berbeda dalam 30 hari terakhir.', $insights['statements']);

        // User lain hanya melihat datanya sendiri.
        $otherProps = $this->actingAs($other)->get('/insights')->inertiaProps();
        $this->assertSame(1, $otherProps['insights']['totals']['tasks']);
        $this->assertSame(0, $otherProps['insights']['totals']['notes']);
        $this->assertSame(1, $otherProps['insights']['totals']['logs']);
        $this->assertNotSame($user->id, $other->id);
    }

    public function test_dashboard_integrates_schedule_active_tasks_progress_logs_notes_and_month_summary(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));

        $user = User::factory()->create(['name' => 'Siti']);
        $other = User::factory()->create(['name' => 'Budi']);

        $course = Course::create(['user_id' => $user->id, 'name' => 'Basis Data']);
        $otherCourse = Course::create(['user_id' => $other->id, 'name' => 'Rahasia']);

        Schedule::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '09:40',
            'room' => 'R.201',
        ]);
        Schedule::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'day' => 'Kamis',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ]);

        $activeTask = Task::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'title' => 'Tugas Aktif',
            'deadline' => '2026-12-20',
            'status' => 'sedang',
            'progress' => 60,
        ]);
        TaskProgressLog::create([
            'task_id' => $activeTask->id,
            'user_id' => $user->id,
            'log_date' => '2026-12-15',
            'activity' => 'Menulis bab 2',
            'progress' => 60,
            'next_plan' => 'Revisi bab 2',
        ]);
        Task::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'title' => 'Tugas Selesai Bulan Ini',
            'deadline' => '2026-12-10',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-09 10:00:00',
        ]);

        Note::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'title' => 'Catatan Terbaru',
            'content' => 'Isi catatan',
            'note_date' => '2026-12-14',
        ]);

        // Data user lain.
        Schedule::create([
            'user_id' => $other->id,
            'course_id' => $otherCourse->id,
            'course_name' => $otherCourse->name,
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '09:40',
        ]);
        Task::create([
            'user_id' => $other->id,
            'course_id' => $otherCourse->id,
            'course_name' => $otherCourse->name,
            'title' => 'Tugas Orang Lain',
            'deadline' => '2026-12-16',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $response = $this->actingAs($user)->get('/');
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));

        $props = $response->inertiaProps();
        $this->assertSame('Selamat pagi', $props['greeting']);
        $this->assertSame('Siti', $props['studentName']);
        $this->assertCount(1, $props['todaySchedule']);
        $this->assertSame('Basis Data', $props['todaySchedule'][0]['course_name']);
        $this->assertCount(1, $props['activeTasks']);
        $this->assertSame('Tugas Aktif', $props['activeTasks'][0]['title']);
        $this->assertSame('sedang', $props['activeTasks'][0]['status']);
        $this->assertSame(60, $props['activeTasks'][0]['progress']);
        $this->assertSame('Revisi bab 2', $props['activeTasks'][0]['latest_log']['next_plan']);
        $this->assertCount(1, $props['pendingTasks']);
        $this->assertCount(1, $props['recentNotes']);
        $this->assertSame('Catatan Terbaru', $props['recentNotes'][0]['title']);
        $this->assertSame(1, $props['pendingCount']);
        $this->assertSame(1, $props['inProgressCount']);
        $this->assertSame(0, $props['overdueCount']);
        $this->assertSame(2, $props['monthlySummary']['total']);
        $this->assertSame(1, $props['monthlySummary']['selesai']);
        $this->assertSame(2, $props['overallSummary']['total']);
        $this->assertCount(1, $props['courses']);
        $this->assertSame('Basis Data', $props['courses'][0]['name']);

        $otherProps = $this->actingAs($other)->get('/')->inertiaProps();
        $this->assertCount(1, $otherProps['todaySchedule']);
        $this->assertSame('Rahasia', $otherProps['todaySchedule'][0]['course_name']);
        $this->assertCount(1, $otherProps['activeTasks']);
        $this->assertSame('Tugas Orang Lain', $otherProps['activeTasks'][0]['title']);
        $this->assertCount(0, $otherProps['recentNotes']);
        $this->assertSame('Rahasia', $otherProps['courses'][0]['name']);
    }

    public function test_flash_status_is_shared_with_inertia_pages(): void
    {
        $user = User::factory()->create();

        $props = $this->actingAs($user)
            ->withSession(['status' => 'Pesan uji flash'])
            ->get('/courses')
            ->assertOk()
            ->inertiaProps();

        $this->assertSame('Pesan uji flash', $props['flash']['status']);
        $this->assertNull($props['flash']['error']);
    }

    public function test_cross_user_course_and_progress_log_routes_are_protected(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $course = Course::create(['user_id' => $owner->id, 'name' => 'Keamanan']);
        $task = Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'title' => 'Tugas Rahasia',
            'deadline' => '2027-01-01',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $this->actingAs($attacker)->get("/courses/{$course->id}")->assertForbidden();
        $this->actingAs($attacker)->put("/courses/{$course->id}", ['name' => 'Ambil Alih'])->assertForbidden();
        $this->actingAs($attacker)->delete("/courses/{$course->id}")->assertForbidden();
        $this->actingAs($attacker)->post("/tasks/{$task->id}/progress-logs", [
            'progress' => 90,
            'activity' => 'Akses ilegal',
        ])->assertForbidden();
        $this->actingAs($attacker)->patch("/tasks/{$task->id}/toggle")->assertForbidden();
        $this->actingAs($attacker)->put("/tasks/{$task->id}", [
            'course_id' => $course->id,
            'title' => 'Bajak',
            'deadline' => '2027-01-01',
        ])->assertForbidden();

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Keamanan']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Tugas Rahasia', 'progress' => 0]);
        $this->assertDatabaseCount('task_progress_logs', 0);
    }
}
