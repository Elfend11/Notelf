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

class Phase5AcademicSuiteTest extends TestCase
{
    use RefreshDatabase;

    private function makeCourse(User $user, string $name = 'Basis Data', array $attributes = []): Course
    {
        return Course::create([
            'user_id' => $user->id,
            'name' => $name,
            ...$attributes,
        ]);
    }

    public function test_guest_is_redirected_from_phase_5_routes(): void
    {
        foreach (['/courses', '/calendar', '/recap', '/insights'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->post('/courses', ['name' => 'Basis Data'])->assertRedirect('/login');
        $this->get('/tasks')->assertRedirect('/login');
        $this->get('/schedules')->assertRedirect('/login');
        $this->get('/notes')->assertRedirect('/login');
    }

    public function test_phase_5_pages_render_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $pages = [
            '/' => 'Dashboard',
            '/courses' => 'Courses/Index',
            '/schedules' => 'Schedules/Index',
            '/tasks' => 'Tasks/Index',
            '/notes' => 'Notes/Index',
            '/calendar' => 'Calendar/Index',
            '/recap' => 'Recap/Index',
            '/insights' => 'Insights/Index',
        ];

        foreach ($pages as $url => $component) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_course_crud_unique_name_and_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/courses', [
            'name' => 'Basis Data',
            'code' => 'IF-304',
            'lecturer' => 'Dosen A',
            'sks' => 3,
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Relasi, normalisasi, SQL.',
        ])->assertSessionHasNoErrors();

        $course = Course::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)
            ->get("/courses/{$course->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courses/Show')
                ->where('course.name', 'Basis Data')
                ->where('course.code', 'IF-304')
                ->where('course.sks', 3)
            );

        // Nama mata kuliah unik per user.
        $this->actingAs($owner)->post('/courses', [
            'name' => 'Basis Data',
        ])->assertSessionHasErrors('name');

        // User lain boleh memakai nama yang sama, tetapi tidak boleh mengakses course milik owner.
        $this->actingAs($other)->post('/courses', [
            'name' => 'Basis Data',
        ])->assertSessionHasNoErrors();

        $this->actingAs($other)->get("/courses/{$course->id}")->assertForbidden();
        $this->actingAs($other)->put("/courses/{$course->id}", ['name' => 'Diretas'])->assertForbidden();
        $this->actingAs($other)->delete("/courses/{$course->id}")->assertForbidden();
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Basis Data']);

        // Update hanya course milik sendiri dan index terisolasi per user.
        $this->actingAs($owner)->put("/courses/{$course->id}", [
            'name' => 'Basis Data Lanjut',
            'code' => 'IF-305',
            'lecturer' => 'Dosen B',
            'sks' => 4,
            'semester' => 'Genap 2026/2027',
            'description' => 'Query lanjut dan indeks.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Basis Data Lanjut',
            'code' => 'IF-305',
            'sks' => 4,
        ]);

        $this->actingAs($owner)
            ->get('/courses')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courses/Index')
                ->has('courses', 1)
                ->where('courses.0.name', 'Basis Data Lanjut')
            );

        $this->actingAs($other)
            ->get('/courses')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courses/Index')
                ->has('courses', 1)
                ->where('courses.0.name', 'Basis Data')
            );
    }

    public function test_course_rename_syncs_snapshots_and_delete_preserves_snapshot(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/courses', [
            'name' => 'Basis Data',
            'lecturer' => 'Dosen A',
        ])->assertSessionHasNoErrors();

        $course = Course::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post('/schedules', [
            'course_id' => $course->id,
            'day' => 'Senin',
            'start_time' => '08:00',
            'end_time' => '09:40',
            'room' => 'R.201',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Tugas Relasi',
            'deadline' => '2027-01-10',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post('/notes', [
            'course_id' => $course->id,
            'title' => 'Catatan Normalisasi',
            'content' => '1NF, 2NF, 3NF.',
        ])->assertSessionHasNoErrors();

        $schedule = Schedule::where('user_id', $user->id)->firstOrFail();
        $task = Task::where('user_id', $user->id)->firstOrFail();
        $note = Note::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($course->id, $schedule->course_id);
        $this->assertSame($course->id, $task->course_id);
        $this->assertSame($course->id, $note->course_id);
        $this->assertSame('Basis Data', $schedule->course_name);
        $this->assertSame('Basis Data', $task->course_name);
        $this->assertSame('Basis Data', $note->course_name);

        $this->actingAs($user)->put("/courses/{$course->id}", [
            'name' => 'Basis Data Lanjut',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Basis Data Lanjut', $schedule->fresh()->course_name);
        $this->assertSame('Basis Data Lanjut', $task->fresh()->course_name);
        $this->assertSame('Basis Data Lanjut', $note->fresh()->course_name);
        $this->assertSame($course->id, $schedule->fresh()->course_id);
        $this->assertSame($course->id, $task->fresh()->course_id);
        $this->assertSame($course->id, $note->fresh()->course_id);

        $this->actingAs($user)->delete("/courses/{$course->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);

        foreach ([$schedule->fresh(), $task->fresh(), $note->fresh()] as $record) {
            $this->assertNotNull($record);
            $this->assertNull($record->course_id);
            $this->assertSame('Basis Data Lanjut', $record->course_name);
        }
    }

    public function test_legacy_course_name_payloads_create_and_reuse_course_per_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/schedules', [
            'course_name' => 'Algoritma',
            'day' => 'Senin',
            'start_time' => '08:00',
            'end_time' => '09:40',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post('/tasks', [
            'course_name' => 'Algoritma',
            'title' => 'Tugas Sorting',
            'deadline' => '2027-01-12',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post('/notes', [
            'course_name' => 'Algoritma',
            'title' => 'Catatan Kompleksitas',
            'content' => 'Big-O.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Course::where('user_id', $user->id)->count());
        $course = Course::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Algoritma', $course->name);

        $schedule = Schedule::where('user_id', $user->id)->firstOrFail();
        $task = Task::where('user_id', $user->id)->firstOrFail();
        $note = Note::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($course->id, $schedule->course_id);
        $this->assertSame($course->id, $task->course_id);
        $this->assertSame($course->id, $note->course_id);

        // Nama yang sama untuk user berbeda harus membuat course terpisah.
        $this->actingAs($other)->post('/tasks', [
            'course_name' => 'Algoritma',
            'title' => 'Tugas Milik Lain',
            'deadline' => '2027-01-12',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Course::where('user_id', $other->id)->count());
        $this->assertSame(2, Course::count());
        $otherCourse = Course::where('user_id', $other->id)->firstOrFail();
        $this->assertSame($otherCourse->id, Task::where('user_id', $other->id)->firstOrFail()->course_id);
    }

    public function test_cross_user_course_id_is_rejected_on_schedule_task_and_note(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $ownerCourse = $this->makeCourse($owner, 'Basis Data');

        $this->actingAs($attacker)->post('/schedules', [
            'course_id' => $ownerCourse->id,
            'day' => 'Selasa',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertSessionHasErrors('course_id');

        $this->actingAs($attacker)->post('/tasks', [
            'course_id' => $ownerCourse->id,
            'title' => 'Tugas Titipan',
            'deadline' => '2027-01-15',
        ])->assertSessionHasErrors('course_id');

        $this->actingAs($attacker)->post('/notes', [
            'course_id' => $ownerCourse->id,
            'title' => 'Catatan Titipan',
            'content' => 'Isi.',
        ])->assertSessionHasErrors('course_id');

        $this->assertDatabaseMissing('schedules', ['user_id' => $attacker->id]);
        $this->assertDatabaseMissing('tasks', ['user_id' => $attacker->id]);
        $this->assertDatabaseMissing('notes', ['user_id' => $attacker->id]);

        $attackerTask = Task::create([
            'user_id' => $attacker->id,
            'course_name' => 'Mata Kuliah Sendiri',
            'title' => 'Tugas Sendiri',
            'deadline' => '2027-01-20',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $this->actingAs($attacker)->put("/tasks/{$attackerTask->id}", [
            'course_id' => $ownerCourse->id,
            'title' => 'Tugas Sendiri',
            'deadline' => '2027-01-20',
        ])->assertSessionHasErrors('course_id');

        $this->assertSame('Mata Kuliah Sendiri', $attackerTask->fresh()->course_name);
        $this->assertNull($attackerTask->fresh()->course_id);
    }

    public function test_schedule_and_note_using_course_id_and_cross_user_record_access_is_blocked(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $first = $this->makeCourse($owner, 'Basis Data');
        $second = $this->makeCourse($owner, 'Jaringan Komputer');

        $this->actingAs($owner)->post('/schedules', [
            'course_id' => $first->id,
            'day' => 'Rabu',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'room' => 'Lab 2',
        ])->assertSessionHasNoErrors();

        $schedule = Schedule::where('user_id', $owner->id)->firstOrFail();
        $this->assertSame($first->id, $schedule->course_id);
        $this->assertSame('Basis Data', $schedule->course_name);

        $this->actingAs($owner)->put("/schedules/{$schedule->id}", [
            'course_id' => $second->id,
            'day' => 'Rabu',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'room' => 'Lab 3',
        ])->assertSessionHasNoErrors();

        $this->assertSame($second->id, $schedule->fresh()->course_id);
        $this->assertSame('Jaringan Komputer', $schedule->fresh()->course_name);

        $this->actingAs($owner)->post('/notes', [
            'course_id' => $first->id,
            'title' => 'Catatan Basis Data',
            'content' => 'Materi awal.',
            'note_date' => '2026-12-01',
        ])->assertSessionHasNoErrors();

        $note = Note::where('user_id', $owner->id)->firstOrFail();
        $this->assertSame($first->id, $note->course_id);
        $this->assertSame('Basis Data', $note->course_name);

        $this->actingAs($owner)->put("/notes/{$note->id}", [
            'course_id' => $second->id,
            'title' => 'Catatan Jaringan',
            'content' => 'Materi pindah.',
        ])->assertSessionHasNoErrors();

        $this->assertSame($second->id, $note->fresh()->course_id);
        $this->assertSame('Jaringan Komputer', $note->fresh()->course_name);
        $this->assertSame('2026-12-01', $note->fresh()->note_date->format('Y-m-d'));

        // Record milik owner tidak boleh diubah/dihapus user lain.
        $this->actingAs($other)->put("/schedules/{$schedule->id}", [
            'course_id' => $second->id,
            'day' => 'Rabu',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ])->assertForbidden();
        $this->actingAs($other)->delete("/schedules/{$schedule->id}")->assertForbidden();
        $this->actingAs($other)->put("/notes/{$note->id}", [
            'course_id' => $second->id,
            'title' => 'Diretas',
            'content' => 'Diretas.',
        ])->assertForbidden();
        $this->actingAs($other)->delete("/notes/{$note->id}")->assertForbidden();

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id]);
        $this->assertDatabaseHas('notes', ['id' => $note->id, 'title' => 'Catatan Jaringan']);
    }

    public function test_task_progress_invariants_on_create_update_and_toggle(): void
    {
        $user = User::factory()->create();

        // Progres 100% saat create => status selesai + completed_at terisi.
        $this->actingAs($user)->post('/tasks', [
            'course_name' => 'Matematika',
            'title' => 'Tugas Progres Penuh',
            'deadline' => '2027-02-01',
            'status' => 'belum',
            'progress' => 100,
        ])->assertSessionHasNoErrors();

        $full = Task::where('title', 'Tugas Progres Penuh')->firstOrFail();
        $this->assertSame('selesai', $full->status);
        $this->assertSame(100, $full->progress);
        $this->assertNotNull($full->completed_at);

        // Status selesai saat create => progres dipaksa 100.
        $this->actingAs($user)->post('/tasks', [
            'course_name' => 'Matematika',
            'title' => 'Tugas Status Selesai',
            'deadline' => '2027-02-02',
            'status' => 'selesai',
            'progress' => 0,
        ])->assertSessionHasNoErrors();

        $done = Task::where('title', 'Tugas Status Selesai')->firstOrFail();
        $this->assertSame('selesai', $done->status);
        $this->assertSame(100, $done->progress);
        $this->assertNotNull($done->completed_at);

        // Status belum + progres > 0 => sedang.
        $this->actingAs($user)->post('/tasks', [
            'course_name' => 'Matematika',
            'title' => 'Tugas Sedang Jalan',
            'deadline' => '2027-02-03',
            'status' => 'belum',
            'progress' => 40,
        ])->assertSessionHasNoErrors();

        $inProgress = Task::where('title', 'Tugas Sedang Jalan')->firstOrFail();
        $this->assertSame('sedang', $inProgress->status);
        $this->assertSame(40, $inProgress->progress);
        $this->assertNull($inProgress->completed_at);

        // Status menunggu tetap dipertahankan bila progres 0.
        $this->actingAs($user)->post('/tasks', [
            'course_name' => 'Matematika',
            'title' => 'Tugas Menunggu',
            'deadline' => '2027-02-04',
            'status' => 'menunggu',
            'progress' => 0,
        ])->assertSessionHasNoErrors();

        $waiting = Task::where('title', 'Tugas Menunggu')->firstOrFail();
        $this->assertSame('menunggu', $waiting->status);
        $this->assertSame(0, $waiting->progress);
        $this->assertNull($waiting->completed_at);

        // Update ke selesai tanpa progress => progres 100 + completed_at terisi.
        $this->actingAs($user)->put("/tasks/{$inProgress->id}", [
            'course_name' => 'Matematika',
            'title' => 'Tugas Sedang Jalan',
            'deadline' => '2027-02-05',
            'status' => 'selesai',
        ])->assertSessionHasNoErrors();

        $inProgress->refresh();
        $this->assertSame('selesai', $inProgress->status);
        $this->assertSame(100, $inProgress->progress);
        $this->assertNotNull($inProgress->completed_at);

        // Update kembali ke belum + progres 50 => sedang, completed_at dikosongkan.
        $this->actingAs($user)->put("/tasks/{$inProgress->id}", [
            'course_name' => 'Matematika',
            'title' => 'Tugas Sedang Jalan',
            'deadline' => '2027-02-05',
            'status' => 'belum',
            'progress' => 50,
        ])->assertSessionHasNoErrors();

        $inProgress->refresh();
        $this->assertSame('sedang', $inProgress->status);
        $this->assertSame(50, $inProgress->progress);
        $this->assertNull($inProgress->completed_at);

        // Toggle menyelesaikan dan membatalkan dengan tetap menjaga invarian.
        $this->actingAs($user)->patch("/tasks/{$full->id}/toggle")->assertSessionHasNoErrors();
        $full->refresh();
        $this->assertSame('belum', $full->status);
        $this->assertSame(0, $full->progress);
        $this->assertNull($full->completed_at);

        $this->actingAs($user)->patch("/tasks/{$full->id}/toggle")->assertSessionHasNoErrors();
        $full->refresh();
        $this->assertSame('selesai', $full->status);
        $this->assertSame(100, $full->progress);
        $this->assertNotNull($full->completed_at);
    }

    public function test_progress_logs_are_append_only_and_update_task_progress(): void
    {
        $user = User::factory()->create();
        $course = $this->makeCourse($user, 'Basis Data');

        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Tugas Log Progres',
            'deadline' => '2027-03-01',
        ])->assertSessionHasNoErrors();

        $task = Task::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-10',
            'progress' => 35,
            'activity' => 'Membaca materi normalisasi',
            'result' => 'Paham 1NF-3NF',
            'obstacle' => 'Waktu terbatas',
            'next_plan' => 'Latihan soal',
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('sedang', $task->status);
        $this->assertSame(35, $task->progress);
        $this->assertNull($task->completed_at);

        $log = TaskProgressLog::where('task_id', $task->id)->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('2026-12-10', $log->log_date->format('Y-m-d'));
        $this->assertSame('Membaca materi normalisasi', $log->activity);
        $this->assertSame('Paham 1NF-3NF', $log->result);
        $this->assertSame('Waktu terbatas', $log->obstacle);
        $this->assertSame('Latihan soal', $log->next_plan);
        $this->assertSame(35, $log->progress);

        $this->actingAs($user)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-11',
            'progress' => 70,
            'activity' => 'Latihan soal SQL',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, TaskProgressLog::where('task_id', $task->id)->count());
        $this->assertSame(70, $task->fresh()->progress);
        $this->assertSame('sedang', $task->fresh()->status);

        // Mencapai 100% via log => selesai.
        $this->actingAs($user)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-12',
            'progress' => 100,
            'activity' => 'Revisi akhir',
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame(3, TaskProgressLog::where('task_id', $task->id)->count());
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertNotNull($task->completed_at);

        // Log tanpa progress memakai progres saat ini dan tetap append-only.
        $existingCompletedAt = $task->completed_at;
        $this->actingAs($user)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-13',
            'activity' => 'Catatan tambahan setelah selesai',
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame(4, TaskProgressLog::where('task_id', $task->id)->count());
        $this->assertSame('selesai', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertTrue($existingCompletedAt->equalTo($task->completed_at));

        // Toggle membatalkan tugas tidak menghapus riwayat log.
        $this->actingAs($user)->patch("/tasks/{$task->id}/toggle")->assertSessionHasNoErrors();
        $this->assertSame('belum', $task->fresh()->status);
        $this->assertSame(0, $task->fresh()->progress);
        $this->assertSame(4, TaskProgressLog::where('task_id', $task->id)->count());
    }

    public function test_progress_log_cross_user_and_validation_are_blocked(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::create([
            'user_id' => $owner->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Rahasia',
            'deadline' => '2027-03-01',
            'status' => 'belum',
            'progress' => 0,
        ]);

        $this->actingAs($other)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => '2026-12-10',
            'progress' => 50,
            'activity' => 'Menyusup',
        ])->assertForbidden();

        $this->assertSame(0, TaskProgressLog::count());
        $this->assertSame(0, $task->fresh()->progress);

        $this->actingAs($owner)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => 'bukan-tanggal',
            'progress' => 150,
        ])->assertSessionHasErrors(['activity', 'log_date', 'progress']);

        $this->assertSame(0, TaskProgressLog::count());
        $this->assertSame(0, $task->fresh()->progress);
    }

    public function test_calendar_aggregates_owner_events_for_month(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $course = $this->makeCourse($owner, 'Basis Data');

        // Bulan Desember 2026: grid 2026-11-30 s.d. 2027-01-03, Rabu: 2, 9, 16, 23, 30 (5 kali).
        Schedule::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'lecturer' => 'Dosen A',
            'day' => 'Rabu',
            'start_time' => '08:00:00',
            'end_time' => '09:40:00',
            'room' => 'R.201',
        ]);

        Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Selesai',
            'deadline' => '2026-12-15',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-16 09:00:00',
        ]);

        Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Aktif',
            'deadline' => '2026-12-20',
            'status' => 'belum',
            'progress' => 0,
            'completed_at' => null,
        ]);

        Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas Rahasia Pengguna Lain',
            'deadline' => '2026-12-15',
            'status' => 'belum',
            'progress' => 0,
            'completed_at' => null,
        ]);

        $this->actingAs($owner)
            ->get('/calendar?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Calendar/Index')
                ->where('month', '2026-12')
                ->where('gridStart', '2026-11-30')
                ->where('gridEnd', '2027-01-03')
                ->where('summary.schedule', 5)
                ->where('summary.deadline', 2)
                ->where('summary.completed', 1)
                ->has('events', 8)
                ->where('events', fn ($events) => collect($events)->where('type', 'schedule')->count() === 5
                    && collect($events)->where('type', 'deadline')->count() === 2
                    && collect($events)->where('type', 'completed')->count() === 1
                    && collect($events)->contains(fn ($event) => $event['type'] === 'completed'
                        && $event['title'] === 'Tugas Selesai'
                        && $event['date'] === '2026-12-16')
                    && ! collect($events)->contains('title', 'Tugas Rahasia Pengguna Lain')
                )
            );
    }

    public function test_monthly_recap_summarizes_owner_tasks(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $course = $this->makeCourse($owner, 'Basis Data');

        Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Desember Selesai',
            'deadline' => '2026-12-10',
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => '2026-12-09 10:00:00',
        ]);

        Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Desember Jalan',
            'deadline' => '2026-12-20',
            'status' => 'sedang',
            'progress' => 40,
            'completed_at' => null,
        ]);

        Task::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'course_name' => 'Basis Data',
            'title' => 'Tugas Januari',
            'deadline' => '2027-01-05',
            'status' => 'belum',
            'progress' => 0,
            'completed_at' => null,
        ]);

        Task::create([
            'user_id' => $other->id,
            'course_name' => 'Rahasia',
            'title' => 'Tugas Rahasia Pengguna Lain',
            'deadline' => '2026-12-15',
            'status' => 'belum',
            'progress' => 0,
            'completed_at' => null,
        ]);

        $this->actingAs($owner)
            ->get('/recap?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Recap/Index')
                ->where('recap.period', '2026-12')
                ->where('recap.summary.total', 2)
                ->where('recap.summary.selesai', 1)
                ->where('recap.summary.sedang', 1)
                ->where('recap.summary.belum', 0)
                ->where('recap.summary.completion_rate', 50)
                ->where('recap.summary.avg_progress', fn ($value) => (float) $value === 70.0)
                ->has('recap.by_course', 1)
                ->where('recap.by_course.0.course_name', 'Basis Data')
                ->where('recap.by_course.0.total', 2)
                ->where('recap.by_course.0.selesai', 1)
                ->has('recap.trend', 6)
                ->where('recap.trend.5.month', '2026-12')
                ->where('recap.trend.5.total', 2)
                ->where('recap.trend.5.selesai', 1)
                ->has('tasks', 2)
                ->where('tasks', fn ($tasks) => collect($tasks)->pluck('title')->sort()->values()->all()
                    === ['Tugas Desember Jalan', 'Tugas Desember Selesai'])
                ->where('prevMonth', '2026-11')
                ->where('nextMonth', '2027-01')
            );
    }

    public function test_insights_and_dashboard_show_phase_5_statistics(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Makassar'));

        try {
            $this->actingAs($owner)->post('/courses', [
                'name' => 'Basis Data',
                'code' => 'IF-304',
            ])->assertSessionHasNoErrors();

            $course = Course::where('user_id', $owner->id)->firstOrFail();

            $this->actingAs($owner)->post('/schedules', [
                'course_id' => $course->id,
                'day' => 'Selasa',
                'start_time' => '08:00',
                'end_time' => '09:40',
                'room' => 'R.201',
            ])->assertSessionHasNoErrors();

            $this->actingAs($owner)->post('/notes', [
                'course_id' => $course->id,
                'title' => 'Catatan Basis Data',
                'content' => 'Materi indeks.',
            ])->assertSessionHasNoErrors();

            // Selesai tepat waktu: completed_at 2026-12-15 <= deadline 2026-12-17.
            $this->actingAs($owner)->post('/tasks', [
                'course_id' => $course->id,
                'title' => 'Tugas Tepat Waktu',
                'deadline' => '2026-12-17',
                'status' => 'selesai',
            ])->assertSessionHasNoErrors();

            // Terlambat dan masih berjalan: deadline 2026-12-13, progres 70 via log.
            $this->actingAs($owner)->post('/tasks', [
                'course_id' => $course->id,
                'title' => 'Tugas Terlambat',
                'deadline' => '2026-12-13',
                'status' => 'sedang',
                'progress' => 40,
            ])->assertSessionHasNoErrors();

            $overdueTask = Task::where('user_id', $owner->id)->where('title', 'Tugas Terlambat')->firstOrFail();

            $this->actingAs($owner)->post("/tasks/{$overdueTask->id}/progress-logs", [
                'log_date' => '2026-12-15',
                'progress' => 70,
                'activity' => 'Mengerjakan bab 2',
            ])->assertSessionHasNoErrors();

            // Tenggat dalam 7 hari ke depan.
            $this->actingAs($owner)->post('/tasks', [
                'course_id' => $course->id,
                'title' => 'Tugas Minggu Ini',
                'deadline' => '2026-12-18',
                'status' => 'belum',
            ])->assertSessionHasNoErrors();

            // Data user lain tidak boleh ikut terhitung.
            $this->actingAs($other)->post('/tasks', [
                'course_name' => 'Rahasia',
                'title' => 'Tugas Pengguna Lain',
                'deadline' => '2026-12-13',
                'status' => 'sedang',
                'progress' => 20,
            ])->assertSessionHasNoErrors();

            $otherTask = Task::where('user_id', $other->id)->firstOrFail();
            $this->actingAs($other)->post("/tasks/{$otherTask->id}/progress-logs", [
                'log_date' => '2026-12-15',
                'progress' => 50,
                'activity' => 'Aktivitas pengguna lain',
            ])->assertSessionHasNoErrors();

            $this->actingAs($owner)
                ->get('/insights')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Insights/Index')
                    ->where('insights.totals.tasks', 3)
                    ->where('insights.totals.completed', 1)
                    ->where('insights.totals.active', 2)
                    ->where('insights.totals.overdue', 1)
                    ->where('insights.totals.upcoming_week', 1)
                    ->where('insights.totals.completion_rate', 33)
                    ->where('insights.totals.avg_progress', fn ($value) => (float) $value === 56.7)
                    ->where('insights.totals.on_time_completions', 1)
                    ->where('insights.totals.late_completions', 0)
                    ->where('insights.totals.courses', 1)
                    ->where('insights.totals.schedules', 1)
                    ->where('insights.totals.notes', 1)
                    ->where('insights.totals.logs', 1)
                    ->where('insights.totals.logs_last_30_days', 1)
                    ->where('insights.totals.active_log_days_30', 1)
                    ->has('insights.weekly_activity', 8)
                    ->where('insights.weekly_activity.7.logs', 1)
                    ->where('insights.weekly_activity.7.completed', 1)
                    ->has('insights.per_course', 1)
                    ->where('insights.per_course.0.course_name', 'Basis Data')
                    ->where('insights.per_course.0.total', 3)
                    ->where('insights.per_course.0.selesai', 1)
                    ->where('insights.per_course.0.completion_rate', 33)
                    ->where('insights.monthly_summary.total', 3)
                    ->where('insights.monthly_summary.selesai', 1)
                    ->where('insights.monthly_summary.sedang', 1)
                    ->where('insights.monthly_summary.belum', 1)
                    ->where('insights.statements', fn ($statements) => count($statements) === 5
                        && str_contains($statements[0], 'Dari 3 tugas, 1 sudah selesai (33%)')
                    )
                );

            $this->actingAs($owner)
                ->get('/')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Dashboard')
                    ->has('courses', 1)
                    ->where('courses.0.name', 'Basis Data')
                    ->has('todaySchedule', 1)
                    ->where('todaySchedule.0.course_name', 'Basis Data')
                    ->has('pendingTasks', 2)
                    ->has('activeTasks', 2)
                    ->where('pendingCount', 2)
                    ->where('overdueCount', 1)
                    ->where('inProgressCount', 1)
                    ->where('monthlySummary.total', 3)
                    ->where('monthlySummary.selesai', 1)
                    ->where('monthlySummary.sedang', 1)
                    ->where('monthlySummary.belum', 1)
                    ->where('overallSummary.total', 3)
                    ->where('overallSummary.completion_rate', 33)
                );
        } finally {
            $this->travelBack();
        }
    }

    public function test_validation_errors_for_phase_5_forms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/courses', [
            'name' => '',
            'sks' => 25,
        ])->assertSessionHasErrors(['name', 'sks']);

        $this->actingAs($user)->post('/schedules', [
            'course_name' => '',
            'day' => 'Hari Tidak Ada',
            'start_time' => '10:00',
            'end_time' => '09:00',
        ])->assertSessionHasErrors(['course_name', 'day', 'end_time']);

        $this->actingAs($user)->post('/tasks', [
            'course_name' => '',
            'title' => '',
            'deadline' => 'bukan-tanggal',
            'status' => 'tidak-dikenal',
            'progress' => 150,
        ])->assertSessionHasErrors(['course_name', 'title', 'deadline', 'status', 'progress']);

        $this->actingAs($user)->post('/notes', [
            'course_name' => '',
            'title' => '',
            'content' => '',
            'note_date' => 'bukan-tanggal',
        ])->assertSessionHasErrors(['course_name', 'title', 'content', 'note_date']);

        $course = $this->makeCourse($user, 'Basis Data');
        $this->actingAs($user)->post('/tasks', [
            'course_id' => $course->id,
            'title' => 'Tugas Valid',
            'deadline' => '2027-03-01',
        ])->assertSessionHasNoErrors();

        $task = Task::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->post("/tasks/{$task->id}/progress-logs", [
            'log_date' => 'tanggal-salah',
            'progress' => 101,
            'activity' => '',
        ])->assertSessionHasErrors(['log_date', 'progress', 'activity']);
    }
}
