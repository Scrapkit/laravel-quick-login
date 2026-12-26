---
status: accepted
---

# Applications can supply their own role source

Quick login must not depend on spatie/laravel-permission: applications also keep roles in other packages, in their own relations or in a column of the users table. We will read roles through a role source, with an adapter for the `roles()` relation (the default) and one for a column, and make that interface public so that applications can write their own. Until this is built, roles are read from the `roles()` relation only.

A role source does only two things: it names the held roles, in order, and narrows a query of users to the holders of a role. Exclusions and the choice of the representative user stay in the package, so that no adapter can get them wrong.

## Considered options

- **Keep the interface internal** until an application asks for it. Safer, because it could still change freely, but it would leave out every application the two adapters do not cover.
- **Let a role source return the representative user itself.** Every adapter would have to repeat the exclusions and the "first user" rule.
- **Detect a `role` column automatically.** Such a column can mean something else, so a role source other than the relation is always configured.

## Consequences

- The interface is public: changing it after its release requires a MAJOR.
- spatie/laravel-permission becomes a suggested package instead of a required one.
- An invalid role source in the config throws, unlike a login target that cannot work, which offers no roles: an empty list would hide the mistake.
