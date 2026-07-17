<?php

namespace App\Http\Controllers;

use App\Constants;
use App\Http\Requests\UserIndexRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(UserIndexRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $filters = array_filter([
            'name' => $validated['name'] ?? null,
            'email' => $validated['email'] ?? null,
        ], static fn($value) => $value !== null && $value !== '');

        $orders = [];
        if (isset($validated['sort_by'])) {
            $orders[$validated['sort_by']] = $validated['sort_dir'] ?? Constants::ORDER_DIR_DESC;
        }

        $users = $this->userService->paginate(
            search: [
                'filters' => $filters,
                'keyword' => $validated['keyword'] ?? null,
            ],
            perPage: (int) ($validated['per_page'] ?? Constants::PAGE_SIZE[0]),
            orders: $orders
        );

        return $this->ok(
            UserResource::collection($users),
            'Users retrieved successfully.'
        );
    }

    public function store(UserStoreRequest $request): JsonResponse
    {
        $user = $this->userService->createUser($request->validated());

        return $this->created(
            new UserResource($user),
            'User created successfully.'
        );
    }
}
