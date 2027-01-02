<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Setup\Actions\CreateFirstUser;
use App\Features\Setup\Actions\DetectPendingWork;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Throwable;

/**
 * The first admin without a browser, for hosting installers. The password is never
 * an argument: other accounts on a shared server can read the process list.
 */
#[Signature('phpvms:create-admin
    {--email= : Email of the first admin}
    {--name= : Name of the first admin}
    {--airline-name= : Name of the first airline, together with --airline-icao}
    {--airline-icao= : ICAO of the first airline, together with --airline-name}')]
#[Description('Create the first admin of a new site; the password is prompted for or read from standard input')]
class CreateAdmin extends Command
{
    public function handle(DetectPendingWork $detect, CreateFirstUser $create): int
    {
        try {
            $current = $detect->handle()->isCurrent();
        } catch (Throwable $throwable) {
            $this->components->error($throwable->getMessage());
            $current = false;
        }

        if (!$current) {
            $this->components->error('The database is not current. Run "php artisan phpvms:update" first.');

            return self::FAILURE;
        }

        if (User::withTrashed()->exists()) {
            $this->components->error('A user already exists. Nothing was changed.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'email'        => $this->option('email'),
            'name'         => $this->option('name'),
            'password'     => $this->readPassword(),
            'airline_name' => $this->option('airline-name'),
            'airline_icao' => $this->option('airline-icao'),
        ], [
            'email'        => ['required', 'email', 'max:255'],
            'name'         => ['nullable', 'max:255'],
            'password'     => ['required', Password::default()],
            'airline_name' => ['nullable', 'required_with:airline_icao', 'max:50'],
            'airline_icao' => ['nullable', 'required_with:airline_name', 'max:8', 'unique:airlines,icao'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $data = $validator->validated();

        $user = $create->handle(
            ['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']],
            filled($data['airline_icao']) ? ['icao' => $data['airline_icao'], 'name' => $data['airline_name']] : null,
        );

        // A user was checked for above, so this is the lock, or a user made since.
        if (!$user instanceof User) {
            $this->components->error('Nothing was created: another setup or update is running. Try again.');

            return self::FAILURE;
        }

        $this->components->info('Created the admin '.$user->email.'.');

        return self::SUCCESS;
    }

    /** A hidden prompt on a terminal; otherwise the first line of standard input. */
    private function readPassword(): string
    {
        $stream = ($this->input instanceof StreamableInputInterface ? $this->input->getStream() : null) ?? STDIN;

        if ($this->input->isInteractive() && stream_isatty($stream)) {
            // No fallback: a visible password is worse than a failed command.
            return (string) $this->secret('Password', false);
        }

        return rtrim((string) fgets($stream), "\r\n");
    }
}
