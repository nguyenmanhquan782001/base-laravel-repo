<?php

namespace App\Services;

use App\Contracts\UserWelcomeMailerInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Container\Container as Application;

class UserService extends BaseService
{
    protected string $repositoryClass = UserRepositoryInterface::class;

    public function __construct(
        Application $app,
        protected UserWelcomeMailerInterface $userWelcomeMailer
    ) {
        parent::__construct($app);
    }

    public function createUser(array $input): User
    {
        /** @var User $user */
        $user = $this->transaction(function () use ($input): User {
            /** @var User $createdUser */
            $createdUser = $this->create($input);

            return $createdUser;
        });

        $this->userWelcomeMailer->send($user);

        return $user;
    }
}
