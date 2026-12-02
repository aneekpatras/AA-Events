<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Owner (full access)',
            self::Staff => 'Staff (can add and edit, cannot delete or change settings)',
        };
    }
}
