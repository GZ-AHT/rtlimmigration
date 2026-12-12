<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The universities page ended in a red "Are you an agent or institution?" band
 * right above the red footer call to action. Give that band the light style.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('slug', 'universities')->first();

        if (! $page) {
            return;
        }

        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['type'] ?? null) === 'cta' && ! isset($section['data']['style'])) {
                $section['data']['style'] = 'light';
            }

            return $section;
        })->all();

        $page->forceFill(['sections' => $sections])->save();
    }

    public function down(): void {}
};
