<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertemuan_konsultasi', function (Blueprint $table) {
            $table->id('id_pertemuan');
            $table->foreignId('id_konsultasi')->constrained('konsultasi', 'id_konsultasi')->cascadeOnDelete();
            $table->foreignId('id_admin')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_pertemuan');
            $table->string('tempat_atau_link', 190);
            $table->text('hasil_diskusi');
            $table->timestamps();

            $table->index(['id_konsultasi', 'tanggal_pertemuan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertemuan_konsultasi');
    }
};
