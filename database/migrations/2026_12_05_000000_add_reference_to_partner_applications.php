<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Two references (name and email) on the website partner application (REQ §16). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->string('reference', 160)->nullable()->after('message');
            $table->string('reference_email')->nullable()->after('reference');
            $table->string('reference_2', 160)->nullable()->after('reference_email');
            $table->string('reference_2_email')->nullable()->after('reference_2');
        });
    }

    public function down(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->dropColumn(['reference', 'reference_email', 'reference_2', 'reference_2_email']);
        });
    }
};
