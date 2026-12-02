<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates or UPDATES the Super Admin from .env (ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD).
 * Safe to re-run: it never wipes data. If ADMIN_PASSWORD is empty and the user is new,
 * a random password is generated and printed once; an existing user's password is left alone.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@aaevents.pk');
        $envPassword = env('ADMIN_PASSWORD');

        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->name = env('ADMIN_NAME', $user->name ?: 'AA Events Admin');
        $user->role = UserRole::SuperAdmin;

        if ($envPassword) {
            $user->password = $envPassword; // hashed by the model cast
        } elseif ($isNew) {
            $generated = Str::password(16, symbols: false);
            $user->password = $generated;
            $this->command?->warn("Admin created: {$email} / {$generated}  (shown only once)");
        }

        $user->save();
    }
}
