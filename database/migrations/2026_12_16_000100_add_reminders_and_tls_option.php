<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Pengingat tagihan otomatis: kapan terakhir diingatkan & sudah berapa kali
            $table->timestamp('last_reminded_at')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
        });

        Schema::table('cameras', function (Blueprint $table) {
            // Izinkan sertifikat HTTPS tidak tepercaya (self-signed) khusus kamera di jaringan lokal
            $table->boolean('insecure_tls')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['last_reminded_at', 'reminder_count']));
        Schema::table('cameras', fn (Blueprint $table) => $table->dropColumn('insecure_tls'));
    }
};
