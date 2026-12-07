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

        return view('dashboard.engineer', [
            'activeCount' => $tasks->where('status', '!=', Task::VERIFIED)->count(),
            'waitingCount' => $tasks->where('status', Task::WAITING)->count(),
            'priorityTasks' => $tasks->where('status', '!=', Task::VERIFIED)->sortBy('due_date')->take(3),
            'weekHours' => $user->hoursBetween(),
            'weekApproved' => $user->hoursBetween(statuses: [Timesheet::APPROVED]),
            'capacity' => config('nashtatrack.week_capacity'),
            'attendance' => $user->attendances()->whereDate('date', today())->first(),
        ]);
    }

    private function pm(): View
    {
        $projects = Project::with('tasks', 'client')->where('status', '!=', 'Selesai')->get();

        return view('dashboard.pm', [
            'waitingTasks' => Task::with('project', 'assignee')->where('status', Task::WAITING)->get(),
            'submittedTimesheets' => Timesheet::with('user', 'lines.task.project')->where('status', Timesheet::SUBMITTED)->orderBy('work_date')->get(),
            'projects' => $projects,
            'riskyCount' => $projects->filter(fn ($p) => $p->scheduleInfo()['late'] > 0 || $p->budgetInfo()['state'] !== 'Aman')->count(),
            'issueCount' => Task::whereNotNull('issue')->where('status', '!=', Task::VERIFIED)->count(),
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
            'presentToday' => Attendance::query()->whereDate('date', today())->whereNotNull('check_in')
            ->whereHas('user', fn ($q) => $q->where('role', 'engineer'))->count(),
            'pendingCorrections' => AttendanceCorrection::with('user')->where('status', 'Menunggu')->latest()->get(),
            'recentUsers' => User::latest()->take(5)->get(),
        ]);
    }
}
