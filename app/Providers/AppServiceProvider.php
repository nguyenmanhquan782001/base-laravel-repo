<?php

namespace App\Providers;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

// Provider dùng để đăng ký binding vào service container của Laravel.
class AppServiceProvider extends ServiceProvider
{
    /**
     * Đăng ký ánh xạ interface -> implementation để có thể inject theo abstraction.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
    }

    /**
     * Chạy các cấu hình khởi động sau khi toàn bộ service đã được register.
     */
    public function boot(): void
    {
        //
    }
}
