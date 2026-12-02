<?php

namespace App\Policies;

use App\Models\User;

/**
 * Default rules for every admin screen:
 * - Owner (Super Admin) can do everything.
 * - Staff can look, add and edit, but can NEVER delete anything.
 */
class StaffPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, $model): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, $model): bool { return true; }
    public function reorder(User $user): bool { return true; }

    public function delete(User $user, $model): bool { return $user->isSuperAdmin(); }
    public function deleteAny(User $user): bool { return $user->isSuperAdmin(); }
    public function forceDelete(User $user, $model): bool { return $user->isSuperAdmin(); }
    public function forceDeleteAny(User $user): bool { return $user->isSuperAdmin(); }
    public function restore(User $user, $model): bool { return $user->isSuperAdmin(); }
    public function restoreAny(User $user): bool { return $user->isSuperAdmin(); }
}