# Changelog

All notable changes to `laravel-quick-login` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Next release: 2.0.0. Listing and login now share one definition of a quick-login
role, so every button logs you in.

### Changed

- **Breaking:** roles held by no user are no longer listed.
- **Breaking:** roles in `exclude` can no longer be logged into; their URL
  returns 404. Previously only the button was hidden.
- **Breaking:** when `user_model` is null, the user model comes from the
  configured guard's provider instead of always from the `users` provider.
- **Breaking:** `QuickLogin::userModel()` returns null when the guard's provider
  has no model.
- Unknown, excluded and unheld roles share one 404 message.

### Fixed

- A role name defined for several guards was listed once per guard, and logging
  in with it could return 404.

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
