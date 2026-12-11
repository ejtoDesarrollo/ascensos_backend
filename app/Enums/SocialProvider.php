<?php

namespace App\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case Microsoft = 'microsoft';
    case Agetic = 'agetic';

    /**
     * Return the userinfo endpoint URL for this provider.
     */
    public function userinfoUrl(): string
    {
        return match ($this) {
            self::Google => 'https://www.googleapis.com/oauth2/v3/userinfo',
            self::Microsoft => 'https://graph.microsoft.com/v1.0/me',
            self::Agetic => config('services.agetic.userinfo_url'),
        };
    }

    /**
     * Extract standardized user data from the provider's response payload.
     *
     * @param  array<string, mixed>  $data
     * @return array{id: string, name: string, email: string}
     */
    public function extractUserData(array $data): array
    {
        return match ($this) {
            self::Google => [
                'id' => $data['sub'],
                'name' => $data['name'],
                'email' => $data['email'],
            ],
            self::Microsoft => [
                'id' => $data['id'],
                'name' => $data['displayName'],
                'email' => $data['mail'] ?? $data['userPrincipalName'],
            ],
            self::Agetic => [
                'id' => $data['sub'],
                'name' => $data['name'] ?? ($data['given_name'].' '.$data['family_name']),
                'email' => $data['email'],
            ],
        };
    }
}
