<?php

namespace App\Features\OAuth\Helpers;

use Closure;
use SocialiteProviders\Discord\Provider;

final readonly class SocialiteProviderRegistry
{
    private Closure $classExists;

    public function __construct(?Closure $classExists = null)
    {
        $this->classExists = $classExists ?? class_exists(...);
    }

    /**
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     package: string,
     *     providerClass: string,
     *     protocol: string,
     *     multiple: bool,
     *     requiredScopes: list<string>,
     *     installed: bool,
     *     fields: list<array{
     *         key: string,
     *         label: string,
     *         type: 'text'|'password'|'url'|'tags',
     *         required: bool,
     *         default?: mixed,
     *         placeholder?: string,
     *         helperText?: string,
     *         rules?: list<string>
     *     }>
     * }>
     */
    public function all(): array
    {
        $providers = $this->definitions();

        foreach ($providers as &$provider) {
            $provider['installed'] = ($this->classExists)($provider['providerClass']);
        }

        return $providers;
    }

    /**
     * @return null|array{
     *     key: string,
     *     label: string,
     *     package: string,
     *     providerClass: string,
     *     protocol: string,
     *     multiple: bool,
     *     requiredScopes: list<string>,
     *     installed: bool,
     *     fields: list<array<string, mixed>>
     * }
     */
    public function find(string $provider): ?array
    {
        return $this->all()[strtolower($provider)] ?? null;
    }

    public function isInstalled(string $provider): bool
    {
        return $this->find($provider)['installed'] ?? false;
    }

    public function protocolFor(string $provider): ?string
    {
        return $this->find($provider)['protocol'] ?? null;
    }

    public function driverFor(string $provider, string $connectionId): string
    {
        return strtolower($provider) === 'openidconnect'
            ? 'oidc_'.$connectionId
            : strtolower($provider);
    }

    /**
     * @return list<string>
     */
    public function requiredScopes(string $provider): array
    {
        return $this->find($provider)['requiredScopes'] ?? [];
    }

    public function unavailableMessage(string $provider): ?string
    {
        $definition = $this->find($provider);

        if ($definition === null) {
            return __('social_login.errors.unknown_provider', ['provider' => $provider]);
        }

        if ($definition['installed']) {
            return null;
        }

        return __('social_login.errors.package_required', ['provider' => $provider, 'package' => $definition['package']]);
    }

    /**
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     package: string,
     *     providerClass: string,
     *     protocol: string,
     *     multiple: bool,
     *     requiredScopes: list<string>,
     *     fields: list<array<string, mixed>>
     * }>
     */
    private function definitions(): array
    {
        $credentials = [
            [
                'key'      => 'client_id',
                'label'    => __('social_login.fields.client_id'),
                'type'     => 'text',
                'required' => true,
                'rules'    => ['string', 'max:2048'],
            ],
            [
                'key'        => 'client_secret',
                'label'      => __('social_login.fields.client_secret'),
                'type'       => 'password',
                'required'   => true,
                'helperText' => __('social_login.fields.client_secret_helper'),
                'rules'      => ['string', 'max:8192'],
            ],
            [
                'key'      => 'scopes',
                'label'    => __('social_login.fields.scopes'),
                'type'     => 'tags',
                'required' => false,
                'default'  => [],
                'rules'    => ['array'],
            ],
        ];
        $credentialsWithScopes = static fn (array $scopes): array => [
            $credentials[0],
            $credentials[1],
            [...$credentials[2], 'default' => $scopes],
        ];
        $oidcCredentials = $credentialsWithScopes(['openid', 'profile', 'email']);
        $logo = [
            'key'        => 'logo_url',
            'label'      => __('social_login.fields.logo_url'),
            'type'       => 'url',
            'required'   => false,
            'helperText' => __('social_login.fields.logo_url_helper'),
            'rules'      => ['url:http,https', 'max:2048'],
        ];
        $buttonClass = [
            'key'         => 'button_class',
            'label'       => __('social_login.fields.button_class'),
            'type'        => 'text',
            'required'    => false,
            'placeholder' => 'bg-[#5865F2] text-white',
            'helperText'  => __('social_login.fields.button_class_helper'),
            'rules'       => ['string', 'max:255'],
        ];
        $issuerEndpoint = [
            'key'         => 'base_url',
            'label'       => __('social_login.fields.issuer_endpoint'),
            'type'        => 'url',
            'required'    => true,
            'placeholder' => 'https://auth.example.com',
            'helperText'  => __('social_login.fields.issuer_endpoint_helper'),
            'rules'       => ['url:http,https', 'max:2048'],
        ];
        $emailClaims = [
            'key'         => 'email_claims',
            'label'       => __('social_login.fields.email_claims'),
            'type'        => 'tags',
            'required'    => false,
            'default'     => ['email'],
            'placeholder' => 'email',
            'helperText'  => __('social_login.fields.email_claims_helper'),
            'rules'       => ['array'],
        ];

        return [
            'discord' => [
                'key'            => 'discord',
                'label'          => 'Discord',
                'package'        => 'socialiteproviders/discord',
                'providerClass'  => Provider::class,
                'protocol'       => 'oauth2',
                'multiple'       => false,
                'requiredScopes' => ['identify'],
                'fields'         => [...$credentialsWithScopes(['identify']), $logo, $buttonClass],
            ],
            'vatsim' => [
                'key'            => 'vatsim',
                'label'          => 'VATSIM',
                'package'        => 'socialiteproviders/vatsim',
                'providerClass'  => \SocialiteProviders\Vatsim\Provider::class,
                'protocol'       => 'oauth2',
                'multiple'       => false,
                'requiredScopes' => ['email'],
                'fields'         => [...$credentialsWithScopes(['email']), $logo, $buttonClass],
            ],
            'ivao' => [
                'key'            => 'ivao',
                'label'          => 'IVAO',
                'package'        => 'socialiteproviders/ivao',
                'providerClass'  => \SocialiteProviders\Ivao\Provider::class,
                'protocol'       => 'oauth2',
                'multiple'       => false,
                'requiredScopes' => [],
                'fields'         => [...$credentials, $logo, $buttonClass],
            ],
            'vacentral' => [
                'key'            => 'vacentral',
                'label'          => 'vacentral',
                'package'        => 'socialiteproviders/vacentral',
                'providerClass'  => 'SocialiteProviders\\VaCentral\\Provider',
                'protocol'       => 'oidc',
                'multiple'       => false,
                'requiredScopes' => ['openid', 'profile', 'email'],
                'fields'         => [
                    ...$oidcCredentials,
                    [
                        ...$issuerEndpoint,
                        'placeholder' => 'https://auth.vacentral.net',
                        'default'     => 'https://auth.vacentral.net',
                    ],
                    $logo,
                    $buttonClass,
                ],
            ],
            'openidconnect' => [
                'key'            => 'openidconnect',
                'label'          => 'OpenID Connect',
                'package'        => 'socialiteproviders/openidconnect',
                'providerClass'  => \SocialiteProviders\OpenIDConnect\Provider::class,
                'protocol'       => 'oidc',
                'multiple'       => true,
                'requiredScopes' => ['openid'],
                'fields'         => [
                    ...$oidcCredentials,
                    $issuerEndpoint,
                    $emailClaims,
                    $logo,
                    $buttonClass,
                ],
            ],
        ];
    }
}
