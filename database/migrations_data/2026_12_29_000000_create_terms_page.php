<?php

declare(strict_types=1);

use App\Enums\PageType;
use App\Features\Pages\Sections\RichTextSection;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Data migration: make the registration terms an editable page at /terms.
 *
 * Creates nothing when the path, name or slug is already taken, so a page the
 * airline wrote is never touched.
 */
return new class() extends Migration
{
    public function up(): void
    {
        $pages = app(PageService::class);
        $name = (string) __('toc.title');

        if (!$pages->pathIsAvailable('/terms')
            || Page::query()->where('name', $name)->orWhere('slug', Str::slug($name))->exists()) {
            return;
        }

        $page = Page::create([
            'name'    => $name,
            'path'    => '/terms',
            'type'    => PageType::PAGE,
            'public'  => true,
            'enabled' => true,
        ]);

        $pages->syncDraftSections($page, [[
            'type'    => RichTextSection::ID,
            'options' => ['html' => trim(view('terms.default')->render())],
        ]]);

        $pages->publish($page);
    }
};
