<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AdminContent;
use App\Models\RecommendationLog;
use App\Services\PiiMasker;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ItineraryGenerator
{
    private const GEMINI_MODELS = [
        'gemini-flash-lite-latest',
        'gemini-2.5-flash-lite',
    ];

    /**
     * Hasilkan rekomendasi dan itinerary berbasis cerita klien.
     * Mengimplementasikan CHG-01 (Cerita Dulu) dan CHG-07 (Destinasi Bebas).
     *
     * @return array<string, mixed>
     */
    public function generate(
        string $story,
        ?string $tipeKlien = null,
        ?int $durasiHari = null,
        ?string $hasilDiinginkan = null,
        ?string $tanggalRencana = null,
    ): array {
        $startTime = microtime(true);
        $cleanStory = mb_substr(strip_tags($story), 0, 1500);
        $maskedStory = PiiMasker::mask($cleanStory);

        // Ambil destinasi resmi dari database
        $databaseDestinations = AdminContent::query()
            ->where('jenis', 'destinasi')
            ->where('aktif', true)
            ->get(['id_konten', 'judul', 'deskripsi', 'metadata']);

        $destinationListStr = $databaseDestinations->map(
            fn ($d) => "ID: {$d->id_konten} | Nama: {$d->judul} | Wilayah: ".($d->metadata['wilayah'] ?? '')." | Deskripsi: {$d->deskripsi}"
        )->implode("\n");

        $segmenLabel = match ($tipeKlien) {
            'korporat' => 'rombongan korporat / perusahaan',
            'kampus' => 'rombongan kampus / mahasiswa',
            'instansi' => 'rombongan instansi / pemerintah',
            'umum' => 'rombongan umum / keluarga / komunitas',
            default => 'rombongan (segmen belum disebutkan)',
        };
        $durasiLabel = $durasiHari ? "{$durasiHari} hari" : 'belum disebutkan';
        $hasilLabel = $hasilDiinginkan ? mb_substr(strip_tags($hasilDiinginkan), 0, 200) : 'belum disebutkan';
        $tanggalLabel = $tanggalRencana ?: 'belum disebutkan';

        $prompt = <<<PROMPT
Anda adalah AI Konsultan Perjalanan profesional dari Empirise Jalan-Jalan, biro wisata kustom berbasis di Indonesia.

═══════════════════════════════════════════
CERITA CALON KLIEN (baca dengan teliti):
═══════════════════════════════════════════
"{$maskedStory}"

Segmen rombongan : {$segmenLabel}
Durasi perjalanan: {$durasiLabel}
Fokus hasil      : {$hasilLabel}
Tanggal rencana  : {$tanggalLabel}

═══════════════════════════════════════════
DAFTAR DESTINASI RESMI EMPIRISE:
═══════════════════════════════════════════
{$destinationListStr}

═══════════════════════════════════════════
LANGKAH KERJA ANDA (ikuti urutan ini):
═══════════════════════════════════════════

LANGKAH 1 — PAHAMI CERITA KLIEN
Sebelum menulis apa pun, identifikasi dari cerita di atas:
  • Tujuan utama kegiatan (team building, refreshing, studi banding, outbound, wisata budaya, dll.)
  • Siapa rombongannya (jabatan, usia, latar belakang jika disebutkan)
  • Jumlah peserta jika disebutkan
  • Tanggal atau rentang waktu jika disebutkan
  • Harapan atau hasil yang ingin dicapai klien
  • Hambatan atau preferensi khusus jika ada (akomodasi, makanan halal, medis, dll.)

LANGKAH 2 — TULIS pemahaman_ringkas
Tulis 2–3 kalimat yang:
  ✓ Merefleksikan secara spesifik isi cerita klien (BUKAN template generik)
  ✓ Menyebut tujuan kegiatan dan harapan yang klien ungkapkan
  ✓ Menggunakan nada hangat, sopan, dan profesional
  ✗ JANGAN menulis kalimat generik seperti "Kami memahami Anda merencanakan kegiatan rombongan..."

LANGKAH 3 — REKOMENDASIKAN 3 DESTINASI YANG TEPAT SASARAN
  ATURAN UTAMA KOTA/LOKASI (WAJIB DIPATUHI):
  • CEK apakah cerita klien menyebut kota/daerah/lokasi tertentu (misal: "Bandung", "Surabaya", "Yogyakarta", "Bali", "Malang", "Bogor", dll.).
  • JIKA KLIEN MENYEBUT KOTA/DAERAH TERTENTU:
    - Rekomendasikan TEPAT 3 tempat/objek wisata spesifik yang BERADA DI DALAM kota/daerah tersebut dan cocok dengan minat cerita klien!
    - Format "nama": "<Nama Tempat Wisata>, <Nama Kota>" (contoh: "Kawah Putih Ciwidey, Bandung", "Orchid Forest Cikole, Bandung").
    - DILARANG KERAS memunculkan kota lain yang TIDAK ditanya klien (jangan selipkan kota lain seperti Dieng/Malang/Bali jika klien hanya bertanya tentang Bandung!).
    - Jika kota tersebut ada di daftar database resmi di atas, isi "id_destinasi" dengan ID kota tersebut dan "sumber": "database"; jika tidak ada di database, isi "id_destinasi": null dan "sumber": "bebas".
  • JIKA KLIEN TIDAK MENYEBUT KOTA/DAERAH SAMA SEKALI:
    - Pilih 3 kota/destinasi yang paling cocok dari daftar destinasi resmi Empirise di atas sesuai karakter kegiatan dan durasi klien.
  • Alasan harus SPESIFIK merujuk pada kebutuhan cerita klien (jangan generik).
  • Skor kecocokan (0–100) mencerminkan kesesuaian tempat tersebut dengan cerita klien.

LANGKAH 4 — SUSUN ITINERARY PER HARI
  • Jumlah hari sesuai durasi yang disebutkan klien, atau 2 hari jika tidak disebutkan (maks 4 hari).
  • Kegiatan per hari HARUS berada di kota/destinasi yang sama dengan Langkah 3, menyebut aktivitas/lokasi nyata yang relevan dengan minat klien.
  • Jangan memunculkan kota atau aktivitas yang tidak relevan dengan permintaan klien.

LANGKAH 5 — REKOMENDASIKAN SOLUSI ARMADA BUS (SOLUSI AI)
Analisis kebutuhan transportasi dan rombongan klien:
  • Perkirakan jumlah peserta jika disebutkan (misal: 40 orang -> Big Bus 45-50 kursi; <=35 orang -> Medium Bus 29-35 kursi; kenyamanan ekstra/jarak jauh -> Bus SHD 40-45 kursi; jika tidak ada jumlah pasti, tentukan berdasarkan segmen kegiatan).
  • Pilih tipe bus: "medium" | "big" | "shd".
  • Berikan "alasan": 1-2 kalimat spesifik mengapa tipe bus ini menjadi solusi terbaik bagi rombongan klien.
  • Pilih 2-4 fasilitas tambahan yang paling disarankan dari daftar berikut: "Karaoke", "Toilet", "USB charger di tiap kursi", "Wi-Fi", "Selimut & bantal", "Kulkas / dispenser", "Tirai & lampu baca", "Mic untuk pemandu".

LANGKAH 6 — PERTANYAAN LANJUTAN
  • Maksimal 2 pertanyaan singkat.
  • Tanyakan HANYA informasi penting yang BELUM disebutkan klien dalam cerita.
  • Jangan mengulang atau menanyakan ulang data yang sudah ditulis klien.

═══════════════════════════════════════════
ATURAN KERAS (JANGAN DILANGGAR):
═══════════════════════════════════════════
• JANGAN memunculkan kota, destinasi, atau topik yang TIDAK ditanya dan TIDAK relevan dengan cerita klien.
• DILARANG KERAS: menyebut harga, angka rupiah (Rp), nominal biaya, diskon, estimasi tarif.
• DILARANG: jawaban template/generik yang tidak mencerminkan isi cerita klien.
• WAJIB: tepat 3 item pada array "destinasi".
• WAJIB: keluaran hanya JSON valid, tanpa blok markdown (tanpa ```json).

═══════════════════════════════════════════
FORMAT KELUARAN JSON:
═══════════════════════════════════════════
{
  "pemahaman_ringkas": "...",
  "tipe_klien": "korporat" | "kampus" | "instansi" | "umum" | null,
  "layanan_disarankan": ["Tour & Wisata"],
  "destinasi": [
    {
      "id_destinasi": 123 atau null,
      "nama": "Nama Destinasi",
      "sumber": "database" atau "bebas",
      "alasan": "Alasan 1 kalimat spesifik dikaitkan dengan cerita klien",
      "kecocokan": 85
    }
  ],
  "hari": [
    {
      "hari": 1,
      "judul": "Hari 1: ...",
      "kegiatan": ["Kegiatan A", "Kegiatan B", "Kegiatan C"]
    }
  ],
  "solusi_armada": {
    "rekomendasi_bus": "medium" | "big" | "shd",
    "tipe_bus_label": "Big Bus (45-50 kursi)",
    "alasan": "Penjelasan solusi armada berdasarkan jumlah rombongan dan rute",
    "fasilitas_disarankan": ["Karaoke", "Mic untuk pemandu", "USB charger di tiap kursi"]
  },
  "pertanyaan_lanjutan": ["Pertanyaan 1", "Pertanyaan 2"],
  "disclaimer": "Gambaran awal ini disusun otomatis oleh AI untuk membantu perencanaan. Rincian final dan anggaran resmi akan disusun dan dikonfirmasi langsung oleh tim konsultan Empirise.",
  "gambaran_awal": true
}
PROMPT;

        $result = $this->callGeminiJson($prompt);

        if (! $result || ! $this->isValidOutput($result)) {
            Log::info('ItineraryGenerator: Fallback triggered');
            $result = $this->generateFallback($cleanStory, $tipeKlien, $durasiHari, $databaseDestinations);
        }

        // Pastikan solusi_armada selalu tersedia dan ternormalisasi ('medium' | 'big' | 'shd')
        $result['solusi_armada'] = $this->normalizeSolusiArmada(
            is_array($result['solusi_armada'] ?? null) ? $result['solusi_armada'] : null,
            $cleanStory
        );

        // Tambahkan gambar_url ke setiap destinasi (R2: tanpa harga)
        if (! empty($result['destinasi'])) {
            foreach ($result['destinasi'] as &$dest) {
                $dest['gambar_url'] = $this->resolveDestinationImage(
                    $dest['id_destinasi'] ?? null,
                    $dest['nama'] ?? '',
                    $databaseDestinations,
                    $cleanStory
                );
            }
            unset($dest);
        }

        $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

        // Catat ke rekomendasi_log (R3: jangan catat PII mentah)
        RecommendationLog::create([
            'preferensi_json' => [
                'tipe_klien' => $tipeKlien,
                'durasi_hari' => $durasiHari,
                'panjang_cerita' => mb_strlen($cleanStory),
            ],
            'hasil_json' => $result,
            'latensi_ms' => $latencyMs,
        ]);

        return $result;
    }

    private function callGeminiJson(string $prompt): ?array
    {
        $apiKey = config('services.gemini.key');
        if (empty($apiKey)) {
            return null;
        }

        foreach (self::GEMINI_MODELS as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
                $response = Http::timeout(25)->post($url, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => 2500,
                        'temperature' => 0.2,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

                if ($response->successful()) {
                    $text = (string) $response->json('candidates.0.content.parts.0.text', '');
                    $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? '');
                    $data = json_decode($text, true);

                    if (is_array($data) && $this->isValidOutput($data)) {
                        return $data;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("ItineraryGenerator Gemini {$model} error: {$e->getMessage()}");
            }
        }

        return null;
    }

    private function isValidOutput(array $data): bool
    {
        if (empty($data['pemahaman_ringkas']) || empty($data['destinasi']) || count($data['destinasi']) !== 3) {
            return false;
        }

        // R2 Guardrail: Pastikan tidak memuat pola harga
        $encoded = json_encode($data);
        if (preg_match('/Rp\s*[\d.,]+/i', $encoded) || preg_match('/\b\d+\s*(ribu|juta|rb|jt)\b/i', $encoded)) {
            return false;
        }

        return true;
    }

    private function generateFallback(string $story, ?string $tipeKlien, ?int $durasiHari, $databaseDestinations): array
    {
        $duration = max(1, min(4, $durasiHari ?: 2));
        $tipe = $tipeKlien ?: (preg_match('/kampus|mahasiswa|studi/i', $story) ? 'kampus' : (preg_match('/kantor|perusahaan|karyawan|pt/i', $story) ? 'korporat' : 'umum'));

        $summary = 'Kami memahami Anda sedang merencanakan kegiatan perjalanan untuk kelompok '.($tipe !== 'umum' ? $tipe : 'rombongan').' dengan fokus pada kelancaran koordinasi, kenyamanan peserta, dan pencapaian tujuan kebersamaan.';

        // Pilih 3 destinasi dari database jika ada, atau default
        $destinations = [];
        $candidates = $databaseDestinations->take(3);
        if ($candidates->count() === 3) {
            foreach ($candidates as $cand) {
                $destinations[] = [
                    'id_destinasi' => $cand->id_konten,
                    'nama' => $cand->judul,
                    'sumber' => 'database',
                    'alasan' => 'Destinasi strategis yang cocok untuk kegiatan rombongan dan mudah diakses.',
                    'kecocokan' => 88,
                ];
            }
        } else {
            $destinations = [
                ['id_destinasi' => null, 'nama' => 'Yogyakarta', 'sumber' => 'database', 'alasan' => 'Destinasi kaya budaya dan sarana rombongan lengkap.', 'kecocokan' => 92],
                ['id_destinasi' => null, 'nama' => 'Malang & Batu', 'sumber' => 'database', 'alasan' => 'Suasana sejuk pegunungan ideal untuk keakraban tim.', 'kecocokan' => 87],
                ['id_destinasi' => null, 'nama' => 'Solo', 'sumber' => 'database', 'alasan' => 'Kombinasi wisata kuliner, tradisi, dan kemudahan logistik.', 'kecocokan' => 84],
            ];
        }

        $days = [];
        for ($i = 1; $i <= $duration; $i++) {
            $days[] = [
                'hari' => $i,
                'judul' => "Hari {$i}: ".($i === 1 ? 'Keberangkatan & Pembukaan' : ($i === $duration ? 'Kegiatan Puncak & Perjalanan Pulang' : 'Eksplorasi & Aktivitas Utama')),
                'kegiatan' => [
                    'Sesi koordinasi rombongan dan pembagian tim pendamping',
                    'Kunjungan destinasi dan program kegiatan tematik',
                    'Santap bersama dan evaluasi kegiatan harian',
                ],
            ];
        }

        return [
            'pemahaman_ringkas' => $summary,
            'tipe_klien' => $tipe,
            'layanan_disarankan' => ['Tour & Wisata', 'Event & Gathering'],
            'destinasi' => $destinations,
            'hari' => $days,
            'solusi_armada' => $this->buildFallbackSolusiArmada($story),
            'pertanyaan_lanjutan' => [
                'Berapa perkiraan total jumlah peserta yang akan ikut serta?',
                'Apakah ada preferensi titik kumpul keberangkatan khusus?',
            ],
            'disclaimer' => 'Gambaran awal ini disusun otomatis oleh AI untuk membantu perencanaan. Rincian final dan anggaran resmi akan disusun dan dikonfirmasi langsung oleh tim konsultan Empirise.',
            'gambaran_awal' => true,
        ];
    }

    /**
     * Normalisasi solusi_armada dari model AI agar tipe bus dan fasilitas selalu cocok dengan katalog UI.
     *
     * @param  array<string, mixed>|null  $raw
     * @return array<string, mixed>
     */
    private function normalizeSolusiArmada(?array $raw, string $story): array
    {
        $fallback = $this->buildFallbackSolusiArmada($story);
        if (! $raw) {
            return $fallback;
        }

        $busRaw = mb_strtolower((string) ($raw['rekomendasi_bus'] ?? ''));
        $busKey = match (true) {
            str_contains($busRaw, 'medium') || str_contains($busRaw, 'kecil') => 'medium',
            str_contains($busRaw, 'shd') || str_contains($busRaw, 'super') => 'shd',
            str_contains($busRaw, 'big') => 'big',
            default => $fallback['rekomendasi_bus'],
        };

        $labelMap = [
            'medium' => 'Medium Bus (29-35 kursi)',
            'big' => 'Big Bus (45-50 kursi)',
            'shd' => 'Bus SHD (40-45 kursi)',
        ];

        $validFacilities = [
            'Karaoke',
            'Toilet',
            'USB charger di tiap kursi',
            'Wi-Fi',
            'Selimut & bantal',
            'Kulkas / dispenser',
            'Tirai & lampu baca',
            'Mic untuk pemandu',
        ];
        $fasilitas = array_values(array_intersect(
            $validFacilities,
            array_map('strval', is_array($raw['fasilitas_disarankan'] ?? null) ? $raw['fasilitas_disarankan'] : [])
        ));

        return [
            'rekomendasi_bus' => $busKey,
            'tipe_bus_label' => $labelMap[$busKey],
            'alasan' => ! empty($raw['alasan']) ? (string) $raw['alasan'] : $fallback['alasan'],
            'fasilitas_disarankan' => $fasilitas !== [] ? $fasilitas : $fallback['fasilitas_disarankan'],
        ];
    }

    /**
     * Hasilkan solusi rekomendasi armada dan fasilitas berbasis cerita klien.
     */
    private function buildFallbackSolusiArmada(string $story): array
    {
        $peserta = null;
        if (preg_match('/(\d+)\s*(?:orang|peserta|staf|siswa|pegawai|mahasiswa|karyawan)/i', $story, $m)) {
            $peserta = (int) $m[1];
        }

        if ($peserta) {
            if ($peserta <= 35) {
                $busKey = 'medium';
                $busLabel = 'Medium Bus (29-35 kursi)';
                $alasanBus = "Untuk rombongan {$peserta} orang, Medium Bus adalah solusi paling lincah dan efisien untuk jalur wisata dan perkotaan.";
            } elseif ($peserta <= 45) {
                $busKey = 'shd';
                $busLabel = 'Bus SHD (40-45 kursi)';
                $alasanBus = "Untuk rombongan {$peserta} orang, Bus SHD memberikan kenyamanan kabin tinggi, bagasi ekstra luas, dan kursi lega selama perjalanan.";
            } else {
                $busKey = 'big';
                $busLabel = 'Big Bus (45-50 kursi)';
                $alasanBus = "Untuk rombongan {$peserta} orang, Big Bus memberikan kapasitas ideal dan kenyamanan merata untuk seluruh peserta.";
            }
        } else {
            $busKey = 'big';
            $busLabel = 'Big Bus (45-50 kursi)';
            $alasanBus = 'Kapasitas fleksibel dan ruang bagasi luas, sangat ideal untuk perjalanan kelompok yang nyaman dan terkoordinasi.';
        }

        $fasilitasDisarankan = ['USB charger di tiap kursi', 'Mic untuk pemandu'];
        if (preg_match('/gathering|family|santai|fun|rekreasi/i', $story)) {
            $fasilitasDisarankan[] = 'Karaoke';
        }
        if (preg_match('/malam|jauh|bromo|dieng|bali|lombok/i', $story)) {
            $fasilitasDisarankan[] = 'Selimut & bantal';
        }
        if (preg_match('/kantor|studi|kampus|kerja|rapat/i', $story)) {
            $fasilitasDisarankan[] = 'Wi-Fi';
        }

        return [
            'rekomendasi_bus' => $busKey,
            'tipe_bus_label' => $busLabel,
            'alasan' => $alasanBus,
            'fasilitas_disarankan' => array_values(array_unique($fasilitasDisarankan)),
        ];
    }

    /**
     * Resolusi URL gambar destinasi dari metadata database atau aset statis kota.
     *
     * @param  Collection<int, AdminContent>  $dbDestinations
     */
    private function resolveDestinationImage(?int $idDestinasi, string $nama, $dbDestinations, string $story = ''): string
    {
        if ($idDestinasi) {
            $db = $dbDestinations->firstWhere('id_konten', $idDestinasi);
            $foto = $db?->metadata['foto'] ?? $db?->metadata['gambar'] ?? null;
            if (is_string($foto) && $foto !== '') {
                return str_starts_with($foto, 'http') ? $foto : asset($foto);
            }
        }

        $cityMap = [
            'yogyakarta' => 'yogyakarta.png',
            'jogja' => 'yogyakarta.png',
            'yogya' => 'yogyakarta.png',
            'bali' => 'bali.png',
            'bandung' => 'bandung.png',
            'malang' => 'malang.png',
            'batu' => 'malang.png',
            'solo' => 'solo.png',
            'surakarta' => 'solo.png',
            'dieng' => 'dieng.png',
            'wonosobo' => 'dieng.png',
            'banyuwangi' => 'banyuwangi.png',
            'karimunjawa' => 'karimunjawa.png',
            'labuan bajo' => 'labuan-bajo.png',
            'bajo' => 'labuan-bajo.png',
            'lombok' => 'lombok.png',
            'jakarta' => 'jakarta.png',
            'semarang' => 'semarang.png',
        ];

        $namaLower = mb_strtolower($nama);
        foreach ($cityMap as $key => $file) {
            if (str_contains($namaLower, $key)) {
                return asset("images/destinasi/{$file}");
            }
        }

        if ($idDestinasi) {
            $db = $dbDestinations->firstWhere('id_konten', $idDestinasi);
            $judulLower = mb_strtolower((string) ($db?->judul ?? ''));
            foreach ($cityMap as $key => $file) {
                if (str_contains($judulLower, $key)) {
                    return asset("images/destinasi/{$file}");
                }
            }
        }

        $storyLower = mb_strtolower($story);
        foreach ($cityMap as $key => $file) {
            if (str_contains($storyLower, $key)) {
                return asset("images/destinasi/{$file}");
            }
        }

        return asset('images/destinasi/hero-solo.png');
    }
}
