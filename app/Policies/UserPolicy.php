<?php

namespace App\Policies;

use App\Models\User;

/** Only the owner manages admin accounts (adding staff, changing passwords). Nobody can delete themselves. */
class UserPolicy
{
    public function viewAny(User $user): bool { return $user->isSuperAdmin(); }
    public function view(User $user, User $model): bool { return $user->isSuperAdmin(); }
    public function create(User $user): bool { return $user->isSuperAdmin(); }
    public function update(User $user, User $model): bool { return $user->isSuperAdmin(); }
    public function delete(User $user, User $model): bool { return $user->isSuperAdmin() && $user->id !== $model->id; }
    public function deleteAny(User $user): bool { return $user->isSuperAdmin(); }
    public function reorder(User $user): bool { return false; }
}