<?php

namespace Modules\Identity\Services;

use Modules\Identity\Models\User;

class UserProfileService
{
    /**
     * @param  array{name?: string, email?: string|null, password?: string|null}  $data
     */
    public function update(User $user, array $data): void
    {
        $user->fill(array_filter($data, fn ($value) => $value !== null));
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
    }
}
