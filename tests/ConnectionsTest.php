<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Scrapkit\QuickLogin\QuickLogin;
use Scrapkit\QuickLogin\Tests\TestSupport\SecondConnectionRole;
use Scrapkit\QuickLogin\Tests\TestSupport\SecondConnectionUser;
use Scrapkit\QuickLogin\Tests\TestSupport\User;

class AliasUser extends User
{
    protected $connection = 'alias';
}

it('logs in when users and roles share a connection other than the default', function () {
    $user = SecondConnectionUser::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password']);
    $user->assignRole(SecondConnectionRole::create(['name' => 'admin']));

    $roles = QuickLogin::roles();
    expect(array_column($roles, 'name'))->toBe(['admin']);

    $this->post($roles[0]['url'])->assertRedirect('/');
    expect(auth()->id())->toBe($user->id);
});

it('orders by the hierarchy rank found on the connection of the roles', function () {
    Schema::connection('second')->table('roles', fn ($table) => $table->unsignedInteger('hierarchy_rank')->default(0));
    $user = SecondConnectionUser::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password']);

    foreach (['admin' => 1, 'superAdmin' => 0] as $name => $rank) {
        $role = SecondConnectionRole::create(['name' => $name]);
        $role->forceFill(['hierarchy_rank' => $rank])->save();
        $user->assignRole($role);
    }

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['superAdmin', 'admin']);
});

it('logs in when two connections reach the same database', function () {
    config()->set('database.connections.alias', config('database.connections.second'));
    DB::connection('alias')->setPdo(DB::connection('second')->getPdo());
    config()->set('auth.providers.users.model', AliasUser::class);
    $user = AliasUser::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password']);
    $user->assignRole(SecondConnectionRole::create(['name' => 'admin']));

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['admin']);
    $this->post('/quick-login/admin')->assertRedirect('/');
});

it('offers nothing when users and roles are in different databases', function () {
    $this->migrateDefaultConnection();
    config()->set('auth.providers.users.model', User::class);
    createUser()->assignRole(SecondConnectionRole::create(['name' => 'admin']));

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
});
