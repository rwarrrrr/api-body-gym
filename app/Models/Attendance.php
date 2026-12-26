<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $table = 'attendance';

    protected $primaryKey = 'attendance_id';

    public $timestamps = false;

    protected $fillable = [
        'member_id',
        'check_in',
        'check_out',
    ];

    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'check_in' => 'datetime',
            'check_out' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'member_id');
    }
}
