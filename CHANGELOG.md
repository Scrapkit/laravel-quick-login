# Changelog

All notable changes to `laravel-quick-login` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.2.0] - 2026-12-26

### Added

- `useQuickLogin` hook, published to `resources/js/hooks/use-quick-login.ts`. It
  holds the React component's behaviour, so you can update it with
  `--tag="quick-login-hook" --force` without overwriting your markup.
- Roles no longer have to come from spatie/laravel-permission. The default reads
  any many-to-many `roles()` relation, including a `belongsToMany` of your own.
  Set the new `role_source` config to `ColumnRoleSource` to read a column of the
  users table (`role_column`), or to your own class implementing `RoleSource`.

### Changed

- The `quick-login-components` tag publishes two files: the component, now only
  markup, and the hook it uses. Components you have already published keep
  working. To move one to the hook, publish the tag again with `--force`, which
  overwrites your copy, then restore your edits.
- spatie/laravel-permission is now suggested instead of required. If your app uses
  it but does not list it in its own `composer.json`, run
  `composer require spatie/laravel-permission` before updating.
- `exclude` ignores case on every database. Previously that depended on the
  database.

### Fixed

- No roles were offered, and logging in returned 404, when users and roles were
  on a database connection other than the default.
- When users and roles are in different databases, `QuickLogin::roles()` or
  logging in threw a query exception. That setup is not supported: no roles are
  offered now.

## [2.1.0] - 2026-12-22

The React component is copied into your app when published: to get its changes,
publish it again with `--tag="quick-login-components" --force`, which overwrites
your copy.

### Added

- `label` prop on the React component.

### Changed

- The React component's label defaults to "Quick login (dev)" instead of the
  Italian "Accesso rapido (dev)".

### Fixed

- With `guard` left null, a page behind another guard, such as `auth:admin`,
  listed that guard's roles, but their URLs logged into the default guard: they
  returned 404 or logged you in as an unrelated user. Quick login now always uses
  the application's default guard. If your own middleware changes the default
  guard, set `quick-login.guard` there too.
- Double-clicking a button in the React component sent two logins, and the
  second could lose the page you were sent to log in from. Buttons are now
  disabled while a login is running.
- A long role name made the login page scroll sideways. It is now truncated.
- Screen readers announced the buttons with nothing tying them to quick login.
  They are now a labelled group, in the README's Blade example too.
- The label showed a mismatched background when placed on a dark-mode card.

## [2.0.0] - 2026-12-22

Listing and login now share one definition of a quick-login role, so every
button logs you in.

### Changed

- **Breaking:** roles held by no user are no longer listed.
- **Breaking:** roles in `exclude` can no longer be logged into; their URL
  returns 404. Previously only the button was hidden.
- **Breaking:** the user model always comes from the configured guard's provider,
  instead of from `user_model` or the `users` provider.
- **Breaking:** `QuickLogin::userModel()` returns null when the guard does not
  exist, cannot log a user in, or has no user model. Nothing is listed then.
- Unknown, excluded and unheld roles share one 404 message.

### Removed

- **Breaking:** the `user_model` config key. A leftover value is ignored: set
  `guard` to a guard that authenticates that model instead. A custom user
  provider must declare its `model` in `config/auth.php`. This skips the usual
  deprecation in a MINOR, because 1.x has no alternative to point to.

### Fixed

- `QuickLogin::roles()` threw when quick login was disabled, and so did every
  Inertia page when routes had been cached while it was. It now returns an empty
  list whenever quick login cannot be used.
- A `user_model` that the guard does not authenticate logged you in, then made
  the next request run as an unrelated user with the same id.
- A role name defined for several guards was listed once per guard, and logging
  in with it could return 404.
- Logging in with a role whose name contains a slash returned 404.

## [1.0.0] - 2026-07-25

First stable release. No code changes from 0.1.0: the public API has been
reviewed and is now frozen. From here on any breaking change requires a MAJOR,
and anything removed is deprecated in a MINOR first.

## [0.1.0] - 2026-07-21

Initial release. Role-based quick login for local environments.

### Added

- `QuickLogin` helper: `enabled()`, `roles()`, `userModel()` and `redirectTo()`,
  which expose the resolved configuration to the host application's UI.
- `QuickLoginController` and the published `quick-login` route
  (`quick-login.store`, `web` middleware), which logs in a representative user
  for the requested role.
- Config file `quick-login.php`: `enabled` (via `QUICK_LOGIN_ENABLED`, auto-on
  in the listed `environments` when null), `guard`, `user_model`, `redirect_to`,
  `exclude` for roles that must never surface as buttons, and the `route` block.

### Security

- Quick login is off outside the configured environments — `local` only by
  default — and must be enabled explicitly anywhere else.
