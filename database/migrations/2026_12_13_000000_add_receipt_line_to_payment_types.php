<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each payment type names the printed money receipt row it fills when paid
 * (null = "Others"). Adds the missing default types and puts the receipt
 * types first, in receipt order.
 */
return new class extends Migration
{
    /** slug => [name, receipt row]. Rows in print order. */
    private const TYPES = [
        'university-application-fee' => ['University Application Fee', '1'],
        'admission-processing-fee' => ['Admission Processing Fee', '2'],
        'documentation-fee' => ['Documentation Fee', '2'],
        'custodian-fee' => ['Custodian Fee', '3'],
        'visa-processing-fee' => ['Visa Processing Fee', '4'],
        'service-charge' => ['Service Charge', '5'],
        'tuition-course-program-fee' => ['Tuition / Course / Program Fee', '6'],
        'residentship-petition-based' => ['Residentship / Petition-based', '7'],
        'assessment-fee' => ['Assessment Fee', 'assessment'],
        'case-fee' => ['Case Fee', 'case_fee'],
        'settlement-fee' => ['Settlement Fee', 'settlement_fee'],
    ];

    public function up(): void
    {
        Schema::table('payment_types', function (Blueprint $table) {
            $table->string('receipt_line', 24)->nullable()->after('generate_on_file_open');
        });

        $now = now();
        foreach (self::TYPES as $slug => [$name, $line]) {
            if (DB::table('payment_types')->where('slug', $slug)->exists()) {
                DB::table('payment_types')->where('slug', $slug)->update(['receipt_line' => $line]);
            } else {
                DB::table('payment_types')->insert([
                    'name' => $name, 'slug' => $slug, 'receipt_line' => $line, 'is_active' => true,
                    'generate_on_file_open' => false, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $receiptSlugs = array_keys(self::TYPES);
        $rest = DB::table('payment_types')->whereNotIn('slug', $receiptSlugs)->orderBy('sort_order')->orderBy('name')->pluck('id');
        $order = DB::table('payment_types')->whereIn('slug', $receiptSlugs)->pluck('id', 'slug');

        $position = 0;
        foreach ($receiptSlugs as $slug) {
            DB::table('payment_types')->where('id', $order[$slug])->update(['sort_order' => ++$position * 10]);
        }
        foreach ($rest as $id) {
            DB::table('payment_types')->where('id', $id)->update(['sort_order' => ++$position * 10]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_types', fn (Blueprint $table) => $table->dropColumn('receipt_line'));
    }
};
