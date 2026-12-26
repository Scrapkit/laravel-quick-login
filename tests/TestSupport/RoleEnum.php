<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

enum RoleEnum: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Admin = 'admin';
}
