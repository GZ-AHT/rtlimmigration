<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Universities on the left of the homepage figures. The universities come from
 * the section's own list, or from University Management while that is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('system_key', 'home')->first();

        if ($page === null) {
            return;
        }

        $sections = $page->sections;

        foreach ($sections as &$section) {
            if ($section['type'] === 'stats' && ! array_key_exists('uni_title', $section['data'])) {
                $section['data'] += [
                    'uni_eyebrow' => 'UNIVERSITIES',
                    'uni_title' => 'Find your university',
                    'uni_description' => 'Tell us your goals. We help you choose the right university.',
                    'universities' => [],
                ];
            }
        }
        unset($section);

        $page->forceFill(['sections' => $sections])->save();
    }

    public function down(): void {}
};
