<?php

use App\Support\Cms\WebsiteMenus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasOurPartners = DB::table('pages')->where('slug', 'our-partners')->exists();

        if (! $hasOurPartners) {
            DB::table('pages')
                ->where('system_key', 'universities')
                ->where('slug', 'universities')
                ->update(['slug' => 'our-partners']);
        }

        DB::table('menu_items')
            ->where('link_type', 'custom')
            ->where('url', '/universities')
            ->update(['url' => '/our-partners']);

        WebsiteMenus::forget();
    }

    public function down(): void
    {
        $hasUniversities = DB::table('pages')->where('slug', 'universities')->exists();

        if (! $hasUniversities) {
            DB::table('pages')
                ->where('system_key', 'universities')
                ->where('slug', 'our-partners')
                ->update(['slug' => 'universities']);
        }

        DB::table('menu_items')
            ->where('link_type', 'custom')
            ->where('url', '/our-partners')
            ->update(['url' => '/universities']);

        WebsiteMenus::forget();
    }
};
