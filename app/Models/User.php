<?php

namespace App\Models;

use App\Support\OvertimePay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'engineer' => 'Engineer',
        'pm' => 'Project Manager',
        'owner' => 'Owner / Management',
        'admin' => 'Admin / HR',
    ];

    public const DEPARTMENTS = [
        'Infrastructure', 'Data & AI', 'Cloud & DevOps', 'Modern Applications',
        'Cyber Security', 'PMO', 'Management', 'Human Resources',
    ];

    protected $fillable = [
        'nik', 'name', 'email', 'username', 'phone', 'job_title', 'salary',
        'department', 'role', 'status', 'joined_at', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'salary' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ---------- Relasi ---------- */

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function timesheets(): HasMany
    {
        return $this->hasMany(Timesheet::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function overtimes(): HasMany
    {
        return $this->hasMany(Overtime::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    /* ---------- Scope & helper ---------- */

    public function scopeEngineers(Builder $query): Builder
    {
        return $query->where('role', 'engineer')->where('status', 'Aktif');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** Lembur hari kerja minggu berjalan (batas 18 jam/minggu) */
    public function weekOvertimeHours(): float
    {
        return Overtime::weekWorkdayHours($this->id, today());
    }

    /** Upah sejam = 1/173 x gaji sebulan (PP 35/2021 Pasal 32) */
    public function hourlyRate(): ?int
    {
        return OvertimePay::hourlyRate($this->salary);
    }
}
