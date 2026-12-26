<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Illuminate\Database\Eloquent\Model;

class PlainRole extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}
