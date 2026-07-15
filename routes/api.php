<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Gom toàn bộ API version 1 vào cùng một prefix để dễ quản lý version.
Route::prefix('v1')->group(function (): void {
    // API kiểm tra tình trạng hoạt động của hệ thống.
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'API is healthy.',
            'data' => null,
        ]);
    });

    // API lấy danh sách người dùng.
    Route::get('/users', [UserController::class, 'index']);
});
