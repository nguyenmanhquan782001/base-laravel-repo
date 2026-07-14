<?php

namespace App\Repositories\Concerns;

trait SanitizesAttributes
{
    protected function sanitizeCreateAttributes(array $input): array
    {
        $input = $this->removeManagedTimestamps($input);

        if ($this->model->getIncrementing()) {
            unset($input[$this->model->getKeyName()]);
        }

        return $input;
    }

    protected function sanitizeUpdateAttributes(array $input): array
    {
        unset(
            $input[$this->model->getKeyName()],
        );

        return $this->removeManagedTimestamps($input);
    }

    protected function sanitizeLookupAttributes(array $input): array
    {
        return $this->removeManagedTimestamps($input);
    }

    protected function removeManagedTimestamps(array $input): array
    {
        unset(
            $input['created_at'],
            $input['updated_at'],
            $input['deleted_at']
        );

        return $input;
    }
}
