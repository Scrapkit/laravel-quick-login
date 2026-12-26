# One-click role-based login buttons for local Laravel development

Speed up local development by logging in with one click. For every role held
by at least one user (via [spatie/laravel-permission](https://github.com/spatie/laravel-permission)),
the package exposes a button on the login page that authenticates you as the
first user holding that role — no email, no password. Meant for local
environments only: elsewhere the route is not registered, unless you force it.

> [!WARNING]
> `QUICK_LOGIN_ENABLED=true` turns quick login on in **any** environment,
> production included, letting anyone log in without a password. Leave it unset,
> and install the package as a dev dependency.

## Requirements

- PHP 8.3+
- Laravel 12+
- [spatie/laravel-permission](https://github.com/spatie/laravel-permission) v8

## Installation

Install the package as a dev dependency:

```bash
composer require --dev scrapkit/laravel-quick-login
```

Optionally publish the config file:

```bash
php artisan vendor:publish --tag="quick-login-config"
```

This is the contents of the published config file:

```php
return [

    /*
     * Force quick login on or off. When null, quick login is enabled
     * automatically in the environments listed below.
     */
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
     */
    'exclude' => [],

    'route' => [
        'path' => 'quick-login',
        'name' => 'quick-login.store',
        'middleware' => ['web'],
    ],

];
```

## Usage

When enabled, the package registers `POST /quick-login/{role}` and shares a
`quickLogin` prop with every Inertia page:

```json
{
    "roles": [
        { "name": "superAdmin", "url": "https://app.test/quick-login/superAdmin" },
        { "name": "amministratore", "url": "https://app.test/quick-login/amministratore" }
    ]
}
```

Roles come straight from the database. When the `roles` table has a
`hierarchy_rank` column (see [scrapkit/laravel-permission-hierarchy](https://github.com/Scrapkit/laravel-permission-hierarchy))
buttons are ordered by rank, otherwise by name. The column name follows the
`permission-hierarchy.column` config. Posting to a role's URL logs in
the first user holding that role and redirects to the page they were
sent to log in from, if any, otherwise to `redirect_to` (`fortify.home` by
default). Unknown roles, excluded roles and roles without
users are never listed, and posting to them returns 404. Roles that share a name
across guards are listed once.

Every page offers the same roles: those of the configured `guard`, or of the
application's default guard. An `auth:admin` page does not switch quick login to
the `admin` guard. If your own middleware changes the default guard, set
`quick-login.guard` there too.

### No buttons?

- Quick login is disabled, or routes were cached while it was: run
  `php artisan route:clear`.
- No user holds the role yet: assign it to one, for example in a seeder.
- The user model does not use spatie's `HasRoles` trait.
- The configured `guard` does not exist, cannot log a user in (token guards, for
  example), or has no Eloquent user model. A custom user provider must declare
  its `model` in `config/auth.php`.
- Users and roles are in different databases: any connection works, as long as
  they share it.
- Spatie's teams feature is enabled: it is not supported.

### Inertia React component

For Inertia + React applications, publish the ready-made component into your
app:

```bash
php artisan vendor:publish --tag="quick-login-components"
```

This copies two files into your application:

- `resources/js/components/quick-login.tsx`: the markup, using your own
  `@/components/ui/button`. Edit it as you like.
- `resources/js/hooks/use-quick-login.ts`: the behaviour, a `useQuickLogin` hook
  that reads the roles, logs in and ignores clicks while a login is running.
  Leave it as it is, so that you can update it.

Drop the component into the login page:

```tsx
import QuickLogin from '@/components/quick-login';

// inside your login page, below the form
<QuickLogin />
```

The buttons sit under a "Quick login (dev)" label. Pass `label` to change it:

```tsx
<QuickLogin label="Accesso rapido (dev)" />
```

The component renders nothing when the package is disabled or removed, so it
is safe to keep in the page.

#### Updating

After updating the package, publish the hook again. This does not touch your
markup:

```bash
php artisan vendor:publish --tag="quick-login-hook" --force
```

Using `--force` with `quick-login-components` overwrites both files, your markup
included.

If you published the component before the hook existed, it keeps working as it
is. To move to the hook, publish `quick-login-components` with `--force`, then
restore your edits to the markup.

#### Your own markup

To write a component from scratch, publish only `quick-login-hook` and use the
hook directly:

```tsx
import { useQuickLogin } from '@/hooks/use-quick-login';

const { roles, pendingRole, logInAs } = useQuickLogin();
```

`roles` is empty when the package is disabled or removed, `pendingRole` is the
name of the role being logged in as, or null, and `logInAs(role)` starts the
login.

### Other stacks

The package backend is frontend-agnostic: any `<form method="POST">` (with CSRF
token) posting to a role's URL works. `QuickLogin::roles()` returns the same list
as the Inertia prop, and is empty when quick login is disabled:

```blade
@if (class_exists(\Scrapkit\QuickLogin\QuickLogin::class) && $roles = \Scrapkit\QuickLogin\QuickLogin::roles())
    <div role="group" aria-labelledby="quick-login-label">
        <p id="quick-login-label">Quick login (dev)</p>
        @foreach ($roles as $role)
            <form method="POST" action="{{ $role['url'] }}">
                @csrf
                <button>{{ $role['name'] }}</button>
            </form>
        @endforeach
    </div>
@endif
```

Keep the `class_exists` check: as a dev dependency, the package is not installed
in production.

### Route caching

The route is registered only while quick login is enabled. If you cache routes
locally, refresh the cache (`php artisan route:clear`) after toggling it.

## Testing

```bash
composer test
```

The React hook has its own tests:

```bash
npm ci
npm test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Vincenzo Scozzari](https://github.com/Scoz9)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
