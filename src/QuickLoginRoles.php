<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The quick-login roles of a login target, and the representative user of each.
 *
 * @internal
 */
final readonly class QuickLoginRoles
{
    public function __construct(private LoginTarget $target) {}

    /**
     * The names of the quick-login roles, best ranked first.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $assignments = $this->assignments();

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
            ->all();
    }

    /**
     * The representative user of a role, or null when the name is not a
     * quick-login role.
     */
    public function representativeUser(string $role): (Model&Authenticatable)|null
    {
        $assignments = $this->assignments();

        if ($assignments === null) {
            return null;
        }

        $assignments->where($assignments->getModel()->qualifyColumn('name'), $role)
            ->select($assignments->qualifyPivotColumn($assignments->getForeignPivotKeyName()));

        $user = $this->target->user;

        /** @var (Model&Authenticatable)|null */
        return $user->newQuery()
            ->whereIn($user->getQualifiedKeyName(), $assignments->getQuery())
            ->orderBy($user->getQualifiedKeyName())
            ->first();
    }

    /**
     * Every assignment of a non-excluded role to a user of the login target:
     * the single definition of a quick-login role, shared by listing and login.
     * Null when the application cannot have any.
     *
     * @return MorphToMany<Model, Model>|null
     */
    private function assignments(): ?MorphToMany
    {
        $user = $this->target->user;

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
