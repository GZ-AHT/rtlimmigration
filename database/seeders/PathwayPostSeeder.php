<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Media;
use App\Models\PathwayPost;
use Illuminate\Database\Seeder;

/**
 * Starter articles for the Pathways page, so each finder tab has something to
 * show. The wording is deliberately general (no fees, points or processing
 * times); edit it in Admin → Website CMS. Running it again adds the missing
 * articles and gives a photo to any that have none; other edits are kept.
 *
 * The photos are the ones WebsiteContentSeeder put in the media library. An
 * article whose photo is not there is left without one.
 *
 *   php artisan db:seed --class=PathwayPostSeeder
 */
class PathwayPostSeeder extends Seeder
{
    /** Article slug => the photo's name in the media library. */
    private const PHOTOS = [
        'how-the-student-visa-process-works' => 'figma-about-team.jpg',
        'study-a-bachelors-degree-in-canada' => 'figma-pathway-bachelors.jpg',
        'study-a-masters-degree-in-australia' => 'figma-pathway-masters.jpg',
        'study-in-the-united-kingdom' => 'figma-hero-campus.png',
        'schooling-visas-for-children' => 'figma-about-hero.jpg',
        'school-study-in-new-zealand' => 'figma-hero-campus.png',
        'planning-a-visitor-visa' => 'figma-video-adviser.jpg',
        'visiting-family-in-canada' => 'figma-about-team.jpg',
        'getting-started-with-skilled-migration' => 'figma-pathway-diploma.jpg',
        'skilled-migration-to-australia' => 'figma-video-adviser.jpg',
    ];

    public function run(): void
    {
        $countries = Country::query()->pluck('id', 'iso2');

        // [slug, title, category, country, level, featured, summary]
        $articles = [
            ['how-the-student-visa-process-works', 'How the student visa process works', 'student-visa', null, null, true, 'From choosing a course to lodging your application: the steps most study destinations have in common.'],
            ['study-a-bachelors-degree-in-canada', 'Study a bachelor’s degree in Canada', 'student-visa', 'CA', 'bachelor', false, 'What to prepare for undergraduate study in Canada, from the offer letter to your study permit.'],
            ['study-a-masters-degree-in-australia', 'Study a master’s degree in Australia', 'student-visa', 'AU', 'master', false, 'Entry requirements, documents and planning for postgraduate study in Australia.'],
            ['study-in-the-united-kingdom', 'Study in the United Kingdom', 'student-visa', 'GB', null, false, 'Choosing a university, proving your funds and preparing for the visa interview.'],
            ['schooling-visas-for-children', 'Schooling visas for children', 'schooling-visa', null, null, true, 'What parents should plan for when a child goes to school abroad, including guardianship and accommodation.'],
            ['school-study-in-new-zealand', 'School study in New Zealand', 'schooling-visa', 'NZ', null, false, 'How to apply for a school place and the visa that goes with it.'],
            ['planning-a-visitor-visa', 'Planning a visitor visa', 'visitor-visa', null, null, true, 'Showing your purpose of travel, funds and ties to home in a clear application.'],
            ['visiting-family-in-canada', 'Visiting family in Canada', 'visitor-visa', 'CA', null, false, 'Invitation letters, supporting documents and common reasons an application is delayed.'],
            ['getting-started-with-skilled-migration', 'Getting started with skilled migration', 'skilled-migration', null, null, true, 'Occupation lists, skills assessment and language tests: what to check before you apply.'],
            ['skilled-migration-to-australia', 'Skilled migration to Australia', 'skilled-migration', 'AU', null, false, 'How a points-based pathway works and where a skills assessment fits in.'],
        ];

        foreach ($articles as $i => [$slug, $title, $category, $iso2, $level, $featured, $summary]) {
            $post = PathwayPost::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'category' => $category,
                'country_id' => $iso2 ? $countries->get($iso2) : null,
                'level' => $level,
                'summary' => $summary,
                'content' => $this->body($summary),
                'is_active' => true,
                'is_featured' => $featured,
                'sort_order' => ($i + 1) * 10,
            ]);

            if ($post->image_id === null) {
                $post->update(['image_id' => Media::query()->where('original_name', self::PHOTOS[$slug])->value('id')]);
            }
        }
    }

    private function body(string $summary): string
    {
        return '<p>'.e($summary).'</p>'
            .'<h2>Who it suits</h2><p>Each person’s circumstances are different. An adviser can check whether this route fits yours.</p>'
            .'<h2>How to start</h2><ol><li>Book a consultation and share your goals.</li><li>Collect your identity, education and financial documents.</li><li>Confirm the current official requirements before you apply.</li></ol>'
            .'<p>Visa rules change. This article is general information, not advice on your own case.</p>';
    }
}
