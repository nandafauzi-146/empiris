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
];
