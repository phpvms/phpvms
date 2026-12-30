<?php

declare(strict_types=1);

namespace App\Features\Profile\Livewire\Forms;

use App\Features\Profile\Actions\UpdateProfile;
use App\Http\Data\ProfileEditData;
use App\Http\Data\ProfileEditFieldData;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

/**
 * The "Edit profile" fields. Validates with the same rules as the PUT
 * `profile.update` route and saves through the same `UpdateProfile` action.
 *
 * Custom user fields live in `$fields`, keyed `field_{slug}` like the form post.
 */
class ProfileEditForm extends Form
{
    public string $name = '';

    public string $email = '';

    public string $airline_id = '';

    public ?string $home_airport_id = null;

    public ?string $country = null;

    public ?string $timezone = null;

    public ?string $simbrief_username = null;

    public bool $opt_in = false;

    public ?TemporaryUploadedFile $avatar = null;

    public ?string $current_password = null;

    public ?string $password = null;

    public ?string $password_confirmation = null;

    /** @var array<string, string|null> */
    public array $fields = [];

    public function fillFrom(ProfileEditData $edit): void
    {
        $this->name = $edit->name;
        $this->email = $edit->email;
        $this->airline_id = $edit->airlineId;
        $this->home_airport_id = $edit->homeAirport?->value;
        $this->country = $edit->country;
        $this->timezone = $edit->timezone;
        $this->simbrief_username = $edit->simbriefUsername;
        $this->opt_in = $edit->optIn;
        $this->fields = collect($edit->fields)
            ->mapWithKeys(fn (ProfileEditFieldData $field): array => ['field_'.$field->slug => $field->value ?? ''])
            ->all();
    }

    /** The settings sections and the properties each one saves. */
    public const array SECTIONS = [
        'account'      => ['avatar', 'name', 'email'],
        'airline'      => ['airline_id', 'home_airport_id', 'country', 'timezone'],
        'integrations' => ['simbrief_username', 'opt_in'],
        'fields'       => ['fields'],
        'password'     => ['current_password', 'password', 'password_confirmation'],
    ];

    /**
     * Keep the edits in one section and put the stored values back everywhere
     * else, so saving that section does not also save the other sections.
     */
    public function keepOnly(string $section, ProfileEditData $stored): void
    {
        $keep = self::SECTIONS[$section] ?? [];
        $kept = collect($keep)->mapWithKeys(fn (string $property): array => [$property => $this->{$property}])->all();

        $this->fillFrom($stored);
        $this->reset(array_diff(['avatar', 'current_password', 'password', 'password_confirmation'], $keep));

        foreach ($kept as $property => $value) {
            $this->{$property} = $value;
        }
    }

    /**
     * Validate and save, the whole form or with a section key only that section's
     * properties, so a stored value elsewhere cannot block it. Throws a validation
     * exception, with errors under `form.*`, when the input is not valid.
     */
    public function save(User $user, ?string $section = null): User
    {
        $this->normalize();

        $only = $section === null ? null : self::SECTIONS[$section];
        $rules = $this->rulesFor($user);
        if ($only !== null) {
            $rules = array_filter($rules, fn (string $key): bool => in_array(explode('.', $key)[0], $only, true), ARRAY_FILTER_USE_KEY);
        }

        $this->validate($rules);

        $payload = [
            'name'              => $this->name,
            'email'             => $this->email,
            'airline_id'        => $this->airline_id,
            'home_airport_id'   => $this->home_airport_id,
            'country'           => $this->country,
            'timezone'          => $this->timezone,
            'simbrief_username' => $this->simbrief_username,
            'opt_in'            => $this->opt_in,
        ];

        if ($only !== null) {
            $payload = array_intersect_key($payload, array_flip($only));
        }

        if ($this->password !== null) {
            $payload['password'] = $this->password;
        }

        try {
            $updated = app(UpdateProfile::class)->handle($user, $payload, $this->avatar, $this->fields);
        } catch (ValidationException $validationException) {
            // The action reports bare keys; the form's errors live under `form.*`.
            $prefix = $this->getPropertyName().'.';

            throw ValidationException::withMessages(
                collect($validationException->errors())->mapWithKeys(fn (array $messages, string $key): array => [$prefix.$key => $messages])->all()
            );
        }

        $this->reset('current_password', 'password', 'password_confirmation', 'avatar');

        return $updated;
    }

    /**
     * The controller lowercases the email, coerces `opt_in` and receives blank
     * inputs as null; do the same here.
     */
    private function normalize(): void
    {
        $this->email = mb_strtolower(trim($this->email));

        foreach (['home_airport_id', 'country', 'timezone', 'simbrief_username', 'current_password', 'password', 'password_confirmation'] as $property) {
            if ($this->{$property} === '') {
                $this->{$property} = null;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesFor(User $user): array
    {
        $rules = [];

        foreach (UpdateProfile::rules($user, $this->airline_id) as $key => $rule) {
            $rules[str_starts_with($key, 'field_') ? 'fields.'.$key : $key] = $rule;
        }

        return $rules;
    }
}
