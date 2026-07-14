<?php

namespace App\Repositories;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected string $modelClass = User::class;

    protected array $searchableFields = [
        'id',
        'name',
        'email',
    ];

    protected array $fieldFilter = [
        'name',
        'email',
    ];

    protected array $fieldOrder = [
        'id',
        'name',
        'email',
        'created_at',
    ];
}
