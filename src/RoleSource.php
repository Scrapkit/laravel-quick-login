<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the application records which users hold which roles.
 *
 * Quick login itself applies the excluded roles and picks the representative
 * user, so a role source does not need to know about either.
 */
interface RoleSource
{
    /**
     * The names of the roles held by at least one of the users, in the order to
     * offer them. Empty when the application cannot have any, for example
     * because a table is missing.
     *
     * @param  Builder<covariant Model>  $users  a new query of the users that can be logged in
     * @return list<string>
     */
    public function heldRoles(Builder $users): array;

    /**
     * Narrow the query to the users who hold the role. Only called with a name
     * that heldRoles() returned.
     *
     * @param  Builder<covariant Model>  $users  a new query of the users that can be logged in
     */
    public function whereHolds(Builder $users, string $role): void;
}
