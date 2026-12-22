<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The guard being logged into, together with the kind of user that guard
 * authenticates. The two are resolved together, so they always agree, and do
 * not depend on the guard of the current page.
 *
 * @internal
 */
final readonly class LoginTarget
{
    private const DEFAULT_GUARD = 'quick-login.default-guard';

    private function __construct(
        private StatefulGuard $guard,
        public Model&Authenticatable $user,
    ) {}

    /**
     * Remember the application's default guard. The `auth:<guard>` middleware
     * overwrites it in the config, for the rest of the request.
     */
    public static function rememberDefaultGuard(): void
    {
        app()->instance(self::DEFAULT_GUARD, config('auth.defaults.guard'));
    }

    /**
     * The configured login target, or null when it cannot work: the guard does
     * not exist, cannot log a user in, or has no Eloquent user model.
     */
    public static function resolve(): ?self
    {
        $name = config('quick-login.guard') ?? self::defaultGuard();
        $provider = config("auth.guards.{$name}.provider");
        $userModel = config("auth.providers.{$provider}.model");

        if ($userModel === null || ! class_exists($userModel)) {
            return null;
        }

        $user = new $userModel;

        if (! $user instanceof Model || ! $user instanceof Authenticatable) {
            return null;
        }

        try {
            $guard = app(Factory::class)->guard($name);
        } catch (InvalidArgumentException) {
            // The guard's driver is not defined.
            return null;
        }

        return $guard instanceof StatefulGuard ? new self($guard, $user) : null;
    }

    public function login(Authenticatable $user): void
    {
        $this->guard->login($user);
    }

    private static function defaultGuard(): ?string
    {
        // Not remembered yet while the application is still booting.
        return app()->bound(self::DEFAULT_GUARD)
            ? app(self::DEFAULT_GUARD)
            : config('auth.defaults.guard');
    }
}
