<?php

namespace App\Policies;

use App\Models\Design;
use App\Models\User;

class DesignPolicy
{
    /**
     * Only the owner can open a design.
     */
    public function view(User $user, Design $design): bool
    {
        return $user->id === $design->user_id;
    }

    /**
     * Only the owner can change a design.
     */
    public function update(User $user, Design $design): bool
    {
        return $user->id === $design->user_id;
    }

    /**
     * Only the owner can delete a design.
     */
    public function delete(User $user, Design $design): bool
    {
        return $user->id === $design->user_id;
    }
}
