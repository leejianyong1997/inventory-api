<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @group Authentication
 */
class AuthController extends Controller
{
    /**
     * Checked when the email is unknown, so timing does not reveal valid accounts.
     */
    private const DUMMY_HASH = '$2y$12$Bkdl.W8DV5Z75f8jahc8YuWx4REQyZEQVfN2a2krAqcpLTsbWXW.e';

    /**
     * Login
     *
     * Issue a Sanctum personal access token for valid credentials.
     *
     * @unauthenticated
     *
     * @bodyParam email string required The account email. Example: admin@example.com
     * @bodyParam password string required The account password. Example: password
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        $passwordValid = Hash::check($credentials['password'], $user->password ?? self::DUMMY_HASH);

        if (! $user || ! $passwordValid) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }
}
