<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Route;

final class QuickLogin
{
    public static function enabled(): bool
    {
        $enabled = config('quick-login.enabled');

        if ($enabled !== null) {
            return filter_var($enabled, FILTER_VALIDATE_BOOL);
        }

        return app()->environment(config('quick-login.environments', ['local']));
    }

    /**
     * The quick-login roles, best ranked first. Empty when quick login is
     * disabled or its route is not registered.
     *
     * @return list<array{name: string, url: string}>
     */
    public static function roles(): array
    {
        $routeName = config('quick-login.route.name', 'quick-login.store');

        // Routes cached while quick login was disabled do not include it.
        if (! Route::has($routeName)) {
            return [];
        }

        $target = self::target();
        $assignments = $target === null ? null : self::assignments($target);

        if ($assignments === null) {
            return [];
        }

        $role = $assignments->getModel();
        $columns = [$role->qualifyColumn('name')];
        $rankColumn = config('permission-hierarchy.column', 'hierarchy_rank');

        if ($role->getConnection()->getSchemaBuilder()->hasColumn($role->getTable(), $rankColumn)) {
            array_unshift($columns, $role->qualifyColumn($rankColumn));
        }

        foreach ($columns as $column) {
            $assignments->groupBy($column)->orderBy($column);
        }

        // A name shared by several guards is one quick-login role: unique()
        // keeps its first, best ranked, occurrence.
        return $assignments->pluck($role->qualifyColumn('name'))
            ->unique()
            ->values()
            ->map(fn (string $name): array => [
                'name' => $name,
                'url' => route($routeName, ['role' => $name]),
            ])
            ->all();
    }

    /**
     * Log in as the representative user of a quick-login role. False when
     * quick login is disabled or the name is not a quick-login role.
     *
     * @internal
     */
    public static function loginAs(string $role): bool
    {
        $target = self::target();
        $assignments = $target === null ? null : self::assignments($target);

        if ($target === null || $assignments === null) {
            return false;
        }

        $assignments->where($assignments->getModel()->qualifyColumn('name'), $role)
            ->select($assignments->qualifyPivotColumn($assignments->getForeignPivotKeyName()));

        /** @var (Model&Authenticatable)|null $user */
        $user = $target->user->newQuery()
            ->whereIn($target->user->getQualifiedKeyName(), $assignments->getQuery())
            ->orderBy($target->user->getQualifiedKeyName())
            ->first();

        if ($user === null) {
            return false;
        }

        $target->login($user);

        return true;
    }

    /**
     * The user model of the login target. Null when the guard being logged into
     * does not exist, cannot log a user in, or has no user model.
     *
     * @return class-string<Model>|null
     */
    public static function userModel(): ?string
    {
        $target = LoginTarget::resolve();

        return $target === null ? null : $target->user::class;
    }

    public static function redirectTo(): string
    {
        return config('quick-login.redirect_to') ?? config('fortify.home') ?? '/';
    }

    /**
     * The login target, or null when quick login is disabled or the target
     * cannot work: the gate shared by listing and login.
     */
    private static function target(): ?LoginTarget
    {
        return self::enabled() ? LoginTarget::resolve() : null;
    }

    /**
     * Every assignment of a non-excluded role to a user of the login target:
     * the single definition of a quick-login role, shared by listing and login.
     * Null when the application cannot have any.
     *
     * @return MorphToMany<Model, Model>|null
     */
    private static function assignments(LoginTarget $target): ?MorphToMany
    {
        $user = $target->user;

        if (! method_exists($user, 'roles')) {
            return null;
        }

        // Without constraints the relation spans all users, not just $user.
        $assignments = Relation::noConstraints(fn () => $user->roles());

        if (! $assignments instanceof MorphToMany) {
            return null;
        }

        $role = $assignments->getModel();

        // Listing and login query users and roles together.
        if (! self::shareDatabase($user->getConnection(), $role->getConnection())) {
            return null;
        }

        if (! $role->getConnection()->getSchemaBuilder()->hasTable($role->getTable())) {
            return null;
        }

        $assignments
            ->where($assignments->qualifyPivotColumn($assignments->getMorphType()), $assignments->getMorphClass())
            ->whereIn($assignments->getQualifiedForeignPivotKeyName(), $user->newQuery()->select($user->getQualifiedKeyName()))
            ->whereNotIn($role->qualifyColumn('name'), config('quick-login.exclude', []));

        return $assignments;
    }

    /**
     * Whether two connections, possibly with different names, reach the same
     * tables.
     */
    private static function shareDatabase(Connection $first, Connection $second): bool
    {
        if ($first->getName() === $second->getName()) {
            return true;
        }

        foreach (['driver', 'host', 'port', 'unix_socket', 'database', 'search_path', 'prefix'] as $option) {
            if ($first->getConfig($option) !== $second->getConfig($option)) {
                return false;
            }
        }

        return true;
    }
}
