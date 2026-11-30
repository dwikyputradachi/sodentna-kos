<?php

namespace App\Actions;

use App\Models\AccountInvitation;
use App\Models\User;
use App\Support\Passwords;

class IssuePassword
{
    /** New random password (hashed by the model cast). Older activation links stop working. Returns the plain text ONCE. */
    public function handle(User $user): string
    {
        $plain = Passwords::generate();
        $user->forceFill(['password' => $plain, 'password_changed_at' => null])->save();
        AccountInvitation::where('user_id', $user->id)->whereNull('used_at')->delete();

        return $plain;
    }
}
