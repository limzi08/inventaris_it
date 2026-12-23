<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DamageReportPolicy
{
     public function viewAny(User $u): bool { return $u->isStaff(); }
    public function view(User $u, Model $m): bool { return $u->isStaff(); }
    public function create(User $u): bool { return false; }
    public function update(User $u, Model $m): bool { return $u->isStaff(); }
    public function delete(User $u, Model $m): bool { return false; }
    public function deleteAny(User $u): bool { return false; }
}
