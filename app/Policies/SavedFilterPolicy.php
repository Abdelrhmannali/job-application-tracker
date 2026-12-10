<?php

namespace App\Policies;

use App\Models\SavedFilter;
use App\Models\User;

class SavedFilterPolicy
{
    public function view(User $user, SavedFilter $savedFilter): bool
    {
        return $savedFilter->user_id === $user->id;
    }

    public function update(User $user, SavedFilter $savedFilter): bool
    {
        return $this->view($user, $savedFilter);
    }

    public function delete(User $user, SavedFilter $savedFilter): bool
    {
        return $this->view($user, $savedFilter);
    }
}
