<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Middleware mẫu để chèn logic kiểm tra đăng nhập trước khi vào route.
class CheckLogin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    // Hiện tại middleware chỉ cho request đi tiếp, chưa có logic kiểm tra cụ thể.
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
