<?php

namespace App\Services;

use App\Enums\SocialProvider;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class SocialAuthService
{
    /**
     * Validate the provider token, resolve or create the user,
     * and issue a Passport personal access token.
     *
     * @return array{token_type: string, access_token: string}
     *
     * @throws ValidationException
     */
    public function authenticate(SocialProvider $provider, string $accessToken): array
    {
        $userData = $this->fetchUserData($provider, $accessToken);

        $user = $this->resolveUser($provider, $userData);

        $token = $user->createToken('social-'.$provider->value)->accessToken;

        return [
            'token_type' => 'Bearer',
            'access_token' => $token,
        ];
    }

    /**
     * Call the provider's userinfo endpoint and return standardized user data.
     *
     * @return array{id: string, name: string, email: string}
     *
     * @throws ValidationException
     */
    private function fetchUserData(SocialProvider $provider, string $accessToken): array
    {
        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->get($provider->userinfoUrl())
                ->throw();

            return $provider->extractUserData($response->json());
        } catch (RequestException $e) {
            throw ValidationException::withMessages([
                'access_token' => ['El token proporcionado no es válido o ha expirado.'],
            ]);
        }
    }

    /**
     * Find an existing user via social account, or create a new one.
     *
     * @param  array{id: string, name: string, email: string}  $userData
     */
    private function resolveUser(SocialProvider $provider, array $userData): User
    {
        $socialAccount = SocialAccount::query()
            ->where('provider', $provider->value)
            ->where('provider_user_id', $userData['id'])
            ->first();

        if ($socialAccount) {
            return $socialAccount->user;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $userData['email']],
            ['name' => $userData['name']],
        );

        $user->socialAccounts()->create([
            'provider' => $provider->value,
            'provider_user_id' => $userData['id'],
        ]);

        return $user;
    }
}
