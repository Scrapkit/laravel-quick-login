<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * The guard being logged into, together with the kind of user that guard
 * authenticates. The two are resolved together, so they always agree.
 *
 * @internal
 */
final readonly class LoginTarget
{
    private function __construct(
        private StatefulGuard $guard,
        public Model&Authenticatable $user,
    ) {}

    /**
     * The configured login target, or null when it cannot work: the guard does
     * not exist, cannot log a user in, or has no Eloquent user model.
     */
    public static function resolve(): ?self
    {
        $name = config('quick-login.guard') ?? config('auth.defaults.guard');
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
            $guard = Auth::guard($name);
            // @phpstan-ignore catch.neverThrown (the facade does not declare it, but an undefined guard driver throws)
        } catch (InvalidArgumentException) {
            return null;
        }

        return $guard instanceof StatefulGuard ? new self($guard, $user) : null;
    }

    public function login(Authenticatable $user): void
    {
        $this->guard->login($user);
    }
}
