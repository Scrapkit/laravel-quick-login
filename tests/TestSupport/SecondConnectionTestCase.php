<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Illuminate\Support\Facades\DB;
use Scrapkit\QuickLogin\Tests\TestCase;

class SecondConnectionTestCase extends TestCase
{
    protected function configureBaseEnvironment(): void
    {
        parent::configureBaseEnvironment();

        config()->set('database.connections.second', [
            'driver' => 'sqlite',
            'database' => 'file:second?mode=memory',
            'prefix' => '',
        ]);
        config()->set('auth.providers.users.model', SecondConnectionUser::class);
        config()->set('permission.models.role', SecondConnectionRole::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        // The default connection stays empty.
        DB::usingConnection('second', fn () => parent::defineDatabaseMigrations());
    }

    protected function migrateDefaultConnection(): void
    {
        parent::defineDatabaseMigrations();
    }
}
