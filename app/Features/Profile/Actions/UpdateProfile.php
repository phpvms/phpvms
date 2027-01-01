<?php

declare(strict_types=1);

namespace App\Features\Profile\Actions;

use App\Events\ProfileUpdated;
use App\Models\User;
use App\Models\UserField;
use App\Models\UserFieldValue;
use App\Rules\AvailableHomeAirport;
use App\Support\Countries;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Constraint;
use Intervention\Image\ImageManager;

/**
 * Save a pilot's own profile: details, optional new password, optional avatar,
 * and the custom user fields.
 */
final readonly class UpdateProfile
{
    /**
     * Intervention's manager is injected by class: its `Image` facade resolves the
     * container's `image` key, which Laravel 13 binds to its own image manager.
     */
    public function __construct(private ImageManager $images) {}

    /**
     * Validation rules for the profile form, including the required custom fields.
     *
     * @param  mixed                $airlineId the airline in the submitted form, which the home airport must fit
     * @return array<string, mixed>
     */
    public static function rules(User $user, mixed $airlineId = null): array
    {
        $rules = [
            // Not asked of a pilot with no password yet (single sign-on only): there is nothing to prove.
            // Ignored without a new password, so a stale autofill can't block the other fields.
            'current_password'  => filled($user->getAuthPassword()) ? ['exclude_without:password', 'nullable', 'required_with:password', 'current_password'] : ['nullable'],
            'name'              => 'required',
            'email'             => 'required|unique:users,email,'.$user->id,
            'airline_id'        => 'required|exists:airlines,id',
            'password'          => ['string', 'nullable', 'confirmed', Password::default()],
            'avatar'            => 'nullable|mimes:jpeg,png,jpg',
            'simbrief_username' => 'nullable|string',
            'country'           => ['nullable', 'string', Countries::rule($user->country)],
            'timezone'          => 'nullable|string',
            'home_airport_id'   => [
                'bail',
                'nullable',
                // A pilot whose home was deleted keeps it until they choose another.
                Rule::exists('airports', 'id')->where(fn (Builder $query) => $query
                    ->whereNull('deleted_at')
                    ->orWhere('id', $user->home_airport_id)),
                new AvailableHomeAirport($airlineId, $user),
            ],
            'opt_in' => 'boolean',
        ];

        $required = UserField::where(['show_on_registration' => true, 'required' => true, 'internal' => false])->get();
        foreach ($required as $field) {
            $rules['field_'.$field->slug] = 'required';
        }

        return $rules;
    }

    /**
     * @param array<string, mixed> $validated   output of rules(), email lowercased and opt_in a bool
     * @param array<string, mixed> $fieldValues `field_{slug}` => value for the custom fields
     */
    public function handle(User $user, array $validated, ?UploadedFile $avatar, array $fieldValues): User
    {
        unset($validated['avatar'], $validated['current_password']);
        $password = $validated['password'] ?? null;

        if (array_key_exists('password', $validated) && $validated['password'] !== null) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->fill($validated);

        if ($avatar instanceof UploadedFile) {
            $this->storeAvatar($user, $avatar);
        }

        // User needs to verify their new email address
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();
        $user->refresh();

        // Other sessions end on their next request; this one and its remember cookie carry on.
        if ($password !== null && Auth::id() === $user->id) {
            Auth::setUser($user);
            Auth::logoutOtherDevices($password);
        }

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        foreach (UserField::where('internal', false)->get() as $field) {
            UserFieldValue::updateOrCreate([
                'user_field_id' => $field->id,
                'user_id'       => $user->id,
            ], ['value' => $fieldValues['field_'.$field->slug] ?? null]);
        }

        ProfileUpdated::dispatch($user, $avatar instanceof UploadedFile);

        return $user;
    }

    private function storeAvatar(User $user, UploadedFile $avatar): void
    {
        // Avatars live on the public_files disk, where the `avatar` accessor's File
        // model builds their URL. The accessor wraps the path, so read the raw one.
        $disk = Storage::disk(config('filesystems.public_files'));

        $previous = $user->getRawOriginal('avatar');

        $extension = $avatar->getClientOriginalExtension();
        $path = 'avatars/'.$user->ident.'.'.$extension;

        // Create the avatar, resizing it and keeping the aspect ratio.
        // https://stackoverflow.com/a/26892028
        $w = config('phpvms.avatar.width');
        $h = config('phpvms.avatar.height');

        $canvas = $this->images->canvas($w, $h);
        $image = $this->images->make($avatar)->resize($w, $h, static function (Constraint $constraint): void {
            $constraint->aspectRatio();
        });

        $canvas->insert($image);
        Log::info('Uploading avatar to '.$path);
        $written = $disk->put($path, (string) $canvas->encode(strtolower($extension)));
        if (!$written) {
            throw ValidationException::withMessages(['avatar' => __('profile.avatar_not_saved')]);
        }

        // Best-effort: buckets with ACLs disabled reject a visibility on write.
        rescue(fn () => $disk->setVisibility($path, 'public'), report: false);

        // Same extension means the same path, so only delete a different old file.
        if (is_string($previous) && $previous !== '' && $previous !== $path) {
            $disk->delete($previous);
        }

        $user->setAttribute('avatar', $path);
    }
}
