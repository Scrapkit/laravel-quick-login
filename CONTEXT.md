# Laravel Quick Login

One-click login for local development: a developer picks a role and is logged in as a user who holds it.

## Language

**Quick-login role**:
A role name the package offers for login: at least one user of the login target holds it, and it is not excluded. Roles that share a name across guards are one quick-login role.
_Avoid_: Button, available role

**Excluded role**:
A role name the application has ruled out of quick login entirely; it is neither offered nor accepted.
_Avoid_: Hidden role

**Representative user**:
The user a quick-login role logs you in as: the first user of the login target who holds it.
_Avoid_: Default user, test user

**Login target**:
The guard being logged into, together with the kind of user that guard authenticates. It does not depend on the page the roles are offered on.
_Avoid_: Auth config

**Role source**:
Where the application records which users hold which roles. It knows the roles that are held and who holds them, not which are excluded or who represents them.
_Avoid_: Driver, provider
