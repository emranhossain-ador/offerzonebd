<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:10', 'max:255'],
            'confirm_password' => ['required', 'same:password'],
            'phone' => ['nullable', 'regex:/^(013|017|018|016|014|019|015)[0-9]{8}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'name' => $validator->validated()['name'],
            'email' => $validator->validated()['email'],
            'username' => $validator->validated()['username'],
            'password' => bcrypt($validator->validated()['password']),
            'phone' => $validator->validated()['phone'] ?? null,
            'role' => 'user',
            'status' => 'active',
            'balance' => 0,
        ]);

        $response = [];
        $token = $user->createToken('auth-token')->plainTextToken;
        $response['token'] = $token;
        $response['user'] = $user;


        return response()->json([
            'status' => 1,
            'message' => 'User registered successfully',
            'data' => $response,
        ]);
    }
}
