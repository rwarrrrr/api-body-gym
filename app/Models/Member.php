<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $table = 'members';

    protected $primaryKey = 'member_id';

    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'join_date',
        'trainer_id',
    ];

    protected function casts(): array
    {
        return [
            'join_date' => 'date:Y-m-d',
            'trainer_id' => 'integer',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'trainer_id', 'trainer_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'member_id', 'member_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'member_id', 'member_id');
    }
}
