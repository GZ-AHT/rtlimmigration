<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Plain, friendly headings on the homepage. A heading is only replaced while it
 * still has the original wording, so anything edited in the CMS is kept.
 */
return new class extends Migration
{
    private const BANNER = [
        'eyebrow' => ['YOUR AMBITION. A WORLD OF POSSIBILITIES.', 'STUDY ABROAD AND VISA HELP'],
        'title' => ['Your future.', 'Study abroad.'],
    ];

    /** section type => field => [original wording, new wording] */
    private const HEADINGS = [
        'hero' => [...self::BANNER, 'title_accent' => ["Without\nborders.", "We help\nyou."]],
        'hero_cover' => [...self::BANNER, 'title_accent' => ['Without borders.', 'We help you.']],
        'video_player' => [
            'eyebrow' => ['', 'VIDEO'],
            'title' => ['', 'Watch our video'],
        ],
        'pathways' => [
            'eyebrow' => ['FIND YOUR DIRECTION', 'STUDY OPTIONS'],
            'title' => ['Big ambitions. The right pathway.', 'Choose what you want to study'],
        ],
        'video' => [
            'eyebrow' => ['PERSONAL GUIDANCE. WHEREVER YOU ARE.', 'ONLINE MEETING'],
            'title' => ["Big plans.\nLet’s talk,\nface to face.", "Talk to us\nonline"],
        ],
        'skill_search' => [
            'eyebrow' => ['SKILL MIGRATION', 'SKILL ASSESSMENT'],
            'title' => ["Where can your skills\ntake you?", "Check your skills\nfor migration"],
        ],
        'about' => [
            'eyebrow' => ['ABOUT RTL BANGLADESH', 'ABOUT US'],
            'title' => ["A big decision.\nA team by your side.", 'Who we are'],
        ],
        'testimonials' => [
            'eyebrow' => ['STUDENT STORIES', 'STUDENT REVIEWS'],
            'title' => ["Real journeys.\nLasting confidence.", 'What our students say'],
        ],
        'blog' => [
            'eyebrow' => ['INSIGHTS FOR YOUR NEXT STEP', 'BLOG'],
            'title' => ['A little knowledge. A world of possibility.', 'Helpful articles'],
        ],
        'faq' => [
            'eyebrow' => ['HERE TO HELP', 'FAQ'],
            'title' => ["Big questions.\nClear answers.", 'Common questions'],
        ],
        'partner' => [
            'eyebrow' => ['PARTNER WITH RTL BANGLADESH', 'BECOME A PARTNER'],
            'title' => ["Stronger partnerships.\nBrighter futures.", 'Work with us'],
        ],
    ];

    public function up(): void
    {
        $page = Page::query()->where('system_key', 'home')->first();

        if ($page === null) {
            return;
        }

        $sections = $page->sections;

        foreach ($sections as &$section) {
            foreach (self::HEADINGS[$section['type']] ?? [] as $field => [$old, $new]) {
                if (str_replace("\r\n", "\n", (string) ($section['data'][$field] ?? '')) === $old) {
                    $section['data'][$field] = $new;
                }
            }
        }
        unset($section);

        $page->forceFill(['sections' => $sections])->save();
    }

    public function down(): void {}
};
