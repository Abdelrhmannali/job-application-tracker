<?php

namespace App\Policies;

use App\Models\Interview;
use App\Models\User;

class InterviewPolicy
{
    public function view(User $user, Interview $interview): bool
    {
        return $interview->application()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, Interview $interview): bool
    {
        return $this->view($user, $interview);
    }

    public function delete(User $user, Interview $interview): bool
    {
        return $this->view($user, $interview);
    }
}
