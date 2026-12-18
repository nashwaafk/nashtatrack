<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Project;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard ringkas (fitur wajib 09) — isi berbeda untuk tiap peran.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return match ($user->role) {
            'engineer' => $this->engineer($user),
            'pm' => $this->pm(),
            'owner' => $this->owner(),
            'admin' => $this->admin(),
        };
    }

    private function engineer(User $user): View
    {
        $tasks = $user->tasks()->with('project')->get();
        $active = $tasks->where('status', '!=', Task::VERIFIED);
        $waiting = $tasks->where('status', Task::WAITING);

        return view('dashboard.engineer', [
            'activeCount' => $active->count(),
            'waitingCount' => $waiting->count(),
            'waitingFirst' => $waiting->first()?->name,
            'overdueCount' => $active->filter->isOverdue()->count(),
            'dueSoonCount' => $active->filter(fn ($t) => $t->due_date && ! $t->isOverdue()
                && $t->due_date->lte(today()->addDays(3)))->count(),
            'issueCount' => $active->whereNotNull('issue')->count(),
            'priorityTasks' => $active->sortBy('due_date')->take(3),
            'attendance' => $user->attendances()->whereDate('date', today())->first(),
            'week' => $this->attendanceWeek($user),
            'todayReport' => $user->timesheets()->whereDate('work_date', today())->first(),
            'monthReports' => $user->timesheets()->where('status', Timesheet::APPROVED)
                ->whereDate('work_date', '>=', today()->startOfMonth()->toDateString())->count(),
            'recentReports' => $user->timesheets()->withCount('lines')->orderByDesc('work_date')->take(4)->get(),
        ]);
    }

    private function pm(): View
    {
        $projects = Project::with('tasks', 'client')->where('status', '!=', 'Selesai')->get();
        $issues = Task::with('project', 'assignee')->whereNotNull('issue')->where('status', '!=', Task::VERIFIED)
            ->get()->sortBy(fn ($t) => ['Tinggi' => 0, 'Sedang' => 1, 'Rendah' => 2][$t->urgency] ?? 3);

        return view('dashboard.pm', [
            'waitingTasks' => Task::with('project', 'assignee')->where('status', Task::WAITING)->get(),
            'submittedTimesheets' => Timesheet::with('user', 'lines.task.project')->where('status', Timesheet::SUBMITTED)->orderBy('work_date')->get(),
            'projects' => $projects,
            'criticalCount' => $projects->filter(fn ($p) => $p->healthInfo()['status'] === 'Kritis')->count(),
            'watchCount' => $projects->filter(fn ($p) => $p->healthInfo()['status'] === 'Perlu perhatian')->count(),
            'issueCount' => $issues->count(),
            'highIssueCount' => $issues->where('urgency', 'Tinggi')->count(),
            'issues' => $issues->take(5),
        ]);
    }

    private function owner(): View
    {
        $projects = Project::with('tasks', 'client')->get();
        $tasks = $projects->flatMap->tasks;

        return view('dashboard.owner', [
            'projects' => $projects,
            'portfolioProgress' => Project::averageProgress($tasks),
            'lateProjects' => $projects->filter(fn ($p) => $p->scheduleInfo()['late'] > 0)->count(),
            'verified' => $tasks->where('status', Task::VERIFIED)->count(),
            'taskCount' => $tasks->count(),
            'attention' => Task::with('project')->where('status', '!=', Task::VERIFIED)
                ->where(fn ($q) => $q->whereNotNull('issue')->orWhere('status', Task::WAITING))->take(5)->get(),
        ]);
    }

    /** Senin–Jumat minggu ini: jam masuk & status tepat waktu / terlambat */
    private function attendanceWeek(User $user): array
    {
        $monday = today()->startOfWeek();
        $rows = $user->attendances()->whereBetween('date', [$monday->toDateString(), $monday->copy()->addDays(4)->toDateString()])
            ->get()->keyBy(fn ($a) => \Illuminate\Support\Carbon::parse($a->date)->toDateString());

        return collect(range(0, 4))->map(function (int $i) use ($monday, $rows) {
            $date = $monday->copy()->addDays($i);
            $in = $rows->get($date->toDateString())?->check_in;

            return [
                'date' => $date,
                'in' => $in ? Attendance::hm($in) : null,
                'state' => trim(($in ? (substr($in, 0, 5) <= config('nashtatrack.work_start') ? 'ontime' : 'late') : '')
                    .($date->isToday() ? ' today' : '')),
            ];
        })->all();
    }

    private function admin(): View
    {
        return view('dashboard.admin', [
            'activeUsers' => User::where('status', 'Aktif')->count(),
            'engineerCount' => User::where('status', 'Aktif')->where('role', 'engineer')->count(),
            'presentToday' => Attendance::query()->whereDate('date', today())->whereNotNull('check_in')
                ->whereHas('user', fn ($q) => $q->where('role', 'engineer'))->count(),
            'pendingCorrections' => AttendanceCorrection::with('user')->where('status', 'Menunggu')->latest()->get(),
            'lateToday' => Attendance::query()->whereDate('date', today())->whereNotNull('check_in')
                ->whereHas('user', fn ($q) => $q->where('role', 'engineer'))->get()
                ->filter(fn ($a) => substr($a->check_in, 0, 5) > config('nashtatrack.work_start'))->count(),
            'recentUsers' => User::latest()->take(5)->get(),
        ]);
    }
}
