<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'name' => $request->query('name'),
            'email' => $request->query('email'),
        ], static fn ($value) => $value !== null && $value !== '');

        $orders = [];
        if ($request->filled('sort_by')) {
            $orders[$request->string('sort_by')->toString()] = $request->query('sort_dir', 'desc');
        }

        $users = $this->userService->paginate(
            search: [
                'filters' => $filters,
                'keyword' => $request->query('keyword'),
            ],
            perPage: (int) $request->integer('per_page', 15),
            orders: $orders
        );

        return $this->ok(
            UserResource::collection($users),
            'Users retrieved successfully.'
        );
    }
}
