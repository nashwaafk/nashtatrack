<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Project;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\TimesheetLine;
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
            'weekHours' => $user->hoursBetween(),
            'weekApproved' => $user->hoursBetween(statuses: [Timesheet::APPROVED]),
            'capacity' => config('nashtatrack.week_capacity'),
            'attendance' => $user->attendances()->whereDate('date', today())->first(),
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
            'riskyCount' => $projects->filter(fn ($p) => $p->scheduleInfo()['late'] > 0 || $p->budgetInfo()['state'] !== 'Aman')->count(),
            'lateCount' => $projects->filter(fn ($p) => $p->scheduleInfo()['late'] > 0)->count(),
            'lowBudgetCount' => $projects->filter(fn ($p) => $p->budgetInfo()['state'] !== 'Aman')->count(),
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
            'portfolioProgress' => Project::weighted($tasks),
            'monthHours' => (float) TimesheetLine::whereHas('timesheet', fn ($q) => $q->where('status', Timesheet::APPROVED)
                ->whereDate('work_date', '>=', today()->startOfMonth()))->sum('hours'),
            'totalPenalty' => $projects->sum(fn ($p) => $p->scheduleInfo()['penalty']),
            'lateProjects' => $projects->filter(fn ($p) => $p->scheduleInfo()['late'] > 0)->count(),
            'verified' => $tasks->where('status', Task::VERIFIED)->count(),
            'taskCount' => $tasks->count(),
            'attention' => Task::with('project')->where('status', '!=', Task::VERIFIED)
                ->where(fn ($q) => $q->whereNotNull('issue')->orWhere('status', Task::WAITING))->take(5)->get(),
        ]);
    }

    private function admin(): View
    {
        return view('dashboard.admin', [
            'activeUsers' => User::where('status', 'Aktif')->count(),
            'engineerCount' => User::where('status', 'Aktif')->where('role', 'engineer')->count(),
            'presentToday' => Attendance::query()->whereDate('date', today())->whereNotNull('check_in')
                ->whereHas('user', fn ($q) => $q->where('role', 'engineer'))->count(),
            'pendingCorrections' => AttendanceCorrection::with('user')->where('status', 'Menunggu')->latest()->get(),
            'recentUsers' => User::latest()->take(5)->get(),
        ]);
    }
}