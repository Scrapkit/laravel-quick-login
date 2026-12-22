<?php

use Scrapkit\QuickLogin\QuickLogin;
use Spatie\Permission\Models\Role;

it('orders roles by hierarchy rank when the column exists', function () {
    createHeldRole('operatore', rank: 2);
    createHeldRole('superAdmin', rank: 0);
    createHeldRole('amministratore', rank: 1);

    expect(array_column(QuickLogin::roles(), 'name'))
        ->toBe(['superAdmin', 'amministratore', 'operatore']);
});

it('orders roles by the rank column of the permission-hierarchy config', function () {
    config()->set('permission-hierarchy.column', 'id');
    createHeldRole('second', rank: 1);
    createHeldRole('first', rank: 0);

    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['second', 'first']);
});

it('orders a role shared across guards by its best held rank', function () {
    config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
    createHeldRole('admin', rank: 5);
    createHeldRole('editor', rank: 3);

    $apiAdmin = Role::create(['name' => 'admin', 'guard_name' => 'api']);
    $apiAdmin->forceFill(['hierarchy_rank' => 1])->save();
    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['editor', 'admin']);

    createUser()->assignRole($apiAdmin);
    expect(array_column(QuickLogin::roles(), 'name'))->toBe(['admin', 'editor']);
});
