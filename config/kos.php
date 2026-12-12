<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Smart Kos
|--------------------------------------------------------------------------
| Semua nilai bisa diatur lewat file .env. Sebagian nilai (nama kos, harga
| sewa default, tanggal jatuh tempo, denda, mode utilitas) juga bisa diubah
| pemilik lewat menu Pengaturan; nilai dari database akan menimpa nilai di
| file ini (lihat App\Support\KosSettings).
*/

return [

    // Identitas kos
    'name' => env('KOS_NAME', 'Smart Kos'),
    'address' => env('KOS_ADDRESS', 'Jl. Contoh No. 1'),
    'owner_name' => env('KOS_OWNER_NAME', 'Pemilik Kos'),
    'phone' => env('KOS_PHONE', '08xxxxxxxxxx'),

    // Kamar: jumlah kamar yang dibuat seeder & batas maksimum kamar
    'room_count' => (int) env('KOS_ROOM_COUNT', 5),
    'room_code_prefix' => env('KOS_ROOM_PREFIX', 'K-'),
    'max_rooms' => (int) env('KOS_MAX_ROOMS', env('KOS_ROOM_COUNT', 5)),

    // Isi data demo (penghuni, tagihan 6 bulan, CCTV) saat db:seed
    'seed_demo' => (bool) env('KOS_SEED_DEMO', true),

    // Keuangan (semua nominal dalam Rupiah, bilangan bulat)
    'currency' => env('KOS_CURRENCY', 'IDR'),
    'default_rent' => (int) env('KOS_DEFAULT_RENT', 800000),
    'default_deposit' => (int) env('KOS_DEFAULT_DEPOSIT', 500000),

    'billing' => [
        // Tanggal jatuh tempo setiap bulan (1-28)
        'due_day' => (int) env('KOS_DUE_DAY', 10),
        // Toleransi hari setelah jatuh tempo sebelum denda dikenakan
        'grace_days' => (int) env('KOS_GRACE_DAYS', 3),
        // Denda keterlambatan (nominal tetap per tagihan). 0 = tanpa denda
        'late_fee' => (int) env('KOS_LATE_FEE', 25000),
        // Prefix nomor tagihan
        'invoice_prefix' => env('KOS_INVOICE_PREFIX', 'INV'),
        // Generate tagihan otomatis via scheduler tanggal berapa
        'generate_on_day' => (int) env('KOS_GENERATE_DAY', 1),
    ],

    /*
    | Listrik & air SATU bangunan (tidak per kamar).
    | Mode alokasi:
    |  - included    : biaya ditanggung pemilik (sudah termasuk sewa), hanya
    |                  dicatat sebagai pengeluaran.
    |  - split_equal : total tagihan dibagi rata ke kamar yang terisi pada
    |                  periode tagihan, lalu ditambahkan ke invoice penghuni.
    | charge_lag_months: tagihan listrik/air periode N dibebankan ke invoice
    |                  periode N + lag (default 1 = bulan berikutnya, karena
    |                  tagihan PLN/PDAM baru keluar setelah bulan berjalan).
    */
    'utilities' => [
        'allocation' => env('KOS_UTILITY_ALLOCATION', 'included'),
        'charge_lag_months' => (int) env('KOS_UTILITY_LAG', 1),
        'types' => [
            'listrik' => ['label' => 'Listrik (PLN)', 'unit' => 'kWh'],
            'air' => ['label' => 'Air (PDAM/Sumur)', 'unit' => 'm³'],
        ],
    ],

    // Kategori pengeluaran operasional
    'expense_categories' => [
        'perawatan' => 'Perawatan & Perbaikan',
        'kebersihan' => 'Kebersihan',
        'internet' => 'Internet / WiFi',
        'keamanan' => 'Keamanan & CCTV',
        'pajak' => 'Pajak & Retribusi',
        'gaji' => 'Gaji / Upah',
        'perlengkapan' => 'Perlengkapan',
        'lainnya' => 'Lainnya',
    ],

    'payment_methods' => [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS / E-Wallet',
    ],

    /*
    | CCTV
    | Browser tidak bisa memutar RTSP secara langsung. Gunakan salah satu:
    |  - hls      : URL .m3u8 (mis. dari go2rtc / MediaMTX / NVR)
    |  - mjpeg    : URL stream MJPEG (tampil langsung di <img>)
    |  - snapshot : URL gambar JPEG, diambil server lewat proxy (kredensial aman)
    |  - iframe   : halaman web NVR / go2rtc
    */
    'cctv' => [
        'enabled' => (bool) env('CCTV_ENABLED', true),
        // Token untuk webhook POST /api/cctv/events (header X-Kos-Token)
        'webhook_token' => env('CCTV_WEBHOOK_TOKEN'),
        // Interval refresh snapshot di halaman monitor (detik)
        'snapshot_refresh' => (int) env('CCTV_SNAPSHOT_REFRESH', 5),
        // Timeout permintaan snapshot ke kamera (detik)
        'timeout' => (int) env('CCTV_TIMEOUT', 5),
        // Cek kamera offline via scheduler (kos:cctv-check)
        'health_check' => (bool) env('CCTV_HEALTH_CHECK', false),
        'event_types' => [
            'motion' => 'Gerakan terdeteksi',
            'person' => 'Orang terdeteksi',
            'intrusion' => 'Penyusupan / Area terlarang',
            'tamper' => 'Kamera dirusak / tertutup',
            'offline' => 'Kamera offline',
            'online' => 'Kamera kembali online',
            'manual' => 'Catatan manual',
        ],
    ],

    // Notifikasi Telegram (opsional) untuk kejadian keamanan & tunggakan
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        // Jenis kejadian CCTV yang dikirim ke Telegram
        'notify_events' => array_filter(explode(',', env('TELEGRAM_NOTIFY_EVENTS', 'person,intrusion,tamper,offline'))),
    ],
];
