<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji REST API (GET, JSON): akses per peran, format respons, filter & validasi.
 * Jalankan: php artisan test --filter=ApiTest
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $email): User
    {
        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_api_wajib_login(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
    }

    public function test_api_users_untuk_admin(): void
    {
        $this->as('admin.hr@nashtatrack.demo');
        $this->getJson('/api/users')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'nik', 'name', 'email', 'role', 'status']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.password');

        $user = User::first();
        $this->getJson("/api/users/{$user->id}")->assertOk()->assertJsonPath('data.email', $user->email);
    }

    public function test_api_clients_dan_projects_untuk_pm(): void
    {
        $this->as('pm@nashtatrack.demo');
        $this->getJson('/api/clients')->assertOk()->assertJsonStructure(['data' => [['id', 'code', 'name', 'project_count']]]);

        $project = Project::first();
        $this->getJson("/api/projects/{$project->id}")->assertOk()
            ->assertJsonPath('data.code', $project->code)
            ->assertJsonStructure(['data' => ['progress', 'health' => ['status', 'reason'], 'schedule', 'client', 'tasks']]);
    }

    public function test_api_tasks_engineer_hanya_tugas_sendiri(): void
    {
        $engineer = $this->as('engineer@nashtatrack.demo');
        $response = $this->getJson('/api/tasks?per_page=50')->assertOk();
        $this->assertNotEmpty($response->json('data'));
        foreach ($response->json('data') as $task) {
            $this->assertSame($engineer->id, $task['assignee']['id']);
        }

        $other = Task::where('assignee_id', '!=', $engineer->id)->first();
        $this->getJson("/api/tasks/{$other->id}")->assertNotFound();
    }

    public function test_api_attendances_untuk_admin_dan_filter_tanggal(): void
    {
        $this->as('admin.hr@nashtatrack.demo');
        $date = Attendance::first()->date->toDateString();
        $this->getJson("/api/attendances?date={$date}")->assertOk()
            ->assertJsonPath('data.0.date', $date)
            ->assertJsonStructure(['data' => [['check_in', 'on_time', 'check_in_location', 'user']]]);
    }

    public function test_api_menolak_peran_yang_tidak_berhak(): void
    {
        $this->as('engineer@nashtatrack.demo');
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/clients')->assertForbidden();
    }

    public function test_api_validasi_parameter_dan_data_tidak_ditemukan(): void
    {
        $this->as('pm@nashtatrack.demo');
        $this->getJson('/api/projects?status=Asal')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson('/api/clients/99999')->assertNotFound();
    }
}