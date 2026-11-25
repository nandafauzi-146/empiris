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
    public function generate(string $story, ?string $tipeKlien = null, ?int $durasiHari = null): array
    {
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

        $prompt = <<<PROMPT
Anda adalah AI Konsultan Perjalanan profesional dari Empirise Jalan-Jalan, biro wisata kustom berbasis di Indonesia.

═══════════════════════════════════════════
CERITA CALON KLIEN (baca dengan teliti):
═══════════════════════════════════════════
"{$maskedStory}"

Segmen rombongan : {$segmenLabel}
Durasi perjalanan: {$durasiLabel}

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

LANGKAH 5 — PERTANYAAN LANJUTAN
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
            'pertanyaan_lanjutan' => [
                'Berapa perkiraan total jumlah peserta yang akan ikut serta?',
                'Apakah ada preferensi titik kumpul keberangkatan khusus?',
            ],
            'disclaimer' => 'Gambaran awal ini disusun otomatis oleh AI untuk membantu perencanaan. Rincian final dan anggaran resmi akan disusun dan dikonfirmasi langsung oleh tim konsultan Empirise.',
            'gambaran_awal' => true,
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
                return asset("images/figma/{$file}");
            }
        }

        if ($idDestinasi) {
            $db = $dbDestinations->firstWhere('id_konten', $idDestinasi);
            $judulLower = mb_strtolower((string) ($db?->judul ?? ''));
            foreach ($cityMap as $key => $file) {
                if (str_contains($judulLower, $key)) {
                    return asset("images/figma/{$file}");
                }
            }
        }

        $storyLower = mb_strtolower($story);
        foreach ($cityMap as $key => $file) {
            if (str_contains($storyLower, $key)) {
                return asset("images/figma/{$file}");
            }
        }

        return asset('images/figma/hero-solo.png');
    }
}
