<?php

namespace App\Services;

use App\Constants;
use App\Interfaces\Repositories\BaseRepositoryInterface;
use App\Support\Concerns\HandlesFileUploads;
use Illuminate\Container\Container as Application;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Lớp service nền đóng vai trò trung gian giữa controller và repository.
abstract class BaseService
{
    use HandlesFileUploads;

    // Repository đã được resolve từ container và dùng lại trong toàn bộ service.
    protected BaseRepositoryInterface $repository;

    // Tên class repository cụ thể, mỗi service con phải khai báo.
    protected string $repositoryClass = '';

    // Tự động resolve repository tương ứng khi service được khởi tạo.
    public function __construct(Application $app)
    {
        $repository = $app->make($this->repository());

        if (! $repository instanceof BaseRepositoryInterface) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Class %s must implement %s',
                    $this->repository(),
                    BaseRepositoryInterface::class
                )
            );
        }

        $this->repository = $repository;
    }

    // Trả về class repository mà service hiện tại sử dụng.
    protected function repository(): string
    {
        if ($this->repositoryClass === '') {
            throw new \LogicException(sprintf(
                'Service %s must define $repositoryClass or override repository().',
                static::class
            ));
        }

        return $this->repositoryClass;
    }

    // Bao một nghiệp vụ trong transaction để đảm bảo tính toàn vẹn dữ liệu.
    protected function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    // Lấy danh sách field được phép tìm kiếm từ repository.
    public function getFieldsSearchable(): array
    {
        return $this->repository->getFieldsSearchable();
    }

    // Phân trang danh sách bản ghi theo điều kiện tìm kiếm/sắp xếp.
    public function paginate(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator
    {
        return $this->repository->paginate($search, $perPage, $columns, $orders, $relations);
    }

    // Biến thể phân trang giữ nguyên chữ ký để tương thích các trường hợp mở rộng sau này.
    public function paginateQuery(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator
    {
        return $this->repository->paginateQuery($search, $perPage, $columns, $orders, $relations);
    }

    // Lấy toàn bộ danh sách theo điều kiện, có thể skip/limit và eager load quan hệ.
    public function all(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection
    {
        return $this->repository->all($search, $skip, $limit, $columns, $orders, $relations);
    }

    // Tạo mới một bản ghi.
    public function create(array $input): Model
    {
        return $this->repository->create($input);
    }

    // Tìm theo thuộc tính; nếu chưa có thì tạo mới.
    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        return $this->repository->firstOrCreate($attributes, $values);
    }

    // Tìm theo thuộc tính; nếu có thì update, nếu chưa có thì tạo mới.
    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        return $this->repository->updateOrCreate($attributes, $values);
    }

    // Tìm bản ghi theo khóa chính, có thể cho phép chạy hook beforeFind.
    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model
    {
        return $this->repository->find($id, $columns, $runBefore);
    }

    // Tìm bản ghi theo khóa chính, không có thì ném exception.
    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model
    {
        return $this->repository->findOrFail($id, $columns, $runBefore);
    }

    // Cập nhật bản ghi theo id.
    public function update(array $input, mixed $id): Model
    {
        return $this->repository->update($input, $id);
    }

    // Xóa một model đã được load sẵn.
    public function delete(Model $model): ?bool
    {
        return $this->repository->delete($model);
    }

    // Lấy bản ghi đầu tiên theo điều kiện tìm kiếm và sắp xếp.
    public function getFirst(array $search = [], array $orders = []): ?Model
    {
        return $this->repository->getFirst($search, $orders);
    }

    // Kiểm tra có tồn tại bản ghi nào khớp điều kiện hay không.
    public function exists(array $search = []): bool
    {
        return $this->repository->exists($search);
    }

    // Tính tổng một cột, có thể kèm điều kiện where đơn giản.
    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed
    {
        return $this->repository->getSum($fieldSum, $fieldWhere, $fieldValue);
    }

    // Đếm số lượng bản ghi khớp điều kiện.
    public function getCount(array $search): int
    {
        return $this->repository->getCount($search);
    }

    // Upsert nhiều dòng cùng lúc.
    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void
    {
        $this->repository->insertOrUpdate($rows, $uniqueBy, $updateColumns);
    }

    // Trả về repository gốc khi cần thao tác chuyên sâu hơn.
    public function getRepository(): BaseRepositoryInterface
    {
        return $this->repository;
    }
}
