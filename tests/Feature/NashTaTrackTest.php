<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Timesheet;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jalankan: php artisan test
 * Menguji login, hak akses, laporan harian (tanpa jam), kesehatan proyek, keterlambatan, dan ekspor.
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
        $this->get('/pm/timesheets')->assertForbidden();
    }

    public function test_semua_dashboard_bisa_dibuka(): void
    {
        foreach (['engineer@nashtatrack.demo', 'pm@nashtatrack.demo', 'owner@nashtatrack.demo', 'admin.hr@nashtatrack.demo'] as $email) {
            $this->as($email);
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_engineer_mengajukan_laporan_harian_tanpa_jam(): void
    {
        $user = $this->as('engineer@nashtatrack.demo');
        $task = $user->tasks()->where('status', '!=', 'Terverifikasi')->first();

        $this->post('/engineer/timesheets', [
            'work_date' => today()->subDays(5)->toDateString(),
            'action' => 'submit',
            'lines' => [['task_id' => $task->id, 'activity' => 'Uji coba fitur']],
        ])->assertRedirect('/engineer/timesheets');

        $ts = Timesheet::latest('id')->first();
        $this->assertSame(Timesheet::SUBMITTED, $ts->status);
        $this->assertSame(1, $ts->lines()->count());
    }

    public function test_pm_menyetujui_laporan_harian(): void
    {
        $this->as('pm@nashtatrack.demo');
        $ts = Timesheet::where('status', Timesheet::SUBMITTED)->first();

        $this->post("/pm/timesheets/{$ts->id}/approve")->assertRedirect('/pm/timesheets');
        $this->assertSame(Timesheet::APPROVED, $ts->fresh()->status);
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
        foreach (['task', 'timesheet', 'attendance', 'project'] as $type) {
            $this->get("/pm/reports/export?type={$type}&format=csv")
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_proyek_direncanakan_otomatis_berjalan_saat_tugas_mulai_dikerjakan(): void
    {
        $project = \App\Models\Project::first();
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
}
