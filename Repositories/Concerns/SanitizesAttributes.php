<?php

namespace App\Repositories\Concerns;

// Trait loại bỏ các field không nên cho phép client tự ghi đè.
trait SanitizesAttributes
{
    // Làm sạch dữ liệu trước khi tạo mới bản ghi.
    protected function sanitizeCreateAttributes(array $input): array
    {
        $input = $this->removeManagedTimestamps($input);

        if ($this->model->getIncrementing()) {
            unset($input[$this->model->getKeyName()]);
        }

        return $input;
    }

    // Làm sạch dữ liệu trước khi update để tránh sửa khóa chính/timestamp hệ thống.
    protected function sanitizeUpdateAttributes(array $input): array
    {
        unset(
            $input[$this->model->getKeyName()],
        );

        return $this->removeManagedTimestamps($input);
    }

    // Làm sạch dữ liệu dùng cho truy vấn tìm kiếm kiểu firstOrCreate/updateOrCreate.
    protected function sanitizeLookupAttributes(array $input): array
    {
        return $this->removeManagedTimestamps($input);
    }

    // Loại bỏ các cột timestamp do framework tự quản lý.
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
