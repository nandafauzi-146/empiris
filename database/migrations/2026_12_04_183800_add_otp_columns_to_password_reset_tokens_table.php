<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dateTime('expires_at')->nullable()->after('token');
            $table->dateTime('resend_available_at')->nullable()->after('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0)->after('resend_available_at');
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'resend_available_at', 'attempts']);
        });
    }
};
