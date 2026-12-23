<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MasterDataPolicy
{ public function viewAny(User $u): bool { return $u->isAdmin(); }
    public function view(User $u, Model $m): bool { return $u->isAdmin(); }
    public function create(User $u): bool { return $u->isAdmin(); }
    public function update(User $u, Model $m): bool { return $u->isAdmin(); }
    public function delete(User $u, Model $m): bool { return $u->isAdmin(); }
    public function deleteAny(User $u): bool { return false; }
}
