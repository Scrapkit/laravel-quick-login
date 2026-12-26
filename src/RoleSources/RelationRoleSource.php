<?php

namespace Scrapkit\QuickLogin\RoleSources;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Scrapkit\QuickLogin\RoleSource;

/**
 * Reads the roles of a user from the many-to-many `roles()` relation of the
 * user model, whose related model has a `name`.
 */
final class RelationRoleSource implements RoleSource
{
    public function heldRoles(Builder $users): array
    {
        $assignments = $this->assignments($users->getModel());

        if ($assignments === null) {
            return [];
        }

        $role = $assignments->getModel();
        $schema = $role->getConnection()->getSchemaBuilder();

        // Listing and login query users and roles together.
        if (! $this->shareDatabase($users->getModel()->getConnection(), $role->getConnection())
            || ! $schema->hasTable($role->getTable())) {
            return [];
        }

        $assignments->whereIn(
            $assignments->getQualifiedForeignPivotKeyName(),
            $users->select($assignments->getQualifiedParentKeyName()),
        );

        $columns = [$role->qualifyColumn('name')];
        $rankColumn = config('permission-hierarchy.column', 'hierarchy_rank');

        if ($schema->hasColumn($role->getTable(), $rankColumn)) {
            array_unshift($columns, $role->qualifyColumn($rankColumn));
        }

        foreach ($columns as $column) {
            $assignments->groupBy($column)->orderBy($column);
        }

        // A name shared by several guards is one role: unique() keeps its
        // first, best ranked, occurrence.
        return $assignments->toBase()
            ->pluck($role->qualifyColumn('name'))
            ->map(fn (mixed $name): string => (string) $name)
            ->uniqueStrict()
            ->values()
            ->all();
    }

    public function whereHolds(Builder $users, string $role): void
    {
        $assignments = $this->assignments($users->getModel());

        if ($assignments === null) {
            $users->whereRaw('1 = 0');

            return;
        }

        $assignments->where($assignments->getModel()->qualifyColumn('name'), $role)
            ->select($assignments->getQualifiedForeignPivotKeyName());

        $users->whereIn($assignments->getQualifiedParentKeyName(), $assignments->getQuery());
    }

    /**
     * Every assignment of a role to this kind of user. Null when the user model
     * has no such relation.
     *
     * @return BelongsToMany<Model, Model>|null
     */
    private function assignments(Model $user): ?BelongsToMany
    {
        if (! method_exists($user, 'roles')) {
            return null;
        }

        // Without constraints the relation spans all users, not just $user.
        $assignments = Relation::noConstraints(fn () => $user->roles());

        if (! $assignments instanceof BelongsToMany) {
            return null;
        }

        if ($assignments instanceof MorphToMany) {
            $assignments->where($assignments->qualifyPivotColumn($assignments->getMorphType()), $assignments->getMorphClass());
        }

        return $assignments;
    }

    /**
     * Whether two connections, possibly with different names, reach the same
     * tables.
     */
    private function shareDatabase(Connection $first, Connection $second): bool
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
