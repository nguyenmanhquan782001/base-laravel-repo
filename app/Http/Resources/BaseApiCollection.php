<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Pagination\AbstractCursorPaginator;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BaseApiCollection extends ResourceCollection
{
    public static $wrap = null;

    public bool $preserveKeys = false;

    public function toArray(Request $request): array
    {
        $payload = [
            'items' => parent::toArray($request),
        ];

        if ($this->resource instanceof AbstractPaginator || $this->resource instanceof AbstractCursorPaginator) {
            $pagination = $this->resource->toArray();

            $payload['meta'] = [
                'current_page' => $pagination['current_page'] ?? null,
                'last_page' => $pagination['last_page'] ?? null,
                'per_page' => $pagination['per_page'] ?? null,
                'total' => $pagination['total'] ?? null,
                'from' => $pagination['from'] ?? null,
                'to' => $pagination['to'] ?? null,
                'path' => $pagination['path'] ?? null,
            ];

            $payload['links'] = [
                'first' => $pagination['first_page_url'] ?? null,
                'last' => $pagination['last_page_url'] ?? null,
                'prev' => $pagination['prev_page_url'] ?? null,
                'next' => $pagination['next_page_url'] ?? null,
            ];
        }

        return $payload;
    }

    public function with(Request $request): array
    {
        return [];
    }
}
