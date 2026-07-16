<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class AuthRequest extends BaseApiRequest
{
    protected function authorizeRequest(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }
}
