<?php

namespace App\Services;

use App\Constants;
use App\Interfaces\Repositories\BaseRepositoryInterface;
use Illuminate\Container\Container as Application;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class BaseService
{
    protected BaseRepositoryInterface $repository;

    protected string $repositoryClass = '';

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

    protected function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function getFieldsSearchable(): array
    {
        return $this->repository->getFieldsSearchable();
    }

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

    public function create(array $input): Model
    {
        return $this->repository->create($input);
    }

    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        return $this->repository->firstOrCreate($attributes, $values);
    }

    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        return $this->repository->updateOrCreate($attributes, $values);
    }

    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model
    {
        return $this->repository->find($id, $columns, $runBefore);
    }

    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model
    {
        return $this->repository->findOrFail($id, $columns, $runBefore);
    }

    public function update(array $input, mixed $id): Model
    {
        return $this->repository->update($input, $id);
    }

    public function delete(Model $model): ?bool
    {
        return $this->repository->delete($model);
    }

    public function getFirst(array $search = [], array $orders = []): ?Model
    {
        return $this->repository->getFirst($search, $orders);
    }

    public function exists(array $search = []): bool
    {
        return $this->repository->exists($search);
    }

    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed
    {
        return $this->repository->getSum($fieldSum, $fieldWhere, $fieldValue);
    }

    public function getCount(array $search): int
    {
        return $this->repository->getCount($search);
    }

    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void
    {
        $this->repository->insertOrUpdate($rows, $uniqueBy, $updateColumns);
    }

    public function getRepository(): BaseRepositoryInterface
    {
        return $this->repository;
    }
}
