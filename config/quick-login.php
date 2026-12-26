<?php

return [

    /*
     * Force quick login on or off. When null, quick login is enabled
     * automatically in the environments listed below.
     */
    // @phpstan-ignore larastan.noEnvCallsOutsideOfConfig (package config is read from vendor until published into the app's config dir)
    'enabled' => env('QUICK_LOGIN_ENABLED'),

    /*
     * Environments where quick login auto-enables when `enabled` is null.
     */
    'environments' => ['local'],

    /*
     * Auth guard used to log the user in. null = the application's default
     * guard, whatever guard the current page uses. Its provider's model is the
     * one queried for role members.
     */
    'guard' => null,

    /*
     * Where to redirect after a quick login, unless the user was sent to log in
     * from another page. null = config('fortify.home') ?? '/'.
     */
    'redirect_to' => null,

    /*
     * Role names ruled out of quick login: no button, and their URL returns 404.
     * Case is ignored.
     */
    'exclude' => [],

    /*
     * Where the roles are read from: a class that implements
     * Scrapkit\QuickLogin\RoleSource. null = the roles() relation of the user
     * model. For a column of the users table, use
     * Scrapkit\QuickLogin\RoleSources\ColumnRoleSource::class.
     */
    'role_source' => null,

    /*
     * The column read by ColumnRoleSource.
     */
    'role_column' => 'role',

    'route' => [
        'path' => 'quick-login',
        'name' => 'quick-login.store',
        'middleware' => ['web'],
    ],

];
