<?php

namespace App\Repositories;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;

// Repository chuyên xử lý truy vấn cho model User.
class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    // Model gốc để BaseRepository tạo query builder.
    protected string $modelClass = User::class;

    // Danh sách field cho phép filter trực tiếp.
    protected array $searchableFields = [
        'id',
        'name',
        'email',
    ];

    // Danh sách field được dùng khi tìm kiếm keyword tổng quát.
    protected array $fieldFilter = [
        'name',
        'email',
    ];

    // Danh sách field được phép sort từ request.
    protected array $fieldOrder = [
        'id',
        'name',
        'email',
        'created_at',
    ];
}
