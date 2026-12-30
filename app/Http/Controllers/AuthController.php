<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentLoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    protected function guard()
    {
        return Auth::guard('api');
    }

    /**
     * Authenticate student and generate JWT.
     */
    public function login(StudentLoginRequest $request)
    {
        $credentials = $request->validated();
        // dd($credentials);

        if (! $token = $this->guard()->attempt($credentials)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid LRN or password.',
            ], 401);
        }

        $user = $this->guard()->user();
        if ($user && $user->is_active === false) {
            $this->guard()->logout();

            return response()->json([
                'status' => 'error',
                'message' => 'Your account has been deactivated. Please contact the administrator.',
            ], 403);
        }

        return $this->respondWithToken($token);
    }

    /**
     * Retrieve authenticated student.
     */
    public function me()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Student information retrieved successfully.',
            'data' => $this->guard()->user()->load([
                'userDetails.role',
                'learner.section',
            ]),
        ]);
    }

    /**
     * Logout and invalidate JWT.
     */
    public function logout()
    {
        $this->guard()->logout();

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully logged out.',
        ]);
    }

    /**
     * Change the authenticated user's own password.
     */
    public function changePassword(Request $request)
    {
        $user = $this->guard()->user();

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'status' => 'error',
                'message' => 'Your account has been deactivated.',
            ], 403);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ]);

        if (! Hash::check($validated['current_password'], $user->password_hash)) {
            \Illuminate\Support\Facades\Log::warning('Password change failed: incorrect current password.', ['user_id' => $user->id]);
            return response()->json([
                'status' => 'error',
                'message' => 'The current password is incorrect.',
            ], 422);
        }

        if (Hash::check($validated['password'], $user->password_hash)) {
            \Illuminate\Support\Facades\Log::warning('Password change failed: new password matches current password.', ['user_id' => $user->id]);
            return response()->json([
                'status' => 'error',
                'message' => 'The new password must be different from your current password.',
            ], 422);
        }

        $user->password_hash = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->password_changed_at = now();
        $user->save();

        \Illuminate\Support\Facades\Log::info('Password changed successfully.', ['user_id' => $user->id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * Refresh JWT.
     */
    public function refresh()
    {
        $token = $this->guard()->refresh();

        return $this->respondWithToken($token);
    }

    /**
     * Generate JWT response.
     */
    protected function respondWithToken($token)
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Authentication successful.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
            ],
        ]);
    }
}
