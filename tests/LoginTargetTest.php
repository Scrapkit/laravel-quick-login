<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Scrapkit\QuickLogin\QuickLogin;
use Scrapkit\QuickLogin\Tests\TestSupport\Admin;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    Route::middleware(['web', 'auth:admin'])->get('/admin', fn () => QuickLogin::roles());

    $this->admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
    $this->admin->assignRole(Role::create(['name' => 'boss', 'guard_name' => 'admin']));
});

it('offers the roles of the default guard on a page behind another guard', function () {
    createHeldRole('editor');

    $roles = $this->actingAs($this->admin, 'admin')->get('/admin')->assertOk()->json();

    expect(array_column($roles, 'name'))->toBe(['editor']);
});

it('logs into the default guard from a page behind another guard', function () {
    $user = createUser();
    $user->assignRole(createRole('boss'));

    $roles = $this->actingAs($this->admin, 'admin')->get('/admin')->json();
    $this->post($roles[0]['url'])->assertRedirect('/');

    expect(Auth::guard('web')->id())->toBe($user->id)
        ->and(Auth::guard('admin')->id())->toBe($this->admin->id);
});

it('prefers a guard configured at runtime over the default guard', function () {
    createHeldRole('editor');
    config()->set('quick-login.guard', 'admin');

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['boss']);
});
