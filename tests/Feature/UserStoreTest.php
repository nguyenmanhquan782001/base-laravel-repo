<?php

namespace Tests\Feature;

use App\Mail\UserCreatedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_user_creates_user_and_queues_welcome_email(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'Jane Example',
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ];

        $response = $this->postJson('/api/v1/users', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'User created successfully.')
            ->assertJsonPath('data.email', 'jane@example.com');

        $this->assertDatabaseHas('users', [
            'name' => 'Jane Example',
            'email' => 'jane@example.com',
        ]);

        Mail::assertQueued(UserCreatedMail::class, function (UserCreatedMail $mail) {
            return $mail->hasTo('jane@example.com')
                && $mail->user->name === 'Jane Example'
                && $mail->queue === 'mail';
        });
    }

    public function test_store_user_returns_validation_errors_in_standard_api_format(): void
    {
        $response = $this->postJson('/api/v1/users', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => '123',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }
}
