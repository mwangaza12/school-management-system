<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;

/**
 * Resolves the active tenant (school) for the current request / user.
 *
 * Resolution order:
 *  1. Explicitly set school (e.g. super-admin switching schools in session).
 *  2. The authenticated user's own school.
 *  3. First active school (single-tenant fallback so upgrades keep working).
 */
final class TenantContext
{
    private static ?School $school = null;

    public static function set(?School $school): void
    {
        self::$school = $school;
    }

    public static function forget(): void
    {
        self::$school = null;
    }

    public static function current(): ?School
    {
        if (self::$school !== null) {
            return self::$school;
        }

        /** @var User|null $user */
        $user = auth()->user();

        if ($user && $user->school_id) {
            return self::$school = $user->school;
        }

        // Super admins without an explicit switch, and legacy single-tenant
        // installs, fall back to the first active school.
        return self::$school = School::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    public static function id(): ?int
    {
        return self::current()?->id;
    }
}
