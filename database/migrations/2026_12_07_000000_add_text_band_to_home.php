<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Adds the "Scrolling text band" to the existing homepage, once, right after
 * the immigration services section, so it can be edited in the Homepage
 * editor. A new install gets it from WebsiteContentSeeder instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('system_key', 'home')->first();

        if (! $page) {
            return;
        }

        $sections = json_decode((string) $page->sections, true);

        if (! is_array($sections) || in_array('text_band', array_column($sections, 'type'), true)) {
            return;
        }

        $band = [
            'id' => (string) Str::uuid(),
            'type' => 'text_band',
            'enabled' => true,
            'data' => [
                'rows' => [
                    ['words' => "Student visas\nWork permits\nVisitor visas\nSkilled migration", 'style' => 'alternate', 'direction' => 'right_to_left'],
                    ['words' => "Your journey\nOur expertise\nVisa made simple", 'style' => 'alternate_outline', 'direction' => 'left_to_right'],
                ],
                'speed' => 4,
            ],
            'settings' => ['background' => 'white', 'spacing' => 'default', 'anchor' => '', 'hide_on_mobile' => false],
        ];

        $at = array_search('pathways', array_column($sections, 'type'), true);
        array_splice($sections, $at === false ? count($sections) : $at + 1, 0, [$band]);

        DB::table('pages')->where('id', $page->id)->update([
            'sections' => json_encode(array_values($sections), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function down(): void
    {
        // The section is editable content; remove it in the Homepage editor.
    }
};
