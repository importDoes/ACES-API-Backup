<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentLoginRequest;
use Illuminate\Support\Facades\Auth;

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
