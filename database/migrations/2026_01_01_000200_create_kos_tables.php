<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('floor')->default(1);
            $table->string('size', 30)->nullable();           // mis. "3x4 m"
            $table->unsignedBigInteger('monthly_rent');         // Rupiah
            $table->text('facilities')->nullable();
            $table->boolean('under_maintenance')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nik', 32)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('vehicle_plate', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('monthly_rent');
            $table->unsignedBigInteger('deposit')->default(0);
            $table->boolean('deposit_returned')->default(false);
            $table->string('status', 20)->default('active'); // active | ended
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'start_date']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('period', 7);                       // YYYY-MM
            $table->date('due_date');
            $table->unsignedBigInteger('rent_amount')->default(0);
            $table->unsignedBigInteger('utility_amount')->default(0);
            $table->unsignedBigInteger('late_fee')->default(0);
            $table->unsignedBigInteger('other_amount')->default(0);
            $table->string('other_description')->nullable();
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status', 20)->default('unpaid');   // unpaid | partial | paid | void
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['lease_id', 'period']);
            $table->index(['period', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->date('paid_at');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20)->default('tunai');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('paid_at');
        });

        // Tagihan listrik & air untuk SATU bangunan (bukan per kamar)
        Schema::create('utility_bills', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                        // listrik | air
            $table->string('period', 7);                       // YYYY-MM (periode pemakaian)
            $table->decimal('meter_start', 12, 2)->nullable();
            $table->decimal('meter_end', 12, 2)->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['type', 'period']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('category', 30);
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['date', 'category']);
        });

        Schema::create('cameras', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();              // dipakai webhook NVR
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('stream_type', 20)->default('snapshot'); // hls | mjpeg | snapshot | iframe
            $table->text('stream_url')->nullable();            // terenkripsi
            $table->text('snapshot_url')->nullable();          // terenkripsi
            $table->text('username')->nullable();              // terenkripsi
            $table->text('password')->nullable();              // terenkripsi
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_status', 20)->nullable();     // online | offline
            $table->timestamps();
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('message')->nullable();
            $table->timestamp('occurred_at');
            $table->string('snapshot_path')->nullable();
            $table->longText('payload')->nullable();   // JSON (longText agar kompatibel MariaDB 10.1)
            $table->string('source', 20)->default('webhook');  // webhook | system | manual
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['occurred_at', 'type']);
        });
    }

    public function down(): void
    {
        foreach (['security_events', 'cameras', 'expenses', 'utility_bills', 'payments', 'invoices', 'leases', 'tenants', 'rooms', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
