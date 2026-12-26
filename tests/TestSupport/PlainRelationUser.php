<?php

namespace Scrapkit\QuickLogin\Tests\TestSupport;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PlainRelationUser extends ColumnUser
{
    /**
     * @return BelongsToMany<PlainRole, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(PlainRole::class, 'plain_role_user', 'user_id', 'role_id');
    }
}
