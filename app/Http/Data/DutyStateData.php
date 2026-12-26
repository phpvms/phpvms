<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Enums\PirepState;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class DutyStateData extends Data
{
    public function __construct(
        public string $state,
        public string $label,
        public string $color,
    ) {}

    public static function fromPirepState(?PirepState $state): self
    {
        return match ($state) {
            PirepState::IN_PROGRESS => new self('on_duty', __('ui.on_duty'), 'success'),
            PirepState::PAUSED      => new self('paused', __('pireps.state.paused'), 'warning'),
            default                 => new self('off_duty', __('airside.shell.off_duty'), 'neutral'),
        };
    }
}
