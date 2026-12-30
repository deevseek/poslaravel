<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'attendance_date',
        'check_in_time',
        'check_out_time',
        'method',
        'status',
        'late_minutes',
        'note',
        'shift_number',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'shift_number' => 'integer',
    ];

    public function toArray(): array
    {
        $attributes = parent::toArray();

        if (array_key_exists('attendance_date', $attributes)) {
            $attributes['attendance_date'] = $this->attendance_date?->format('Y-m-d');
        }

        return $attributes;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function lateRemark(): HasOne
    {
        return $this->hasOne(AttendanceLateRemark::class);
    }
}
