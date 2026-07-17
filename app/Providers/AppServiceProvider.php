<?php

namespace App\Providers;

use App\Contracts\UserWelcomeMailerInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Repositories\UserRepository;
use App\Services\UserWelcomeMailer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(UserWelcomeMailerInterface::class, UserWelcomeMailer::class);
    }

    public function boot(): void
    {
        //
    }
}
