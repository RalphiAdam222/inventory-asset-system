<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    /** Semua pengguna login bisa melihat daftar dan detail aset. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Asset $asset): bool
    {
        return true;
    }

    /** Admin dan Staff bisa membuat dan mengubah aset. */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    /** Hanya Admin yang bisa menghapus aset. */
    public function delete(User $user, Asset $asset): bool
    {
        return $user->isAdmin();
    }

    /** Export hanya untuk Admin dan Staff. */
    public function export(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }
}
