<?php

namespace Scrapkit\QuickLogin;

use Illuminate\Database\Eloquent\Model;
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
     * The quick-login roles, in the order of the role source. Empty when quick
     * login is disabled or its route is not registered.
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

        if ($target === null) {
            return [];
        }

        return array_map(fn (string $name): array => [
            'name' => $name,
            'url' => route($routeName, ['role' => $name]),
        ], QuickLoginRoles::for($target)->names());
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

        if ($target === null) {
            return false;
        }

        $user = QuickLoginRoles::for($target)->representativeUser($role);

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
}
