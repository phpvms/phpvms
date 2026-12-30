<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Support\Str;
use Laravel\Passport\Bridge\DeviceCodeRepository as PassportDeviceCodeRepository;
use League\OAuth2\Server\Entities\DeviceCodeEntityInterface;
use Override;

/**
 * Lets a pilot type the user code in small letters. Passport generates capitals
 * only, and SQLite and PostgreSQL compare case-sensitively.
 */
final class DeviceCodeRepository extends PassportDeviceCodeRepository
{
    #[Override]
    public function getDeviceCodeEntityByUserCode(string $userCode): ?DeviceCodeEntityInterface
    {
        return parent::getDeviceCodeEntityByUserCode(Str::upper($userCode));
    }
}
