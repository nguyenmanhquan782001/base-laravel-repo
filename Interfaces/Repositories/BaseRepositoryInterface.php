<?php

namespace App\Interfaces\Repositories;

use App\Constants;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

// Hợp đồng chuẩn cho mọi repository trong dự án.
interface BaseRepositoryInterface
{
    /**
     * Search format:
     * [
     *   'filters' => [
     *     'name' => 'John',
     *     'status' => ['operator' => 'IN', 'value' => ['active', 'pending']],
     *   ],
     *   'keyword' => 'john',
     * ]
     */
    // Trả về danh sách field mà repository cho phép search/filter.
    public function getFieldsSearchable(): array;

    // Phân trang dữ liệu theo điều kiện.
    public function paginate(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator;

    // Biến thể phân trang để phục vụ các tình huống mở rộng truy vấn.
    public function paginateQuery(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator;

    // Trả về query builder để tiếp tục nối thêm điều kiện từ bên ngoài.
    public function allQuery(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        array $orders = []
    ): Builder;

    // Lấy collection bản ghi theo điều kiện.
    public function all(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection;

    // Lấy collection với mục tiêu thiên về select danh sách hơn là query đã hook sẵn.
    public function allSelect(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection;

    // Tạo mới bản ghi.
    public function create(array $input): Model;

    // Tìm theo attributes hoặc tạo mới nếu chưa có.
    public function firstOrCreate(array $attributes, array $values = []): Model;

    // Tìm theo attributes rồi update hoặc create.
    public function updateOrCreate(array $attributes, array $values = []): Model;

    // Tìm một bản ghi theo id.
    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model;

    // Tìm một bản ghi theo id, không có thì báo lỗi.
    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model;

    // Cập nhật bản ghi theo id.
    public function update(array $input, mixed $id): Model;

    // Cập nhật hàng loạt theo danh sách id.
    public function updateList(array $input, array $ids): int;

    // Xóa một model.
    public function delete(Model $model): ?bool;

    // Lấy bản ghi đầu tiên khớp điều kiện.
    public function getFirst(array $search = [], array $orders = []): ?Model;

    // Kiểm tra có tồn tại dữ liệu phù hợp hay không.
    public function exists(array $search = []): bool;

    // Tính tổng một cột.
    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed;

    // Đếm số bản ghi khớp điều kiện.
    public function getCount(array $search = []): int;

    // Upsert nhiều bản ghi cùng lúc.
    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void;
}
