<?php

use Scrapkit\QuickLogin\LoginTarget;
use Scrapkit\QuickLogin\QuickLoginRoles;

function quickLoginRoles(): QuickLoginRoles
{
    return QuickLoginRoles::for(LoginTarget::resolve());
}

it('has one representative user for every role it names', function () {
    createHeldRole('editor');
    createHeldRole('admin');
    createRole('unheld');

    $roles = quickLoginRoles();

    expect($roles->names())->toBe(['admin', 'editor']);

    foreach ($roles->names() as $name) {
        expect($roles->representativeUser($name)?->hasRole($name))->toBeTrue();
    }
});

it('is represented by the first user holding the role, whoever got it first', function () {
    $role = createRole('admin');
    $first = createUser();
    createUser()->assignRole($role);
    $first->assignRole($role);

    expect(quickLoginRoles()->representativeUser('admin')?->is($first))->toBeTrue();
});

it('has no representative user for a name that is not a quick-login role', function (string $name) {
    createHeldRole('excluded');
    createRole('unheld');
    config()->set('quick-login.exclude', ['excluded']);

    expect(quickLoginRoles()->representativeUser($name))->toBeNull();
})->with(['excluded', 'unheld', 'unknown']);
