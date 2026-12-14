<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'attendance_type',
        'status',
        'clock_in_at',
        'clock_in_lat',
        'clock_in_lng',
        'clock_in_distance',
        'clock_in_photo',
        'clock_out_at',
        'clock_out_lat',
        'clock_out_lng',
        'clock_out_distance',
        'clock_out_photo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'clock_in_lat' => 'float',
            'clock_in_lng' => 'float',
            'clock_in_distance' => 'integer',
            'clock_out_lat' => 'float',
            'clock_out_lng' => 'float',
            'clock_out_distance' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}