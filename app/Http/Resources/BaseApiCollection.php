<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractCursorPaginator;
use Illuminate\Pagination\AbstractPaginator;

// Collection nền cho danh sách resource, chuẩn hóa cả items, meta và links.
class BaseApiCollection extends ResourceCollection
{
    public static $wrap = null;

    // Có giữ nguyên key gốc của collection hay không.
    public bool $preserveKeys = false;

    /**
     * @param  mixed  $resource
     * @param  class-string<BaseApiResource>|null  $collects
     */
    public function __construct($resource, ?string $collects = null)
    {
        $this->collects = $collects;

        parent::__construct($resource);
    }

    // Chuyển collection sang cấu trúc API thống nhất, kèm metadata phân trang nếu có.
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

    /**
     * @return array<string, mixed>
     */
    // Điểm mở rộng nếu sau này muốn đính kèm dữ liệu ngoài payload chính.
    public function with(Request $request): array
    {
        return [];
    }
}
