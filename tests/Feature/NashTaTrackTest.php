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
 * Menguji login, hak akses, transaksi timesheet, dan perhitungan "stok" anggaran jam.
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

    public function test_login_dengan_peran_yang_benar(): void
    {
        $this->post('/login', ['role' => 'pm', 'email' => 'pm@nashtatrack.demo', 'password' => 'Demo123!'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_ditolak_jika_peran_tidak_cocok(): void
    {
        $this->post('/login', ['role' => 'owner', 'email' => 'pm@nashtatrack.demo', 'password' => 'Demo123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_engineer_tidak_bisa_membuka_halaman_pm(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->get('/pm/projects')->assertForbidden();
    }

    public function test_semua_dashboard_bisa_dibuka(): void
    {
        foreach (['engineer@nashtatrack.demo', 'pm@nashtatrack.demo', 'owner@nashtatrack.demo', 'admin.hr@nashtatrack.demo'] as $email) {
            $this->as($email);
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_engineer_mengajukan_timesheet_dan_total_jam_terhitung(): void
    {
        $engineer = $this->as('engineer@nashtatrack.demo');
        $task = $engineer->tasks()->where('status', '!=', 'Terverifikasi')->first();

        $this->post('/engineer/timesheets', [
            'work_date' => today()->toDateString(),
            'action' => 'submit',
            'lines' => [['task_id' => $task->id, 'hours' => 2.5, 'activity' => 'Uji coba fitur']],
        ])->assertRedirect('/engineer/timesheets');

        $ts = Timesheet::where('user_id', $engineer->id)->whereDate('work_date', today())->first();
        $this->assertSame('Diajukan', $ts->status);
        $this->assertEquals(2.5, $ts->totalHours());
    }

    public function test_timesheet_lebih_dari_12_jam_ditolak_validasi(): void
    {
        $engineer = $this->as('engineer@nashtatrack.demo');
        $task = $engineer->tasks()->where('status', '!=', 'Terverifikasi')->first();

        $this->post('/engineer/timesheets', [
            'work_date' => today()->toDateString(),
            'action' => 'submit',
            'lines' => [['task_id' => $task->id, 'hours' => 13, 'activity' => 'Lembur panjang']],
        ])->assertSessionHasErrors('lines.0.hours');
    }

    public function test_persetujuan_timesheet_mengurangi_anggaran_jam(): void
    {
        $this->as('pm@nashtatrack.demo');
        $project = Project::where('code', 'PRJ-001')->first();
        $before = $project->budgetInfo()['left'];

        $ts = Timesheet::where('status', 'Diajukan')->whereHas('user', fn ($q) => $q->where('email', 'engineer@nashtatrack.demo'))->first();
        $hoursForProject = $ts->lines()->whereHas('task', fn ($q) => $q->where('project_id', $project->id))->sum('hours');

        $this->post("/pm/timesheets/{$ts->id}/approve")->assertRedirect('/pm/timesheets');

        $this->assertSame('Disetujui', $ts->fresh()->status);
        $this->assertEquals($before - $hoursForProject, $project->fresh()->budgetInfo()['left']);
    }

    public function test_persetujuan_ditolak_jika_anggaran_jam_tidak_cukup(): void
    {
        $this->as('pm@nashtatrack.demo');
        Project::where('code', 'PRJ-001')->update(['budget_hours' => 29]);   // sisa 0 jam

        $ts = Timesheet::where('status', 'Diajukan')->whereHas('user', fn ($q) => $q->where('email', 'engineer@nashtatrack.demo'))->first();

        $this->post("/pm/timesheets/{$ts->id}/approve")->assertSessionHasErrors('budget');
        $this->assertSame('Diajukan', $ts->fresh()->status);
    }

    public function test_denda_keterlambatan_dihitung_otomatis(): void
    {
        $project = Project::where('code', 'PRJ-004')->first();   // tenggat 12 hari lalu, kontrak 850 jt
        $schedule = $project->scheduleInfo();

        $this->assertSame(12, $schedule['late']);
        $this->assertSame(10_200_000, $schedule['penalty']);   // 12 × 0,001 × 850.000.000
    }

    public function test_export_csv_laporan(): void
    {
        $this->as('pm@nashtatrack.demo');
        $this->get('/pm/reports/export?type=budget&format=csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
