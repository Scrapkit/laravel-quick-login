<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

class EnumColumnUser extends ColumnUser
{
    protected $casts = ['role' => RoleEnum::class];
}
