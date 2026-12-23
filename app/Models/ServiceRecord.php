<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRecord extends Model
{
     protected $guarded = ['id'];
    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    public function asset() { return $this->belongsTo(Asset::class); }
    public function technician() { return $this->belongsTo(User::class, 'technician_id'); }
}
