<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DamageReport extends Model
{
    protected $guarded = ['id'];
    public function asset() { return $this->belongsTo(Asset::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reporter_id'); }
}
