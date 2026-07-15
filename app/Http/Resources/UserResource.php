<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

// Resource định nghĩa dữ liệu user nào được phép trả ra ngoài API.
class UserResource extends BaseApiResource
{
    // Chuyển model User thành mảng JSON có kiểm soát.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
