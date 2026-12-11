<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SocialLoginRequest;
use App\Services\SocialAuthService;
use Illuminate\Http\JsonResponse;

class SocialAuthController extends Controller
{
    public function __construct(private readonly SocialAuthService $socialAuthService) {}

    /**
     * Authenticate via Google access token.
     */
    public function google(SocialLoginRequest $request): JsonResponse
    {
        $result = $this->socialAuthService->authenticate(
            SocialProvider::Google,
            $request->validated('access_token'),
        );

        return response()->json($result);
    }

    /**
     * Authenticate via Microsoft access token.
     */
    public function microsoft(SocialLoginRequest $request): JsonResponse
    {
        $result = $this->socialAuthService->authenticate(
            SocialProvider::Microsoft,
            $request->validated('access_token'),
        );

        return response()->json($result);
    }

    /**
     * Authenticate via AGETIC Ciudadanía Digital access token.
     */
    public function agetic(SocialLoginRequest $request): JsonResponse
    {
        $result = $this->socialAuthService->authenticate(
            SocialProvider::Agetic,
            $request->validated('access_token'),
        );

        return response()->json($result);
    }
}
