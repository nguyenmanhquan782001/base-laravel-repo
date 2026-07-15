<?php

namespace App\Repositories;

use App\Constants;
use App\Interfaces\Repositories\BaseRepositoryInterface;
use App\Repositories\Concerns\HandlesOrdering;
use App\Repositories\Concerns\HandlesSearch;
use App\Repositories\Concerns\SanitizesAttributes;
use Illuminate\Container\Container as Application;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

// Repository nền chứa phần lớn thao tác CRUD và xây dựng query dùng chung.
abstract class BaseRepository implements BaseRepositoryInterface
{
    use HandlesOrdering;
    use HandlesSearch;
    use SanitizesAttributes;

    // Model instance hiện tại để tạo query và thao tác dữ liệu.
    protected Model $model;

    // Container để resolve model/repository dependencies.
    protected Application $app;

    // Class model cụ thể mà repository con phải khai báo.
    protected string $modelClass = '';

    // Các field được phép lọc chính xác.
    protected array $searchableFields = [];

    // Các field được phép tìm kiếm keyword kiểu LIKE.
    protected array $fieldFilter = [];

    // Các cột mặc định khi lấy danh sách, nếu để trống sẽ dùng ['*'].
    protected array $fieldInList = [];

    // Các field được phép order by.
    protected array $fieldOrder = [];

    /**
     * @throws \Exception
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->makeModel();
    }

    // Trả ra danh sách field hỗ trợ search cho phía service/controller.
    public function getFieldsSearchable(): array
    {
        return $this->searchableFields;
    }

    // Trả về class model mà repository này đại diện.
    public function model(): string
    {
        if ($this->modelClass === '') {
            throw new \LogicException(sprintf(
                'Repository %s must define $modelClass or override model().',
                static::class
            ));
        }

        return $this->modelClass;
    }

    /**
     * @throws \Exception
     */
    public function makeModel(): Model
    {
        // Resolve model từ container để có thể thay thế/mocking dễ hơn.
        $model = $this->app->make($this->model());

        if (! $model instanceof Model) {
            throw new \Exception("Class {$this->model()} must be an instance of Illuminate\\Database\\Eloquent\\Model");
        }

        $this->model = $model;

        return $this->model;
    }

    // Phân trang dữ liệu sau khi áp dụng search, order và eager loading.
    public function paginate(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator {
        $query = $this->allQuery($search, null, null, $orders);

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query->paginate($perPage, $this->resolveColumns($columns));
    }

    // Hiện tại tương đương paginate; giữ riêng để dễ mở rộng các trường hợp đặc thù.
    public function paginateQuery(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator {
        $query = $this->allQuery($search, null, null, $orders);

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query->paginate($perPage, $this->resolveColumns($columns));
    }

    // Tạo query nền cho danh sách: search, order, skip, limit và hook trước khi chạy.
    public function allQuery(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        array $orders = []
    ): Builder {
        $query = $this->newQuery();
        $query = $this->applySearch($query, $search);
        $query = $this->applyOrdering($query, $orders);

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($skip !== null) {
            $query->skip($skip);
        }

        return $this->beforeAllQuery($query);
    }

    // Lấy toàn bộ collection từ query đã build.
    public function all(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection {
        $query = $this->allQuery($search, $skip, $limit, $orders);

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query->get($this->resolveColumns($columns));
    }

    // Biến thể lấy danh sách nhưng bỏ qua hook beforeAllQuery khi cần.
    public function allSelect(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection {
        $query = $this->buildQuery($search, $skip, $limit, $orders, false);

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query->get($this->resolveColumns($columns));
    }

    // Tạo mới model sau khi làm sạch dữ liệu đầu vào.
    public function create(array $input): Model
    {
        $attributes = $this->sanitizeCreateAttributes($input);
        $model = $this->model->newInstance($attributes);

        $this->beforeCreate($model, $input);
        $model->save();
        $this->afterCreate($model, $input);

        return $model;
    }

    // Tìm bản ghi theo thuộc tính; nếu chưa có thì tạo mới.
    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        $lookupAttributes = $this->sanitizeLookupAttributes($attributes);
        $createValues = $this->sanitizeCreateAttributes($values);

        $model = $this->newQuery()->firstOrNew($lookupAttributes, $createValues);

        if ($model->exists) {
            return $model;
        }

        $payload = array_merge($lookupAttributes, $createValues);

        $this->beforeCreate($model, $payload);
        $model->save();
        $this->afterCreate($model, $payload);

        return $model;
    }

    // Tìm rồi update nếu tồn tại, ngược lại tạo mới.
    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        $lookupAttributes = $this->sanitizeLookupAttributes($attributes);
        $values = $this->sanitizeUpdateAttributes($values);

        $model = $this->newQuery()->firstOrNew($lookupAttributes);

        if ($model->exists) {
            $model->fill($values);

            $this->beforeUpdate($model, $values);
            $model->save();
            $this->afterUpdate($model, $values);

            return $model;
        }

        $payload = array_merge($lookupAttributes, $values);
        $model->fill($values);

        $this->beforeCreate($model, $payload);
        $model->save();
        $this->afterCreate($model, $payload);

        return $model;
    }

    // Tìm theo id, có thể chạy thêm hook beforeFind để gắn điều kiện mở rộng.
    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model
    {
        $query = $this->newQuery();

        if ($runBefore) {
            $query = $this->beforeFind($query);
        }

        return $query->find($id, $columns ?? ['*']);
    }

    // Tương tự find nhưng bắt buộc phải có dữ liệu.
    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model
    {
        $query = $this->newQuery();

        if ($runBefore) {
            $query = $this->beforeFind($query);
        }

        return $query->findOrFail($id, $columns ?? ['*']);
    }

    // Cập nhật model theo id và chạy các hook trước/sau update.
    public function update(array $input, mixed $id): Model
    {
        $model = $this->newQuery()->findOrFail($id);
        $model->fill($this->sanitizeUpdateAttributes($input));

        $this->beforeUpdate($model, $input);
        $model->save();
        $this->afterUpdate($model, $input);

        return $model;
    }

    // Cập nhật hàng loạt theo danh sách id.
    public function updateList(array $input, array $ids): int
    {
        return $this->newQuery()
            ->whereIn($this->model->getKeyName(), $ids)
            ->update($this->sanitizeUpdateAttributes($input));
    }

    // Xóa model và cho phép can thiệp qua hook trước/sau delete.
    public function delete(Model $model): ?bool
    {
        $this->beforeDelete($model);
        $result = $model->delete();
        $this->afterDelete($model);

        return $result;
    }

    // Lấy đúng một bản ghi đầu tiên theo điều kiện.
    public function getFirst(array $search = [], array $orders = []): ?Model
    {
        return $this->buildQuery($search, null, 1, $orders)->first();
    }

    // Kiểm tra tồn tại bản ghi thỏa điều kiện.
    public function exists(array $search = []): bool
    {
        return $this->allQuery($search)->exists();
    }

    // Tính tổng giá trị của một cột.
    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed
    {
        $query = $this->newQuery();

        if ($fieldWhere !== null && $fieldValue !== null) {
            $query->where($fieldWhere, $fieldValue);
        }

        return $query->sum($fieldSum);
    }

    // Đếm số bản ghi theo search condition.
    public function getCount(array $search = []): int
    {
        return $this->allQuery($search)->count();
    }

    // Upsert nhiều dòng: nếu trùng khóa unique thì update, ngược lại insert.
    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void
    {
        if ($rows === []) {
            return;
        }

        $this->model->upsert($rows, $uniqueBy, $updateColumns);
    }

    // Tạo một query builder mới từ model hiện tại.
    protected function newQuery(): Builder
    {
        return $this->model->newQuery();
    }

    // Hàm dùng nội bộ để build query linh hoạt cho nhiều API khác nhau.
    protected function buildQuery(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        array $orders = [],
        bool $runBeforeAllQuery = true
    ): Builder {
        $query = $this->newQuery();
        $query = $this->applySearch($query, $search);
        $query = $this->applyOrdering($query, $orders);

        if ($limit !== null) {
            $query->limit($limit);
        }

        if ($skip !== null) {
            $query->skip($skip);
        }

        return $runBeforeAllQuery ? $this->beforeAllQuery($query) : $query;
    }

    // Xác định danh sách cột sẽ select khi truy vấn.
    protected function resolveColumns(?array $columns): array
    {
        if ($columns !== null) {
            return $columns;
        }

        return $this->fieldInList !== [] ? $this->fieldInList : ['*'];
    }

    // Hook cho repository con thêm join/where mặc định trước khi chạy query danh sách.
    protected function beforeAllQuery(Builder $query): Builder
    {
        return $query;
    }

    // Hook cho repository con chỉnh query trước khi find theo id.
    protected function beforeFind(Builder $query): Builder
    {
        return $query;
    }

    // Các hook vòng đời để repository con chèn nghiệp vụ nếu cần.
    protected function beforeCreate(Model $model, array $input): void {}

    protected function afterCreate(Model $model, array $input): void {}

    protected function beforeUpdate(Model $model, array $input): void {}

    protected function afterUpdate(Model $model, array $input): void {}

    protected function beforeDelete(Model $model): void {}

    protected function afterDelete(Model $model): void {}
}
