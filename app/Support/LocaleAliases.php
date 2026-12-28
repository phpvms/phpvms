<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Facades\Date;
use Illuminate\Translation\MessageSelector;
use Illuminate\Translation\Translator;

/**
 * Some phpVMS language codes (`es-es`, `pt-br`, `jp`) are not the ones Laravel, Carbon and
 * the packages use, which left plurals, dates and package texts in English. The standard
 * code is the language's `locale` in `phpvms.languages`.
 */
class LocaleAliases
{
    public static function register(Translator $translator, Dispatcher $events): void
    {
        $translator->determineLocalesUsing(static fn (array $locales): array => array_merge(
            ...array_map(static fn (string $locale): array => [$locale, self::standard($locale)], array_values($locales)),
        ));

        $translator->setSelector(new class() extends MessageSelector
        {
            public function getPluralIndex($locale, $number): int
            {
                return parent::getPluralIndex(LocaleAliases::standard($locale), $number);
            }
        });

        // Runs after Carbon's own listener, which sets the phpVMS code.
        $events->listen(static fn (LocaleUpdated $event) => Date::setLocale(self::standard($event->locale)));
    }

    public static function standard(string $locale): string
    {
        return config('phpvms.languages.'.$locale.'.locale', $locale);
    }
}
