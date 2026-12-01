<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Emails being written in the dashboard, and the Bcc of drafts copied from webmail. */
    public function up(): void
    {
        Schema::create('email_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('data'); // the compose form as typed
            $table->json('attachments')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::table('mailbox_messages', function (Blueprint $table) {
            $table->json('bcc')->nullable()->after('cc');
        });
    }

    public function down(): void
    {
        Schema::table('mailbox_messages', fn (Blueprint $table) => $table->dropColumn('bcc'));
        Schema::dropIfExists('email_drafts');
    }
};
