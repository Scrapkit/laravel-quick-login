<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

class JsonColumnUser extends ColumnUser
{
    protected $casts = ['roles' => 'array'];
}
