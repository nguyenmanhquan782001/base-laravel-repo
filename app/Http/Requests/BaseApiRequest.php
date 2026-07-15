<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\Response;

// FormRequest nền để chuẩn hóa authorize và format lỗi validate cho API.
abstract class BaseApiRequest extends FormRequest
{
    // Ủy quyền kiểm tra quyền truy cập cho method riêng của request con.
    public function authorize(): bool
    {
        return $this->authorizeRequest();
    }

    // Request con bắt buộc phải tự định nghĩa logic authorize.
    abstract protected function authorizeRequest(): bool;

    // Trả lỗi validate dưới dạng JSON thay vì redirect như web form mặc định.
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY)
        );
    }
}
