<?php

namespace Tests\Unit;

use App\Http\Requests\AuthRequest;
use PHPUnit\Framework\TestCase;

class AuthRequestTest extends TestCase
{
    public function test_auth_request_has_expected_rules(): void
    {
        $request = new AuthRequest;

        $this->assertSame(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string', 'min:6'],
            ],
            $request->rules()
        );
    }
}
