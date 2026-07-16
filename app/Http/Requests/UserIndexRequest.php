<?php

namespace App\Http\Requests;

use App\Constants;

class UserIndexRequest extends BaseApiRequest
{
    protected function authorizeRequest(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'sort_by' => ['nullable', 'in:id,name,email,created_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:'.implode(',', Constants::PAGE_SIZE)],
        ];
    }
}
