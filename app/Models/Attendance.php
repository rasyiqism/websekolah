<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['class_id', 'schedule_id', 'student_id', 'date', 'period_start', 'period_count', 'status', 'notes', 'leave_request_id', 'recorded_by'])]
class Attendance extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'period_start' => 'integer',
            'period_count' => 'integer',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(StudentLeaveRequest::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
