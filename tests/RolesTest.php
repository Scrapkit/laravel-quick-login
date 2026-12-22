<?php

use Illuminate\Foundation\Auth\User as PlainUser;
use Illuminate\Support\Facades\DB;
use Scrapkit\QuickLogin\QuickLogin;
use Spatie\Permission\Models\Role;

it('returns every role with its login url', function () {
    createHeldRole('admin');

    expect(QuickLogin::roles())->toBe([
        [
            'name' => 'admin',
            'url' => route('quick-login.store', ['role' => 'admin']),
        ],
    ]);
});

it('orders roles by name when no hierarchy column exists', function () {
    createHeldRole('editor');
    createHeldRole('admin');

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['admin', 'editor']);
});

it('excludes configured roles', function () {
    createHeldRole('admin');
    createHeldRole('ghost');
    config()->set('quick-login.exclude', ['ghost']);

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['admin']);
});

it('lists only roles that log in successfully', function () {
    createHeldRole('admin');
    createHeldRole('editor');
    createHeldRole('ghost');
    createRole('unheld');
    config()->set('quick-login.exclude', ['ghost']);

    $roles = QuickLogin::roles();
    expect(array_column($roles, 'name'))->toBe(['admin', 'editor']);

    foreach ($roles as $role) {
        $this->post($role['url'])->assertRedirect('/');
        expect(auth()->user()->hasRole($role['name']))->toBeTrue();
    }
});

it('logs in with a role name that needs care in a url', function (string $name) {
    createHeldRole($name);

    $this->post(QuickLogin::roles()[0]['url'])->assertRedirect('/');
    expect(auth()->user()->hasRole($name))->toBeTrue();
})->with(['a/b', 'two words', 'a?b', 'a#b', '100%', 'società']);

it('lists a role once when several users hold it', function () {
    $role = createHeldRole('admin');
    createUser()->assignRole($role);

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['admin']);
});

it('treats a role name shared across guards as one role', function () {
    Role::create(['name' => 'admin', 'guard_name' => 'api']);
    $user = createUser();
    $user->assignRole(createRole('admin'));

    $roles = QuickLogin::roles();
    expect(array_column($roles, 'name'))->toBe(['admin']);

    $this->post($roles[0]['url'])->assertRedirect('/');
    expect(auth()->id())->toBe($user->id);
});

it('ignores roles assigned to another kind of model', function () {
    $user = createUser();
    $role = createRole('admin');
    DB::table('model_has_roles')->insert([
        'role_id' => $role->getKey(),
        'model_type' => 'App\\Models\\Admin',
        'model_id' => $user->getKey(),
    ]);

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when the user model does not have roles', function () {
    createHeldRole('admin');
    config()->set('auth.providers.users.model', PlainUser::class);

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when the guard has no user model', function () {
    createHeldRole('admin');
    config()->set('auth.providers.legacy', ['driver' => 'database', 'table' => 'users']);
    config()->set('auth.guards.legacy', ['driver' => 'session', 'provider' => 'legacy']);
    config()->set('quick-login.guard', 'legacy');

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when the guard does not exist', function () {
    createHeldRole('admin');
    config()->set('quick-login.guard', 'missing');

    expect(QuickLogin::roles())->toBe([])
        ->and(QuickLogin::userModel())->toBeNull();
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when the guard cannot log a user in', function () {
    createHeldRole('admin');
    config()->set('auth.guards.api', ['driver' => 'token', 'provider' => 'users']);
    config()->set('quick-login.guard', 'api');

    expect(QuickLogin::roles())->toBe([])
        ->and(QuickLogin::userModel())->toBeNull();
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when the driver of the guard is not installed', function () {
    createHeldRole('admin');
    config()->set('auth.guards.api', ['driver' => 'missing', 'provider' => 'users']);
    config()->set('quick-login.guard', 'api');

    expect(QuickLogin::roles())->toBe([])
        ->and(QuickLogin::userModel())->toBeNull();
    $this->post('/quick-login/admin')->assertNotFound();
});

it('offers nothing when disabled after boot', function () {
    createHeldRole('admin');
    config()->set('quick-login.enabled', false);

    expect(QuickLogin::roles())->toBe([]);
});
