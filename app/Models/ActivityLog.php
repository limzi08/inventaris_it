<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    const UPDATED_AT = null;
    protected $guarded = ['id'];
    protected $casts = ['changes' => 'array'];
    public function user() { return $this->belongsTo(User::class); }
}
