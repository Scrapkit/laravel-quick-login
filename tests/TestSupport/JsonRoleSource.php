<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Illuminate\Database\Eloquent\Builder;
use Scrapkit\QuickLogin\RoleSource;

/**
 * The example of the README.
 */
class JsonRoleSource implements RoleSource
{
    public function heldRoles(Builder $users): array
    {
        return $users->pluck('roles')->flatten()->filter()->unique()->sort()->values()->all();
    }

    public function whereHolds(Builder $users, string $role): void
    {
        $users->whereJsonContains('roles', $role);
    }
}
