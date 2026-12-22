<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;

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
     * The quick-login roles, best ranked first.
     *
     * @return list<array{name: string, url: string}>
     */
    public static function roles(): array
    {
        $assignments = self::assignments();

        if ($assignments === null) {
            return [];
        }

        $role = $assignments->getModel();
        $columns = [$role->qualifyColumn('name')];
        $rankColumn = config('permission-hierarchy.column', 'hierarchy_rank');

        if (Schema::hasColumn($role->getTable(), $rankColumn)) {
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
                'url' => route(config('quick-login.route.name', 'quick-login.store'), ['role' => $name]),
            ])
            ->all();
    }

    /**
     * The representative user of a quick-login role, or null when the name is
     * not a quick-login role.
     *
     * @internal
     */
    public static function userFor(string $role): (Model&Authenticatable)|null
    {
        $assignments = self::assignments();
        $user = self::newUser();

        if ($assignments === null || $user === null) {
            return null;
        }

        $assignments->where($assignments->getModel()->qualifyColumn('name'), $role)
            ->select($assignments->qualifyPivotColumn($assignments->getForeignPivotKeyName()));

        /** @var (Model&Authenticatable)|null */
        return $user->newQuery()
            ->whereIn($user->getQualifiedKeyName(), $assignments->getQuery())
            ->orderBy($user->getQualifiedKeyName())
            ->first();
    }

    /**
     * The user model of the guard being logged into, unless configured
     * explicitly. Null when that guard's provider has no model.
     *
     * @return class-string<Model>|null
     */
    public static function userModel(): ?string
    {
        $guard = config('quick-login.guard') ?? config('auth.defaults.guard');
        $provider = config("auth.guards.{$guard}.provider");

        return config('quick-login.user_model') ?? config("auth.providers.{$provider}.model");
    }

    public static function redirectTo(): string
    {
        return config('quick-login.redirect_to') ?? config('fortify.home') ?? '/';
    }

    /**
     * Every assignment of a non-excluded role to a user of the login target:
     * the single definition of a quick-login role, shared by listing and login.
     * Null when the application cannot have any.
     *
     * @return MorphToMany<Model, Model>|null
     */
    private static function assignments(): ?MorphToMany
    {
        $user = self::newUser();

        if ($user === null || ! method_exists($user, 'roles')) {
            return null;
        }

        // Without constraints the relation spans all users, not just $user.
        $assignments = Relation::noConstraints(fn () => $user->roles());

        if (! $assignments instanceof MorphToMany) {
            return null;
        }

        $role = $assignments->getModel();

        if (! Schema::hasTable($role->getTable())) {
            return null;
        }

        $assignments
            ->where($assignments->qualifyPivotColumn($assignments->getMorphType()), $assignments->getMorphClass())
            ->whereIn($assignments->getQualifiedForeignPivotKeyName(), $user->newQuery()->select($user->getQualifiedKeyName()))
            ->whereNotIn($role->qualifyColumn('name'), config('quick-login.exclude', []));

        return $assignments;
    }

    private static function newUser(): (Model&Authenticatable)|null
    {
        $userModel = self::userModel();

        if ($userModel === null || ! class_exists($userModel)) {
            return null;
        }

        $user = new $userModel;

        return $user instanceof Authenticatable ? $user : null;
    }
}
