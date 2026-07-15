<?php

namespace App\Repositories\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

// Trait gom toàn bộ logic filter/search để BaseRepository có thể tái sử dụng.
trait HandlesSearch
{
    // Áp dụng filter theo field và keyword tổng quát lên query hiện tại.
    protected function applySearch(Builder $query, array $search): Builder
    {
        $filters = $search['filters'] ?? [];
        $keyword = $search['keyword'] ?? null;

        foreach ($filters as $key => $value) {
            if ($value === null || ! in_array($key, $this->getFieldsSearchable(), true)) {
                continue;
            }

            $query = $this->applySearchableField($query, $key, $value);
        }

        if ($keyword !== null && $keyword !== '') {
            $query = $this->applyKeywordFilter($query, (string) $keyword);
        }

        return $query;
    }

    // Xử lý filter cho từng field: custom method, whereIn, operator filter hoặc where thường.
    protected function applySearchableField(Builder $query, string $key, mixed $value): Builder
    {
        $method = 'filter'.Str::studly($key);

        if (method_exists($this, $method)) {
            return $this->applyCustomFilter([$this, $method], $query, $value);
        }

        if (method_exists($this->model, $method)) {
            return $this->applyCustomFilter([$this->model, $method], $query, $value);
        }

        if (is_array($value)) {
            if ($this->isOperatorFilter($value)) {
                return $this->applyOperatorFilter($query, $key, $value);
            }

            $query->whereIn($key, $value);

            return $query;
        }

        $query->where($key, $value);

        return $query;
    }

    // Xử lý tìm kiếm keyword tổng quát trên nhiều cột hoặc theo custom filter().
    protected function applyKeywordFilter(Builder $query, string $value): Builder
    {
        if (method_exists($this, 'filter')) {
            return $this->applyCustomFilter([$this, 'filter'], $query, $value);
        }

        if ($this->fieldFilter === []) {
            return $query;
        }

        $value = $this->processSearch($value);

        $query->where(function (Builder $builder) use ($value) {
            foreach ($this->fieldFilter as $field) {
                $builder->orWhere($field, 'like', "%{$value}%");
            }
        });

        return $query;
    }

    // Gọi callback filter tùy biến nhưng vẫn đảm bảo trả về Builder hợp lệ.
    protected function applyCustomFilter(callable $callback, Builder $query, mixed $value): Builder
    {
        $result = $callback($query, $value);

        return $result instanceof Builder ? $result : $query;
    }

    // Escape một số ký tự đặc biệt trước khi dùng cho tìm kiếm LIKE.
    protected function processSearch(string $inputSearch = ''): string
    {
        return addcslashes($inputSearch, '0!@#$%^&*\\()_-+');
    }

    // Nhận diện filter theo dạng ['operator' => ..., 'value' => ...].
    protected function isOperatorFilter(array $value): bool
    {
        return array_key_exists('value', $value) || array_key_exists('operator', $value);
    }

    // Áp dụng các toán tử phổ biến như IN, NOT IN, IS NULL, >, <, = ...
    protected function applyOperatorFilter(Builder $query, string $field, array $filter): Builder
    {
        $operator = strtoupper(trim((string) ($filter['operator'] ?? '=')));
        $value = $filter['value'] ?? null;

        if (in_array($operator, ['IN', 'NOT IN'], true)) {
            if (! is_array($value)) {
                return $query;
            }

            $operator === 'IN'
                ? $query->whereIn($field, $value)
                : $query->whereNotIn($field, $value);

            return $query;
        }

        if (in_array($operator, ['IS NULL', 'IS NOT NULL'], true)) {
            $operator === 'IS NULL'
                ? $query->whereNull($field)
                : $query->whereNotNull($field);

            return $query;
        }

        $query->where($field, $operator, $value);

        return $query;
    }

    // Hỗ trợ thêm danh sách điều kiện động nếu repository con cần xây query phức tạp hơn.
    protected function applyConditions(Builder $query, array $conditions): void
    {
        $allowedOperators = [
            '=',
            '!=',
            '<>',
            '<',
            '<=',
            '>',
            '>=',
            'IN',
            'NOT IN',
            'IS NULL',
            'IS NOT NULL',
            'LIKE',
            'NOT LIKE',
        ];

        foreach ($conditions as $condition) {
            if (! is_array($condition) || count($condition) < 2) {
                continue;
            }

            [$column, $operator, $value] = array_pad($condition, 3, null);
            $operator = strtoupper(trim((string) $operator));

            if (! in_array($operator, $allowedOperators, true)) {
                continue;
            }

            if (in_array($operator, ['IS NULL', 'IS NOT NULL'], true)) {
                $operator === 'IS NULL'
                    ? $query->whereNull($column)
                    : $query->whereNotNull($column);

                continue;
            }

            if (in_array($operator, ['IN', 'NOT IN'], true)) {
                if (is_string($value)) {
                    $value = array_map('trim', explode(',', $value));
                }

                if (! is_array($value)) {
                    continue;
                }

                $operator === 'IN'
                    ? $query->whereIn($column, $value)
                    : $query->whereNotIn($column, $value);

                continue;
            }

            $query->where($column, $operator, $value);
        }
    }
}
