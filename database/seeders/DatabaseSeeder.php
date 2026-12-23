<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\SecurityEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UtilityBill;
use App\Services\InvoiceService;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal: akun login + kamar sesuai KOS_ROOM_COUNT.
     * Data demo (penghuni, tagihan 6 bulan, CCTV) hanya jika KOS_SEED_DEMO=true.
     */
    public function run(): void
    {
        // firstOrCreate: menjalankan seeder lagi tidak boleh mereset password yang sudah diganti.
        // Akun bawaan wajib mengganti password saat login pertama.
        User::firstOrCreate(['email' => 'owner@smartkos.test'], [
            'name' => 'Pemilik Kos', 'role' => 'owner', 'is_active' => true, 'password' => 'password', 'must_change_password' => true,
        ]);
        User::firstOrCreate(['email' => 'admin@smartkos.test'], [
            'name' => 'Admin Kos', 'role' => 'admin', 'is_active' => true, 'password' => 'password', 'must_change_password' => true,
        ]);

        $count = (int) config('kos.room_count', 5);
        $prefix = config('kos.room_code_prefix', 'K-');
        for ($i = 1; $i <= $count; $i++) {
            Room::firstOrCreate(['code' => $prefix.str_pad($i, 2, '0', STR_PAD_LEFT)], [
                'name' => 'Kamar '.$i,
                'floor' => $i <= 3 ? 1 : 2,
                'size' => '3x4 m',
                'monthly_rent' => (int) config('kos.default_rent') + ($i > 3 ? 100000 : 0),
                'facilities' => 'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',
            ]);
        }

        if (config('kos.seed_demo')) {
            $this->seedDemo();
        }
    }

    protected function seedDemo(): void
    {
        if (Tenant::exists()) {
            return;
        }

        $owner = User::where('role', 'owner')->first();
        $rooms = Room::orderBy('code')->get();
        $start = now()->subMonthsNoOverflow(5)->startOfMonth();

        $people = [
            ['name' => 'Budi Santoso', 'phone' => '081234567801', 'occupation' => 'Mahasiswa', 'vehicle_plate' => 'B 1234 XYZ'],
            ['name' => 'Siti Rahmawati', 'phone' => '081234567802', 'occupation' => 'Karyawan Swasta'],
            ['name' => 'Andi Pratama', 'phone' => '081234567803', 'occupation' => 'Mahasiswa'],
            ['name' => 'Dewi Lestari', 'phone' => '081234567804', 'occupation' => 'Perawat'],
        ];

        // 4 dari 5 kamar terisi; kamar terakhir kosong
        foreach ($people as $i => $person) {
            $tenant = Tenant::create($person + [
                'nik' => '32010'.str_pad((string) ($i + 1), 11, '0', STR_PAD_LEFT),
                'address' => 'Kota Asal '.($i + 1),
                'emergency_contact_name' => 'Keluarga '.$person['name'],
                'emergency_contact_phone' => '08129999000'.$i,
            ]);
            $room = $rooms[$i] ?? null;
            if (! $room) {
                break;
            }
            Lease::create([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'start_date' => $i === 3 ? now()->subMonthsNoOverflow(2)->startOfMonth() : $start,
                'end_date' => $i === 0 ? now()->addDays(20) : null,
                'monthly_rent' => $room->monthly_rent,
                'deposit' => (int) config('kos.default_deposit'),
                'status' => 'active',
            ]);
        }

        // Listrik & air bangunan (1 meter untuk seluruh kos)
        $kwh = 12000;
        $m3 = 3400;
        foreach (CarbonPeriod::create($start->copy()->subMonth(), '1 month', now()->subMonth()->startOfMonth()) as $month) {
            $useKwh = random_int(420, 560);
            $useM3 = random_int(55, 80);
            UtilityBill::create([
                'type' => 'listrik', 'period' => $month->format('Y-m'),
                'meter_start' => $kwh, 'meter_end' => $kwh + $useKwh,
                'amount' => (int) round($useKwh * 1444.70 / 1000) * 1000, 'paid_at' => $month->copy()->addMonth()->day(5),
            ]);
            UtilityBill::create([
                'type' => 'air', 'period' => $month->format('Y-m'),
                'meter_start' => $m3, 'meter_end' => $m3 + $useM3,
                'amount' => $useM3 * 6500, 'paid_at' => $month->copy()->addMonth()->day(8),
            ]);
            $kwh += $useKwh;
            $m3 += $useM3;
        }

        // Tagihan & pembayaran
        $service = app(InvoiceService::class);
        foreach (CarbonPeriod::create($start, '1 month', now()->startOfMonth()) as $month) {
            $period = $month->format('Y-m');
            $service->generateForPeriod($period);
            $isCurrent = $period === now()->format('Y-m');

            foreach (Invoice::where('period', $period)->get() as $k => $invoice) {
                if ($isCurrent && $k % 2 === 1) {
                    continue; // sebagian belum bayar bulan ini
                }
                $paidAt = $month->copy()->day(random_int(2, 12));
                if ($paidAt->isFuture()) {
                    $paidAt = now();
                }
                $invoice->payments()->create([
                    'paid_at' => $paidAt, 'amount' => $invoice->total,
                    'method' => ['tunai', 'transfer', 'qris'][$k % 3], 'received_by' => $owner?->id,
                ]);
                $invoice->recalculate()->save();
            }

            // Pengeluaran operasional rutin
            Expense::create(['date' => $month->copy()->day(3), 'category' => 'internet', 'description' => 'Langganan WiFi bulanan', 'amount' => 350000, 'created_by' => $owner?->id]);
            Expense::create(['date' => $month->copy()->day(15), 'category' => 'kebersihan', 'description' => 'Upah kebersihan & sampah', 'amount' => 250000, 'created_by' => $owner?->id]);
        }
        Expense::create(['date' => now()->subMonthsNoOverflow(2)->day(20), 'category' => 'perawatan', 'description' => 'Ganti kran & perbaikan pompa air', 'amount' => 475000, 'room_id' => $rooms[1]->id ?? null, 'created_by' => $owner?->id]);
        Expense::create(['date' => now()->subMonthsNoOverflow(4)->day(11), 'category' => 'keamanan', 'description' => 'Pemasangan kamera CCTV tambahan', 'amount' => 900000, 'created_by' => $owner?->id]);

        // CCTV demo
        $front = Camera::create([
            'code' => 'pintu-depan', 'name' => 'Pintu Depan', 'location' => 'Gerbang utama',
            'stream_type' => 'hls', 'stream_url' => 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8',
            'is_active' => true, 'sort_order' => 1,
        ]);
        Camera::create([
            'code' => 'lorong-lantai-1', 'name' => 'Lorong Lantai 1', 'location' => 'Depan kamar K-01 s/d K-03',
            'stream_type' => 'snapshot', 'snapshot_url' => null, 'is_active' => true, 'sort_order' => 2,
        ]);
        Camera::create([
            'code' => 'parkiran', 'name' => 'Parkiran Motor', 'location' => 'Samping bangunan',
            'stream_type' => 'snapshot', 'snapshot_url' => null, 'is_active' => true, 'sort_order' => 3,
        ]);

        foreach ([['motion', 'Gerakan di gerbang', 30], ['person', 'Tamu tidak dikenal di gerbang', 180], ['offline', 'Kamera parkiran tidak merespons', 1440]] as [$type, $msg, $minutes]) {
            SecurityEvent::create([
                'camera_id' => $front->id, 'type' => $type, 'message' => $msg,
                'occurred_at' => now()->subMinutes($minutes), 'source' => 'webhook',
            ]);
        }
    }
}
