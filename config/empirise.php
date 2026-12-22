<?php

return [
    'whatsapp_number' => env('EMPIRISE_WHATSAPP_NUMBER', '6281234567890'),

    'rate_limits' => [
        'login' => [
            'attempts' => 5,
            'period_minutes' => 1,
        ],
        'password_reset' => [
            'attempts' => 3,
            'period_minutes' => 1,
        ],
        'register' => [
            'attempts' => 5,
            'period_minutes' => 1,
        ],
        'email_verification' => [
            'attempts' => 6,
            'period_minutes' => 1,
        ],
        'consultation' => [
            'attempts' => 5,
            'period_minutes' => 60,
        ],
        'consultation_replies' => [
            'attempts' => 20,
            'period_minutes' => 1,
        ],
        'payment_proof' => [
            'attempts' => 5,
            'period_minutes' => 60,
        ],
        'chatbot' => [
            'attempts' => 30,
            'period_minutes' => 60,
        ],
    ],

    'email_verification_otp' => [
        'expiry_minutes' => 10,
        'max_attempts' => 5,
        'resend_seconds' => 60,
    ],

    'proposal' => [
        'berlaku_hari' => 14,
        'shared_link_expiry_days' => 7,
        'reminders' => [
            'first_after_days' => 3,
            'max_count' => 2,
            'unopened_after_days' => 2,
        ],
        'limits' => [
            'pdf' => ['attempts' => 30, 'period_minutes' => 60],
            'resend' => ['attempts' => 1, 'period_minutes' => 60],
            'share' => ['attempts' => 10, 'period_minutes' => 1440],
            'response' => ['attempts' => 10, 'period_minutes' => 60],
        ],
        'cakupan_termasuk' => 'Transportasi sesuai itinerary; Konsumsi sesuai program; Fasilitator dan pendamping tim Empirise; Tiket dan kunjungan sesuai itinerary; Dokumentasi foto kegiatan; Asuransi perjalanan.',
        'cakupan_tidak' => 'Pengeluaran pribadi peserta; Biaya di luar program; Perubahan jadwal dari pihak peserta.',
        'syarat' => 'Harga berlaku selama masa berlaku proposal; Perubahan jumlah peserta dapat memengaruhi harga; Ketentuan pembatalan disepakati saat deal; Ketersediaan final dikonfirmasi tim Empirise.',
        'keselamatan' => 'Tim tersertifikasi P3K dan didukung SOP tanggap darurat resmi; Asuransi perjalanan aktif untuk seluruh rombongan; Pengecekan armada dan rute sebelum keberangkatan; Pusat bantuan darurat 24 jam selama kegiatan berlangsung.',
        'pengesahan' => 'Persetujuan resmi dilakukan klien melalui tombol Setuju di akun Empirise. Dokumen ini bukan faktur.',
    ],

    'portfolios' => [
        'rapat-kerja-nasional-instansi' => [
            'title' => 'Rapat Kerja Nasional Instansi',
            'location' => 'Bandung',
            'category' => 'Instansi',
            'year' => '2025',
            'cover' => 'images/portfolios/instansi-rapat-kerja-1.webp',
            'summary' => 'Koordinasi penuh rapat kerja nasional lintas unit selama tiga hari di Bandung, mulai dari tata ruang sidang, akomodasi, hingga sesi ramah tamah.',
            'gallery' => [
                ['image' => 'images/portfolios/instansi-rapat-kerja-1.webp', 'caption' => 'Dokumentasi 01 — Pembukaan rapat kerja nasional'],
                ['image' => 'images/portfolios/instansi-rapat-kerja-2.webp', 'caption' => 'Dokumentasi 02 — Pemaparan materi & diskusi panel'],
                ['image' => 'images/portfolios/instansi-rapat-kerja-3.webp', 'caption' => 'Dokumentasi 03 — Sesi koordinasi antar divisi'],
                ['image' => 'images/portfolios/instansi-rapat-kerja-4.webp', 'caption' => 'Dokumentasi 04 — Penyusunan rencana kerja tahunan'],
                ['image' => 'images/portfolios/instansi-rapat-kerja-5.webp', 'caption' => 'Dokumentasi 05 — Penutupan & foto bersama peserta'],
            ],
        ],
        'gathering-tahunan-400-karyawan' => [
            'title' => 'Gathering Tahunan 400 Karyawan',
            'location' => 'Yogyakarta',
            'category' => 'Korporat',
            'year' => '2024',
            'cover' => 'images/portfolios/korporat-gathering-tahunan-1.webp',
            'summary' => 'Pengelolaan gathering tahunan 400 karyawan di Yogyakarta dengan alur registrasi terstruktur, permainan interaktif, dan malam apresiasi.',
            'gallery' => [
                ['image' => 'images/portfolios/korporat-gathering-tahunan-1.webp', 'caption' => 'Dokumentasi 01 — Penyambutan peserta gathering'],
                ['image' => 'images/portfolios/korporat-gathering-tahunan-2.webp', 'caption' => 'Dokumentasi 02 — Sesi kebersamaan lintas tim'],
                ['image' => 'images/portfolios/korporat-gathering-tahunan-3.webp', 'caption' => 'Dokumentasi 03 — Games interaktif & hiburan panggung'],
                ['image' => 'images/portfolios/korporat-gathering-tahunan-4.webp', 'caption' => 'Dokumentasi 04 — Makan malam & apresiasi karyawan'],
                ['image' => 'images/portfolios/korporat-gathering-tahunan-5.webp', 'caption' => 'Dokumentasi 05 — Momen puncak gathering Yogyakarta'],
            ],
        ],
        'studi-lapangan-mahasiswa-arsitektur' => [
            'title' => 'Studi Lapangan Mahasiswa Arsitektur',
            'location' => 'Bali',
            'category' => 'Kampus',
            'year' => '2024',
            'cover' => 'images/portfolios/kampus-studi-arsitektur-1.webp',
            'summary' => 'Pendampingan perjalanan akademik mahasiswa arsitektur di Bali untuk observasi bangunan vernakular, tata kawasan budaya, dan diskusi lapangan.',
            'gallery' => [
                ['image' => 'images/portfolios/kampus-studi-arsitektur-1.webp', 'caption' => 'Dokumentasi 01 — Briefing rute studi lapangan'],
                ['image' => 'images/portfolios/kampus-studi-arsitektur-2.webp', 'caption' => 'Dokumentasi 02 — Observasi arsitektur lokal Bali'],
                ['image' => 'images/portfolios/kampus-studi-arsitektur-3.webp', 'caption' => 'Dokumentasi 03 — Diskusi lapangan bersama dosen'],
                ['image' => 'images/portfolios/kampus-studi-arsitektur-4.webp', 'caption' => 'Dokumentasi 04 — Eksplorasi kawasan budaya'],
                ['image' => 'images/portfolios/kampus-studi-arsitektur-5.webp', 'caption' => 'Dokumentasi 05 — Dokumentasi penutup rombongan'],
            ],
        ],
        'outbound-pegawai-dinas' => [
            'title' => 'Outbound Pegawai Dinas',
            'location' => 'Bogor',
            'category' => 'Instansi',
            'year' => '2023',
            'cover' => 'images/portfolios/instansi-outbound-pegawai-1.webp',
            'summary' => 'Program outbound sehari penuh untuk 200 pegawai dengan 12 fasilitator.',
            'gallery' => [
                ['image' => 'images/portfolios/instansi-outbound-pegawai-1.webp', 'caption' => 'Dokumentasi 01 — Briefing fasilitator'],
                ['image' => 'images/portfolios/instansi-outbound-pegawai-2.webp', 'caption' => 'Dokumentasi 02 — Ice breaking & pemanasan tim'],
                ['image' => 'images/portfolios/instansi-outbound-pegawai-3.webp', 'caption' => 'Dokumentasi 03 — Tantangan kolaborasi lapangan'],
                ['image' => 'images/portfolios/instansi-outbound-pegawai-4.webp', 'caption' => 'Dokumentasi 04 — Refleksi & penutupan kegiatan'],
            ],
        ],
        'team-building-startup-teknologi' => [
            'title' => 'Team Building Startup Teknologi',
            'location' => 'Labuan Bajo',
            'category' => 'Korporat',
            'year' => '2025',
            'cover' => 'images/portfolios/korporat-team-building-1.webp',
            'summary' => 'Retreat dan team building perusahaan teknologi di Labuan Bajo yang memadukan sesi strategi tim, dinamika kelompok, dan eksplorasi kepulauan.',
            'gallery' => [
                ['image' => 'images/portfolios/korporat-team-building-1.webp', 'caption' => 'Dokumentasi 01 — Kedatangan & orientasi peserta'],
                ['image' => 'images/portfolios/korporat-team-building-2.webp', 'caption' => 'Dokumentasi 02 — Sesi dinamika kelompok'],
                ['image' => 'images/portfolios/korporat-team-building-3.webp', 'caption' => 'Dokumentasi 03 — Aktivitas laut & eksplorasi pulau'],
                ['image' => 'images/portfolios/korporat-team-building-4.webp', 'caption' => 'Dokumentasi 04 — Sesi strategi & evaluasi tim'],
                ['image' => 'images/portfolios/korporat-team-building-5.webp', 'caption' => 'Dokumentasi 05 — Kebersamaan penutup di Labuan Bajo'],
            ],
        ],
    ],
];
