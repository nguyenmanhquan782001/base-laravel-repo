<?php

namespace App\Http\Controllers;

use App\Constants;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Controller phụ trách các API liên quan tới người dùng.
class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    // Lấy danh sách user kèm filter theo tên/email, tìm kiếm keyword và sắp xếp.
    public function index(Request $request): JsonResponse
    {
        // Chỉ giữ lại các filter có giá trị thực sự được truyền lên.
        $filters = array_filter([
            'name' => $request->query('name'),
            'email' => $request->query('email'),
        ], static fn($value) => $value !== null && $value !== '');

        // Chuẩn hóa tham số sắp xếp theo định dạng repository đang hỗ trợ.
        $orders = [];
        if ($request->filled('sort_by')) {
            $orders[$request->string('sort_by')->toString()] = $request->query('sort_dir', 'desc');
        }

        // Service sẽ gọi xuống repository để phân trang và áp dụng các điều kiện truy vấn.
        $users = $this->userService->paginate(
            search: [
                'filters' => $filters,
                'keyword' => $request->query('keyword'),
            ],
            perPage: (int) $request->integer('per_page', Constants::NUMBER_PAGE),
            orders: $orders
        );

        // Trả dữ liệu theo format JSON thống nhất của base controller.
        return $this->ok(
            UserResource::collection($users),
            'Users retrieved successfully.'
        );
    }
}
