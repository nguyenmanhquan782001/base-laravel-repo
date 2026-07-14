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

abstract class BaseRepository implements BaseRepositoryInterface
{
    use HandlesOrdering;
    use HandlesSearch;
    use SanitizesAttributes;

    protected Model $model;

    protected Application $app;

    protected string $modelClass = '';

    protected array $searchableFields = [];

    protected array $fieldFilter = [];

    protected array $fieldInList = [];

    protected array $fieldOrder = [];

    /**
     * @throws \Exception
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->makeModel();
    }

    public function getFieldsSearchable(): array
    {
        return $this->searchableFields;
    }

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
        $model = $this->app->make($this->model());

        if (! $model instanceof Model) {
            throw new \Exception("Class {$this->model()} must be an instance of Illuminate\\Database\\Eloquent\\Model");
        }

        $this->model = $model;

        return $this->model;
    }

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

    public function create(array $input): Model
    {
        $attributes = $this->sanitizeCreateAttributes($input);
        $model = $this->model->newInstance($attributes);

        $this->beforeCreate($model, $input);
        $model->save();
        $this->afterCreate($model, $input);

        return $model;
    }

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

    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model
    {
        $query = $this->newQuery();

        if ($runBefore) {
            $query = $this->beforeFind($query);
        }

        return $query->find($id, $columns ?? ['*']);
    }

    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model
    {
        $query = $this->newQuery();

        if ($runBefore) {
            $query = $this->beforeFind($query);
        }

        return $query->findOrFail($id, $columns ?? ['*']);
    }

    public function update(array $input, mixed $id): Model
    {
        $model = $this->newQuery()->findOrFail($id);
        $model->fill($this->sanitizeUpdateAttributes($input));

        $this->beforeUpdate($model, $input);
        $model->save();
        $this->afterUpdate($model, $input);

        return $model;
    }

    public function updateList(array $input, array $ids): int
    {
        return $this->newQuery()
            ->whereIn($this->model->getKeyName(), $ids)
            ->update($this->sanitizeUpdateAttributes($input));
    }

    public function delete(Model $model): ?bool
    {
        $this->beforeDelete($model);
        $result = $model->delete();
        $this->afterDelete($model);

        return $result;
    }

    public function getFirst(array $search = [], array $orders = []): ?Model
    {
        return $this->buildQuery($search, null, 1, $orders)->first();
    }

    public function exists(array $search = []): bool
    {
        return $this->allQuery($search)->exists();
    }

    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed
    {
        $query = $this->newQuery();

        if ($fieldWhere !== null && $fieldValue !== null) {
            $query->where($fieldWhere, $fieldValue);
        }

        return $query->sum($fieldSum);
    }

    public function getCount(array $search = []): int
    {
        return $this->allQuery($search)->count();
    }

    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void
    {
        if ($rows === []) {
            return;
        }

        $this->model->upsert($rows, $uniqueBy, $updateColumns);
    }

    protected function newQuery(): Builder
    {
        return $this->model->newQuery();
    }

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

    protected function resolveColumns(?array $columns): array
    {
        if ($columns !== null) {
            return $columns;
        }

        return $this->fieldInList !== [] ? $this->fieldInList : ['*'];
    }

    protected function beforeAllQuery(Builder $query): Builder
    {
        return $query;
    }

    protected function beforeFind(Builder $query): Builder
    {
        return $query;
    }

    protected function beforeCreate(Model $model, array $input): void {}

    protected function afterCreate(Model $model, array $input): void {}

    protected function beforeUpdate(Model $model, array $input): void {}

    protected function afterUpdate(Model $model, array $input): void {}

    protected function beforeDelete(Model $model): void {}

    protected function afterDelete(Model $model): void {}
}
