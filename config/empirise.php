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
        'chatbot' => [
            'attempts' => 30,
            'period_minutes' => 60,
        ],
    ],

    'proposal' => [
        'berlaku_hari' => 14,
        'cakupan_termasuk' => 'Transportasi sesuai itinerary; Konsumsi sesuai program; Fasilitator dan pendamping tim Empirise; Tiket dan kunjungan sesuai itinerary; Dokumentasi foto kegiatan; Asuransi perjalanan.',
        'cakupan_tidak' => 'Pengeluaran pribadi peserta; Biaya di luar program; Perubahan jadwal dari pihak peserta.',
        'syarat' => 'Harga berlaku selama masa berlaku proposal; Perubahan jumlah peserta dapat memengaruhi harga; Ketentuan pembatalan disepakati saat deal; Ketersediaan final dikonfirmasi tim Empirise.',
        'keselamatan' => 'Briefing keselamatan sebelum kegiatan; Kotak P3K dan petugas pendamping; Asuransi perjalanan untuk seluruh peserta.',
        'keselamatan_kondisional' => [
            'pantai' => [
                'kata_kunci' => ['pantai', 'laut', 'pulau', 'kapal', 'snorkeling', 'diving', 'bahari'],
                'teks' => 'Petugas khusus memantau kondisi ombak dan air laut, termasuk saat makan malam di pantai; Kegiatan disesuaikan dengan cuaca dan dapat dialihkan ke lokasi aman.',
            ],
            'gunung' => [
                'kata_kunci' => ['gunung', 'outbound', 'adventure', 'hiking', 'trekking', 'pegunungan', 'alam terbuka'],
                'teks' => 'Pemandu berpengalaman dan peralatan pengaman untuk outbound dan medan terbuka.',
            ],
            'kunjungan' => [
                'kata_kunci' => ['kunjungan', 'industri', 'kampus', 'instansi', 'studi lapangan', 'edukasi', 'pabrik'],
                'teks' => 'Kesediaan instansi tujuan dikonfirmasi lebih dulu; Alternatif lokasi disiapkan bila kunjungan tidak dapat diterima.',
            ],
        ],
        'pengesahan' => 'Persetujuan resmi dilakukan klien melalui tombol Setuju di akun Empirise. Dokumen ini bukan faktur.',
        'biaya_default' => [
            ['nama_item' => 'Transportasi', 'satuan' => 'paket', 'tipe_jumlah' => 'fixed', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Akomodasi (bila lebih dari 1 hari)', 'satuan' => 'orang-malam', 'tipe_jumlah' => 'peserta_x_hari_minus_1', 'jumlah_bawaan' => 0, 'harga_default' => 0],
            ['nama_item' => 'Konsumsi', 'satuan' => 'orang-hari', 'tipe_jumlah' => 'peserta_x_hari', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Fasilitator dan kegiatan', 'satuan' => 'paket', 'tipe_jumlah' => 'fixed', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Tiket dan kunjungan', 'satuan' => 'orang', 'tipe_jumlah' => 'peserta', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Dokumentasi', 'satuan' => 'paket', 'tipe_jumlah' => 'fixed', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Asuransi perjalanan', 'satuan' => 'orang', 'tipe_jumlah' => 'peserta', 'jumlah_bawaan' => 1, 'harga_default' => 0],
            ['nama_item' => 'Koordinasi tim lapangan', 'satuan' => 'paket', 'tipe_jumlah' => 'fixed', 'jumlah_bawaan' => 1, 'harga_default' => 0],
        ],
    ],
];
