<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Controllers\Public\DestinationController;

class DestinationPackageCatalog
{
    private const COASTAL_SLUGS = [
        'bali',
        'lombok',
        'labuan-bajo',
        'karimunjawa',
        'banyuwangi',
    ];

    private const LEGACY_PACKAGES = [
        'jelajah-solo' => [
            'slug' => 'jelajah-solo',
            'title' => 'Jelajah Solo',
            'duration' => '3 Hari 2 Malam',
            'summary' => 'Kota batik, keraton, kuliner, dan suasana khas Solo.',
            'image' => 'images/packages/paket-budaya.webp',
            'city_slug' => 'solo',
            'city_name' => 'Solo',
        ],
        'pesona-dieng' => [
            'slug' => 'pesona-dieng',
            'title' => 'Pesona Dieng',
            'duration' => '3 Hari 2 Malam',
            'summary' => 'Udara pegunungan, telaga, dan lanskap alam dataran tinggi Dieng.',
            'image' => 'images/packages/paket-adventure.webp',
            'city_slug' => 'dieng',
            'city_name' => 'Dieng',
        ],
        'eksplorasi-bali' => [
            'slug' => 'eksplorasi-bali',
            'title' => 'Eksplorasi Bali',
            'duration' => '4 Hari 3 Malam',
            'summary' => 'Pengalaman budaya, pesisir, dan keindahan alam Bali.',
            'image' => 'images/packages/paket-snorkeling.webp',
            'city_slug' => 'bali',
            'city_name' => 'Bali',
        ],
    ];

    /**
     * Build the 6 regular grid packages for a destination city.
     *
     * @param  array{name: string, slug: string, image: string, region?: string, category?: string}  $destination
     * @return array<int, array{slug: string, title: string, duration: string, summary: string, image: string, city_slug: string, city_name: string}>
     */
    public static function regularForCity(array $destination): array
    {
        $slug = $destination['slug'];
        $name = $destination['name'];
        $oneDayCandidate = 'images/packages/paket-one-day-'.$slug.'.webp';
        $oneDayImage = is_file(public_path($oneDayCandidate))
            ? $oneDayCandidate
            : $destination['image'];

        $isCoastal = in_array($slug, self::COASTAL_SLUGS, true);

        $templates = $isCoastal
            ? [
                ['one-day-trip', 'One Day Trip '.$name, '1 Hari Penuh', 'Eksplorasi rute unggulan '.$name.' dalam satu hari yang efisien untuk rombongan.', $oneDayImage],
                ['snorkeling-pesisir', 'Snorkeling & Jelajah Pesisir '.$name, '3 Hari 2 Malam', 'Nikmati perairan jernih, island hopping, dan aktivitas laut terbaik di '.$name.'.', 'images/packages/paket-snorkeling.webp'],
                ['adventure-alam', 'Adventure & Alam '.$name, '3 Hari 2 Malam', 'Petualangan lanskap alam terbuka dan spot panorama ikonik di '.$name.'.', 'images/packages/paket-adventure.webp'],
                ['honeymoon-escape', 'Private Escape '.$name, '4 Hari 3 Malam', 'Perjalanan privat dengan akomodasi pilihan dan ritme santai di '.$name.'.', 'images/packages/paket-honeymoon.webp'],
                ['outbound-team', 'Outbound & Team Building '.$name, '2 Hari 1 Malam', 'Program kebersamaan tim perusahaan maupun instansi dengan fasilitator berpengalaman.', 'images/packages/paket-outbound.webp'],
                ['kuliner-lokal', 'Eksplorasi Kuliner '.$name, '2 Hari 1 Malam', 'Jelajahi cita rasa autentik dan destinasi favorit bersama tim di '.$name.'.', 'images/packages/paket-kuliner.webp'],
            ]
            : [
                ['one-day-trip', 'One Day Trip '.$name, '1 Hari Penuh', 'Eksplorasi landmark utama dan sudut ikonik '.$name.' dalam satu hari penuh.', $oneDayImage],
                ['wisata-budaya', 'Wisata Budaya & Heritage '.$name, '3 Hari 2 Malam', 'Menelusuri sejarah, kawasan heritage, dan tradisi khas di '.$name.'.', 'images/packages/paket-budaya.webp'],
                ['kuliner-lokal', 'Eksplorasi Kuliner '.$name, '2 Hari 1 Malam', 'Perjalanan santai menikmati ragam sajian otentik dan pusat kuliner '.$name.'.', 'images/packages/paket-kuliner.webp'],
                ['adventure-alam', 'Adventure & Alam '.$name, '3 Hari 2 Malam', 'Aktivitas alam terbuka dan rute petualangan menyegarkan di sekitar '.$name.'.', 'images/packages/paket-adventure.webp'],
                ['outbound-team', 'Outbound & Team Building '.$name, '2 Hari 1 Malam', 'Program penguatan kekompakan tim untuk perusahaan, kampus, dan instansi.', 'images/packages/paket-outbound.webp'],
                ['study-tour', 'Study Tour & Edukasi '.$name, '3 Hari 2 Malam', 'Kunjungan edukatif, industri, dan wisata terstruktur untuk sekolah maupun kampus.', 'images/packages/paket-study-tour.webp'],
            ];

        return array_map(
            static fn (array $item): array => [
                'slug' => $slug.'-'.$item[0],
                'title' => $item[1],
                'duration' => $item[2],
                'summary' => $item[3],
                'image' => $item[4],
                'city_slug' => $slug,
                'city_name' => $name,
            ],
            $templates,
        );
    }

    /**
     * Build the standalone Custom Tour package card for a destination city.
     *
     * @param  array{name: string, slug: string, image?: string}  $destination
     * @return array{slug: string, title: string, duration: string, summary: string, image: string, city_slug: string, city_name: string}
     */
    public static function customForCity(array $destination): array
    {
        return [
            'slug' => $destination['slug'].'-custom-tour',
            'title' => 'Custom Tour',
            'duration' => 'Durasi Fleksibel',
            'summary' => 'Rancang perjalanan sesuai keinginan: tujuan, durasi, dan fasilitas.',
            'image' => 'images/packages/custom-tour.webp',
            'city_slug' => $destination['slug'],
            'city_name' => $destination['name'],
        ];
    }

    /**
     * Build all 7 curated tour packages tailored to a destination city.
     *
     * @param  array{name: string, slug: string, image: string, region?: string, category?: string}  $destination
     * @return array<int, array{slug: string, title: string, duration: string, summary: string, image: string, city_slug: string, city_name: string}>
     */
    public static function forCity(array $destination): array
    {
        return [
            ...self::regularForCity($destination),
            self::customForCity($destination),
        ];
    }

    /**
     * Resolve any city-scoped or legacy package slug.
     *
     * @return array{slug: string, title: string, duration: string, summary: string, image: string, city_slug: string|null, city_name: string|null}|null
     */
    public static function findBySlug(string $packageSlug): ?array
    {
        if (isset(self::LEGACY_PACKAGES[$packageSlug])) {
            return self::LEGACY_PACKAGES[$packageSlug];
        }

        foreach (DestinationController::defaultCitySummaries() as $city) {
            if (! str_starts_with($packageSlug, $city['slug'].'-')) {
                continue;
            }

            foreach (self::forCity($city) as $package) {
                if ($package['slug'] === $packageSlug) {
                    return $package;
                }
            }
        }

        return null;
    }
}
