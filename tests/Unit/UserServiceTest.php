<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    protected UserService $userService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userService = new UserService();
    }

    public function test_find_user_by_email()
    {
        $user = User::factory()->create(['email' => 'test@example.com']);

        $foundUser = $this->userService->findUser('test@example.com', null, null);

        $this->assertEquals($user->id, $foundUser->id);
    }

    public function test_find_user_by_provider()
    {
        $user = User::factory()->create([
            'provider_name' => 'google',
            'provider_id' => '123456',
        ]);

        $foundUser = $this->userService->findUser(null, 'google', '123456');

        $this->assertEquals($user->id, $foundUser->id);
    }

    public function test_create_user_from_provider()
    {
        $data = [
            'name' => 'OAuth User',
            'email' => 'oauth@example.com',
            'provider_name' => 'google',
            'provider_id' => '123456',
            'avatar_url' => 'https://example.com/avatar.jpg',
        ];

        $user = $this->userService->createUserFromProvider($data);

        $this->assertDatabaseHas('users', [
            'name' => 'OAuth User',
            'email' => 'oauth@example.com',
            'provider_name' => 'google',
            'provider_id' => '123456',
            'avatar_url' => 'https://example.com/avatar.jpg',
            'password' => null,
        ]);

        $this->assertNotNull($user->email_verified_at);
    }

    public function test_update_user_from_provider()
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'avatar_url' => null,
        ]);

        $data = [
            'name' => 'New Name',
            'avatar_url' => 'https://example.com/new-avatar.jpg',
        ];

        $updatedUser = $this->userService->updateUserFromProvider($user, $data);

        $this->assertEquals('New Name', $updatedUser->name);
        $this->assertEquals('https://example.com/new-avatar.jpg', $updatedUser->avatar_url);
    }

    public function test_create_user()
    {
        $data = [
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => 'password123',
        ];

        $user = $this->userService->createUser($data);

        $this->assertDatabaseHas('users', [
            'name' => 'Regular User',
            'email' => 'regular@example.com',
        ]);

        $this->assertNotNull($user->password);
        $this->assertNull($user->email_verified_at);
    }
}
