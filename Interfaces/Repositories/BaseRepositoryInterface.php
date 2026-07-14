<?php

namespace App\Interfaces\Repositories;

use App\Constants;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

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
    public function getFieldsSearchable(): array;

    public function paginate(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator;

    public function paginateQuery(
        array $search = [],
        int $perPage = Constants::PER_PAGE_NUMBER,
        ?array $columns = ['*'],
        array $orders = [],
        array $relations = []
    ): LengthAwarePaginator;

    public function allQuery(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        array $orders = []
    ): Builder;

    public function all(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection;

    public function allSelect(
        array $search = [],
        ?int $skip = null,
        ?int $limit = null,
        ?array $columns = null,
        array $orders = [],
        array $relations = []
    ): Collection;

    public function create(array $input): Model;

    public function firstOrCreate(array $attributes, array $values = []): Model;

    public function updateOrCreate(array $attributes, array $values = []): Model;

    public function find(mixed $id, ?array $columns = ['*'], bool $runBefore = false): ?Model;

    public function findOrFail(mixed $id, ?array $columns = ['*'], bool $runBefore = false): Model;

    public function update(array $input, mixed $id): Model;

    public function updateList(array $input, array $ids): int;

    public function delete(Model $model): ?bool;

    public function getFirst(array $search = [], array $orders = []): ?Model;

    public function exists(array $search = []): bool;

    public function getSum(string $fieldSum, ?string $fieldWhere = null, mixed $fieldValue = null): mixed;

    public function getCount(array $search = []): int;

    public function insertOrUpdate(array $rows, array $uniqueBy, ?array $updateColumns = null): void;
}
