<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotelfSecurityAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/schedules')->assertRedirect('/login');
        $this->get('/tasks')->assertRedirect('/login');
        $this->get('/notes')->assertRedirect('/login');
    }

    public function test_user_can_register_and_access_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->get('/')->assertStatus(200);
    }

    public function test_schedule_conflict_and_time_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/schedules', [
            'course_name' => 'Basis Data',
            'day' => 'Senin',
            'start_time' => '09:00',
            'end_time' => '10:40',
            'room' => 'R.201',
        ])->assertSessionHasNoErrors();

        // Overlapping schedule must fail
        $this->actingAs($user)->post('/schedules', [
            'course_name' => 'Algoritma',
            'day' => 'Senin',
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])->assertSessionHasErrors('start_time');

        // Reversed time must fail
        $this->actingAs($user)->post('/schedules', [
            'course_name' => 'Jarkom',
            'day' => 'Selasa',
            'start_time' => '13:00',
            'end_time' => '11:00',
        ])->assertSessionHasErrors('end_time');
    }

    public function test_cross_user_idor_is_blocked(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Tugas Rahasia',
            'course_name' => 'Keamanan',
            'deadline' => '2027-01-10',
            'status' => 'belum',
        ]);

        $this->actingAs($attacker)->delete("/tasks/{$task->id}")->assertForbidden();
        $this->actingAs($attacker)->patch("/tasks/{$task->id}/toggle")->assertForbidden();
    }

    public function test_note_date_is_preserved_on_update(): void
    {
        $user = User::factory()->create();
        $note = Note::create([
            'user_id' => $user->id,
            'title' => 'Catatan Awal',
            'course_name' => 'Basis Data',
            'content' => 'Isi awal',
            'note_date' => '2025-01-15',
        ]);

        $this->actingAs($user)->put("/notes/{$note->id}", [
            'title' => 'Catatan Diperbarui',
            'course_name' => 'Basis Data',
            'content' => 'Isi baru',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2025-01-15', $note->fresh()->note_date->format('Y-m-d'));
    }

    public function test_php_upload_is_rejected_and_valid_pdf_is_protected(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        // Reject .php upload
        $phpFile = UploadedFile::fake()->create('evil.php', 10, 'application/x-php');
        $this->actingAs($owner)->post('/tasks', [
            'title' => 'Tugas Upload',
            'course_name' => 'Web',
            'deadline' => '2027-01-15',
            'attachment' => $phpFile,
        ])->assertSessionHasErrors('attachment');

        // Accept .pdf upload and block other user from downloading
        $pdfFile = UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf');
        $this->actingAs($owner)->post('/tasks', [
            'title' => 'Tugas PDF',
            'course_name' => 'Web',
            'deadline' => '2027-01-15',
            'attachment' => $pdfFile,
        ])->assertSessionHasNoErrors();

        $attachment = Attachment::first();
        $this->assertNotNull($attachment);
        $this->actingAs($other)->get("/attachments/{$attachment->id}")->assertForbidden();
        $this->actingAs($owner)->get("/attachments/{$attachment->id}")->assertOk();
        $this->actingAs($owner)->delete("/attachments/{$attachment->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_full_schedule_crud_and_read(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/schedules')->assertOk();
        $this->actingAs($user)->post('/schedules', [
            'course_name' => 'Pemrograman Web',
            'lecturer' => 'Dosen A',
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '09:40',
            'room' => 'Lab 1',
        ])->assertSessionHasNoErrors();

        $schedule = Schedule::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->put("/schedules/{$schedule->id}", [
            'course_name' => 'Pemrograman Web Lanjut',
            'lecturer' => 'Dosen B',
            'day' => 'Rabu',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room' => 'Lab 2',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Pemrograman Web Lanjut', $schedule->fresh()->course_name);

        $this->actingAs($user)->delete("/schedules/{$schedule->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_full_task_crud_toggle_and_filter(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tasks', [
            'title' => 'Laporan Akhir',
            'course_name' => 'RPL',
            'description' => 'Bab 1-3',
            'deadline' => '2027-02-01',
        ])->assertSessionHasNoErrors();

        $task = Task::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)->get('/tasks?status=belum')->assertOk();

        $this->actingAs($user)->patch("/tasks/{$task->id}/toggle")->assertSessionHasNoErrors();
        $this->assertSame('selesai', $task->fresh()->status);

        $this->actingAs($user)->put("/tasks/{$task->id}", [
            'title' => 'Laporan Final',
            'course_name' => 'RPL',
            'deadline' => '2027-02-05',
            'status' => 'selesai',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Laporan Final', $task->fresh()->title);

        $this->actingAs($user)->delete("/tasks/{$task->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_note_search_delete_and_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/notes', [
            'title' => 'Normalisasi DB',
            'course_name' => 'Basis Data',
            'content' => '1NF, 2NF, 3NF',
        ])->assertSessionHasNoErrors();

        $note = Note::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)->get('/notes?q=Normalisasi')->assertOk();

        $this->actingAs($user)->delete("/notes/{$note->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_auth_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
                ->assertSessionHasNoErrors();
        }
        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])->assertStatus(429);

        $resetPayload = [
            'token' => 'invalid-token',
            'email' => 'tidak-ada@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/reset-password', $resetPayload)->assertSessionHasErrors('email');
        }
        $this->post('/reset-password', $resetPayload)->assertStatus(429);

        $registerPayload = [
            'name' => 'User',
            'email' => 'tidak-valid',
            'password' => 'short',
            'password_confirmation' => 'short',
        ];
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', $registerPayload)->assertSessionHasErrors(['email', 'password']);
        }
        $this->post('/register', $registerPayload)->assertStatus(429);
    }

    public function test_dashboard_displays_actual_user_data_and_isolates_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $dayMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $todayIndo = $dayMap[now('Asia/Makassar')->format('l')] ?? 'Senin';

        Schedule::create([
            'user_id' => $userA->id,
            'course_name' => 'Kalkulus Lanjut',
            'day' => $todayIndo,
            'start_time' => '09:00',
            'end_time' => '10:40',
            'room' => 'R.301',
        ]);

        Task::create([
            'user_id' => $userA->id,
            'title' => 'Tugas Terlambat',
            'course_name' => 'Kalkulus Lanjut',
            'deadline' => now('Asia/Makassar')->subDay()->toDateString(),
            'status' => 'belum',
        ]);

        Note::create([
            'user_id' => $userA->id,
            'title' => 'Ringkasan Integral',
            'course_name' => 'Kalkulus Lanjut',
            'content' => 'Materi integral tentu',
            'note_date' => now('Asia/Makassar')->toDateString(),
        ]);

        $this->actingAs($userA)->get('/')
            ->assertOk()
            ->assertSee('Kalkulus Lanjut')
            ->assertSee('Tugas Terlambat')
            ->assertSee('Ringkasan Integral');

        $this->actingAs($userB)->get('/')
            ->assertOk()
            ->assertDontSee('Kalkulus Lanjut')
            ->assertDontSee('Tugas Terlambat')
            ->assertDontSee('Ringkasan Integral');
    }
}
