<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('penawaran', function (Blueprint $table) {
            $table->foreignId('dikirim_oleh')->nullable()->after('dikirim_at')->constrained('users')->nullOnDelete();
            $table->foreignId('versi_induk_id')->nullable()->after('dikirim_oleh')
                ->constrained('penawaran', 'id_penawaran')->nullOnDelete();
            $table->date('berlaku_sampai')->nullable()->after('versi_induk_id');
        });

        Schema::table('email_log', function (Blueprint $table) {
            $table->foreignId('id_penawaran')->nullable()->after('id_konsultasi')
                ->constrained('penawaran', 'id_penawaran')->nullOnDelete();
            $table->string('referensi', 100)->nullable()->after('jenis');
            $table->unique(
                ['id_konsultasi', 'jenis', 'referensi', 'ke_email'],
                'email_log_proposal_idempotency_unique',
            );
        });

        Schema::table('balasan_konsultasi', function (Blueprint $table) {
            $table->boolean('is_system')->default(false)->after('pesan');
        });

        Schema::create('penawaran_tautan', function (Blueprint $table) {
            $table->id('id_tautan');
            $table->foreignId('id_penawaran')->constrained('penawaran', 'id_penawaran')->cascadeOnDelete();
            $table->foreignId('id_klien')->constrained('users')->cascadeOnDelete();
            $table->string('ke_email');
            $table->char('token_hash', 64)->unique();
            $table->timestamp('kedaluwarsa_at');
            $table->timestamp('dicabut_at')->nullable();
            $table->timestamps();
            $table->index(['id_penawaran', 'kedaluwarsa_at']);
        });

        Schema::create('penawaran_akses', function (Blueprint $table) {
            $table->id('id_akses');
            $table->foreignId('id_penawaran')->constrained('penawaran', 'id_penawaran')->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tautan_id')->nullable()->constrained('penawaran_tautan', 'id_tautan')->nullOnDelete();
            $table->char('ip_hash', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['id_penawaran', 'jenis']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penawaran_akses');
        Schema::dropIfExists('penawaran_tautan');

        Schema::table('balasan_konsultasi', function (Blueprint $table) {
            $table->dropColumn('is_system');
        });

        Schema::table('email_log', function (Blueprint $table) {
            $table->dropUnique('email_log_proposal_idempotency_unique');
            $table->dropConstrainedForeignId('id_penawaran');
            $table->dropColumn('referensi');
        });

        Schema::table('penawaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dikirim_oleh');
            $table->dropConstrainedForeignId('versi_induk_id');
            $table->dropColumn('berlaku_sampai');
        });
    }
};
