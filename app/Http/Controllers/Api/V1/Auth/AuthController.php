<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\PreferenciasRequest;
use App\Http\Requests\Api\V1\RefreshTokenRequest;
use App\Http\Resources\Api\V1\MenuItemResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuthController extends Controller
{
    /**
     * Issue an access token via the password grant.
     */
    public function token(LoginRequest $request): JsonResponse
    {
        return $this->dispatchToPassport([
            'grant_type' => 'password',
            'client_id' => config('passport.password_client_id'),
            'client_secret' => config('passport.password_client_secret'),
            'username' => $request->validated('email'),
            'password' => $request->validated('password'),
            'scope' => '',
        ]);
    }

    /**
     * Refresh an access token.
     */
    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        return $this->dispatchToPassport([
            'grant_type' => 'refresh_token',
            'client_id' => config('passport.password_client_id'),
            'client_secret' => config('passport.password_client_secret'),
            'refresh_token' => $request->validated('refresh_token'),
            'scope' => '',
        ]);
    }

    /**
     * Return the authenticated user with their roles and permissions.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource(
            $request->user()->load(['roles.permissions', 'permissions'])
        );
    }

    /**
     * Return the active menu tree for the authenticated user's roles.
     *
     * Any authenticated user can read their own menu; managing menu items
     * (`/menu-items`) still requires the `menu_items.*` permissions.
     */
    public function menu(Request $request): AnonymousResourceCollection
    {
        $menuItems = MenuItem::query()
            ->where('active', true)
            ->forRoles($request->user()->getRoleNames()->toArray())
            ->with('allActiveChildren')
            ->orderBy('order')
            ->get();

        return MenuItemResource::collection($menuItems);
    }

    /**
     * Guarda las preferencias de interfaz del propio usuario (tema, color, disposición...).
     *
     * Reemplaza solo las secciones enviadas; las demás se conservan. No pide un permiso: cada quien edita las suyas.
     */
    public function preferencias(PreferenciasRequest $request): UserResource
    {
        $usuario = $request->user();

        $usuario->preferencias = array_replace($usuario->preferencias ?? [], $request->validated());
        $usuario->save();

        return new UserResource($usuario->load(['roles.permissions', 'permissions']));
    }

    /**
     * Revoke the current access token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->token()->revoke();

        return response()->json(['message' => 'Token revocado correctamente.']);
    }

    /**
     * Dispatch an internal request to the Passport /oauth/token endpoint
     * without making any network connection.
     *
     * @param  array<string, string>  $params
     */
    private function dispatchToPassport(array $params): JsonResponse
    {
        $tokenRequest = Request::create('/oauth/token', 'POST', $params);

        $originalRequest = app('request');
        app()->instance('request', $tokenRequest);

        try {
            $response = app('router')->dispatch($tokenRequest);
        } finally {
            app()->instance('request', $originalRequest);
        }

        return response()->json(
            json_decode($response->getContent(), true),
            $response->getStatusCode()
        );
    }
}
