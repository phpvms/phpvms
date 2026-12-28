<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Path resolution and the draft/publish lifecycle for pages.
 */
class PageService extends Service
{
    /**
     * The root is claimable even though a route already answers it, because
     * `HomeController` explicitly asks this service first and only falls back to
     * the built-in home view when nothing has claimed it.
     */
    public const string ROOT_PATH = '/';

    /**
     * The route name of the page fallback in routes/web.php.
     */
    public const string PAGE_FALLBACK_ROUTE = 'frontend.pages.show.path';

    /**
     * The live page claiming a path, or null.
     *
     * Resolution happens per request and never registers routes from stored
     * data: `route:cache` snapshots routes at build time, and under Octane the
     * application boots once per worker, so a route added after boot would be
     * invisible until that worker recycled.
     */
    public function resolve(string $path): ?Page
    {
        return Page::query()
            ->live()
            ->byPath($path)
            ->first();
    }

    /**
     * Whether a page may claim this path.
     *
     * Two ways to fail: another page already holds it (published or draft; a
     * path is held by at most one page, and the database enforces it), or a
     * registered route already answers it. The second check runs the router's own matcher
     * rather than a hand-rolled comparison, so `page/{slug}` and `pilots/{id}`
     * are recognised as taken without listing them here.
     */
    public function pathIsAvailable(string $path, ?Page $ignoring = null): bool
    {
        $normalised = Page::normalisePath($path);

        $claimed = Page::query()
            ->byPath($normalised)
            ->when($ignoring instanceof Page, fn (Builder $q) => $q->whereKeyNot($ignoring->getKey()))
            ->exists();

        if ($claimed) {
            return false;
        }

        return !$this->pathIsReserved($normalised);
    }

    /**
     * Whether a registered route already answers this path.
     */
    public function pathIsReserved(string $path): bool
    {
        $normalised = Page::normalisePath($path);

        if ($normalised === self::ROOT_PATH) {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($normalised, 'GET'));
        } catch (NotFoundHttpException) {
            return false;
        } catch (MethodNotAllowedHttpException) {
            // Something answers this path, just not for GET. Still taken.
            return true;
        }

        // The page fallback is not a claim on anything. Any other route is,
        // including the API fallback, which owns everything under `/api`.
        if ($route->getName() !== self::PAGE_FALLBACK_ROUTE) {
            return true;
        }

        // Fallbacks are matched before the method check, so a path that only a
        // POST route answers lands here too. Visitors would get a 405 there.
        return $this->alternateMethodsFor(Request::create($normalised, 'GET')) !== [];
    }

    /**
     * HTTP methods a registered route accepts for this request's path.
     *
     * Exists because a catch-all fallback changes 405 into 404 for the whole
     * application. `RouteCollection::match()` consults fallback routes *before*
     * `checkForAlternateVerbs()`, so a GET against a POST-only route matches the
     * page fallback and never reaches the method check. Callers use this to
     * throw the 405 Laravel would have thrown on its own.
     *
     * @return list<string>
     */
    public function alternateMethodsFor(Request $request): array
    {
        $methods = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->isFallback) {
                continue;
            }

            // false === ignore the method validator, which is the whole point.
            if ($route->matches($request, false)) {
                $methods = [...$methods, ...$route->methods()];
            }
        }

        return array_values(array_unique($methods));
    }

    /**
     * Promote the draft to live content and record what was published.
     *
     * The revision is written from the promoted rows rather than from the
     * caller's in-memory draft so that the list an author reads is a list of
     * things that were live, and restoring one puts back exactly what visitors
     * saw. Publication is serialised on the Page row itself: the row is locked
     * and re-read inside the transaction, so two editors publishing the same
     * page cannot interleave into a half-written document.
     *
     * The published rows are replaced with copies of the draft rows, and the
     * same content is copied again as the new revision's rows. Every copy gets
     * a fresh id. Content that went live before revisions existed (a migrated
     * page) has no revision of its own, so the outgoing representation is
     * retained first; otherwise the first publish after upgrade would destroy
     * it.
     *
     * @throws ValidationException When another page holds the path or a route answers it.
     */
    public function publish(Page $page, ?User $by = null): Page
    {
        return DB::transaction(function () use ($page, $by): Page {
            /** @var Page $locked */
            $locked = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();

            $this->assertPathUnclaimed($locked);
            $this->retainOutgoingContent($locked);

            $draftRows = $locked->draftSections()->get();

            try {
                $locked->forceFill([
                    'body'         => $locked->draft_body,
                    'status'       => PageStatus::PUBLISHED,
                    'published_at' => now(),
                ])->save();
            } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
                throw $this->toPathValidationException($uniqueConstraintViolationException);
            }

            PageSection::query()
                ->where('page_id', $locked->id)
                ->where('stage', PageSection::STAGE_PUBLISHED)
                ->delete();

            PageSection::copyRows($draftRows, [
                'page_id'          => $locked->id,
                'page_revision_id' => null,
                'stage'            => PageSection::STAGE_PUBLISHED,
            ]);

            $revision = PageRevision::create([
                'page_id'      => $locked->id,
                'body'         => $locked->body,
                'published_at' => $locked->published_at,
                'published_by' => $by?->id,
            ]);

            PageSection::copyRows($draftRows, [
                'page_id'          => $locked->id,
                'page_revision_id' => $revision->id,
                'stage'            => PageSection::STAGE_REVISION,
            ]);

            $locked->unsetRelation('draftSections');
            $locked->unsetRelation('publishedSections');

            return $page->refresh();
        });
    }

    /**
     * Write the draft rows from the canonical section document the editor
     * submitted.
     *
     * A null document is an untouched legacy page: its draft body and rows stay
     * exactly as they are. A non-null document is authoritative, so an empty
     * list clears the draft rows and the legacy draft body (preview and publish
     * then render nothing instead of falling back to the old body).
     *
     * The document array's order is the row order. A row that already exists
     * keeps its id (the editor's instance id); a new row gets the id it carries
     * or a fresh UUID; a row no longer in the document is deleted. An id
     * already owned by another row (published, revision, another page) is
     * replaced so ids stay unique per row.
     *
     * @param array<int, mixed>|null $document
     */
    public function syncDraftSections(Page $page, ?array $document): void
    {
        DB::transaction(function () use ($page, $document): void {
            if ($document === null) {
                return;
            }

            if ($document === []) {
                if ($page->draft_body !== null) {
                    $page->forceFill(['draft_body' => null])->save();
                }

                PageSection::query()
                    ->where('page_id', $page->id)
                    ->where('stage', PageSection::STAGE_DRAFT)
                    ->delete();

                return;
            }

            $existing = PageSection::query()
                ->where('page_id', $page->id)
                ->where('stage', PageSection::STAGE_DRAFT)
                ->get()
                ->keyBy('id');

            $kept = [];

            foreach (array_values($document) as $sortOrder => $instance) {
                if (!is_array($instance)) {
                    continue;
                }

                $type = (string) ($instance['type'] ?? '');

                if ($type === '') {
                    continue;
                }

                $id = is_string($instance['id'] ?? null) && $instance['id'] !== ''
                    ? $instance['id']
                    : (string) Str::uuid();
                $enabled = (bool) ($instance['enabled'] ?? true);
                $options = is_array($instance['options'] ?? null) ? $instance['options'] : [];

                if ($existing->has($id)) {
                    /** @var PageSection $row */
                    $row = $existing->get($id);
                    $row->forceFill([
                        'type'       => $type,
                        'enabled'    => $enabled,
                        'sort_order' => $sortOrder,
                        'options'    => $options,
                    ])->save();

                    $kept[$id] = true;

                    continue;
                }

                if (PageSection::query()->whereKey($id)->exists()) {
                    $id = (string) Str::uuid();
                }

                PageSection::create([
                    'id'               => $id,
                    'page_id'          => $page->id,
                    'page_revision_id' => null,
                    'stage'            => PageSection::STAGE_DRAFT,
                    'type'             => $type,
                    'enabled'          => $enabled,
                    'sort_order'       => $sortOrder,
                    'options'          => $options,
                ]);

                $kept[$id] = true;
            }

            $removed = $existing->keys()->reject(fn (string $id): bool => isset($kept[$id]))->all();

            if ($removed !== []) {
                PageSection::query()
                    ->where('page_id', $page->id)
                    ->where('stage', PageSection::STAGE_DRAFT)
                    ->whereIn('id', $removed)
                    ->delete();
            }
        });

        $page->unsetRelation('draftSections');
    }

    /**
     * The last check before a page goes live on a path: another page may have
     * been saved onto it, or a route may have been registered over it, since the
     * author chose it. Uses the same route check as the form.
     *
     * @throws ValidationException
     */
    private function assertPathUnclaimed(Page $page): void
    {
        if (!filled($page->path)) {
            return;
        }

        if ($this->pathIsReserved($page->path)) {
            throw ValidationException::withMessages([
                'path' => __('filament.system_pages.path_taken_route'),
            ]);
        }

        $claimed = Page::query()
            ->byPath($page->path)
            ->whereKeyNot($page->getKey())
            ->exists();

        if ($claimed) {
            throw ValidationException::withMessages([
                'path' => __('filament.system_pages.path_claimed'),
            ]);
        }
    }

    /**
     * Whether a unique-constraint failure was on the path column, so callers
     * can turn it into the same validation error the up-front check gives.
     */
    public function isPathViolation(UniqueConstraintViolationException $exception): bool
    {
        return str_contains($exception->getMessage(), 'path');
    }

    /**
     * The validation error for losing a race to claim a path.
     *
     * @param string $key The error key; Livewire forms prefix their state with `data.`.
     */
    public function toPathValidationException(UniqueConstraintViolationException $exception, string $key = 'path'): ValidationException|UniqueConstraintViolationException
    {
        if (!$this->isPathViolation($exception)) {
            return $exception;
        }

        return ValidationException::withMessages([
            $key => __('filament.system_pages.path_claimed'),
        ]);
    }

    /**
     * Write the currently published representation as a revision unless the
     * latest revision already holds it. Section content is compared without
     * row ids (copies get new ids) and without option key order.
     */
    private function retainOutgoingContent(Page $page): void
    {
        if ($page->status !== PageStatus::PUBLISHED) {
            return;
        }

        $publishedRows = $page->publishedSections()->get();

        if (blank($page->body) && $publishedRows->isEmpty()) {
            return;
        }

        $latest = $page->revisions()->first();

        if ($latest instanceof PageRevision
            && $latest->body === $page->body
            && PageSection::sameContent($latest->sections()->get(), $publishedRows)) {
            return;
        }

        $revision = PageRevision::create([
            'page_id'      => $page->id,
            'body'         => $page->body,
            'published_at' => $page->published_at,
            'published_by' => null,
        ]);

        PageSection::copyRows($publishedRows, [
            'page_id'          => $page->id,
            'page_revision_id' => $revision->id,
            'stage'            => PageSection::STAGE_REVISION,
        ]);

        $page->unsetRelation('publishedSections');
    }

    /**
     * The first free name for a homepage draft, so an unrelated page that is
     * already called "Home" does not block creating one.
     */
    public function homepageDraftName(): string
    {
        $base = (string) __('filament.page_section_editor.homepage_name');
        $name = $base;
        $suffix = 2;

        while (Page::query()->where('name', $name)->orWhere('slug', Str::slug($name))->exists()) {
            $name = $base.' '.$suffix;
            $suffix++;
        }

        return $name;
    }

    /**
     * Start a public homepage draft that claims the root.
     *
     * The content is a starter Rich text paragraph and a News section, left as
     * a draft so the author can shape it before anything goes live. Nothing
     * else changes: the stock Home stays as the fallback while this page is a
     * draft, and no menu item is created.
     *
     * @throws ValidationException When another page already holds the root.
     */
    public function createHomepageDraft(): Page
    {
        if (!$this->pathIsAvailable(self::ROOT_PATH)) {
            throw ValidationException::withMessages([
                'path' => __('filament.page_section_editor.homepage_claimed'),
            ]);
        }

        $name = $this->homepageDraftName();

        try {
            $page = Page::create([
                'name'       => $name,
                'path'       => self::ROOT_PATH,
                'type'       => PageType::PAGE,
                'public'     => true,
                'enabled'    => true,
                'status'     => PageStatus::DRAFT,
                'body'       => null,
                'draft_body' => null,
            ]);
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw $this->toPathValidationException($uniqueConstraintViolationException);
        }

        $this->syncDraftSections($page, [
            [
                'id'      => (string) Str::uuid(),
                'type'    => 'core.rich-text',
                'enabled' => true,
                'options' => ['html' => '<p>'.__('filament.page_section_editor.homepage_welcome').'</p>'],
            ],
            [
                'id'      => (string) Str::uuid(),
                'type'    => 'core.news',
                'enabled' => true,
                'options' => ['heading' => null, 'count' => 3],
            ],
        ]);

        return $page->refresh();
    }

    /**
     * Take a page offline.
     *
     * The page keeps its path -- a path is held by at most one page, published or
     * not -- but stops answering it. The old
     * URL 404s rather than redirecting: there is no target to redirect to, and
     * 410 would assert a permanence the author has not asserted.
     */
    public function unpublish(Page $page): Page
    {
        $page->forceFill(['status' => PageStatus::DRAFT])->save();

        return $page->refresh();
    }

    /**
     * Copy a revision back onto the draft.
     *
     * Both representations are copied: a legacy revision restores a body and no
     * section rows, a section revision copies its rows over the draft rows
     * (with fresh row ids, as copies always get new ids). Either way the
     * publication stays exactly as it was -- restoring is how an author gets a
     * known-good version in front of them; making it live is a second, separate
     * decision.
     */
    public function restoreRevision(Page $page, PageRevision $revision): Page
    {
        return DB::transaction(function () use ($page, $revision): Page {
            $revisionRows = $revision->sections()->get();

            PageSection::query()
                ->where('page_id', $page->id)
                ->where('stage', PageSection::STAGE_DRAFT)
                ->delete();

            PageSection::copyRows($revisionRows, [
                'page_id'          => $page->id,
                'page_revision_id' => null,
                'stage'            => PageSection::STAGE_DRAFT,
            ]);

            $page->forceFill(['draft_body' => $revision->body])->save();

            return $page->refresh();
        });
    }
}
