<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // A signature picture printed on money receipts: the student's, and Accounts' for the one who confirms.
            $table->string('signature_path')->nullable()->after('remember_token');
            $table->boolean('signature_enabled')->default(false)->after('signature_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['signature_path', 'signature_enabled']);
        });
    }
};
