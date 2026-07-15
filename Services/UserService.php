<?php

namespace App\Services;

use App\Repositories\UserRepository;

// Service riêng cho user, hiện tại kế thừa toàn bộ CRUD/query từ BaseService.
class UserService extends BaseService
{
    // Khai báo repository mà service này sẽ resolve thông qua container.
    protected string $repositoryClass = UserRepository::class;
}
