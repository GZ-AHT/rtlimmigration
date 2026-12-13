<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Every tab of the homepage finder now searches the Pathways page. Clear the
 * links the tabs were seeded with; a link someone chose since is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('system_key', 'home')->first();

        if ($page === null) {
            return;
        }

        $seeded = ['/schooling-visa', '/visitor-visa', '/skilled-migration'];

        $sections = collect($page->sections)->map(function (array $section) use ($seeded): array {
            foreach ($section['data']['finder_tabs'] ?? [] as $i => $tab) {
                if (in_array($tab['url'] ?? '', $seeded, true)) {
                    $section['data']['finder_tabs'][$i]['url'] = '';
                }
            }

            return $section;
        })->all();

        $page->forceFill(['sections' => $sections])->save();
    }

    public function down(): void {}
};
