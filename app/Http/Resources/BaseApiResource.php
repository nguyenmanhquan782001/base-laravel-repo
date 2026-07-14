<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseApiResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    abstract public function toArray(Request $request): array;

    public static function collection($resource): BaseApiCollection
    {
        return tap(new BaseApiCollection($resource), function (BaseApiCollection $collection) {
            $collection->collects = static::class;

            if (property_exists(static::class, 'preserveKeys')) {
                $collection->preserveKeys = (new static([]))->preserveKeys === true;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [];
    }
}
