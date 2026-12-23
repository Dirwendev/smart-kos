<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 100)->nullable();       // disalin agar tetap terbaca setelah akun dihapus
            $table->string('action', 20);                        // created | updated | deleted | backup
            $table->string('subject_type', 40);                  // Pembayaran, Tagihan, ...
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description');
            $table->longText('changes')->nullable();             // JSON { kolom: [lama, baru] } (longText agar kompatibel MariaDB 10.1)
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
            $table->index(['subject_type', 'subject_id']);
        });

        // Akun yang dibuat sebelum ada fitur verifikasi email dianggap sudah terverifikasi
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
