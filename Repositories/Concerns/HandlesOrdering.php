<?php

namespace App\Repositories\Concerns;

use App\Constants;
use Illuminate\Database\Eloquent\Builder;

trait HandlesOrdering
{
    protected function applyOrdering(Builder $query, array $orders): Builder
    {
        $sortableFields = $this->fieldOrder !== [] ? $this->fieldOrder : [$this->model->getKeyName()];
        $defaultOrderBy = $sortableFields[0] ?? $this->model->getKeyName();
        $applied = false;

        if ($orders !== []) {
            foreach ($orders as $orderBy => $orderDir) {
                if (! in_array($orderBy, $sortableFields, true)) {
                    continue;
                }

                $query->orderBy($orderBy, $this->normalizeOrderDirection($orderDir));
                $applied = true;
            }

            return $applied
                ? $query
                : $query->orderBy($defaultOrderBy, Constants::ORDER_DIR_DESC);
        }

        return $query->orderBy($defaultOrderBy, Constants::ORDER_DIR_DESC);
    }

    protected function normalizeOrderDirection(string $direction): string
    {
        return strtolower($direction) === Constants::ORDER_DIR_ASC
            ? Constants::ORDER_DIR_ASC
            : Constants::ORDER_DIR_DESC;
    }
}
