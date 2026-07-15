<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Resource nền cho một bản ghi đơn lẻ, tắt lớp bọc "data" mặc định của Laravel.
abstract class BaseApiResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request);
    }

    // Ghi đè collection để mọi resource list đều dùng BaseApiCollection thống nhất.
    public static function collection($resource): BaseApiCollection
    {
        return tap(new BaseApiCollection($resource, static::class), function (BaseApiCollection $collection) {
            if (property_exists(static::class, 'preserveKeys')) {
                $collection->preserveKeys = (new static([]))->preserveKeys === true;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    // Cho phép thêm dữ liệu phụ ngoài phần thân chính của resource nếu cần.
    public function with(Request $request): array
    {
        return [];
    }
}
