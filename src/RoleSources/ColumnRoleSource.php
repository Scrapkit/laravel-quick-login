<?php

namespace Scrapkit\QuickLogin\RoleSources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Scrapkit\QuickLogin\RoleSource;
use UnitEnum;

use function Illuminate\Support\enum_value;

/**
 * Reads the role of a user from a column of the users table, which holds one
 * role per user.
 */
final class ColumnRoleSource implements RoleSource
{
    public function heldRoles(Builder $users): array
    {
        $user = $users->getModel();

        if (! $user->getConnection()->getSchemaBuilder()->hasColumn($user->getTable(), $this->column())) {
            return [];
        }

        $column = $user->qualifyColumn($this->column());

        $names = $users->toBase()
            ->reorder($column)
            ->distinct()
            ->pluck($column)
            ->map(fn (mixed $name): string => (string) $name)
            ->reject(fn (string $name): bool => $name === '');

        $ranks = array_flip($this->enumValues($user));

        // Stable: values the enum does not have stay ordered by name, last.
        return $names
            ->sortBy(fn (string $name): int => $ranks[$name] ?? count($ranks))
            ->values()
            ->all();
    }

    public function whereHolds(Builder $users, string $role): void
    {
        $users->where($users->getModel()->qualifyColumn($this->column()), $role);
    }

    private function column(): string
    {
        return config('quick-login.role_column', 'role');
    }

    /**
     * The values of the enum the column is cast to, in declaration order.
     *
     * @return list<string>
     */
    private function enumValues(Model $user): array
    {
        $cast = $user->getCasts()[$this->column()] ?? null;

        if (! is_string($cast) || ! is_subclass_of($cast, UnitEnum::class)) {
            return [];
        }

        return array_map(fn (UnitEnum $case): string => (string) enum_value($case), $cast::cases());
    }
}
