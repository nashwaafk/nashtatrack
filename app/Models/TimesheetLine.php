<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimesheetLine extends Model
{
    protected $fillable = ['timesheet_id', 'task_id', 'hours', 'activity'];

    protected function casts(): array
    {
        return ['hours' => 'float'];
    }

    public function timesheet(): BelongsTo
    {
        return $this->belongsTo(Timesheet::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
