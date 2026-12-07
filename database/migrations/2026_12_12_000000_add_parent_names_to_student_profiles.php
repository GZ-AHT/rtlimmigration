<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            // Printed on the invoice and money receipt ("Father's / Spouse Name", "Mother's Name").
            $table->string('father_name', 120)->nullable()->after('place_of_birth');
            $table->string('mother_name', 120)->nullable()->after('father_name');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['father_name', 'mother_name']);
        });
    }
};
