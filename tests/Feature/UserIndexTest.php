<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_index_returns_paginated_collection_in_standard_api_format(): void
    {
        User::factory()->create([
            'name' => 'Alice Example',
            'email' => 'alice@example.com',
        ]);

        User::factory()->create([
            'name' => 'Bob Example',
            'email' => 'bob@example.com',
        ]);

        $response = $this->getJson('/api/v1/users?keyword=alice&sort_by=name&sort_dir=asc&per_page=10');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Users retrieved successfully.')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.email', 'alice@example.com')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'items',
                    'meta' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                        'from',
                        'to',
                        'path',
                    ],
                    'links' => [
                        'first',
                        'last',
                        'prev',
                        'next',
                    ],
                ],
            ]);
    }

    public function test_users_index_returns_validation_errors_in_standard_api_format(): void
    {
        $response = $this->getJson('/api/v1/users?sort_by=password&per_page=15');

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonValidationErrors(['sort_by', 'per_page']);
    }
}
