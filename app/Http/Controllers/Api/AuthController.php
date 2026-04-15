<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\ApiTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function store(LoginRequest $request, ApiTokenService $apiTokenService): JsonResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return response()->json([
                'message' => 'The provided credentials are incorrect.',
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'token_type' => 'Bearer',
            ...$apiTokenService->issue(
                $user,
                $request->string('token_name')->toString() ?: 'assessment-token'
            ),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->attributes->get('apiToken')?->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
