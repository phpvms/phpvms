<?php

use App\Exceptions\SettingNotFound;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Features\Addons\Support\AddonRoots;
use App\Features\Themes\ThemeFields;
use App\Models\Addon;
use App\Services\AddonSettingService;
use App\Services\KvpService;
use App\Services\SettingService;
use App\Support\LegacyModules;
use Carbon\Carbon;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

use function Illuminate\Filesystem\join_paths;

/*
 * array_key_first only exists in PHP 7.3+
 */
if (!function_exists('array_key_first')) {
    function array_key_first(array $arr): int|string|null
    {
        foreach (array_keys($arr) as $key) {
            return $key;
        }

        return null;
    }
}

if (!function_exists('in_mask')) {
    /**
     * Return true/false if a value exists in a mask
     */
    function in_mask(int|string|null $mask, int|string $value): bool
    {
        if (empty($mask)) {
            $mask = 0;
        }

        return ($mask & $value) === $value;
    }
}

if (!function_exists('get_truth_state')) {
    /**
     * Check if the passed state matches any of the states that
     * we regard as being true or false
     */
    function get_truth_state(mixed $state): bool
    {
        $enabledStates = [
            'yes',
            'y',
            'on',
            'true',
            '1',
            true,
        ];

        if (is_string($state)) {
            $state = strtolower($state);
        }

        return in_array($state, $enabledStates, false);
    }
}

if (!function_exists('list_to_assoc')) {
    /**
     * Converts a straight list into an assoc array with
     * key and value being the same. Mainly for a select box
     *
     * e.g.:
     *    [ 0 => 'item1', 1 => 'item2']
     * to:
     *    ['item1' => 'item1', 'item2' => 'item2']
     */
    function list_to_assoc(array $list): array
    {
        $ret = [];
        foreach ($list as $item) {
            if (substr_count((string) $item, '=') !== 0) {
                [$item, $title] = explode('=', (string) $item);
            } else {
                $title = $item;
            }

            $item = trim((string) $item);
            $title = trim((string) $title);

            $ret[$item] = $title;
        }

        return $ret;
    }
}

if (!function_exists('list_to_editable')) {
    /**
     * Convert a list (select box) into an editable list
     * https://vitalets.github.io/x-editable/docs.html#select
     * Takes a list of:
     *    [value => text, valueN => textN, ...]
     * Return:
     *    [{value: 1, text: "text1"}, {value: 2, text: "text2"}, ...]
     */
    function list_to_editable(array $list): array
    {
        $editable = [];
        foreach ($list as $value => $key) {
            $editable[] = [
                'text'  => $key,
                'value' => $value,
            ];
        }

        return $editable;
    }
}

if (!function_exists('skin_view')) {
    /**
     * Render a skin
     *
     *
     * @return Factory|Illuminate\View\View
     */
    function skin_view(string $template, array $vars = [], array $merge_data = []): Factory|Illuminate\Contracts\View\View
    {
        // Add the current skin name so we don't need to hardcode it in the templates
        // Makes it a bit easier to create a new skin by modifying an existing one
        if (View::exists($template)) {
            return view($template, $vars, $merge_data);
        }

        $tpl = 'layouts/'.setting('general.theme', 'default').'/'.$template;

        return view($tpl, $vars, $merge_data);
    }
}

/*
 * Shortcut for retrieving a setting value
 */
if (!function_exists('setting')) {
    /**
     * Read a core setting by its `group.name` key.
     *
     * Values come from the settings classes in App\Settings, which the package
     * loads once per request and caches across requests. Renamed keys resolve
     * to their current key. An enum setting is returned as its backing value.
     *
     * @param  mixed      $default Returned when the key is unknown or the store cannot be read
     * @return mixed|null
     */
    function setting(string $key, mixed $default = null)
    {
        try {
            return app(SettingService::class)->retrieve($key);
        } catch (Throwable) {
            return $default;
        }
    }
}

/*
 * Shortcut for retrieving a setting value
 */
if (!function_exists('setting_save')) {
    /**
     * Save a core setting by its `group.name` key.
     *
     * @return mixed the value given, or null when the key is unknown (nothing is created)
     *
     * @throws ValidationException when the value cannot represent the setting's type
     */
    function setting_save(string $key, mixed $value)
    {
        return app(SettingService::class)->save($key, $value) === null ? null : $value;
    }
}

/*
 * Shortcut for retrieving an addon's setting value
 */
if (!function_exists('addon_setting')) {
    /**
     * Read a setting belonging to an addon.
     *
     * The addon is addressed by its manifest `alias` or `registry_id`.
     *
     * @param  string     $addon   Addon alias or registry_id
     * @param  string     $key     Setting key
     * @param  mixed      $default Returned when the addon/key cannot be resolved
     * @return mixed|null
     */
    function addon_setting(string $addon, string $key, mixed $default = null)
    {
        /** @var AddonSettingService $service */
        $service = app(AddonSettingService::class);

        try {
            return $service->retrieve($addon, $key);
        } catch (SettingNotFound) {
            return $default;
        }
    }
}

/*
 * Shortcut for persisting an addon's setting value
 */
if (!function_exists('addon_setting_save')) {
    /**
     * Persist a setting belonging to an addon, invalidating its cached value.
     *
     * @param  string     $addon Addon alias or registry_id
     * @param  string     $key   Setting key
     * @param  mixed      $value Value to store
     * @return mixed|null The stored value, or null when the addon/key is unknown
     */
    function addon_setting_save(string $addon, string $key, mixed $value): mixed
    {
        /** @var AddonSettingService $service */
        $service = app(AddonSettingService::class);

        return $service->save($addon, $key, $value);
    }
}

/*
 * Shortcut for retrieving a KVP
 */
if (!function_exists('kvp')) {
    /**
     * Read a value from the KVP service
     *
     * @param  string|null $default
     * @return mixed|null
     */
    function kvp(string $key, mixed $default = null)
    {
        /** @var KvpService $kvpService */
        $kvpService = app(KvpService::class);

        try {
            $value = $kvpService->get($key, $default);
        } catch (Exception) {
            return $default;
        }

        return $value;
    }
}

/*
 * Shortcut for persisting a KVP
 */
if (!function_exists('kvp_save')) {
    /**
     * Persist a value to the KVP service
     */
    function kvp_save(string $key, string $value): void
    {
        /** @var KvpService $kvpService */
        $kvpService = app(KvpService::class);
        $kvpService->save($key, $value);
    }
}

/*
 * Wrap the asset URL in the publicBaseUrl that's been
 * set
 */
if (!function_exists('public_asset')) {

    #[Deprecated('use asset() instead')]
    function public_asset(?string $path, array $parameters = []): string
    {
        $path = str_replace('//', '/', $path);

        return url($path, $parameters);
    }
}

if (!function_exists('public_mix')) {
    #[Deprecated('use asset() instead')]
    function public_mix(?string $path, array $parameters = []): string
    {
        return public_asset($path, $parameters);
    }
}

/*
 * Render Vite tags for an addon's own pre-built assets.
 *
 * Called from inside an addon view with the addon's own name. Resolves the
 * addon's manifest under public/{webBase}/{lower-name}/build, exposed via the
 * AddonAssetLinker symlink. Assets are shipped pre-built; nothing compiles at
 * request time. Uses a dedicated Vite instance so the host app's own @vite is
 * never affected.
 */
if (!function_exists('addon_vite')) {
    /**
     * @param string|list<string> $entrypoints Manifest entry keys (e.g. 'resources/js/app.js')
     */
    function addon_vite(string $addon, array|string $entrypoints): Vite
    {
        $segment = AddonAssetLinker::segment($addon);

        return new Vite()
            ->useHotFile(AddonAssetLinker::assetsPath().'/'.$segment.'/hot')
            ->useBuildDirectory(AddonAssetLinker::webBase().'/'.$segment.'/build')
            ->withEntryPoints((array) $entrypoints);
    }
}

/**
 * Wrap a call to url() and append the public folder before it
 */
if (!function_exists('public_url')) {
    #[Deprecated('use url() instead')]
    function public_url(?string $path, array $parameters = []): string
    {
        $path = str_replace('//', '/', $path);

        return url($path, $parameters);
    }
}

/*
 * Show a date/time in the proper timezone for a user
 */
if (!function_exists('show_datetime')) {
    /**
     * Format the a Carbon date into the datetime string
     * but convert it into the user's timezone
     */
    function show_datetime(?Carbon $date = null): string
    {
        if (!$date instanceof Carbon) {
            return '-';
        }

        $timezone = 'UTC';
        if (Auth::check()) {
            $timezone = Auth::user()->timezone ?: $timezone;
        }

        return $date->timezone($timezone)->toDayDateTimeString();
    }
}

/*
 * Show a date/time in the proper timezone for a user
 */
if (!function_exists('show_date')) {
    /**
     * Format the a Carbon date into the datetime string
     * but convert it into the user's timezone
     *
     * @param string $default_timezone Default timezone to use, defaults to UTC
     */
    function show_date(Carbon $date, DateTimeZone|string|null $default_timezone = 'UTC'): string
    {
        $timezone = $default_timezone;
        if (Auth::check()) {
            $timezone = Auth::user()->timezone ?: $timezone;
        }

        return $date->timezone($timezone)->toFormattedDateString();
    }
}

/*
 * Show a date/time in the proper timezone for a user
 */
if (!function_exists('show_datetime_format')) {
    /**
     * Format the a Carbon date into the datetime string
     * but convert it into the user's timezone
     *
     * @param string $default_timezone A default timezone to use (UTC by default)
     */
    function show_datetime_format(Carbon $date, string $format, DateTimeZone|string|null $default_timezone = 'UTC'): string
    {
        $timezone = $default_timezone;
        if (Auth::check()) {
            $timezone = Auth::user()->timezone ?: $timezone;
        }

        return $date->timezone($timezone)->format($format);
    }
}

if (!function_exists('secstohhmm')) {
    /**
     * Convert seconds to hhmm format
     */
    function secstohhmm(int|float|string|null $seconds): void
    {
        $seconds = round((float) $seconds);
        $hhmm = sprintf('%02d%02d', $seconds / 3600, $seconds / 60 % 60);
        echo $hhmm;
    }
}

if (!function_exists('_fmt')) {
    /**
     * Replace strings
     *
     * @param string|null $line    "Hi, my name is :name"
     * @param array       $replace ['name' => 'Nabeel']
     */
    function _fmt(?string $line, array $replace): ?string
    {
        if ($replace === []) {
            return $line;
        }

        foreach ($replace as $key => $value) {
            $key = strtolower((string) $key);
            $line = str_replace(
                [':'.$key],
                [$value],
                $line
            );
        }

        return $line;
    }
}

if (!function_exists('keyed_str')) {
    /**
     * Normalise a string into a key-safe token.
     *
     * Replaces any run of non-alphanumeric characters (spaces, `\ / : ,` etc.)
     * with the delimiter and trims leading/trailing delimiters. Case is
     * preserved; lower-case at the call site if required.
     *
     * e.g. `keyed_str('phpvms/vms-acars')` => `phpvms-vms-acars`
     */
    function keyed_str(string $source, string $delimiter = '-'): string
    {
        $replaced = preg_replace('/[^\p{L}\p{N}]+/u', $delimiter, $source);

        return trim((string) $replaced, $delimiter);
    }
}

if (!function_exists('docs_link')) {
    /**
     * Return a link to the docs
     *
     * @param string $key Key from phpvms.config.docs
     */
    function docs_link(string $key): string
    {
        return config('phpvms.docs.root').config('phpvms.docs.'.$key);
    }
}

if (!function_exists('check_module')) {
    /**
     * Check if a module is installed and active
     */
    function check_module(string $module_name): bool
    {
        /** @var Addon|null $phpvms_module */
        $phpvms_module = Addon::where('name', $module_name)->first();

        return $phpvms_module !== null && $phpvms_module->enabled;
    }
}

if (!function_exists('module_path')) {
    /**
     * A path inside an add-on, by its name. Kept for 7.x add-ons.
     *
     * @deprecated fully removed in phpvms 8.1; use __DIR__ inside the add-on
     */
    function module_path(string $name, string $path = ''): string
    {
        return LegacyModules::path($name).($path === '' ? '' : '/'.ltrim($path, '/'));
    }
}

if (!function_exists('decode_days')) {
    /**
     * Decode days of flights for schedule display
     *
     * @param  int    $flight_days
     * @return string Monday, Tuesday, Friday, Sunday
     */
    function decode_days(int|string|null $flight_days): string
    {
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            if (($flight_days & 2 ** $i) !== 0) {
                $days[] = jddayofweek($i, 1);
            }
        }

        return implode(', ', $days);
    }
}

if (!function_exists('installed')) {
    /**
     * Determine whether the application has been installed.
     *
     * Uses the existence of the settings table as the installation indicator.
     * Returns false when the database is unreachable or not yet configured.
     */
    function installed(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (Throwable) {
            return false;
        }
    }
}

if (!function_exists('is_local_env')) {
    /**
     * True in `local` and `demo`: demo only adds seed data, so it runs like local.
     */
    function is_local_env(): bool
    {
        return app()->environment(['local', 'demo']);
    }
}

if (!function_exists('addon_path')) {
    /**
     * Get the path to the addon root, or to a path inside it.
     */
    function addon_path(string $path = ''): string
    {
        return join_paths(AddonRoots::root(), $path);
    }
}

if (!function_exists('paginate_limit')) {
    /**
     * Resolve a `?limit=` query value to a safe per-page integer.
     *
     * Falls back to `phpvms.pagination.limit` when no limit is provided
     * and clamps the result to `[1, phpvms.pagination.max]` so the API
     * cannot be coerced into oversized result sets.
     *
     * @param  int|null $requested Raw `?limit=` from the request (post integer cast)
     * @return int      Sanitized per-page value
     */
    function paginate_limit(?int $requested = null): int
    {
        $default = (int) config('phpvms.pagination.limit', 50);
        $max = (int) config('phpvms.pagination.max', 100);
        $value = $requested ?: $default;

        return min(max($value, 1), $max);
    }
}

/*
 * Theme kind helpers — read kind/framework/manifest from the active theme's
 * theme.json without touching the igaster/laravel-theme internals.
 *
 * The igaster Theme::loadSettings() already stores every non-reserved key
 * (i.e. every key that is NOT name/extends/views-path/asset-path) into
 * $theme->settings, so kind/framework/manifest are reachable via getSetting().
 *
 * All three helpers are per-request safe and Octane-safe: they read from the
 * Theme singleton that SetActiveTheme resets on every request.
 */
if (!function_exists('theme_setting')) {
    /**
     * Read a key from the active theme's theme.json metadata.
     *
     * @param string $key     Key name (e.g. 'kind', 'framework', 'manifest')
     * @param mixed  $default Value when key is absent or no theme is active
     */
    function theme_setting(string $key, mixed $default = null): mixed
    {
        if (Theme::get() === '') {
            return $default;
        }

        return Theme::current()->getSetting($key, $default);
    }
}

if (!function_exists('theme_kind')) {
    /**
     * Return the active theme's render kind ('blade' or 'spa').
     *
     * Defaults to 'blade' when the key is absent, preserving full backward
     * compatibility with existing themes that omit it.
     */
    function theme_kind(): string
    {
        return theme_setting('kind', 'blade');
    }
}

if (!function_exists('theme_uses_spa_data')) {
    /**
     * Whether the active Blade theme opted in (theme.json `"data": "spa"`) to
     * receive the SPA page props instead of the legacy Blade data.
     */
    function theme_uses_spa_data(): bool
    {
        return theme_setting('data') === 'spa';
    }
}

if (!function_exists('theme_option')) {
    /**
     * Read one of the active theme's options: the value an admin saved, cast to
     * its recorded type, else the default of the field the theme registered.
     */
    function theme_option(string $name): mixed
    {
        return app(ThemeFields::class)->get(Theme::get(), $name);
    }
}
