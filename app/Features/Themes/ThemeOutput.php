<?php

declare(strict_types=1);

namespace App\Features\Themes;

use App\Enums\GlobalSlotPosition;
use App\Enums\GlobalSlotType;
use App\Models\GlobalSlot;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Compiles the head and footer output of a theme: its emit-tagged fields
 * followed by the enabled global slot rows.
 *
 * Head order: the theme's `scheme` fields (each rendered by {@see ColorSchemeCss}
 * from `presets.color_schemes`; an unknown or blank key emits nothing), the theme's `css` fields, global `css` rows, the theme's `head`
 * fields, global `head` rows. Footer order: the theme's `footer` fields, global
 * `footer` rows. Global rows follow the theme's values in `order`. CSS (a
 * `css` field or a row of type `css`) is wrapped in `<style>` with any
 * `</style` neutralised; a row of type `script` is wrapped in one `<script>`
 * (see {@see self::script()}); everything else is raw HTML. Blank values emit nothing.
 *
 * Output is cached in the default store under
 * `theme-output:{theme}:{versions}:v{N}:{head|footer}`. `N` is the counter
 * {@see self::bump()} increments on every save, re-order, toggle or delete of a
 * global slot and every theme field write, so old entries fall out of use for
 * every server at once. A missing entry is compiled and stored.
 *
 * Octane: holds no state; the counter and entries live in the cache.
 */
final readonly class ThemeOutput
{
    public const string COUNTER_KEY = 'theme-output:counter';

    /**
     * A TTL (ten years) makes Cache::add use the store's atomic add(); with no
     * TTL the repository falls back to a non-atomic get then put.
     */
    private const int COUNTER_TTL = 315_360_000;

    public function __construct(
        private ThemeOptions $options,
        private ThemeFields $fields,
    ) {}

    public function head(string $theme): string
    {
        return $this->cached($theme, 'head', fn (): string => $this->compileHead($theme));
    }

    public function footer(string $theme): string
    {
        return $this->cached($theme, 'footer', fn (): string => $this->compileFooter($theme));
    }

    /**
     * Invalidates every compiled entry. The counter starts at the current time
     * so that a counter lost from the cache restarts above any value it had.
     */
    public static function bump(): void
    {
        Cache::add(self::COUNTER_KEY, time(), self::COUNTER_TTL);
        Cache::increment(self::COUNTER_KEY);
    }

    /**
     * @param Closure():string $compile
     */
    private function cached(string $theme, string $part, Closure $compile): string
    {
        $counter = Cache::get(self::COUNTER_KEY);

        if (!is_int($counter)) {
            Cache::add(self::COUNTER_KEY, time(), self::COUNTER_TTL);
            $counter = (int) Cache::get(self::COUNTER_KEY, 0);
        }

        $key = sprintf('theme-output:%s:%s:v%d:%s', $theme, $this->options->versions($theme), $counter, $part);

        return Cache::rememberForever($key, $compile);
    }

    private function compileHead(string $theme): string
    {
        return $this->join([
            $this->schemeValues($theme),
            $this->themeValues($theme, 'css'),
            $this->globalValues(GlobalSlotPosition::CSS),
            $this->themeValues($theme, 'head'),
            $this->globalValues(GlobalSlotPosition::HEAD),
        ]);
    }

    private function compileFooter(string $theme): string
    {
        return $this->join([
            $this->themeValues($theme, 'footer'),
            $this->globalValues(GlobalSlotPosition::FOOTER),
        ]);
    }

    /**
     * @param list<list<string>> $groups
     */
    private function join(array $groups): string
    {
        return implode("\n", array_merge(...$groups));
    }

    /**
     * @return list<string>
     */
    private function schemeValues(string $theme): array
    {
        $out = [];

        foreach ($this->options->defaults($theme) as $name => $field) {
            if ($field['emit'] !== 'scheme') {
                continue;
            }

            $value = $this->fields->get($theme, $name);
            $scheme = is_string($value) && $value !== '' ? config('presets.color_schemes.'.$value) : null;

            if (is_array($scheme)) {
                $out[] = $this->style(app(ColorSchemeCss::class)->render($scheme));
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function themeValues(string $theme, string $emit): array
    {
        $out = [];

        foreach ($this->options->defaults($theme) as $name => $field) {
            if ($field['emit'] !== $emit) {
                continue;
            }

            $value = $this->fields->get($theme, $name);

            if (is_string($value) && trim($value) !== '') {
                $out[] = $emit === 'css' ? $this->style($value) : $value;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function globalValues(GlobalSlotPosition $slot): array
    {
        if (!Schema::hasTable('global_slots')) {
            return [];
        }

        $out = [];

        $rows = GlobalSlot::query()
            ->where('key', GlobalSlot::SITE_KEY)
            ->where('slot', $slot->value)
            ->where('enabled', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $value = (string) $row->value;

            if (trim($value) === '') {
                continue;
            }

            $out[] = match ($row->type) {
                GlobalSlotType::CSS    => $this->style($value),
                GlobalSlotType::SCRIPT => $this->script($value),
                GlobalSlotType::HTML   => $value,
            };
        }

        return $out;
    }

    /**
     * Drops one `<script …>…</script>` pair wrapping the whole value, so pasted
     * tags do not nest, then neutralises any `</script` left inside. A value
     * with more than one block is not unwrapped. A single pair whose opening
     * tag has a `src` attribute is returned unchanged.
     *
     * `<!--` followed by `<script` makes the parser ignore the closing
     * `</script>`. So `<!--` is written as `\x3C!--`, which keeps its value
     * inside strings, regex and template literals. A `<!--` that starts a line
     * is a legacy JS comment and stays; while one is left, `<script` is written
     * as `\x3Cscript` instead.
     */
    private function script(string $js): string
    {
        if (preg_match('/^\s*<script\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>((?:(?!<\/script).)*)<\/script\s*>\s*$/is', $js, $m) === 1) {
            // A pasted external script tag already is the element, so it goes out as-is.
            if (preg_match('/[\s\/]src(?![\w-])/i', preg_replace('/"[^"]*"|\'[^\']*\'/', '', $m[1]) ?? $m[1]) === 1) {
                return $js;
            }

            $js = $m[2];
        }

        $js = str_ireplace('</script', '<\/script', $js);

        // Line start is after CR, LF or CRLF, as browsers also end lines at a lone CR.
        $js = preg_replace_callback(
            '/((?<![^\r\n])[ \t]*)?<!--/',
            fn (array $m): string => $m[1] === null ? '\\x3C!--' : $m[0],
            $js,
            flags: PREG_UNMATCHED_AS_NULL,
        ) ?? $js;

        if (preg_match('/(?<![^\r\n])[ \t]*<!--/', $js) === 1) {
            $js = preg_replace('/<(script[\s\/>])/i', '\\x3C$1', $js) ?? $js;
        }

        return '<script>'.$js.'</script>';
    }

    private function style(string $css): string
    {
        return '<style>'.str_ireplace('</style', '<\/style', $css).'</style>';
    }
}
