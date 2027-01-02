<?php

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Enums\PurchaseRefusal;
use App\Exceptions\PurchaseRefused;
use App\Features\Addons\AddonRegistry;
use App\Http\Data\DownloadListData;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\File;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\FileService;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Laracasts\Flash\Flash;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class DownloadController
 */
class DownloadController extends Controller
{
    public function __construct(
        private readonly FileService $fileSvc,
        private readonly PurchaseService $purchaseSvc
    ) {}

    /**
     * Models that can own files (the ones using FilesTrait). `ref_model_type`
     * is a stored class name, so never instantiate anything outside this list.
     *
     * @var list<class-string<Model>>
     */
    private const array FILE_OWNERS = [Aircraft::class, Airline::class, Airport::class, Subfleet::class];

    /**
     * Show all of the available files
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $airlines = Airline::where('active', 1)->count();
        $files = File::orderBy('ref_model_type', 'asc')->get();

        /**
         * Group all the files but compound the model with the ID,
         * since we can have multiple files for every `ref_model`
         */
        $grouped_files = $files->groupBy(fn (File $item, int $key): string => $item['ref_model_type'].'_'.$item['ref_model_id']);

        /**
         * The $group here looks like: App\Models\Airport_KAUS
         * Split it into the $class and $id, and then change the
         * name of the group to the object instance "name"
         */
        $regrouped_files = [];
        foreach ($grouped_files as $group => $files) {
            [$class, $id] = explode('_', $group);
            if (!\in_array($class, self::FILE_OWNERS, true)) {
                continue;
            }

            $obj = $class::find($id);

            // Check if the object is there first
            if (isset($obj)) {
                $category = explode('\\', $class);
                $category = end($category);
                $label = trans_choice('common.'.strtolower($category), 1);

                if ($category == 'Aircraft' && $airlines > 1) {
                    $group_name = $label.' > '.$obj->subfleet->airline->name.' '.$obj->icao.' '.$obj->registration;
                } elseif ($category == 'Aircraft') {
                    $group_name = $label.' > '.$obj->icao.' '.$obj->registration;
                } elseif ($category == 'Airport') {
                    $group_name = $label.' > '.$obj->icao.' : '.$obj->name.' ('.$obj->country.')';
                } elseif ($category == 'Subfleet' && $airlines > 1) {
                    $group_name = $label.' > '.$obj->airline->name.' '.$obj->name;
                } else {
                    $group_name = $label.' > '.$obj->name;
                }

                $regrouped_files[$group_name] = $files;
            }
        }

        // See if they inserted a link to the ACARS download
        if (app(AddonRegistry::class)->find('VMSAcars')) {
            $downloadUrl = DB::table('vmsacars_config')->where(['id' => 'download_url'])->first();
            if (!empty($downloadUrl) && !empty($downloadUrl->value)) {
                $regrouped_files['ACARS'] = collect([
                    new File(['id' => 'vmsacars', 'name' => __('downloads.acars_client'), 'disk' => null, 'path' => $downloadUrl->value]),
                ]);
            }
        }

        ksort($regrouped_files, SORT_STRING);

        return view('downloads.index', [
            'grouped_files' => $regrouped_files,
            'purchases'     => DownloadListData::for($user, collect($regrouped_files)->flatten(1)),
        ]);
    }

    /**
     * Download a specific file
     */
    public function show(string $id): RedirectResponse|StreamedResponse
    {
        // The route is outside the auth group, so repeat its verified-email rule for what is not public
        $unverified = config('phpvms.registration.email_verification', false)
            && Auth::check()
            && !Auth::user()->hasVerifiedEmail();

        // See if they're trying to download the ACARS client
        if ($id === 'vmsacars' && Auth::check()) {
            if ($unverified) {
                return redirect()->route('verification.notice');
            }

            if (app(AddonRegistry::class)->find('VMSAcars')) {
                $downloadUrl = DB::table('vmsacars_config')
                    ->where(['id' => 'download_url'])
                    ->first();

                if (!empty($downloadUrl) && !empty($downloadUrl->value)) {
                    return redirect()->to($downloadUrl->value);
                }
            }

            return redirect()->back();
        }

        /** @var ?File $file */
        $file = File::find($id);
        if (!$file) {
            Flash::error(__('downloads.file_missing'));

            return redirect()->back();
        }

        // A priced file is never public
        $private = !$file->public || $file->isPriced();
        $user = Auth::user();

        // Allowed to download? If not, direct to login
        if ($private && !$user instanceof User) {
            return redirect(config('phpvms.login_redirect'));
        }

        if ($private && $unverified) {
            return redirect()->route('verification.notice');
        }

        if ($file->isPriced() && !$this->purchaseSvc->owns($user, $file)) {
            Flash::error(__('downloads.not_owned'));

            return redirect()->route('frontend.downloads.index');
        }

        $file->download_count++;
        $file->save();

        if ($file->isPriced()) {
            return $this->fileSvc->deliver($file);
        }

        if (config('filesystems.disks.'.$file->disk.'.driver') === 'local') {
            $storage = Storage::disk($file->disk);

            return $storage->download($file->path, $file->filename);
        }

        // TODO: Config for streamed response?
        return redirect()->to($file->url);
    }

    /**
     * Buy a file from the pilot's balance
     */
    public function purchase(string $id, Request $request): RedirectResponse
    {
        $price = (int) $request->validate(['price' => ['required', 'integer', 'min:1']])['price'];

        /** @var User $user */
        $user = $request->user();

        $file = File::find($id);
        if (!$file) {
            Flash::error(__('downloads.file_missing'));

            return redirect()->back();
        }

        try {
            $this->purchaseSvc->buy($user, $file, $price);
            Flash::success(__('downloads.bought'));
        } catch (PurchaseRefused $purchaseRefused) {
            Flash::error(__(match ($purchaseRefused->reason) {
                PurchaseRefusal::Unavailable         => 'downloads.unavailable',
                PurchaseRefusal::PriceChanged        => 'downloads.price_changed',
                PurchaseRefusal::InsufficientBalance => 'downloads.too_expensive',
            }));
        }

        return redirect()->back();
    }
}
