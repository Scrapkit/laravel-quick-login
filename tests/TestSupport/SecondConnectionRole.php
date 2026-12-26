<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Spatie\Permission\Models\Role;

class SecondConnectionRole extends Role
{
    protected $connection = 'second';
}
