<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Http\JsonResponse;
use App\Events\UserRegistered;
use App\Events\UserLoggedIn;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Redirect to OAuth provider.
     *
     * @param string $provider
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|JsonResponse
     */
    public function redirectToProvider(string $provider)
    {
        if (!in_array($provider, ['google', 'github'])) {
            return response()->json(['message' => 'Unsupported provider'], 400);
        }

        $driver = Socialite::driver($provider);
        $socialUser = $driver->stateless()->redirect(); 

        return $socialUser;
    }

    /**
     * Handle OAuth provider callback.
     *
     * @param string $provider
     * @return JsonResponse
     */
    public function handleProviderCallback(string $provider): JsonResponse
    {
        if (!in_array($provider, ['google', 'github'])) {
            return response()->json(['message' => 'Unsupported provider'], 400);
        }

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (\Exception $e) {
            return response()->json(['message' => 'Access denied or invalid request'], 400);
        }

        $user = $this->userService->findUser($socialUser->getEmail(), $provider, $socialUser->getId());

        if (!$user) {
            $user = $this->userService->createUserFromProvider([
                'name' => $socialUser->getName(),
                'email' => $socialUser->getEmail(),
                'provider_name' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar_url' => $socialUser->getAvatar(),
            ]);

            event(new UserRegistered($user));
        } else {
            $user = $this->userService->updateUserFromProvider($user, [
                'name' => $socialUser->getName(),
                'avatar_url' => $socialUser->getAvatar(),
            ]);
        }

        event(new UserLoggedIn($user));

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login successful',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ]);
    }

    /**
     * Register a new user.
     *
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->userService->createUser($request->validate());

        event(new UserRegistered($user));

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'User registered successfully',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Login user.
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->validated([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // 2. Cek apakah user ada DAN passwordnya cocok
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Kredensial yang diberikan salah.'
            ], 401);
        }

        // 3. Jika cocok, buatkan token baru
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);

        // if (!Auth::attempt($request->only('email', 'password'))) {
        //     return response()->json([
        //         'status' => 'error',
        //         'message' => 'Invalid credentials',
        //     ], 401);
        // }

        // $user = Auth::user();

        // event(new UserLoggedIn($user));

        // $token = $user->createToken('API Token')->plainTextToken;

        // return response()->json([
        //     'status' => 'success',
        //     'message' => 'Login successful',
        //     'data' => [
        //         'user' => $user,
        //         'token' => $token,
        //     ],
        // ]);
    }

    /**
     * Logout user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Get authenticated user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }
}
