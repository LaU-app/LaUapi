<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** En LaU, amistad es seguirse mutuamente. */
class Amistades
{
    /** @return Builder<User> */
    public function de(User $user): Builder
    {
        return User::query()
            ->whereExists(fn ($q) => $q->from('followers')->whereColumn('followers.user_id', 'users.id')->where('followers.follower_id', $user->id))
            ->whereExists(fn ($q) => $q->from('followers')->whereColumn('followers.follower_id', 'users.id')->where('followers.user_id', $user->id));
    }
}
