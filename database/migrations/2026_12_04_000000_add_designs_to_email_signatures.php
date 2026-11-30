<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Signatures can now be formatted: "body" holds plain text (as before) or
 * the finished HTML, and "design" keeps a template's fields for editing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_signatures', function (Blueprint $table) {
            $table->string('format', 10)->default('text')->after('body');
            $table->json('design')->nullable()->after('format');
        });
    }

    public function down(): void
    {
        Schema::table('email_signatures', function (Blueprint $table) {
            $table->dropColumn(['format', 'design']);
        });
    }
};
