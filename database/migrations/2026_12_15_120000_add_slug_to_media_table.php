<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('slug', 200)->nullable()->unique()->after('original_name');
        });

        $used = [];

        DB::table('media')
            ->orderBy('id')
            ->select(['id', 'original_name', 'path'])
            ->chunkById(200, function ($rows) use (&$used): void {
                foreach ($rows as $row) {
                    $ext = strtolower(pathinfo((string) $row->path, PATHINFO_EXTENSION));

                    if ($ext === '') {
                        $ext = strtolower(pathinfo((string) $row->original_name, PATHINFO_EXTENSION));
                    }

                    $stem = pathinfo((string) $row->original_name, PATHINFO_FILENAME);
                    $base = Str::limit(Str::slug($stem) ?: 'file', 140, '');
                    $suffix = $ext !== '' ? '.'.$ext : '';
                    $candidate = $base.$suffix;
                    $counter = 2;

                    while (isset($used[strtolower($candidate)])) {
                        $candidate = $base.'-'.$counter.$suffix;
                        $counter++;
                    }

                    $used[strtolower($candidate)] = true;

                    DB::table('media')->where('id', $row->id)->update(['slug' => $candidate]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
