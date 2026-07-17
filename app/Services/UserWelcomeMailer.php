<?php

namespace App\Services;

use App\Contracts\UserWelcomeMailerInterface;
use App\Mail\UserCreatedMail;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;

class UserWelcomeMailer implements UserWelcomeMailerInterface
{
    public function __construct(
        protected Mailer $mailer
    ) {}

    public function send(User $user): void
    {
        $this->mailer->to($user->email)->queue(new UserCreatedMail($user));
    }
}
