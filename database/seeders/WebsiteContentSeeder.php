<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdminContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class WebsiteContentSeeder extends Seeder
{
    /**
     * Seed the content currently displayed on the public homepage.
     */
    public function run(): void
    {
        $this->seedContent('destinasi', [
            ['Yogyakarta', 'yogyakarta', 'Kota budaya dengan candi, keraton, kuliner, dan pusat kerajinan yang ramah untuk rombongan besar.', ['wilayah' => 'Jawa Tengah & DIY', 'kategori' => 'Budaya', 'kata_kunci' => 'budaya, candi, keraton, kuliner, heritage, rombongan', 'image' => 'images/figma/yogyakarta.png']],
            ['Solo', 'solo', 'Kota batik dan keraton dengan kuliner khas, pasar tradisional, dan suasana yang tenang.', ['wilayah' => 'Jawa Tengah & DIY', 'kategori' => 'Budaya', 'kata_kunci' => 'batik, keraton, budaya, kuliner, heritage', 'image' => 'images/figma/solo.png']],
            ['Semarang', 'semarang', 'Jelajahi kota tua, kekayaan kuliner, dan bangunan bersejarah di Semarang.', ['wilayah' => 'Jawa Tengah & DIY', 'kategori' => 'Budaya', 'kata_kunci' => 'kota tua, sejarah, kuliner, budaya', 'image' => 'images/figma/semarang.png']],
            ['Dieng', 'dieng', 'Nikmati udara pegunungan, telaga, dan lanskap alam dataran tinggi Dieng.', ['wilayah' => 'Jawa Tengah & DIY', 'kategori' => 'Alam', 'kata_kunci' => 'pegunungan, telaga, dataran tinggi, alam, sejuk', 'image' => 'images/figma/dieng.png']],
            ['Malang', 'malang', 'Temukan suasana sejuk, wisata alam, dan ragam kuliner khas Malang.', ['wilayah' => 'Jawa Timur', 'kategori' => 'Alam', 'kata_kunci' => 'sejuk, wisata alam, kuliner, edukasi, sekolah', 'image' => 'images/figma/malang.png']],
            ['Bali', 'bali', 'Rancang perjalanan untuk menikmati alam, budaya, dan pesisir Bali.', ['wilayah' => 'Bali', 'kategori' => 'Alam', 'kata_kunci' => 'alam, budaya, pantai, pesisir, studi lapangan', 'image' => 'images/figma/bali.png']],
            ['Lombok', 'lombok', 'Jelajahi pantai, pulau-pulau kecil, dan pemandangan Lombok.', ['wilayah' => 'Nusa Tenggara', 'kategori' => 'Alam', 'kata_kunci' => 'pantai, pulau, snorkeling, alam, team building', 'image' => 'images/figma/lombok.png']],
            ['Labuan Bajo', 'labuan-bajo', 'Mulai perjalanan laut dan jelajahi pesona kepulauan Labuan Bajo.', ['wilayah' => 'Nusa Tenggara', 'kategori' => 'Alam', 'kata_kunci' => 'laut, kepulauan, retreat, team building, pesisir', 'image' => 'images/figma/labuan-bajo.png']],
            ['Bandung', 'bandung', 'Nikmati udara sejuk, suasana kota, dan destinasi sekitar Bandung.', ['wilayah' => 'Jawa Barat', 'kategori' => 'Alam', 'kata_kunci' => 'sejuk, kota, rapat kerja, alam, kuliner', 'image' => 'images/figma/bandung.png']],
            ['Jakarta', 'jakarta', 'Jelajahi ragam pengalaman kota dan destinasi bersejarah di Jakarta.', ['wilayah' => 'DKI Jakarta', 'kategori' => 'Kota', 'kata_kunci' => 'kota, sejarah, kunjungan kerja, urban', 'image' => 'images/figma/jakarta.png']],
            ['Banyuwangi', 'banyuwangi', 'Temukan wisata alam dan budaya di ujung timur Pulau Jawa.', ['wilayah' => 'Jawa Timur', 'kategori' => 'Alam', 'kata_kunci' => 'alam, budaya, pesisir, adventure', 'image' => 'images/figma/banyuwangi.png']],
            ['Karimunjawa', 'karimunjawa', 'Rencanakan perjalanan ke gugusan pulau dan perairan Karimunjawa.', ['wilayah' => 'Jawa Tengah & DIY', 'kategori' => 'Alam', 'kata_kunci' => 'pulau, perairan, snorkeling, pantai, pesisir', 'image' => 'images/figma/karimunjawa.png']],
        ]);

        $this->seedContent('layanan', [
            ['Tour & Wisata', 'tour-wisata', 'Perjalanan wisata domestik dan internasional dengan itinerary yang disesuaikan untuk rombongan perusahaan, kampus, dan komunitas.', ['icon' => 'map', 'image' => 'images/packages/paket-budaya.webp']],
            ['Event & Gathering', 'event-gathering', 'Perencanaan acara perusahaan, family gathering, dan perayaan korporat mulai dari konsep hingga pelaksanaan di lapangan.', ['icon' => 'calendar', 'image' => 'images/portfolios/korporat-gathering-tahunan-1.webp']],
            ['Outbound', 'outbound', 'Program outbound dan fun games interaktif bersama fasilitator berpengalaman untuk membangun keakraban peserta.', ['icon' => 'gamepad', 'image' => 'images/portfolios/instansi-outbound-pegawai-1.webp']],
            ['Rental Armada', 'rental-armada', 'Penyewaan bus pariwisata, hiace, dan minibus nyaman bersama pengemudi profesional untuk perjalanan kelompok.', ['icon' => 'bus', 'image' => 'images/bus/big-bus.webp']],
            ['Team Building', 'team-building', 'Modul penguatan kolaborasi, komunikasi tim, dan sesi refleksi terarah yang selaras dengan target organisasi.', ['icon' => 'users', 'image' => 'images/portfolios/korporat-team-building-1.webp']],
            ['Kunjungan Industri & Edukasi', 'kunjungan-industri-edukasi', 'Program kunjungan perusahaan, pabrik, dan institusi pendidikan dengan koordinasi audiensi yang tertata rapi.', ['icon' => 'building', 'image' => 'images/portfolios/kampus-studi-arsitektur-1.webp']],
            ['Pelatihan & Pengembangan SDM', 'pelatihan-pengembangan-sdm', 'Workshop, pelatihan kepemimpinan, dan pengembangan kapasitas kerja sama tim dengan kurikulum terarah.', ['icon' => 'award', 'image' => 'images/portfolios/instansi-rapat-kerja-2.webp']],
            ['Hiburan & Awarding', 'hiburan-awarding', 'Penyelenggaraan malam apresiasi, awarding night, konser intim, dan hiburan panggung berkelas.', ['icon' => 'sparkles', 'image' => 'images/portfolios/korporat-gathering-tahunan-4.webp']],
        ]);

        $this->seedContent('portofolio', [
            ['Rapat Kerja Nasional Instansi', 'rapat-kerja-nasional-instansi', 'Koordinasi penuh rapat kerja nasional lintas unit selama tiga hari di Bandung, mulai dari tata ruang sidang, akomodasi, hingga sesi ramah tamah.', ['lokasi' => 'Bandung', 'kategori' => 'Instansi', 'tahun' => '2025', 'image' => 'images/portfolios/instansi-rapat-kerja-1.webp']],
            ['Gathering Tahunan 400 Karyawan', 'gathering-tahunan-400-karyawan', 'Pengelolaan gathering tahunan 400 karyawan di Yogyakarta dengan alur registrasi terstruktur, permainan interaktif, dan malam apresiasi.', ['lokasi' => 'Yogyakarta', 'kategori' => 'Korporat', 'tahun' => '2024', 'image' => 'images/portfolios/korporat-gathering-tahunan-1.webp']],
            ['Studi Lapangan Mahasiswa Arsitektur', 'studi-lapangan-mahasiswa-arsitektur', 'Pendampingan perjalanan akademik mahasiswa arsitektur di Bali untuk observasi bangunan vernakular, tata kawasan budaya, dan diskusi lapangan.', ['lokasi' => 'Bali', 'kategori' => 'Kampus', 'tahun' => '2024', 'image' => 'images/portfolios/kampus-studi-arsitektur-1.webp']],
            ['Outbound Pegawai Dinas', 'outbound-pegawai-dinas', 'Program outbound sehari penuh untuk 200 pegawai dengan 12 fasilitator.', ['lokasi' => 'Bogor', 'kategori' => 'Instansi', 'tahun' => '2023', 'image' => 'images/portfolios/instansi-outbound-pegawai-1.webp']],
            ['Team Building Startup Teknologi', 'team-building-startup-teknologi', 'Retreat dan team building perusahaan teknologi di Labuan Bajo yang memadukan sesi strategi tim, dinamika kelompok, dan eksplorasi kepulauan.', ['lokasi' => 'Labuan Bajo', 'kategori' => 'Korporat', 'tahun' => '2025', 'image' => 'images/portfolios/korporat-team-building-1.webp']],
        ]);

        $this->seedContent('klien', [
            ['SMP Insan Rabbani', 'smp-insan-rabbani', null, ['bagian' => 'beranda']],
            ['UTY', 'uty', null, ['bagian' => 'beranda']],
            ['UAD', 'uad', null, ['bagian' => 'beranda']],
            ['UNY', 'uny', null, ['bagian' => 'beranda']],
            ['KPU', 'kpu', null, ['bagian' => 'beranda']],
            ["Mu'allimin", 'muallimin', null, ['bagian' => 'beranda']],
            ['BAZNAS', 'baznas', null, ['bagian' => 'beranda']],
            ['The Rain', 'the-rain', null, ['bagian' => 'beranda']],
            ['PN Wates', 'pn-wates', null, ['bagian' => 'beranda']],
            ['Ngatmombilung', 'ngatmombilung', null, ['bagian' => 'beranda']],
            ['Pendheza', 'pendheza', null, ['bagian' => 'beranda']],
            ['Lembaga Yogya', 'lembaga-yogya', null, ['bagian' => 'beranda']],
            ['Kemendikdasmen', 'kemendikdasmen', null, ['bagian' => 'beranda']],
            ['KAI', 'kai', null, ['bagian' => 'beranda']],
            ['Pertamina', 'pertamina', null, ['bagian' => 'beranda']],
            ['ADHI', 'adhi', null, ['bagian' => 'beranda']],
            ['IALF', 'ialf', null, ['bagian' => 'beranda']],
            ['Samsung', 'samsung', null, ['bagian' => 'beranda']],
            ['KONE', 'kone', null, ['bagian' => 'beranda']],
            ['Rocket Chicken', 'rocket-chicken', null, ['bagian' => 'beranda']],
            ['Muhammadiyah Wirobrajan', 'muhammadiyah-wirobrajan', null, ['bagian' => 'beranda']],
            ['Poltek YKPN', 'poltek-ykpn', null, ['bagian' => 'beranda']],
            ['Kemenag Lembaga', 'kemenag-lembaga', null, ['bagian' => 'beranda']],
            ['Kementerian', 'kementerian-tentang', null, ['bagian' => 'tentang']],
            ['HUT RI', 'hut-ri', null, ['bagian' => 'tentang']],
            ['KONE', 'kone-tentang', null, ['bagian' => 'tentang']],
            ['MunclinCorp', 'munclincorp', null, ['bagian' => 'tentang']],
            ['IAF', 'iaf-tentang', null, ['bagian' => 'tentang']],
            ['AMCOA', 'amcoa', null, ['bagian' => 'tentang']],
            ['BBM UAD', 'bbm-uad', null, ['bagian' => 'tentang']],
            ['UTY', 'uty-tentang', null, ['bagian' => 'tentang']],
            ['Mualimin', 'mualimin-tentang', null, ['bagian' => 'tentang']],
        ]);

        $this->seedContent('testimoni', [
            ['HR Manager, perusahaan logistik', 'testimoni-perusahaan-logistik', 'Eksekusi rapi, tim sangat responsif sampai hari terakhir.', ['bagian' => 'beranda', 'penulis' => 'HR Manager, perusahaan logistik']],
            ['Dosen Pembimbing', 'testimoni-dosen-pembimbing', 'Itinerary edukatif dan sesuai anggaran kampus.', ['bagian' => 'beranda', 'penulis' => 'Dosen Pembimbing']],
            ['Kepala Bagian Umum', 'testimoni-kepala-bagian-umum', 'Peserta antusias dan kegiatan berjalan aman.', ['bagian' => 'beranda', 'penulis' => 'Kepala Bagian Umum']],
            ['Ust. Agus Mianta, S.Si., M.Pd.', 'testimoni-agus-mianta', 'Tim kami sangat terbantu dengan Empirise atas perencanaan perjalanan, respons tim, dan koordinasi kegiatan.', ['bagian' => 'tentang', 'penulis' => 'Ust. Agus Mianta, S.Si., M.Pd.', 'jabatan' => 'Direktur, Madrasah Muallimin Yogyakarta']],
            ['Bpk Donny', 'testimoni-donny', 'Tim kami sangat terbantu dengan Empirise atas perencanaan perjalanan, respons tim, dan koordinasi kegiatan.', ['bagian' => 'tentang', 'penulis' => 'Bpk Donny', 'jabatan' => 'Ketua Pandu Employee Gathering KONE Glitchai']],
            ['Bpk Budi Silaban', 'testimoni-budi-silaban', 'Tim kami sangat terbantu dengan Empirise atas perencanaan perjalanan, respons tim, dan koordinasi kegiatan.', ['bagian' => 'tentang', 'penulis' => 'Bpk Budi Silaban', 'jabatan' => 'Managing Director PT. KONE Indonesia']],
        ]);

        $this->seedContent('faq', [
            ['Layanan apa saja yang tersedia?', 'layanan-apa-saja-yang-tersedia', 'Kami melayani tour & wisata, event & gathering, outbound, rental armada, dan team building.', []],
            ['Bisakah itinerary disesuaikan dengan kebutuhan kami?', 'bisakah-itinerary-disesuaikan', 'Ya. Destinasi, kegiatan, durasi, dan kebutuhan rombongan dapat dibicarakan saat konsultasi.', []],
            ['Bagaimana cara mengetahui biaya kegiatan?', 'cara-mengetahui-biaya-kegiatan', 'Biaya disusun berdasarkan kebutuhan dan rincian kegiatan. Hubungi tim kami untuk membahas perkiraan yang sesuai.', []],
            ['Kapan sebaiknya kami mulai merencanakan?', 'kapan-sebaiknya-mulai-merencanakan', 'Hubungi kami lebih awal agar tersedia waktu untuk membahas pilihan tanggal, perjalanan, dan persiapan kegiatan.', []],
        ]);

        $this->seedContent('tim', [
            ['Management Team', 'management-team', 'Juru pikir dan juru lambak.', ['image' => 'images/portfolios/instansi-rapat-kerja-2.webp']],
            ['Operations Team', 'operations-team', 'Penganut Faham “Oke, siap!”.', ['image' => 'images/portfolios/instansi-outbound-pegawai-1.webp']],
            ['Support Team', 'support-team', 'Penganut Faham “Oke, bisa!”.', ['image' => 'images/portfolios/korporat-team-building-1.webp']],
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: ?string, 3: array<string, string>}>  $records
     */
    private function seedContent(string $type, array $records): void
    {
        foreach ($records as $index => [$title, $slug, $description, $metadata]) {
            $existing = AdminContent::query()
                ->where('jenis', $type)
                ->where(function (Builder $query) use ($slug, $title): void {
                    $query->where('slug', $slug)
                        ->orWhere(function (Builder $query) use ($title): void {
                            $query->whereNull('slug')
                                ->where('judul', $title);
                        });
                })
                ->first();

            if ($existing !== null) {
                $existingMeta = is_array($existing->metadata) ? $existing->metadata : [];
                $updatedMeta = $existingMeta;
                $needsUpdate = false;

                if (! filled($existing->deskripsi) && filled($description)) {
                    $existing->deskripsi = $description;
                    $needsUpdate = true;
                }

                if (array_key_exists('contoh', $updatedMeta)) {
                    unset($updatedMeta['contoh']);
                    $needsUpdate = true;
                }

                foreach ($metadata as $key => $value) {
                    $currentVal = $updatedMeta[$key] ?? null;
                    $isOldPortfolioFigma = $type === 'portofolio'
                        && $key === 'image'
                        && is_string($currentVal)
                        && str_starts_with($currentVal, 'images/figma/');

                    if (! filled($currentVal) || $isOldPortfolioFigma) {
                        $updatedMeta[$key] = $value;
                        $needsUpdate = true;
                    }
                }

                if ($needsUpdate) {
                    $existing->metadata = $updatedMeta;
                    $existing->save();
                }

                continue;
            }

            AdminContent::query()->create([
                'jenis' => $type,
                'judul' => $title,
                'slug' => $slug,
                'deskripsi' => $description,
                'metadata' => $metadata,
                'status' => 'tampil',
                'aktif' => true,
                'urutan' => $index + 1,
            ]);
        }
    }
}
