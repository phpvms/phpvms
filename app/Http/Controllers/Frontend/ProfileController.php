<?php

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Features\Addons\AddonRegistry;
use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Features\OAuth\Helpers\SocialiteProviderRegistry;
use App\Features\Profile\Actions\CreatePersonalToken;
use App\Features\Profile\Actions\RegenerateApiKey;
use App\Features\Profile\Actions\RevokeAuthorizedApp;
use App\Features\Profile\Actions\RevokeToken;
use App\Features\Profile\Actions\UpdateProfile;
use App\Features\Tour\Enums\TourStatus;
use App\Hooks\Slots\SlotProfileCards;
use App\Http\Data\ApiConnectionsData;
use App\Http\Data\ProfileConnectionData;
use App\Http\Data\ProfileData;
use App\Http\Data\ProfileEditData;
use App\Models\Airline;
use App\Models\Award;
use App\Models\User;
use App\Services\UserService;
use App\Support\ApiScope;
use App\Support\Countries;
use App\Support\Timezonelist;
use App\Support\Utils;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laracasts\Flash\Flash;

class ProfileController extends Controller
{
    /**
     * ProfileController constructor.
     */
    public function __construct(
        private readonly UserService $userSvc,
        private readonly OAuthConnectionService $oauthConnections,
        private readonly SocialiteProviderRegistry $socialiteProviders,
        private readonly UpdateProfile $updateProfile,
        private readonly RegenerateApiKey $regenerateApiKey,
        private readonly CreatePersonalToken $createPersonalToken,
        private readonly RevokeToken $revokeToken,
        private readonly RevokeAuthorizedApp $revokeAuthorizedApp,
    ) {}

    /**
     * Return whether the vmsACARS module is enabled or not
     */
    private function acarsEnabled(): bool
    {
        // Is the ACARS module enabled?
        $acars = app(AddonRegistry::class)->find('VMSAcars');
        if ($acars) {
            return $acars->isEnabled();
        }

        return false;
    }

    /**
     * Redirect to show() since only a single page gets shown and the template controls
     * the other items that are/aren't shown
     */
    public function index(): View|InertiaResponse|RedirectResponse
    {
        return $this->show(Auth::user()->id);
    }

    /**
     * Back to the profile's Security section once the password is confirmed (the route's
     * password.confirm middleware), so the two-factor and passkey controls are unlocked.
     * It sits on the profile page in SPA-data themes and on the edit page in seven.
     */
    public function security(): RedirectResponse
    {
        $page = theme_uses_spa_data()
            ? route('frontend.profile.index')
            : route('frontend.profile.edit', Auth::id());

        return redirect()->to($page.'#security');
    }

    public function show(int $id): RedirectResponse|View|InertiaResponse
    {
        $with = [
            'airline',
            'awards',
            'current_airport',
            'fields.field',
            'home_airport',
            'identities',
            'last_pirep',
            'rank',
            // `bundle` comes along because both render paths reach for the
            // bundle image. The run's own columns carry everything else --
            // a bundle that has since been deleted still renders.
            'tours' => fn ($query) => $query->with('bundle')
                ->where('status', TourStatus::Completed)
                ->orderByDesc('completed_at'),
            'typeratings',
        ];
        /** @var ?User $user */
        $user = User::with($with)->where('id', $id)->first();

        if (!$user) {
            Flash::error('User not found!');

            return redirect(route('frontend.dashboard.index'));
        }

        $userFields = $this->userSvc->getUserFields($user, true);

        // Server-decided, never client-supplied: this route has no `auth`
        // middleware (any pilot's profile is publicly viewable), so a guest
        // or another pilot never counts as the owner.
        $isOwnProfile = Auth::check() && Auth::id() === $user->id;

        // One query for every award's badge instead of one per award — the
        // SPA DTO and the Blade awards loop below both read from this same
        // loaded collection, so they share the preload.
        Award::preloadAssetUrls($user->awards);

        // Built once, on demand: both the page props and the render hook read it.
        $profileData = null;
        $profile = function () use (&$profileData, $user, $userFields, $isOwnProfile): ProfileData {
            return $profileData ??= ProfileData::fromModel($user, $userFields, $this->acarsEnabled(), $isOwnProfile);
        };

        return response()->themed(
            'Profile',
            'profile.index',
            bladeData: [
                'user'       => $user,
                'userFields' => $userFields,
                'acars'      => $this->acarsEnabled(),
            ],
            spa: fn (): array => [
                'profile' => $profile(),
                // Only the pilot's own profile carries the edit payload -- it
                // holds their email, so attaching it unconditionally would leak
                // it to anyone viewing the page. Built inside the closure so a
                // Blade install never pays for the country/timezone lists.
                //
                // A second getUserFields() call, without $only_public_fields:
                // the display DTO above wants public fields only, the form
                // wants every non-internal one, exactly as the Blade edit()
                // does.
                'profileEdit' => $isOwnProfile
                    ? ProfileEditData::fromModel(
                        $user,
                        $this->userSvc->getUserFields($user),
                        $this->profileConnections($user),
                    )
                    : null,

                // Optional, not lazy-by-default: the API connections drawer
                // asks for this by name on open. Building it sweeps every live
                // token and the scope catalog, which no one viewing a profile
                // should pay for.
                'apiConnections' => Inertia::optional(
                    fn (): ?ApiConnectionsData => $isOwnProfile
                        ? ApiConnectionsData::fromUser($user)
                        : null,
                ),
            ],
            renderHooks: fn (): array => [new SlotProfileCards($profile())],
        );
    }

    /**
     * The social login providers the profile's "Connected accounts" card lists:
     * every provider the pilot has already linked, plus every one that is
     * enabled for linking and whose Socialite package is installed. Same filter
     * the Blade edit page applies to $oauthConnections.
     *
     * @return list<ProfileConnectionData>
     */
    private function profileConnections(User $user): array
    {
        $identities = $user->identities->keyBy('connection_id');
        $connections = $this->oauthConnections->all();

        $connectableIds = $connections
            ->filter(fn ($connection): bool => $connection->enabled
                && $connection->linking_enabled
                && $this->socialiteProviders->isInstalled($connection->provider))
            ->pluck('connection_id');

        return $connections
            ->filter(fn ($connection): bool => $identities->has($connection->connection_id)
                || $connectableIds->contains($connection->connection_id))
            ->map(fn ($connection): ProfileConnectionData => new ProfileConnectionData(
                connectionId: $connection->connection_id,
                displayName: $connection->display_name,
                linked: $identities->has($connection->connection_id),
                linkable: $connectableIds->contains($connection->connection_id),
                providerUserId: $identities->get($connection->connection_id)?->provider_user_id,
            ))
            ->values()
            ->all();
    }

    /**
     * Show the edit for form the user's profile
     *
     *
     * @throws Exception
     *
     * @deprecated Blade-theme (seven) page, removed with seven in the next release.
     *             Themes that opt in to the SPA data (airside) edit on the profile page.
     */
    public function edit(Request $request): RedirectResponse|View
    {
        if (theme_uses_spa_data()) {
            return redirect()->route('frontend.profile.index');
        }

        /** @var ?User $user */
        $user = User::with('fields.field', 'home_airport', 'identities')->where('id', Auth::id())->first();

        if (empty($user)) {
            Flash::error('User not found!');

            return redirect(route('frontend.dashboard.index'));
        }

        $airports = $user->home_airport ? [$user->home_airport->id => $user->home_airport->description] : ['' => ''];

        $airlines = Airline::selectList();
        $userFields = $this->userSvc->getUserFields($user);
        $linkedConnectionIds = $user->identities->pluck('connection_id');
        $oauthConnections = $this->oauthConnections->all();
        $connectableConnectionIds = $oauthConnections
            ->filter(fn ($connection): bool => $connection->enabled
                && $connection->linking_enabled
                && $this->socialiteProviders->isInstalled($connection->provider))
            ->pluck('connection_id');
        $oauthConnections = $oauthConnections
            ->filter(fn ($connection): bool => $linkedConnectionIds->contains($connection->connection_id)
                || $connectableConnectionIds->contains($connection->connection_id));

        return view('profile.edit', [
            'user'                     => $user,
            'airlines'                 => $airlines,
            'airports'                 => $airports,
            'hubs_only'                => setting('operations.home_hubs_only'),
            'countries'                => Countries::getSelectList($user->country),
            'timezones'                => Timezonelist::toArray(),
            'userFields'               => $userFields,
            'oauthConnections'         => $oauthConnections,
            'linkedConnectionIds'      => $linkedConnectionIds,
            'connectableConnectionIds' => $connectableConnectionIds,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = User::find(Auth::user()->id);

        if (!$user) {
            Flash::error('User not found!');

            return redirect(route('frontend.dashboard.index'));
        }

        // opt_in was previously absent from the rules, so it never reached
        // $validated and never saved -- the checkbox did nothing. Coercing here
        // rather than in the rules is what makes UNchecking work: an unchecked
        // box is simply absent from the payload, so a `nullable|boolean` rule
        // would leave the stored value untouched.
        $request->merge([
            'email'  => mb_strtolower(trim((string) $request->input('email'))),
            'opt_in' => $request->boolean('opt_in'),
        ]);

        $validated = $request->validate(UpdateProfile::rules($user));

        $this->updateProfile->handle(
            $user,
            $validated,
            $request->hasFile('avatar') ? $request->file('avatar') : null,
            $request->all(),
        );

        Flash::success('Profile updated successfully!');

        return redirect(route('frontend.profile.index'));
    }

    /**
     * Regenerate the user's API key
     */
    public function regen_apikey(Request $request): RedirectResponse
    {
        $this->regenerateApiKey->handle(User::find(Auth::user()->id));

        flash('New API key generated!')->success();

        return redirect(route('frontend.profile.index'));
    }

    /**
     * Show the API connections page: authorized OAuth applications and the
     * user's personal access tokens.
     *
     * @deprecated Blade-theme (seven) page, removed with seven in the next release.
     *             Themes that opt in to the SPA data (airside) manage these on the
     *             profile page.
     */
    public function connections(): View|RedirectResponse
    {
        if (theme_uses_spa_data()) {
            // Keep the one-time token (and any flash message) from the redirect
            // that brought the pilot here, e.g. store_token's plain_text_token.
            session()->reflash();

            return redirect()->route('frontend.profile.index');
        }

        /** @var User $user */
        $user = Auth::user();

        $tokens = $user->tokens()
            ->where('revoked', false)
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with('client')
            ->latest('created_at')
            ->get()
            ->filter(fn ($token): bool => $token->client !== null);

        // Personal access tokens vs. third-party authorized applications.
        $personalTokens = $tokens->filter(fn ($token): bool => $token->client->hasGrantType('personal_access'));
        $authorizedApps = $tokens
            ->reject(fn ($token): bool => $token->client->hasGrantType('personal_access'))
            ->groupBy('client_id');

        return view('profile.connections', [
            'user'           => $user,
            'personalTokens' => $personalTokens,
            'authorizedApps' => $authorizedApps,
            'scopes'         => ApiScope::catalog(),
        ]);
    }

    /**
     * Create a personal access token with the selected scopes. The plaintext
     * token is flashed to the session for a one-time display.
     */
    public function store_token(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'scopes'   => 'nullable|array',
            'scopes.*' => 'string',
        ]);

        /** @var User $user */
        $user = Auth::user();

        $token = $this->createPersonalToken->handle($user, $validated['name'], $validated['scopes'] ?? []);

        return redirect(route('frontend.profile.connections'))
            ->with('plain_text_token', $token);
    }

    /**
     * Revoke one of the user's personal access tokens.
     */
    public function destroy_token(string $token_id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $this->revokeToken->handle($user, $token_id);

        flash('Token revoked.')->success();

        return redirect(route('frontend.profile.connections'));
    }

    /**
     * Revoke every token an authorized application holds for this user.
     */
    public function destroy_connection(string $client_id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $this->revokeAuthorizedApp->handle($user, $client_id);

        flash('Application access revoked.')->success();

        return redirect(route('frontend.profile.connections'));
    }

    /**
     * Generate the ACARS config and send it to download
     */
    public function acars(Request $request): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $domain = Utils::getRootDomain(config('app.url'));

        $config = json_encode([
            'ApiKey' => $user->api_key,
            'Domain' => $domain,
            'Name'   => config('app.name'),
            'Url'    => config('app.url'),
        ], JSON_PRETTY_PRINT);

        return response($config)->withHeaders([
            'Content-Type'        => 'application/json',
            'Content-Length'      => strlen($config),
            'Cache-Control'       => 'no-store, no-cache',
            'Content-Disposition' => 'attachment; filename="'.$domain.'.json"',
        ]);
    }
}
