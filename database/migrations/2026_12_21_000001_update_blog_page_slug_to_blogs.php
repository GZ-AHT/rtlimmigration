<?php

use App\Support\Cms\WebsiteMenus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasBlogs = DB::table('pages')->where('slug', 'blogs')->exists();

        if (! $hasBlogs) {
            DB::table('pages')
                ->where('system_key', 'blog')
                ->where('slug', 'blog')
                ->update(['slug' => 'blogs']);
        }

        DB::table('menu_items')
            ->where('link_type', 'custom')
            ->where('url', '/blog')
            ->update(['url' => '/blogs']);

        WebsiteMenus::forget();
    }

    public function down(): void
    {
        $hasBlog = DB::table('pages')->where('slug', 'blog')->exists();

        if (! $hasBlog) {
            DB::table('pages')
                ->where('system_key', 'blog')
                ->where('slug', 'blogs')
                ->update(['slug' => 'blog']);
        }

        DB::table('menu_items')
            ->where('link_type', 'custom')
            ->where('url', '/blogs')
            ->update(['url' => '/blog']);

        WebsiteMenus::forget();
    }
};
