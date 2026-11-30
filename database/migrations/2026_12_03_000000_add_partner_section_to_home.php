<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adds the "Partner invitation" section to the end of the existing homepage,
 * once, so it can be edited in the Homepage editor. A new install gets it
 * from WebsiteContentSeeder instead (there is no homepage yet at this point).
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

        if (! is_array($sections) || in_array('partner', array_column($sections, 'type'), true)) {
            return;
        }

        $sections[] = [
            'id' => (string) Str::uuid(),
            'type' => 'partner',
            'enabled' => true,
            'data' => [
                'eyebrow' => 'PARTNER WITH RTL BANGLADESH',
                'title' => "Stronger partnerships.\nBrighter futures.",
                'description' => 'Join our network of education and referral partners.',
                'image' => $this->photo(),
                'benefits' => [
                    ['text' => 'Work with an experienced team'],
                    ['text' => 'Support every next step'],
                    ['text' => 'Grow through collaboration'],
                ],
                'button' => ['label' => 'Become a partner', 'url' => '/become-a-partner'],
            ],
            'settings' => ['background' => 'surface', 'spacing' => 'default', 'anchor' => '', 'hide_on_mobile' => false],
        ];

        DB::table('pages')->where('id', $page->id)->update([
            'sections' => json_encode(array_values($sections), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function down(): void
    {
        // The section is editable content; remove it in the Homepage editor.
    }

    /** The starting photo in the media library, copied there if it is missing. */
    private function photo(): ?int
    {
        $name = 'figma-about-hero.jpg';
        $existing = DB::table('media')->where('original_name', $name)->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $source = public_path('images/site/about-hero.jpg');

        if (! File::exists($source)) {
            return null;
        }

        $path = 'media/site/'.Str::random(32).'.jpg';
        Storage::disk('public')->put($path, File::get($source));
        $size = @getimagesize($source) ?: [null, null];

        return (int) DB::table('media')->insertGetId([
            'disk' => 'public',
            'path' => $path,
            'original_name' => $name,
            'mime_type' => 'image/jpeg',
            'size' => File::size($source),
            'width' => $size[0],
            'height' => $size[1],
            'alt' => 'Students studying, advising and graduating abroad',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
