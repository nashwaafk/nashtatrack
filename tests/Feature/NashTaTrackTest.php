<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jalankan: php artisan test
 * Menguji login, hak akses, progres & verifikasi tugas, kesehatan proyek, keterlambatan, dan ekspor.
 */
class NashTaTrackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();   // tidak perlu npm run build saat testing
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $email): User
    {
        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_login_dengan_email_dan_password(): void
    {
        $this->post('/login', ['email' => 'pm@nashtatrack.demo', 'password' => 'Demo123!'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_ditolak_jika_password_salah(): void
    {
        $this->post('/login', ['email' => 'pm@nashtatrack.demo', 'password' => 'salah123'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_engineer_tidak_bisa_membuka_halaman_pm(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->get('/pm/projects')->assertForbidden();
        $this->get('/pm/verification')->assertForbidden();
    }

    public function test_semua_dashboard_bisa_dibuka(): void
    {
        foreach (['engineer@nashtatrack.demo', 'pm@nashtatrack.demo', 'owner@nashtatrack.demo', 'admin.hr@nashtatrack.demo'] as $email) {
            $this->as($email);
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_engineer_update_progres_100_menjadi_menunggu_verifikasi(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $user = $this->as('engineer@nashtatrack.demo');
        
        /** @var \App\Models\Task $task */
        $task = $user->tasks()->where('status', 'Dalam Proses')->whereNull('issue')->first();

        $this->put("/engineer/tasks/{$task->id}", [
            'progress' => 100,
            'description' => 'Pekerjaan selesai dan sudah diuji.',
            'evidence' => \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),   // wajib di 100%
        ])->assertRedirect('/engineer/tasks');

        $task->refresh();
        $this->assertSame('Menunggu Verifikasi', $task->status);
        $this->assertTrue($task->last_activity_at->isToday());
    }

    public function test_pm_memverifikasi_tugas(): void
    {
        $this->as('pm@nashtatrack.demo');
        $task = \App\Models\Task::where('status', 'Menunggu Verifikasi')->first();

        $this->post("/pm/verification/{$task->id}/approve")->assertRedirect('/pm/verification');
        $this->assertSame('Terverifikasi', $task->fresh()->status);
    }

    public function test_kesehatan_proyek_terlambat_kritis(): void
    {
        $health = Project::where('code', 'PRJ-004')->first()->healthInfo();   // lewat tenggat 12 hari

        $this->assertSame('Kritis', $health['status']);
        $this->assertStringContainsString('Lewat tenggat 12 hari', $health['reason']);
    }

    public function test_keterlambatan_proyek_dihitung_otomatis(): void
    {
        $schedule = Project::where('code', 'PRJ-004')->first()->scheduleInfo();   // tenggat 12 hari lalu

        $this->assertSame(12, $schedule['late']);
        $this->assertSame('Terlambat 12 hari', $schedule['state']);
    }

    public function test_export_csv_laporan(): void
    {
        $this->as('pm@nashtatrack.demo');
        foreach (['task', 'attendance', 'project'] as $type) {
            $this->get("/pm/reports/export?type={$type}&format=csv")
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_proyek_direncanakan_otomatis_berjalan_saat_tugas_mulai_dikerjakan(): void
    {
        $project = Project::first();
        $project->tasks()->delete();                       // proyek baru: belum ada tugas
        $project->update(['status' => 'Direncanakan']);
        $engineer = User::where('role', 'engineer')->first();
        $task = $project->tasks()->create(['assignee_id' => $engineer->id, 'name' => 'Tugas baru uji status',
            'due_date' => today()->addDays(5), 'status' => \App\Models\Task::ASSIGNED, 'progress' => 0]);

        $this->assertSame('Direncanakan', $project->fresh()->status);   // baru ditugaskan → belum berubah

        $task->update(['status' => \App\Models\Task::IN_PROGRESS, 'progress' => 10]);

        $this->assertSame('Berjalan', $project->fresh()->status);
    }

    public function test_fitur_lembur_sudah_dihapus(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('overtimes'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'salary'));

        $this->as('engineer@nashtatrack.demo');
        $this->get('/engineer/overtimes')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee('Lembur');
    }
    
    public function test_fitur_laporan_harian_sudah_dihapus(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('timesheets'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('timesheet_lines'));

        $this->as('engineer@nashtatrack.demo');
                $this->get('/engineer/timesheets')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee('Laporan Harian');
    }

    public function test_proyek_otomatis_selesai_saat_semua_tugas_terverifikasi(): void
    {
        $project = Project::first();
        $project->tasks()->update(['status' => \App\Models\Task::VERIFIED, 'progress' => 100]);
        
        /** @var \App\Models\Task $last */
        $last = $project->tasks()->first();
        $last->update(['status' => \App\Models\Task::WAITING]);
        $this->assertSame('Berjalan', $project->fresh()->status);

        $last->update(['status' => \App\Models\Task::VERIFIED]);   // tugas terakhir diverifikasi PM

        $this->assertSame('Selesai', $project->fresh()->status);
        $this->assertSame('Selesai', $project->fresh()->statusLabel());
    }
    public function test_admin_hapus_absensi_dan_engineer_dapat_notifikasi_absen_ulang(): void
    {
        $engineer = User::where('email', 'engineer@nashtatrack.demo')->first();
        $attendance = $engineer->attendances()->whereDate('date', today())->first()
            ?? $engineer->attendances()->create(['date' => today(), 'check_in' => '08:10', 'status' => 'Hadir', 'location' => 'Uji']);

        $this->as('admin.hr@nashtatrack.demo');
        $this->delete("/admin/attendance/{$attendance->id}", ['reason' => 'Lokasi absensi tidak sesuai'])->assertRedirect();
        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
        $this->assertCount(1, $engineer->fresh()->unreadNotifications);

        $this->as('engineer@nashtatrack.demo');
        $this->get('/dashboard')->assertOk()->assertSee('dihapus oleh Admin/HR')->assertSee('Absen ulang');

        $notice = $engineer->fresh()->unreadNotifications->first();
        $this->post("/engineer/notifications/{$notice->id}/read")->assertRedirect('/engineer/attendance');
        $this->assertCount(0, $engineer->fresh()->unreadNotifications);
    }

    public function test_owner_melihat_top_5_kehadiran(): void
    {
        $this->as('owner@nashtatrack.demo');
        $this->get('/owner/productivity')->assertOk()
            ->assertSee('Top 5 Karyawan Produktif')
            ->assertSee('Data Kehadiran Karyawan')
            ->assertViewHas('top', fn ($top) => $top->count() <= 5);
    }
}
