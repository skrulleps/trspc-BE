<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Find user by email or provider_id.
     *
     * @param string|null $email
     * @param string|null $providerName
     * @param string|null $providerId
     * @return User|null
     */
    public function findUser(?string $email, ?string $providerName, ?string $providerId): ?User
    {
        if ($providerName && $providerId) {
            $user = User::where('provider_name', $providerName)
                ->where('provider_id', $providerId)
                ->first();
            if ($user) {
                return $user;
            }
        }

        if ($email) {
            return User::where('email', $email)->first();
        }

        return null;
    }

    /**
     * Create a new user from OAuth provider data.
     *
     * @param array $data
     * @return User
     */
    public function createUserFromProvider(array $data): User
    {
        return User::create([
            'name' => $data['name'] ?? 'No Name',
            'email' => $data['email'] ?? null,
            'provider_name' => $data['provider_name'] ?? null,
            'provider_id' => $data['provider_id'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
            'password' => null,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Update user data from OAuth provider.
     *
     * @param User $user
     * @param array $data
     * @return User
     */
    public function updateUserFromProvider(User $user, array $data): User
    {
        $user->update([
            'name' => $data['name'] ?? $user->name,
            'avatar_url' => $data['avatar_url'] ?? $user->avatar_url,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        return $user;
    }

    /**
     * Create a new user with email and password.
     *
     * @param array $data
     * @return User
     */
    public function createUser(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => null,
        ]);
    }
}
