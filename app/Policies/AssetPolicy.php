<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AssetPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Asset $asset): bool
    {
        // Mencegah IDOR: karyawan tidak bisa membuka perangkat orang lain
        return $user->isStaff() || $asset->activeAssignment?->user_id === $user->id;
    }
    public function create(User $user): bool { return $user->isStaff(); }
    public function update(User $user, Asset $asset): bool { return $user->isStaff(); }
    public function delete(User $user, Asset $asset): bool { return $user->isAdmin(); }
    public function deleteAny(User $user): bool { return false; }
    public function forceDelete(User $user, Asset $asset): bool { return false; }
}
