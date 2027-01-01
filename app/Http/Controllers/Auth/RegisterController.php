<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Controller;
use App\Enums\UserState;
use App\Features\OAuth\Helpers\ExternalAuthSessionService;
use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Features\OAuth\Helpers\OAuthIdentityService;
use App\Features\OAuth\Helpers\OAuthSessionStore;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Invite;
use App\Models\User;
use App\Models\UserField;
use App\Models\UserFieldValue;
use App\Rules\AvailableHomeAirport;
use App\Services\UserService;
use App\Support\Countries;
use App\Support\HttpClient;
use App\Support\Timezonelist;
use Closure;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

class RegisterController extends Controller
{
    use RegistersUsers;

    /**
     * Where to redirect users after login / registration.
     */
    protected string $redirectTo = '/';

    /**
     * RegisterController constructor.
     */
    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly UserService $userService,
        private readonly OAuthConnectionService $oauthConnections,
        private readonly OAuthIdentityService $oauthIdentities,
        private readonly OAuthSessionStore $oauthSessions,
        private readonly ExternalAuthSessionService $externalSessions,
    ) {
        $this->middleware('guest');

        $this->redirectTo = config('phpvms.registration_redirect');
    }

    public function showRegistrationForm(Request $request): RedirectResponse|View
    {
        if (setting('general.disable_registrations', false)) {
            abort(403, __('auth.registration.disabled'));
        }

        $oauthRegistration = $request->old('oauth_registration');
        $pendingIdentity = null;
        if ($oauthRegistration !== null
            && (!is_string($oauthRegistration)
                || $oauthRegistration === ''
                || ($pendingIdentity = $this->oauthSessions->pendingRegistration(
                    $request,
                    $oauthRegistration,
                )) === null)) {
            return $this->expiredOAuthRegistration();
        }

        $oauthProviderName = $pendingIdentity === null
            ? null
            : $this->oauthConnections
                ->resolve((string) $pendingIdentity['connection_id'])
                ->display_name;

        if (setting('general.invite_only_registrations', false)) {
            if (!$request->has('invite') && !$request->has('token')) {
                abort(403, __('auth.registration.invite_only'));
            }

            $invite = Invite::find($request->input('invite'));
            if (!$invite || !hash_equals($invite->token, (string) $request->input('token'))) {
                abort(403, __('auth.registration.invite_invalid'));
            }

            if ($invite->usage_limit && $invite->usage_count >= $invite->usage_limit) {
                abort(403, __('auth.registration.invite_used'));
            }

            if ($invite->expires_at && $invite->expires_at->isPast()) {
                abort(403, __('auth.registration.invite_expired'));
            }
        }

        $airlines = Airline::selectList();
        $userFields = UserField::where(['show_on_registration' => true, 'active' => true, 'internal' => false])->get();

        $oldHome = $request->old('home_airport_id');
        $selected = is_string($oldHome) && $oldHome !== '' ? Airport::find($oldHome) : null;

        $oldAirline = $request->old('airline_id');
        $airlineId = is_scalar($oldAirline) && ctype_digit((string) $oldAirline) ? (int) $oldAirline : array_key_first($airlines);
        $hubsOnly = (bool) setting('operations.home_hubs_only');

        if ($selected === null && $hubsOnly) {
            $selected = Airport::onlyHubFor($airlineId);
        }

        $homeAirport = $selected === null ? null : ['value' => $selected->id, 'label' => $selected->description];

        return view('auth.register', [
            'airports'          => $homeAirport === null ? [] : [$homeAirport['value'] => $homeAirport['label']],
            'home_airport'      => $homeAirport,
            'airlines'          => $airlines,
            'airline_id'        => $airlineId,
            'countries'         => Countries::getSelectList(),
            'timezones'         => Timezonelist::toArray(),
            'userFields'        => $userFields,
            'hubs_only'         => $hubsOnly,
            'invite'            => $invite ?? null,
            'oauthRegistration' => is_string($oauthRegistration) ? $oauthRegistration : null,
            'oauthProviderName' => $oauthProviderName,
            'captcha'           => [
                'enabled'    => setting('captcha.enabled', false),
                'site_key'   => setting('captcha.site_key', ''),
                'secret_key' => setting('captcha.secret_key', ''),
            ],
        ]);
    }

    /**
     * Get a validator for an incoming registration request.
     */
    protected function validator(array $data, bool $oauthRegistration = false): Validator
    {
        if (isset($data['email'])) {
            $data['email'] = mb_strtolower(trim((string) $data['email']));
        }

        $rules = [
            'name'            => 'required|max:255',
            'email'           => 'required|email|max:255|unique:users,email',
            'airline_id'      => 'required',
            'home_airport_id' => ['bail', 'required', Rule::exists('airports', 'id')->withoutTrashed(), new AvailableHomeAirport($data['airline_id'] ?? null)],
            'password'        => $oauthRegistration ? 'nullable' : ['required', 'confirmed', Password::default()],
            'toc_accepted'    => 'accepted',
            'country'         => ['nullable', 'string', Countries::rule()],
            'transfer_time'   => ['nullable', 'numeric', 'min:0'],
        ];

        // Field names for the messages, as the form labels them.
        $attributes = [
            'name'               => __('auth.full_name'),
            'email'              => __('auth.email_address'),
            'password'           => __('auth.password'),
            'airline_id'         => __('common.airline'),
            'home_airport_id'    => __('airports.home'),
            'transfer_time'      => __('auth.transfer_hours'),
            'toc_accepted'       => __('toc.title'),
            'h-captcha-response' => __('auth.fill_captcha'),
        ];

        // Dynamically add the required fields
        $userFields = UserField::where([
            'show_on_registration' => true,
            'required'             => true,
            'internal'             => false,
            'active'               => true,
        ])->get();

        foreach ($userFields as $field) {
            $rules['field_'.$field->slug] = 'required';
            $attributes['field_'.$field->slug] = $field->name;
        }

        /*
         * Validation for hcaptcha
         */
        $captcha_enabled = setting('captcha.enabled', false);
        if ($captcha_enabled === true) {
            $rules['h-captcha-response'] = [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $response = $this->httpClient->form_post('https://hcaptcha.com/siteverify', [
                        'secret'   => setting('captcha.secret_key', ''),
                        'response' => $value,
                    ]);

                    if ($response['success'] !== true) {
                        Log::error('Captcha failed '.json_encode($response));
                        $fail(__('auth.registration.captcha_failed'));
                    }
                },
            ];
        }

        return ValidatorFacade::make($data, $rules, [], $attributes);
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @throws Exception
     * @throws RuntimeException
     */
    protected function create(Request $request, bool $oauthRegistration = false): User
    {
        if (setting('general.disable_registrations', false)) {
            abort(403, __('auth.registration.disabled'));
        }

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        if (setting('general.invite_only_registrations', false)) {
            if (!$request->has('invite') && !$request->has('invite_token')) {
                abort(403, __('auth.registration.invite_only'));
            }

            $invite = Invite::find($request->input('invite'));
            if (!$invite || !hash_equals($invite->token, base64_decode((string) $request->input('invite_token')))) {
                abort(403, __('auth.registration.invite_invalid'));
            }

            if ($invite->usage_limit && $invite->usage_count >= $invite->usage_limit) {
                abort(403, __('auth.registration.invite_used'));
            }

            if ($invite->expires_at && $invite->expires_at->isPast()) {
                abort(403, __('auth.registration.invite_expired'));
            }

            // Staff type the address by hand; the submitted one is already lowercased.
            if ($invite->email && mb_strtolower(trim($invite->email)) !== $request->input('email')) {
                abort(403, __('auth.registration.invite_other_email'));
            }

            // Count the use in one statement, so the limit holds.
            $claimed = Invite::query()
                ->whereKey($invite->id)
                ->where(fn (Builder $q) => $q->whereNull('usage_limit')
                    ->orWhere('usage_limit', 0)
                    ->orWhereColumn('usage_count', '<', 'usage_limit'))
                ->increment('usage_count');

            abort_if($claimed === 0, 403, __('auth.registration.invite_used'));
        }

        // Take the form's fields only; the model's other columns are set by phpvms and by staff.
        $opts = $request->only([
            'name', 'email', 'airline_id', 'home_airport_id', 'password', 'country',
            'timezone', 'opt_in', 'toc_accepted', 'transfer_time',
        ]);
        // The checkbox posts "on", which MySQL and MariaDB refuse for a boolean.
        $opts['toc_accepted'] = $request->boolean('toc_accepted');
        $opts['password'] = Hash::make($oauthRegistration ? Str::random(64) : $opts['password']);

        if (setting('general.record_user_ip', true)) {
            $opts['last_ip'] = $request->ip();
        }

        // Convert transfer hours into minutes
        if (isset($opts['transfer_time'])) {
            $opts['transfer_time'] *= 60;
        }

        $user = $this->userService->createUser($opts);

        Log::info('User registered: ', $user->toArray());

        $userFields = UserField::where(['show_on_registration' => true, 'active' => true, 'internal' => false])->get();
        foreach ($userFields as $field) {
            UserFieldValue::updateOrCreate([
                'user_field_id' => $field->id,
                'user_id'       => $user->id,
            ], ['value' => $request->input('field_'.$field->slug)]);
        }

        return $user;
    }

    /**
     * Handle a registration request for the application.
     *
     *
     * @throws Exception
     */
    public function register(Request $request): RedirectResponse|View
    {
        $oauthRegistration = $request->input('oauth_registration');
        $pendingIdentity = null;
        if ($oauthRegistration !== null) {
            if (!is_string($oauthRegistration)
                || $oauthRegistration === ''
                || ($pendingIdentity = $this->oauthSessions->pendingRegistration(
                    $request,
                    $oauthRegistration,
                )) === null) {
                return $this->expiredOAuthRegistration();
            }

            $request->merge([
                'name'  => $pendingIdentity['name'],
                'email' => $pendingIdentity['email'],
            ]);
        }

        $this->validator($request->all(), $pendingIdentity !== null)->validate();

        $connection = null;
        if ($pendingIdentity !== null) {
            $connection = $this->oauthConnections->resolve((string) $pendingIdentity['connection_id']);
            if (!$this->oauthConnections->pendingIdentityMatches($connection, $pendingIdentity)) {
                $this->oauthSessions->forgetPending($request);

                return $this->expiredOAuthRegistration();
            }

            $this->oauthConnections->assertServerSideSessionRevocationSupported($connection);
            if (!$connection->registration_enabled) {
                abort(403);
            }
        }

        $user = DB::transaction(function () use ($request, $pendingIdentity): User {
            $user = $this->create($request, $pendingIdentity !== null);
            if ($pendingIdentity !== null) {
                $this->oauthIdentities->link($user, $pendingIdentity);
            }

            return $user;
        });

        if ($pendingIdentity !== null) {
            $this->oauthSessions->forgetPending($request);
        }

        if ($user->state === UserState::PENDING) {
            return view('auth.pending');
        }

        $this->guard()->login($user);

        if ($pendingIdentity !== null
            && in_array($connection->provider, ['openidconnect', 'vacentral'], true)) {
            $this->externalSessions->record(
                $user,
                $connection,
                $request->session()->getId(),
                (string) $pendingIdentity['provider_user_id'],
                is_string($pendingIdentity['oidc_sid'] ?? null) ? $pendingIdentity['oidc_sid'] : null,
            );
        }

        return $pendingIdentity !== null
            ? redirect()->route('frontend.profile.index')
            : redirect('/dashboard');
    }

    public function cancelOAuthRegistration(Request $request): RedirectResponse
    {
        $this->oauthSessions->forgetPending($request);

        return redirect('/login');
    }

    private function expiredOAuthRegistration(): RedirectResponse
    {
        flash()->error(__('auth.oauth_registration_expired'));

        return redirect('/login');
    }
}
