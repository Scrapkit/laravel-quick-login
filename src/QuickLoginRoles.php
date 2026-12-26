<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Scrapkit\QuickLogin\RoleSources\RelationRoleSource;

use function Illuminate\Support\enum_value;

/**
 * The quick-login roles of a login target, and the representative user of each.
 *
 * @internal
 */
final readonly class QuickLoginRoles
{
    public function __construct(
        private LoginTarget $target,
        private RoleSource $source,
    ) {}

    /**
     * The quick-login roles read from the configured role source.
     */
    public static function for(LoginTarget $target): self
    {
        $source = config('quick-login.role_source') ?? RelationRoleSource::class;

        if (! is_string($source) || ! is_subclass_of($source, RoleSource::class)) {
            throw new InvalidArgumentException(sprintf(
                'The quick-login.role_source config must be a class that implements %s, got [%s].',
                RoleSource::class,
                is_string($source) ? $source : get_debug_type($source),
            ));
        }

        return new self($target, app($source));
    }

    /**
     * The names of the quick-login roles, in the order of the role source.
     *
     * @return list<string>
     */
    public function names(): array
    {
        // Ignoring case, as many databases do: better to exclude too much.
        $excluded = array_map(
            fn (mixed $name): string => mb_strtolower((string) enum_value($name)),
            config('quick-login.exclude', []),
        );

        $names = array_filter(
            $this->source->heldRoles($this->target->user->newQuery()),
            fn (string $name): bool => ! in_array(mb_strtolower($name), $excluded, true),
        );

        return array_values(array_unique($names));
    }

    /**
     * The representative user of a role, or null when the name is not a
     * quick-login role.
     */
    public function representativeUser(string $role): (Model&Authenticatable)|null
    {
        if (! in_array($role, $this->names(), true)) {
            return null;
        }

        $users = $this->target->user->newQuery();
        $this->source->whereHolds($users, $role);

        /** @var (Model&Authenticatable)|null */
        return $users->orderBy($this->target->user->getQualifiedKeyName())->first();
    }
}
