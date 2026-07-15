<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

// Request mẫu cho chức năng xác thực; hiện mới là scaffold mặc định của Laravel.
class AuthRequest extends FormRequest
{
    /**
     * Xác định request hiện tại có được phép thực thi hay không.
     */
    public function authorize(): bool
    {
        // Đang trả về false nên request này sẽ luôn bị từ chối nếu đem vào sử dụng.
        return false;
    }

    /**
     * Khai báo rule validate cho request xác thực.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Chưa khai báo rule cụ thể.
        ];
    }
}
