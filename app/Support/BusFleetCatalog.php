<?php

declare(strict_types=1);

namespace App\Support;

final class BusFleetCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'busKey' => 'hiace',
                'slug' => 'hiace-commuter',
                'category' => 'small',
                'name' => 'HiAce Commuter',
                'tagline' => 'Ringkas & Fleksibel',
                'image' => asset('images/bus/hiace-commuter.webp'),
                'alt' => 'Armada Toyota HiAce Commuter Empirise Jalan-Jalan berkapasitas 12 sampai 14 kursi',
                'seatLabel' => '12–14 Kursi',
                'startingPrice' => 'Rp 1.250.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 1.250.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 1.650.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 1.950.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '12–14 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Full AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => 'Head Unit'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio USB'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Bluetooth'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Port'],
                ],
                'includes' => [
                    'Unit HiAce Commuter terawat & bersih',
                    'Pengemudi profesional berpengalaman',
                    'BBM sesuai rute yang disepakati',
                    'Kabin ber-AC & reclining seat nyaman',
                ],
                'excludes' => [
                    'Biaya tol, parkir, dan retribusi wisata',
                    'Penginapan & uang makan pengemudi (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk destinasi & keperluan pribadi',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'hiace-commuter']),
            ],
            [
                'busKey' => 'elf',
                'slug' => 'elf-long',
                'category' => 'small',
                'name' => 'Elf Long',
                'tagline' => 'Rombongan Kecil',
                'image' => asset('images/bus/elf-long.webp'),
                'alt' => 'Armada Isuzu Elf Long Empirise Jalan-Jalan berkapasitas 17 sampai 19 kursi',
                'seatLabel' => '17–19 Kursi',
                'startingPrice' => 'Rp 1.450.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 1.450.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 1.850.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 2.250.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '17–19 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Full AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => 'LED TV'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio DVD'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Mic Kabel'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Port'],
                ],
                'includes' => [
                    'Unit Elf Long pariwisata terbaru & terawat',
                    'Pengemudi profesional berpengalaman',
                    'BBM sesuai rute yang disepakati',
                    'Fasilitas hiburan kabin (AC, TV, DVD, Charger)',
                ],
                'excludes' => [
                    'Biaya tol, parkir, dan retribusi wisata',
                    'Penginapan & uang makan pengemudi (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk destinasi & keperluan pribadi',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'elf-long']),
            ],
            [
                'busKey' => 'medium',
                'slug' => 'medium-bus',
                'category' => 'medium',
                'name' => 'Medium Bus',
                'tagline' => 'Lincah & Nyaman',
                'image' => asset('images/bus/medium-bus.webp'),
                'alt' => 'Armada Medium Bus Pariwisata Empirise Jalan-Jalan berkapasitas 29 sampai 35 kursi',
                'seatLabel' => '29–35 Kursi',
                'startingPrice' => 'Rp 1.850.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 1.850.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 2.450.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 2.950.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '29–35 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Full AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => 'LED TV'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio DVD'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Mic Set'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Port'],
                ],
                'includes' => [
                    'Unit Medium Bus pariwisata terbaru & terawat',
                    'Pengemudi profesional berpengalaman',
                    'BBM sesuai rute yang disepakati',
                    'Fasilitas hiburan kabin (AC, TV, DVD, Karaoke, Charger)',
                ],
                'excludes' => [
                    'Biaya tol, parkir, dan retribusi wisata',
                    'Penginapan & uang makan pengemudi (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk destinasi & keperluan pribadi',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'medium-bus']),
            ],
            [
                'busKey' => 'executive',
                'slug' => 'executive-bus',
                'category' => 'medium',
                'name' => 'Executive Bus',
                'tagline' => 'Kabin Lega VIP',
                'image' => asset('images/bus/executive-bus.webp'),
                'alt' => 'Armada Executive Bus VIP Empirise Jalan-Jalan berkapasitas 32 sampai 40 kursi',
                'seatLabel' => '32–40 Kursi',
                'startingPrice' => 'Rp 3.450.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 3.450.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 4.250.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 4.850.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '32–40 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Full AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => 'Smart TV'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio DVD'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Mic Wireless'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Tiap Kursi'],
                ],
                'includes' => [
                    'Unit Executive Bus VIP SHD dengan legroom lega',
                    'Pengemudi utama & co-driver profesional',
                    'BBM sesuai rute perjalanan yang disepakati',
                    'Hiburan kabin premium, bantal & selimut (opsional)',
                ],
                'excludes' => [
                    'Biaya tol, parkir, dan retribusi kawasan',
                    'Penginapan & uang makan kru (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk wisata & biaya penyeberangan',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'executive-bus']),
            ],
            [
                'busKey' => 'big',
                'slug' => 'big-bus',
                'category' => 'large',
                'name' => 'Big Bus',
                'tagline' => 'Kapasitas Besar',
                'image' => asset('images/bus/big-bus.webp'),
                'alt' => 'Armada Big Bus Pariwisata Empirise Jalan-Jalan berkapasitas 45 sampai 50 kursi',
                'seatLabel' => '45–50 Kursi',
                'startingPrice' => 'Rp 2.850.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 2.850.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 3.650.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 4.250.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '45–50 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Full AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => 'LED TV'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio DVD'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Mic Set'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Port'],
                ],
                'includes' => [
                    'Unit Big Bus SHD / Executive terbaru & bersih',
                    'Pengemudi utama & co-driver profesional',
                    'BBM sesuai rute perjalanan yang disepakati',
                    'Bagasi luas & hiburan kabin lengkap',
                ],
                'excludes' => [
                    'Biaya tol, parkir, dan retribusi kawasan',
                    'Penginapan & uang makan kru (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk wisata & biaya penyeberangan',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'big-bus']),
            ],
            [
                'busKey' => 'double_decker',
                'slug' => 'double-decker',
                'category' => 'large',
                'name' => 'Double Decker',
                'tagline' => 'Kapasitas Maksimal',
                'image' => asset('images/bus/double-decker.webp'),
                'alt' => 'Armada Double Decker Empirise Jalan-Jalan berkapasitas 50 sampai 64 kursi',
                'seatLabel' => '50–64 Kursi',
                'startingPrice' => 'Rp 4.850.000',
                'rates' => [
                    ['label' => 'Dalam Kota (12 Jam)', 'price' => 'Rp 4.850.000'],
                    ['label' => 'Luar Kota (PP / 1 Hari)', 'price' => 'Rp 5.950.000'],
                    ['label' => 'Overland / Multi-Hari', 'price' => 'Mulai Rp 6.750.000 / hari'],
                ],
                'amenities' => [
                    ['icon' => 'seats', 'label' => 'Kapasitas', 'value' => '50–64 Kursi'],
                    ['icon' => 'ac', 'label' => 'AC', 'value' => 'Dual Zone AC'],
                    ['icon' => 'tv', 'label' => 'TV', 'value' => '2× LED TV'],
                    ['icon' => 'dvd', 'label' => 'DVD', 'value' => 'Audio DVD'],
                    ['icon' => 'karaoke', 'label' => 'Karaoke', 'value' => 'Mic Wireless'],
                    ['icon' => 'charger', 'label' => 'Charger', 'value' => 'USB Tiap Kursi'],
                ],
                'includes' => [
                    'Unit Bus Double Decker (SDD) dua dek panoramic',
                    'Pengemudi utama & co-driver bersertifikat',
                    'BBM sesuai rute perjalanan yang disepakati',
                    'Bagasi ekstra luas & fasilitas hiburan dua dek',
                ],
                'excludes' => [
                    'Biaya tol, parkir khusus bus besar, & retribusi',
                    'Penginapan & uang makan kru (luar kota)',
                    'Tips kru (opsional / sukarela)',
                    'Tiket masuk wisata & biaya penyeberangan',
                ],
                'bookingUrl' => route('consultation.create', ['layanan' => 'Rental Armada', 'armada' => 'double-decker']),
            ],
        ];
    }

    /**
     * @return array<int, array{key: string, label: string}>
     */
    public static function capacityFilters(): array
    {
        return [
            ['key' => 'all', 'label' => 'Semua (6)'],
            ['key' => 'small', 'label' => 'Kecil · 12–19'],
            ['key' => 'medium', 'label' => 'Menengah · 29–40'],
            ['key' => 'large', 'label' => 'Besar · 45–64'],
        ];
    }
}
