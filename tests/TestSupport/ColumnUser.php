<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Illuminate\Foundation\Auth\User as Authenticatable;

class ColumnUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}
