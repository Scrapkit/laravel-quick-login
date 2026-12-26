<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Scrapkit\QuickLogin\QuickLogin;
use Scrapkit\QuickLogin\RoleSources\ColumnRoleSource;
use Scrapkit\QuickLogin\Tests\TestSupport\ColumnUser;
use Scrapkit\QuickLogin\Tests\TestSupport\EnumColumnUser;
use Scrapkit\QuickLogin\Tests\TestSupport\JsonColumnUser;
use Scrapkit\QuickLogin\Tests\TestSupport\JsonRoleSource;
use Scrapkit\QuickLogin\Tests\TestSupport\PlainRelationUser;
use Scrapkit\QuickLogin\Tests\TestSupport\PlainRole;
use Scrapkit\QuickLogin\Tests\TestSupport\RoleEnum;

/**
 * @param  class-string<ColumnUser>  $model
 */
function createUserOf(string $model, array $attributes = []): ColumnUser
{
    config()->set('auth.providers.users.model', $model);

    return $model::create([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
        ...$attributes,
    ]);
}

function useRoleColumn(string $column = 'role'): void
{
    Schema::table('users', fn (Blueprint $table) => $table->string($column)->nullable());
    config()->set('quick-login.role_source', ColumnRoleSource::class);
}

function offeredRoles(): array
{
    return array_column(QuickLogin::roles(), 'name');
}

it('reads a plain many-to-many relation', function () {
    Schema::create('plain_roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
    Schema::create('plain_role_user', function (Blueprint $table) {
        $table->foreignId('role_id');
        $table->foreignId('user_id');
    });
    createUserOf(PlainRelationUser::class);
    $user = createUserOf(PlainRelationUser::class);
    $user->roles()->attach(PlainRole::create(['name' => 'editor']));
    $user->roles()->attach(PlainRole::create(['name' => 'admin']));
    PlainRole::create(['name' => 'unheld']);

    expect(offeredRoles())->toBe(['admin', 'editor']);

    $this->post('/quick-login/admin')->assertRedirect('/');
    expect(auth()->id())->toBe($user->id);
    $this->post('/quick-login/unheld')->assertNotFound();
});

it('reads a column of the users table, ordered by name', function () {
    useRoleColumn();
    createUserOf(ColumnUser::class);
    createUserOf(ColumnUser::class, ['role' => '']);
    createUserOf(ColumnUser::class, ['role' => 'editor']);
    $first = createUserOf(ColumnUser::class, ['role' => 'admin']);
    createUserOf(ColumnUser::class, ['role' => 'admin']);

    expect(offeredRoles())->toBe(['admin', 'editor']);

    $this->post('/quick-login/admin')->assertRedirect('/');
    expect(auth()->id())->toBe($first->id);
});

it('orders a column cast to an enum by its cases', function () {
    useRoleColumn();
    createUserOf(EnumColumnUser::class, ['role' => 'admin']);
    createUserOf(EnumColumnUser::class, ['role' => 'editor']);
    $owner = createUserOf(EnumColumnUser::class, ['role' => 'owner']);
    DB::table('users')->insert([
        ['name' => 'Old', 'email' => 'z@example.com', 'password' => 'password', 'role' => 'zombie'],
        ['name' => 'Old', 'email' => 'b@example.com', 'password' => 'password', 'role' => 'beta'],
    ]);

    expect(offeredRoles())->toBe(['owner', 'editor', 'admin', 'beta', 'zombie']);

    $this->post('/quick-login/owner')->assertRedirect('/');
    expect(auth()->id())->toBe($owner->id);
});

it('reads the configured column', function () {
    useRoleColumn('level');
    config()->set('quick-login.role_column', 'level');
    createUserOf(ColumnUser::class, ['level' => 'admin']);

    expect(offeredRoles())->toBe(['admin']);
});

it('offers nothing when the column does not exist', function () {
    config()->set('quick-login.role_source', ColumnRoleSource::class);
    createUserOf(ColumnUser::class);

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
});

it('excludes roles of any source, ignoring case', function (string|RoleEnum $excluded) {
    useRoleColumn();
    config()->set('quick-login.exclude', [$excluded]);
    createUserOf(ColumnUser::class, ['role' => 'admin']);

    expect(QuickLogin::roles())->toBe([]);
    $this->post('/quick-login/admin')->assertNotFound();
})->with(['admin', 'ADMIN', fn () => RoleEnum::Admin]);

it('reads a role source of the application', function () {
    Schema::table('users', fn (Blueprint $table) => $table->json('roles')->nullable());
    config()->set('quick-login.role_source', JsonRoleSource::class);
    createUserOf(JsonColumnUser::class);
    $user = createUserOf(JsonColumnUser::class, ['roles' => ['editor', 'admin']]);

    expect(offeredRoles())->toBe(['admin', 'editor']);

    $this->post('/quick-login/editor')->assertRedirect('/');
    expect(auth()->id())->toBe($user->id);
});

it('rejects an invalid role source', function (mixed $source) {
    config()->set('quick-login.role_source', $source);

    expect(fn () => QuickLogin::roles())->toThrow(InvalidArgumentException::class, 'quick-login.role_source');
})->with(['Missing\\RoleSource', ColumnUser::class, 42]);

it('ignores an invalid role source while quick login is disabled', function () {
    config()->set('quick-login.role_source', 'Missing\\RoleSource');
    config()->set('quick-login.enabled', false);

    expect(QuickLogin::roles())->toBe([]);
});
