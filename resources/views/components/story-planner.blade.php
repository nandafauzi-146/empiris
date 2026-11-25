@props(['whatsappNumber' => config('empirise.whatsapp_number', '6281234567890')])

<section class="content-section bg-white border-b border-gray-100" id="rencana-ai" x-data="{
    story: '',
    tipeKlien: '',
    durasiHari: 2,
    hasilDiinginkan: '',
    loading: false,
    errorMessage: '',
    result: null,
    activeDay: 1,
    samples: [
        {
            label: 'Gathering Kantor di Yogya',
            tag: 'Korporat &bull; 3 Hari',
            tipe: 'korporat',
            durasi: 3,
            hasil: 'Bonding & Keakraban',
            text: 'Gathering 40 orang staf divisi pemasaran di Yogyakarta. Kami mencari suasana santai, kegiatan team building ringan untuk mempererat keakraban, akomodasi hotel nyaman, serta wisata kuliner khas selama 3 hari 2 malam.'
        },
        {
            label: 'Studi Lapangan Kampus ke Bali',
            tag: 'Kampus &bull; 4 Hari',
            tipe: 'kampus',
            durasi: 4,
            hasil: 'Edukasi & Wawasan',
            text: 'Studi lapangan 60 mahasiswa dan 4 dosen pendamping ke Bali selama 4 hari. Fokus pada pengamatan tata ruang tradisional, observasi pelestarian cagar budaya, serta eksplorasi lanskap alam dan komunitas lokal.'
        },
        {
            label: 'Outbound Instansi di Dieng',
            tag: 'Instansi &bull; 2 Hari',
            tipe: 'instansi',
            durasi: 2,
            hasil: 'Petualangan & Outbound',
            text: 'Kegiatan penyegaran dan outbound fun games untuk 35 pegawai instansi di kawasan pegunungan sejuk Dieng selama 2 hari 1 malam. Butuh pemandu berpengalaman, udara sejuk, dan suasana relaksasi.'
        }
    ],
    applySample(sample) {
        this.story = sample.text;
        this.tipeKlien = sample.tipe;
        this.durasiHari = sample.durasi;
        this.hasilDiinginkan = sample.hasil || '';
        this.errorMessage = '';
        this.$nextTick(() => {
            const el = document.getElementById('textarea-cerita');
            if (el) {
                el.focus();
            }
        });
    },
    toggleHasil(label) {
        if (this.hasilDiinginkan === label) {
            this.hasilDiinginkan = '';
        } else {
            this.hasilDiinginkan = label;
        }
    },
    resetForm() {
        this.story = '';
        this.errorMessage = '';
    },
    scrollToForm() {
        document.getElementById('form-cerita-klien')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        this.$nextTick(() => {
            document.getElementById('textarea-cerita')?.focus();
        });
    },
    async submitStory() {
        if (!this.story || this.story.trim().length < 10) {
            this.errorMessage = 'Ceritakan rencana kegiatan Anda minimal 10 karakter agar AI kami dapat menganalisis kebutuhan Anda secara akurat.';
            return;
        }
        this.loading = true;
        this.errorMessage = '';
        this.result = null;

        try {
            const res = await fetch('{{ route('recommendation.story') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    cerita: this.story,
                    tipe_klien: this.tipeKlien || null,
                    durasi_hari: this.durasiHari ? parseInt(this.durasiHari) : null,
                    hasil_diinginkan: this.hasilDiinginkan || null
                })
            });

            const data = await res.json();
            if (!res.ok) {
                this.errorMessage = data.message || 'Terjadi kendala saat memproses cerita Anda. Silakan coba kembali sesaat lagi.';
            } else {
                this.result = data.data;
                this.activeDay = (this.result.hari && this.result.hari.length > 0) ? this.result.hari[0].hari : 1;
                this.$nextTick(() => {
                    document.getElementById('hasil-rekomendasi-ai')?.scrollIntoView({ behavior: 'smooth' });
                });
            }
        } catch (err) {
            this.errorMessage = 'Koneksi terganggu. Silakan periksa jaringan internet Anda atau hubungi tim konsultan kami secara langsung.';
        } finally {
            this.loading = false;
        }
    }
}">
    <div class="page-shell max-w-4xl mx-auto px-4 sm:px-6">
        <!-- Section Header -->
        <div class="text-center max-w-2xl mx-auto mb-8 sm:mb-10">
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-neutral-900 tracking-tight leading-tight">
                Ceritakan Rencana Anda, <br class="hidden sm:inline">
                <span class="text-[#d32f2f]">AI Kami Memahami Dulu Kebutuhannya</span>
            </h2>

            <p class="mt-2.5 text-sm sm:text-base text-neutral-600 leading-relaxed">
                Tuliskan kebutuhan rombongan, suasana perjalanan, atau harapan Anda. AI Empirise akan merangkum esensi kebutuhan dan merancang draf rencana awal secara instan.
            </p>
        </div>

        <!-- Form Card Input Cerita (Clean, Intuitive & User Friendly) -->
        <div id="form-cerita-klien" class="bg-white rounded-3xl shadow-xl shadow-gray-100/80 border border-gray-200/90 p-5 sm:p-8 lg:p-9 transition-all">
            
            <!-- 1. Textarea Utama Cerita Klien -->
            <div class="mb-5">
                <div class="flex items-center justify-between mb-2">
                    <label for="textarea-cerita" class="block text-sm font-bold text-gray-900">
                        Ceritakan Kebutuhan Kegiatan Anda <span class="text-[#d32f2f]">*</span>
                    </label>
                    <button type="button" x-show="story && story.length > 0" @click="resetForm()" class="text-xs font-semibold text-gray-400 hover:text-red-600 transition cursor-pointer">
                        Hapus teks
                    </button>
                </div>

                <div class="relative">
                    <textarea id="textarea-cerita" x-model="story" rows="4" maxlength="1500"
                        placeholder="Tuliskan di sini... Contoh: Kami dari kantor 40 orang ingin gathering di Yogya selama 3 hari. Cari hotel nyaman, ada team building santai di pantai, dan wisata kuliner malam..."
                        class="w-full px-4 py-3.5 text-sm text-gray-900 bg-gray-50/50 hover:bg-white focus:bg-white border border-gray-300 rounded-2xl focus:ring-2 focus:ring-[#d32f2f]/20 focus:border-[#d32f2f] transition resize-y leading-relaxed"></textarea>
                </div>

                <!-- Contoh Cepat (Klik untuk Mencoba) -->
                <div class="mt-3">
                    <div class="flex items-center gap-1.5 text-xs text-gray-500 font-medium mb-2">
                        <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path></svg>
                        <span>Inspirasi cepat (klik untuk mencoba langsung):</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <template x-for="(sample, idx) in samples" :key="idx">
                            <button type="button" @click="applySample(sample)"
                                class="w-full h-10 px-3 rounded-xl bg-gray-50 hover:bg-red-50/70 text-gray-700 hover:text-[#d32f2f] border border-gray-200 hover:border-red-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer text-center truncate">
                                <span class="truncate" x-text="sample.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 2. Pilihan Pendukung: Segmen, Durasi & Fokus (Sistematis & Simetris) -->
            <div class="pt-5 border-t border-gray-100 space-y-5 mb-6">
                
                <!-- Segmen Rombongan (4 Kolom Simetris) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Anda Mewakili Siapa? <span class="text-gray-400 font-normal lowercase">(opsional)</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <!-- Korporat -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'korporat' ? '' : 'korporat')"
                            :class="tipeKlien === 'korporat'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="w-full h-11 sm:h-12 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            <span>Korporat</span>
                        </button>

                        <!-- Kampus -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'kampus' ? '' : 'kampus')"
                            :class="tipeKlien === 'kampus'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="w-full h-11 sm:h-12 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5"></path></svg>
                            <span>Kampus</span>
                        </button>

                        <!-- Instansi -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'instansi' ? '' : 'instansi')"
                            :class="tipeKlien === 'instansi'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="w-full h-11 sm:h-12 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                            <span>Instansi</span>
                        </button>

                        <!-- Komunitas / Umum -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'umum' ? '' : 'umum')"
                            :class="tipeKlien === 'umum'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="w-full h-11 sm:h-12 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Komunitas</span>
                        </button>
                    </div>
                </div>

                <!-- Durasi Perjalanan (5 Kolom Simetris) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Perkiraan Durasi Kegiatan
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <button type="button" @click="durasiHari = 1"
                            :class="durasiHari === 1
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>1 Hari</span>
                        </button>

                        <button type="button" @click="durasiHari = 2"
                            :class="durasiHari === 2
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>2 Hari</span>
                        </button>

                        <button type="button" @click="durasiHari = 3"
                            :class="durasiHari === 3
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>3 Hari</span>
                        </button>

                        <button type="button" @click="durasiHari = 4"
                            :class="durasiHari === 4
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-3 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>4 Hari</span>
                        </button>

                        <!-- Input Durasi Bebas (Kolom ke-5) -->
                        <div class="col-span-2 sm:col-span-1 h-10 px-3 rounded-xl border border-gray-200/90 bg-gray-50/80 flex items-center justify-between gap-1 text-xs focus-within:ring-2 focus-within:ring-[#d32f2f]/20 focus-within:border-[#d32f2f] focus-within:bg-white transition-all">
                            <span class="text-gray-500 font-medium whitespace-nowrap">Lainnya:</span>
                            <div class="flex items-center gap-1">
                                <input type="number" min="1" max="14" x-model.number="durasiHari"
                                    class="w-8 text-center font-bold text-gray-900 bg-transparent focus:outline-hidden">
                                <span class="text-gray-400 font-medium">hr</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fokus Hasil Kegiatan (5 Kolom Simetris) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                        Fokus Hasil yang Diinginkan <span class="text-gray-400 font-normal lowercase">(opsional)</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <!-- 1. Bonding -->
                        <button type="button" @click="toggleHasil('Bonding & Keakraban')"
                            :class="hasilDiinginkan === 'Bonding & Keakraban'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-2 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Bonding</span>
                        </button>

                        <!-- 2. Refreshing -->
                        <button type="button" @click="toggleHasil('Refreshing & Relaksasi')"
                            :class="hasilDiinginkan === 'Refreshing & Relaksasi'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-2 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Refreshing</span>
                        </button>

                        <!-- 3. Edukasi -->
                        <button type="button" @click="toggleHasil('Edukasi & Wawasan')"
                            :class="hasilDiinginkan === 'Edukasi & Wawasan'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-2 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            <span>Edukasi</span>
                        </button>

                        <!-- 4. Outbound -->
                        <button type="button" @click="toggleHasil('Petualangan & Outbound')"
                            :class="hasilDiinginkan === 'Petualangan & Outbound'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="h-10 px-2 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Outbound</span>
                        </button>

                        <!-- 5. Kuliner -->
                        <button type="button" @click="toggleHasil('Kuliner & Budaya')"
                            :class="hasilDiinginkan === 'Kuliner & Budaya'
                                ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs'
                                : 'bg-gray-50/80 hover:bg-gray-100 text-gray-700 border-gray-200/90 font-medium'"
                            class="col-span-2 sm:col-span-1 h-10 px-2 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V4m0 4c-1.5 0-3-.5-3-2V4m6 4c-1.5 0-3-.5-3-2V4m7 7v10M17 4v4a3 3 0 003 3v0a3 3 0 003-3V4"></path></svg>
                            <span>Kuliner</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Pesan Error / Validasi -->
            <div x-show="errorMessage" x-cloak class="p-3.5 mb-5 text-xs text-red-700 bg-red-50 rounded-2xl border border-red-200 flex items-start space-x-2">
                <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span x-text="errorMessage"></span>
            </div>

            <!-- Tombol Submit Action (Symmetrical & High Contrast) -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-5 border-t border-gray-100">
                <div class="text-xs text-gray-500 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Gratis &bull; Tanpa komitmen biaya &bull; Privasi aman</span>
                </div>

                <button type="button" @click="submitStory()" :disabled="loading"
                    class="w-full sm:w-auto h-12 px-8 bg-[#d32f2f] hover:bg-[#b71c1c] text-white font-bold text-sm rounded-xl shadow-md shadow-red-600/20 hover:shadow-lg transition-all inline-flex items-center justify-center gap-2.5 disabled:opacity-60 cursor-pointer">
                    <template x-if="!loading">
                        <span class="inline-flex items-center gap-2">
                            <span>Dapatkan Rekomendasi AI</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                    </template>
                    <template x-if="loading">
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin -ml-1 mr-1.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>AI Sedang Membaca & Memahami Cerita...</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>

        <!-- HASIL REKOMENDASI AI (Dihasilkan Dinamis) -->
        <div id="hasil-rekomendasi-ai" x-show="result" x-cloak class="mt-12 bg-white rounded-3xl shadow-xl shadow-gray-200/60 border border-gray-200 overflow-hidden transition-all duration-300">
            <!-- Header Hasil dengan Gradient Empirise & Ringkasan Cepat -->
            <div class="bg-gradient-to-r from-[#d32f2f] via-[#c62828] to-[#991b1b] p-6 sm:p-8 text-white relative">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/20 text-white tracking-wide uppercase shadow-xs">
                        <svg class="w-3.5 h-3.5 text-white mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                        <span>Gambaran Awal &bull; Rekomendasi AI</span>
                    </span>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                        <span class="bg-black/20 px-3 py-1 rounded-full text-white/95 inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span x-text="(result?.destinasi?.length || 0) + ' Opsi Destinasi'"></span>
                        </span>
                        <span x-show="result?.hari?.length" class="bg-black/20 px-3 py-1 rounded-full text-white/95 inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span x-text="(result?.hari?.length || 0) + ' Hari Rencana'"></span>
                        </span>
                        <span class="bg-black/20 px-3 py-1 rounded-full text-white/95">Tanpa Komitmen Biaya</span>
                    </div>
                </div>
                <h3 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight">
                    Konsep &amp; Gambaran Rencana Perjalanan Anda
                </h3>
                <p class="text-xs sm:text-sm text-white/85 mt-1.5 max-w-2xl leading-relaxed">
                    Disusun khusus dari cerita dan preferensi rombongan Anda sebagai panduan awal sebelum konsultasi resmi bersama tim Empirise.
                </p>
            </div>

            <div class="p-6 sm:p-8 lg:p-10 space-y-9">
                <!-- 1. YANG KAMI PAHAMI DARI CERITA ANDA (CHG-01 Wajib) -->
                <div class="bg-gradient-to-br from-rose-50/70 via-white to-amber-50/30 border border-rose-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center gap-3 mb-3.5">
                        <div class="w-9 h-9 rounded-xl bg-red-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-[#d32f2f]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm sm:text-base font-bold text-gray-900 tracking-tight">Yang Kami Pahami dari Cerita Anda</h4>
                            <p class="text-xs text-gray-500">Ringkasan kebutuhan utama yang ditangkap AI dari deskripsi Anda</p>
                        </div>
                    </div>

                    <p class="text-sm sm:text-base text-gray-800 leading-relaxed bg-white p-4 sm:p-5 rounded-xl border border-rose-100 shadow-2xs" x-text="result?.pemahaman_ringkas"></p>

                    <div class="mt-4 flex flex-wrap gap-2 items-center text-xs text-gray-600">
                        <span class="font-bold text-gray-800 mr-1">Layanan yang Disarankan:</span>
                        <template x-for="(layanan, idx) in result?.layanan_disarankan || []" :key="idx">
                            <span class="bg-white px-3 py-1.5 rounded-full border border-rose-200 text-rose-800 font-semibold shadow-2xs inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <span x-text="layanan"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- 2. TIGA DESTINASI PILIHAN DENGAN GAMBAR -->
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
                        <div>
                            <h4 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                                Rekomendasi Destinasi untuk Perjalanan Anda
                            </h4>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Dipilih berdasarkan karakter rombongan, tujuan kegiatan, dan kenyamanan perjalanan</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <template x-for="(dest, idx) in result?.destinasi || []" :key="idx">
                            <div class="border border-gray-200 rounded-2xl bg-white hover:border-red-300 hover:shadow-lg transition-all duration-200 flex flex-col justify-between overflow-hidden group">
                                <div>
                                    <!-- Gambar Hero Destinasi -->
                                    <div class="relative h-44 w-full bg-gray-100 overflow-hidden">
                                        <img
                                            :src="dest.gambar_url || '{{ asset('images/figma/hero-solo.png') }}'"
                                            :alt="dest.nama"
                                            loading="lazy"
                                            onerror="this.onerror=null;this.src='{{ asset('images/figma/hero-solo.png') }}';"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                        >
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"></div>

                                        <!-- Badge Peringkat -->
                                        <span class="absolute top-3 left-3 h-7 px-2.5 rounded-full bg-white/95 text-[#d32f2f] text-xs font-extrabold inline-flex items-center gap-1 shadow-sm">
                                            <span x-text="'Pilihan #' + (idx + 1)"></span>
                                        </span>

                                        <!-- Badge Kecocokan -->
                                        <span class="absolute top-3 right-3 h-7 px-2.5 rounded-full bg-[#d32f2f]/95 text-white text-xs font-bold inline-flex items-center shadow-sm" x-text="dest.kecocokan + '% Cocok'"></span>

                                        <!-- Nama Destinasi di atas gradasi bawah gambar untuk keterbacaan instan -->
                                        <div class="absolute bottom-3 left-4 right-4">
                                            <h5 class="font-extrabold text-white text-base sm:text-lg leading-snug drop-shadow-sm" x-text="dest.nama"></h5>
                                        </div>
                                    </div>

                                    <!-- Alasan Pemilihan -->
                                    <div class="p-5 pb-4">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1.5">Alasan Direkomendasikan</p>
                                        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed" x-text="dest.alasan"></p>
                                    </div>
                                </div>

                                <!-- Indikator Kesesuaian -->
                                <div class="px-5 pb-5 pt-3 border-t border-gray-100 bg-gray-50/50">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="text-gray-500 font-medium">Tingkat Kesesuaian Cerita</span>
                                        <span class="font-extrabold text-[#d32f2f]" x-text="dest.kecocokan + '%'"></span>
                                    </div>
                                    <div class="w-full bg-gray-200/80 rounded-full h-2 overflow-hidden">
                                        <div class="bg-[#d32f2f] h-2 rounded-full transition-all duration-500" :style="'width: ' + dest.kecocokan + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3. SUSUNAN HARI KEGIATAN (ITINERARY TIMELINE) -->
                <div x-show="result?.hari && result.hari.length > 0" class="pt-2">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-4">
                        <div>
                            <h4 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                                Gambaran Rencana Hari Kegiatan
                            </h4>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Pembagian alur kegiatan harian yang fleksibel untuk disesuaikan kembali bersama tim kami</p>
                        </div>
                    </div>

                    <!-- Tab Hari Selector -->
                    <div class="flex border-b border-gray-200 space-x-2 mb-5 overflow-x-auto pb-1 scrollbar-none">
                        <template x-for="day in result?.hari || []" :key="day.hari">
                            <button type="button" @click="activeDay = day.hari"
                                :class="activeDay === day.hari ? 'border-[#d32f2f] text-[#d32f2f] bg-red-50/80 font-bold' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-50'"
                                class="py-2.5 px-4 rounded-t-xl border-b-2 text-xs sm:text-sm whitespace-nowrap transition cursor-pointer inline-flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" :class="activeDay === day.hari ? 'bg-[#d32f2f]' : 'bg-gray-300'"></span>
                                <span x-text="'Hari ' + day.hari"></span>
                            </button>
                        </template>
                    </div>

                    <!-- Isi Kegiatan Hari Terpilih dengan Timeline UI -->
                    <template x-for="day in result?.hari || []" :key="day.hari">
                        <div x-show="activeDay === day.hari" class="bg-gray-50/90 rounded-2xl p-5 sm:p-6 border border-gray-200">
                            <div class="flex flex-wrap items-center gap-2.5 mb-5">
                                <span class="px-3 py-1 rounded-lg bg-[#d32f2f] text-white font-bold text-xs" x-text="'Hari ' + day.hari"></span>
                                <h5 class="font-extrabold text-gray-900 text-sm sm:text-base" x-text="day.judul"></h5>
                            </div>

                            <div class="relative pl-7 sm:pl-9 space-y-3.5 before:content-[''] before:absolute before:left-2.5 sm:before:left-3.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-red-200">
                                <template x-for="(keg, kidx) in day.kegiatan" :key="kidx">
                                    <div class="relative flex items-start gap-3">
                                        <div class="absolute -left-7 sm:-left-9 top-2 w-5 h-5 rounded-full bg-white border-2 border-[#d32f2f] text-[#d32f2f] text-[10px] font-bold flex items-center justify-center shadow-2xs" x-text="kidx + 1"></div>
                                        <div class="bg-white p-4 rounded-xl border border-gray-200/90 shadow-2xs w-full">
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1" x-text="'Agenda ' + (kidx + 1)"></div>
                                            <div class="text-xs sm:text-sm text-gray-800 leading-relaxed font-medium" x-text="keg"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- 4. PERTANYAAN LANJUTAN DARI AI -->
                <div x-show="result?.pertanyaan_lanjutan && result.pertanyaan_lanjutan.length > 0" class="bg-gray-50 p-5 sm:p-6 rounded-2xl border border-gray-200">
                    <div class="flex items-center gap-2.5 mb-3.5">
                        <div class="w-8 h-8 rounded-lg bg-red-100 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-[#d32f2f]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div>
                            <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800">Pertanyaan Pendukung untuk Konsultasi Resmi</h4>
                            <p class="text-xs text-gray-500">Detail tambahan yang membantu tim kami menyiapkan penawaran lebih akurat</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <template x-for="(tanya, tidx) in result.pertanyaan_lanjutan" :key="tidx">
                            <div class="bg-white p-3.5 rounded-xl border border-gray-200/80 flex items-start gap-2.5 text-xs sm:text-sm text-gray-700 leading-relaxed shadow-2xs">
                                <span class="w-5 h-5 rounded-full bg-red-50 text-[#d32f2f] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5" x-text="tidx + 1"></span>
                                <span x-text="tanya"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 5. DISCLAIMER RESMI (REQ-ITN-09 & R2) -->
                <div class="text-[11px] text-gray-600 bg-amber-50/70 border border-amber-200 p-4 rounded-2xl leading-relaxed flex items-start space-x-2.5">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <strong class="font-bold text-amber-900">Pemberitahuan Resmi:</strong>
                        <span x-text="result?.disclaimer"></span>
                    </div>
                </div>

                <!-- 6. TOMBOL AKSI LENGKAP (Symmetrical, Consistent & User Friendly) -->
                <div class="pt-6 border-t border-gray-200 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 w-full lg:w-auto">
                        <!-- Pesan & Deal Harga (CHG-02: Gerbang Login) -->
                        <a :href="'{{ route('order.gate') }}?cerita=' + encodeURIComponent(story) + '&tipe=' + encodeURIComponent(tipeKlien || '') + '&durasi=' + encodeURIComponent(durasiHari || '')"
                            class="h-12 px-6 bg-[#d32f2f] hover:bg-[#b71c1c] text-white font-bold text-sm rounded-xl shadow-md shadow-red-600/20 hover:shadow-lg text-center transition-all inline-flex items-center justify-center gap-2">
                            <span>Pesan & Kunci Tanggal</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>

                        <!-- Konsultasi Gratis dengan Admin -->
                        <a :href="'{{ route('consultation.create') }}?cerita=' + encodeURIComponent(story) + '&tipe=' + encodeURIComponent(tipeKlien || '') + '&durasi=' + encodeURIComponent(durasiHari || '')"
                            class="h-12 px-5 bg-white hover:bg-gray-50 text-gray-800 border border-gray-300 font-bold text-sm rounded-xl shadow-xs text-center transition-all inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 text-[#d32f2f] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            <span>Konsultasi Web</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 w-full lg:w-auto">
                        <!-- Ubah Cerita -->
                        <button type="button" @click="scrollToForm()"
                            class="h-12 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm rounded-xl text-center transition-all inline-flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            <span>Ubah Cerita</span>
                        </button>

                        <!-- Diskusi Cepat via WhatsApp (CHG-10) -->
                        <a :href="'https://wa.me/{{ $whatsappNumber }}?text=' + encodeURIComponent('Halo Tim Empirise Jalan-Jalan, saya ingin berdiskusi mengenai rencana kegiatan kami: ' + story.substring(0, 200))"
                            target="_blank" rel="noopener noreferrer"
                            class="h-12 px-5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-xs text-center transition-all inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
