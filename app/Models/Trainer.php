<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trainer extends Model
{
    protected $table = 'trainers';

    protected $primaryKey = 'trainer_id';

    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'specialty',
        'phone',
        'hire_date',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date:Y-m-d',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'trainer_id', 'trainer_id');
    }
}
