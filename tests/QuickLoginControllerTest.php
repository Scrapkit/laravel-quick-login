<?php

use Illuminate\Support\Facades\Auth;
use Scrapkit\QuickLogin\Tests\TestSupport\Admin;
use Scrapkit\QuickLogin\Tests\TestSupport\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    createRole('admin');
});

it('logs in the first user with the role and redirects to the default location', function () {
    $first = createUser();
    $second = createUser();
    $second->assignRole('admin');
    $first->assignRole('admin');

    $this->post('/quick-login/admin')->assertRedirect('/');

    expect(auth()->check())->toBeTrue()
        ->and(auth()->id())->toBe($first->id);
});

it('redirects to the configured redirect_to', function () {
    config()->set('quick-login.redirect_to', '/dashboard');
    createUser()->assignRole('admin');

    $this->post('/quick-login/admin')->assertRedirect('/dashboard');
});

it('prefers the intended url over redirect_to', function () {
    config()->set('quick-login.redirect_to', '/dashboard');
    createUser()->assignRole('admin');

    $this->withSession(['url.intended' => '/reports'])
        ->post('/quick-login/admin')->assertRedirect('/reports');
});

it('falls back to the fortify home when configured', function () {
    config()->set('fortify.home', '/home');
    createUser()->assignRole('admin');

    $this->post('/quick-login/admin')->assertRedirect('/home');
});

it('regenerates the session on login', function () {
    createUser()->assignRole('admin');

    $this->startSession();
    $originalId = session()->getId();

    $this->post('/quick-login/admin');

    expect(session()->getId())->not->toBe($originalId);
});

it('logs in with the configured guard', function () {
    config()->set('auth.guards.quick', ['driver' => 'session', 'provider' => 'users']);
    config()->set('quick-login.guard', 'quick');
    createUser()->assignRole('admin');

    $this->post('/quick-login/admin');

    expect(Auth::guard('quick')->check())->toBeTrue()
        ->and(Auth::guard('web')->check())->toBeFalse();
});

it('uses the user model of the configured guard', function () {
    config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    config()->set('quick-login.guard', 'admin');
    createUser()->assignRole('admin');
    $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
    $admin->assignRole(Role::create(['name' => 'admin', 'guard_name' => 'admin']));

    $this->post('/quick-login/admin')->assertRedirect('/');

    expect(Auth::guard('admin')->user())->toBeInstanceOf(Admin::class)
        ->and(Auth::guard('admin')->id())->toBe($admin->id);
});

it('ignores a leftover user_model and stays logged in as the same user', function () {
    config()->set('quick-login.user_model', Admin::class);
    $user = createUser();
    $user->assignRole('admin');

    $this->post('/quick-login/admin')->assertRedirect('/');
    // Forget the resolved user, so the guard reads it back from the session as
    // the next request would.
    Auth::forgetGuards();

    expect(auth()->user())->toBeInstanceOf(User::class)
        ->not->toBeInstanceOf(Admin::class)
        ->and(auth()->id())->toBe($user->id);
});

it('returns 404 for an excluded role', function () {
    createUser()->assignRole('admin');
    config()->set('quick-login.exclude', ['admin']);

    $this->post('/quick-login/admin')->assertNotFound();
    expect(auth()->check())->toBeFalse();
});

it('returns 404 for a role that does not exist', function () {
    $this->post('/quick-login/ghost')->assertNotFound();
});

it('returns 404 when no user has the role', function () {
    $this->post('/quick-login/admin')->assertNotFound();
});

it('returns 404 when quick login is disabled at runtime after boot', function () {
    createUser()->assignRole('admin');
    config()->set('quick-login.enabled', false);

    $this->post('/quick-login/admin')->assertNotFound();

    expect(auth()->check())->toBeFalse();
});

it('switches user when already authenticated', function () {
    createRole('editor');
    $admin = createUser();
    $admin->assignRole('admin');
    $editor = createUser();
    $editor->assignRole('editor');

    $this->actingAs($admin)->post('/quick-login/editor');

    expect(auth()->id())->toBe($editor->id);
});
