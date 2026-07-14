<?php

namespace App\Services;

use App\Repositories\UserRepository;

class UserService extends BaseService
{
    protected string $repositoryClass = UserRepository::class;
}
