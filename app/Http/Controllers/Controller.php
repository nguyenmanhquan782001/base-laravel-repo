<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

// Base controller gom các hàm trả response JSON dùng chung cho toàn bộ API.
abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    // Trả response thành công với mã 200.
    protected function ok(
        mixed $data = null,
        ?string $message = null,
        array $meta = []
    ): JsonResponse {
        return $this->respond($data, $message, Response::HTTP_OK, $meta);
    }

    // Trả response tạo mới thành công với mã 201.
    protected function created(
        mixed $data = null,
        ?string $message = null,
        array $meta = []
    ): JsonResponse {
        return $this->respond($data, $message, Response::HTTP_CREATED, $meta);
    }

    // Trả response không có nội dung với mã 204.
    protected function noContent(): JsonResponse
    {
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    // Trả response lỗi theo cấu trúc thống nhất.
    protected function error(
        ?string $message = null,
        int $statusCode = Response::HTTP_BAD_REQUEST,
        mixed $errors = null,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message ?? Response::$statusTexts[$statusCode] ?? 'Request failed.',
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $statusCode);
    }

    // Hàm nền để đóng gói mọi response thành công thành một cấu trúc giống nhau.
    protected function respond(
        mixed $data = null,
        ?string $message = null,
        int $statusCode = Response::HTTP_OK,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message ?? Response::$statusTexts[$statusCode] ?? 'Success',
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $statusCode);
    }
}
