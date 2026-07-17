<?php

namespace App\Contracts;

use App\Models\User;

interface UserWelcomeMailerInterface
{
    public function send(User $user): void;
}
