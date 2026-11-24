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
    <div class="page-shell max-w-5xl mx-auto px-4 sm:px-6">
        <!-- Section Header -->
        <div class="text-center max-w-3xl mx-auto mb-10 sm:mb-12">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-semibold bg-red-50 text-[#d32f2f] border border-red-200/80 shadow-xs mb-3.5 transition-all">
                <span class="inline-block w-2 h-2 rounded-full bg-[#d32f2f] animate-pulse"></span>
                <span>Eksplorasi Ide & Rencana Kegiatan</span>
                <span class="text-neutral-300">|</span>
                <span class="text-neutral-600 font-normal">Gratis Tanpa Login</span>
            </div>

            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-neutral-900 tracking-tight leading-tight">
                Ceritakan Rencana Anda, <br class="hidden sm:inline">
                <span class="text-[#d32f2f]">AI Kami Memahami Dulu Kebutuhannya</span>
            </h2>

            <p class="mt-3 text-sm sm:text-base text-neutral-600 leading-relaxed max-w-2xl mx-auto">
                Tuliskan gambaran perjalanan, suasana yang dicari, atau kebutuhan rombongan Anda. AI konsultan Empirise akan merangkum esensi kebutuhan, merekomendasikan destinasi terbaik, dan merancang draf jadwal secara instan tanpa biaya.
            </p>

            <!-- 3 Langkah Alur (CHG-01 Bagian 3.5) -->
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3 text-left">
                <div class="p-4 rounded-2xl bg-gray-50/80 border border-gray-200 shadow-xs flex items-center space-x-3.5">
                    <div class="w-9 h-9 rounded-xl bg-red-100 text-[#d32f2f] flex items-center justify-center font-bold text-sm shrink-0">
                        1
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-900">1. Ceritakan Rencana</p>
                        <p class="text-[11px] text-gray-500">Anggota, segmen, suasana yang dicari</p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-gray-50/80 border border-gray-200 shadow-xs flex items-center space-x-3.5">
                    <div class="w-9 h-9 rounded-xl bg-red-100 text-[#d32f2f] flex items-center justify-center font-bold text-sm shrink-0">
                        2
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-900">2. Rekomendasi & Itinerary</p>
                        <p class="text-[11px] text-gray-500">3 destinasi cocok & draf jadwal hari</p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-gray-50/80 border border-gray-200 shadow-xs flex items-center space-x-3.5">
                    <div class="w-9 h-9 rounded-xl bg-gray-200 text-gray-700 flex items-center justify-center font-bold text-sm shrink-0">
                        3
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-900">3. Pesan & Proposal Resmi</p>
                        <p class="text-[11px] text-gray-500">Kunci tanggal & negosiasi harga deal</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Card Input Cerita -->
        <div id="form-cerita-klien" class="bg-white rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-200 p-6 sm:p-8 lg:p-10 transition-all">
            <!-- 1. Pilihan "Anda Mewakili Siapa" (Segmen Klien - CHG-01 & CHG-08) -->
            <div class="mb-7">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-3">
                    <label class="block text-xs sm:text-sm font-extrabold uppercase tracking-wider text-gray-900">
                        Anda Mewakili Siapa? <span class="text-gray-500 font-normal lowercase">(pilih segmen rombongan)</span>
                    </label>
                    <span class="text-xs font-medium text-gray-500">Klik salah satu tombol di bawah</span>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3" role="radiogroup" aria-label="Segmen rombongan">
                    <!-- Korporat -->
                    <button type="button" @click="tipeKlien = (tipeKlien === 'korporat' ? '' : 'korporat')"
                        :aria-checked="tipeKlien === 'korporat' ? 'true' : 'false'"
                        role="radio"
                        :class="tipeKlien === 'korporat'
                            ? 'bg-[#d32f2f] border-[#d32f2f] text-white shadow-md shadow-red-600/30 ring-2 ring-red-600/20'
                            : 'bg-white border-gray-300 text-gray-900 hover:border-red-400 hover:bg-red-50/30 shadow-xs'"
                        class="cursor-pointer p-3.5 sm:p-4 rounded-2xl border-2 text-left transition-all duration-200 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div :class="tipeKlien === 'korporat' ? 'bg-white text-[#d32f2f]' : 'bg-red-50 text-[#d32f2f] border border-red-100 group-hover:bg-red-100'"
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            </div>
                            <div class="truncate">
                                <p class="text-sm font-extrabold tracking-tight" :class="tipeKlien === 'korporat' ? 'text-white' : 'text-gray-900'">Korporat</p>
                                <p class="text-xs truncate font-medium" :class="tipeKlien === 'korporat' ? 'text-red-100' : 'text-gray-500'">Outing & Gathering</p>
                            </div>
                        </div>
                        <div class="shrink-0 ml-2">
                            <div :class="tipeKlien === 'korporat' ? 'bg-white text-[#d32f2f] border-white' : 'border-gray-400 bg-white group-hover:border-red-500'"
                                class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all">
                                <template x-if="tipeKlien === 'korporat'">
                                    <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                </template>
                            </div>
                        </div>
                    </button>

                    <!-- Kampus -->
                    <button type="button" @click="tipeKlien = (tipeKlien === 'kampus' ? '' : 'kampus')"
                        :aria-checked="tipeKlien === 'kampus' ? 'true' : 'false'"
                        role="radio"
                        :class="tipeKlien === 'kampus'
                            ? 'bg-[#d32f2f] border-[#d32f2f] text-white shadow-md shadow-red-600/30 ring-2 ring-red-600/20'
                            : 'bg-white border-gray-300 text-gray-900 hover:border-red-400 hover:bg-red-50/30 shadow-xs'"
                        class="cursor-pointer p-3.5 sm:p-4 rounded-2xl border-2 text-left transition-all duration-200 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div :class="tipeKlien === 'kampus' ? 'bg-white text-[#d32f2f]' : 'bg-red-50 text-[#d32f2f] border border-red-100 group-hover:bg-red-100'"
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                            </div>
                            <div class="truncate">
                                <p class="text-sm font-extrabold tracking-tight" :class="tipeKlien === 'kampus' ? 'text-white' : 'text-gray-900'">Kampus</p>
                                <p class="text-xs truncate font-medium" :class="tipeKlien === 'kampus' ? 'text-red-100' : 'text-gray-500'">Studi & Mahasiswa</p>
                            </div>
                        </div>
                        <div class="shrink-0 ml-2">
                            <div :class="tipeKlien === 'kampus' ? 'bg-white text-[#d32f2f] border-white' : 'border-gray-400 bg-white group-hover:border-red-500'"
                                class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all">
                                <template x-if="tipeKlien === 'kampus'">
                                    <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                </template>
                            </div>
                        </div>
                    </button>

                    <!-- Instansi -->
                    <button type="button" @click="tipeKlien = (tipeKlien === 'instansi' ? '' : 'instansi')"
                        :aria-checked="tipeKlien === 'instansi' ? 'true' : 'false'"
                        role="radio"
                        :class="tipeKlien === 'instansi'
                            ? 'bg-[#d32f2f] border-[#d32f2f] text-white shadow-md shadow-red-600/30 ring-2 ring-red-600/20'
                            : 'bg-white border-gray-300 text-gray-900 hover:border-red-400 hover:bg-red-50/30 shadow-xs'"
                        class="cursor-pointer p-3.5 sm:p-4 rounded-2xl border-2 text-left transition-all duration-200 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div :class="tipeKlien === 'instansi' ? 'bg-white text-[#d32f2f]' : 'bg-red-50 text-[#d32f2f] border border-red-100 group-hover:bg-red-100'"
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                            </div>
                            <div class="truncate">
                                <p class="text-sm font-extrabold tracking-tight" :class="tipeKlien === 'instansi' ? 'text-white' : 'text-gray-900'">Instansi</p>
                                <p class="text-xs truncate font-medium" :class="tipeKlien === 'instansi' ? 'text-red-100' : 'text-gray-500'">Dinas & Pegawai</p>
                            </div>
                        </div>
                        <div class="shrink-0 ml-2">
                            <div :class="tipeKlien === 'instansi' ? 'bg-white text-[#d32f2f] border-white' : 'border-gray-400 bg-white group-hover:border-red-500'"
                                class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all">
                                <template x-if="tipeKlien === 'instansi'">
                                    <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                </template>
                            </div>
                        </div>
                    </button>

                    <!-- Komunitas / Umum -->
                    <button type="button" @click="tipeKlien = (tipeKlien === 'umum' ? '' : 'umum')"
                        :aria-checked="tipeKlien === 'umum' ? 'true' : 'false'"
                        role="radio"
                        :class="tipeKlien === 'umum'
                            ? 'bg-[#d32f2f] border-[#d32f2f] text-white shadow-md shadow-red-600/30 ring-2 ring-red-600/20'
                            : 'bg-white border-gray-300 text-gray-900 hover:border-red-400 hover:bg-red-50/30 shadow-xs'"
                        class="cursor-pointer p-3.5 sm:p-4 rounded-2xl border-2 text-left transition-all duration-200 flex items-center justify-between group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div :class="tipeKlien === 'umum' ? 'bg-white text-[#d32f2f]' : 'bg-red-50 text-[#d32f2f] border border-red-100 group-hover:bg-red-100'"
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            </div>
                            <div class="truncate">
                                <p class="text-sm font-extrabold tracking-tight" :class="tipeKlien === 'umum' ? 'text-white' : 'text-gray-900'">Komunitas / Umum</p>
                                <p class="text-xs truncate font-medium" :class="tipeKlien === 'umum' ? 'text-red-100' : 'text-gray-500'">Keluarga & Reuni</p>
                            </div>
                        </div>
                        <div class="shrink-0 ml-2">
                            <div :class="tipeKlien === 'umum' ? 'bg-white text-[#d32f2f] border-white' : 'border-gray-400 bg-white group-hover:border-red-500'"
                                class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all">
                                <template x-if="tipeKlien === 'umum'">
                                    <svg class="w-3.5 h-3.5 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                </template>
                            </div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- 2. Durasi & Hasil yang Diinginkan (CHG-08) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-7">
                <!-- Durasi Kegiatan -->
                <div>
                    <label for="input-durasi-hari" class="block text-xs sm:text-sm font-extrabold uppercase tracking-wider text-gray-900 mb-2.5">
                        Perkiraan Durasi Kegiatan
                    </label>
                    <div class="flex items-center space-x-2.5">
                        <div class="flex rounded-2xl bg-gray-100 p-1 border-2 border-gray-200">
                            <button type="button" @click="durasiHari = 1" :class="durasiHari === 1 ? 'bg-[#d32f2f] text-white font-bold shadow-xs' : 'text-gray-700 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-xl transition cursor-pointer">1 Hari</button>
                            <button type="button" @click="durasiHari = 2" :class="durasiHari === 2 ? 'bg-[#d32f2f] text-white font-bold shadow-xs' : 'text-gray-700 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-xl transition cursor-pointer">2 Hari</button>
                            <button type="button" @click="durasiHari = 3" :class="durasiHari === 3 ? 'bg-[#d32f2f] text-white font-bold shadow-xs' : 'text-gray-700 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-xl transition cursor-pointer">3 Hari</button>
                            <button type="button" @click="durasiHari = 4" :class="durasiHari === 4 ? 'bg-[#d32f2f] text-white font-bold shadow-xs' : 'text-gray-700 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-xl transition cursor-pointer">4 Hari</button>
                        </div>
                        <div class="flex items-center space-x-1.5">
                            <input id="input-durasi-hari" type="number" min="1" max="14" x-model.number="durasiHari" class="w-16 px-2.5 py-1.5 text-xs text-center font-bold text-gray-900 rounded-xl border-2 border-gray-300 focus:ring-2 focus:ring-[#d32f2f] focus:border-[#d32f2f]">
                            <span class="text-xs text-gray-600 font-medium">hari</span>
                        </div>
                    </div>
                </div>

                <!-- Hasil yang Ingin Dicapai (CHG-08) -->
                <div>
                    <label class="block text-xs sm:text-sm font-extrabold uppercase tracking-wider text-gray-900 mb-2.5">
                        Fokus Hasil yang Diinginkan <span class="text-gray-500 font-normal lowercase">(opsional)</span>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="toggleHasil('Bonding & Keakraban')"
                            :class="hasilDiinginkan === 'Bonding & Keakraban' ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300'"
                            class="px-3 py-1.5 rounded-xl text-xs font-medium border-2 transition cursor-pointer">
                            🤝 Bonding
                        </button>
                        <button type="button" @click="toggleHasil('Refreshing & Relaksasi')"
                            :class="hasilDiinginkan === 'Refreshing & Relaksasi' ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300'"
                            class="px-3 py-1.5 rounded-xl text-xs font-medium border-2 transition cursor-pointer">
                            🌿 Refreshing
                        </button>
                        <button type="button" @click="toggleHasil('Edukasi & Wawasan')"
                            :class="hasilDiinginkan === 'Edukasi & Wawasan' ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300'"
                            class="px-3 py-1.5 rounded-xl text-xs font-medium border-2 transition cursor-pointer">
                            🎓 Edukasi
                        </button>
                        <button type="button" @click="toggleHasil('Petualangan & Outbound')"
                            :class="hasilDiinginkan === 'Petualangan & Outbound' ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300'"
                            class="px-3 py-1.5 rounded-xl text-xs font-medium border-2 transition cursor-pointer">
                            ⚡ Outbound
                        </button>
                        <button type="button" @click="toggleHasil('Kuliner & Budaya')"
                            :class="hasilDiinginkan === 'Kuliner & Budaya' ? 'bg-[#d32f2f] text-white border-[#d32f2f] font-bold shadow-xs' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300'"
                            class="px-3 py-1.5 rounded-xl text-xs font-medium border-2 transition cursor-pointer">
                            🍲 Kuliner
                        </button>
                    </div>
                </div>
            </div>

            <!-- 3. Contoh Cerita Cepat Sekali Klik -->
            <div class="mb-6">
                <div class="flex items-center space-x-1.5 mb-2.5">
                    <svg class="w-4 h-4 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path></svg>
                    <span class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">
                        Inspirasi Cepat (Klik untuk mencoba):
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <template x-for="(sample, idx) in samples" :key="idx">
                        <button type="button" @click="applySample(sample)"
                            class="text-left p-3 rounded-2xl border-2 border-gray-200 bg-gray-50/60 hover:bg-red-50/50 hover:border-red-300 hover:shadow-xs transition cursor-pointer group">
                            <p class="text-xs font-bold text-gray-900 group-hover:text-[#d32f2f] transition truncate" x-text="sample.label"></p>
                            <p class="text-[11px] text-gray-500 font-medium mt-0.5" x-html="sample.tag"></p>
                        </button>
                    </template>
                </div>
            </div>

            <!-- 4. Textarea Cerita Rencana -->
            <div class="mb-5">
                <div class="flex items-center justify-between mb-2">
                    <label for="textarea-cerita" class="block text-xs sm:text-sm font-extrabold uppercase tracking-wider text-gray-900">
                        Ceritakan Kebutuhan, Rombongan, atau Harapan Anda
                    </label>
                    <button type="button" x-show="story && story.length > 0" @click="resetForm()" class="text-xs font-semibold text-gray-400 hover:text-red-600 transition cursor-pointer">
                        Bersihkan teks
                    </button>
                </div>

                <div class="relative">
                    <textarea id="textarea-cerita" x-model="story" rows="4" maxlength="1500"
                        placeholder="Contoh: Kami dari divisi marketing 35 orang berencana mengadakan outbound & gathering ke daerah sejuk selama 3 hari. Kami mencari villa/hotel yang nyaman, ada fun games kebersamaan tanpa terlalu menguras fisik, plus wisata kuliner khas dan gala dinner..."
                        class="w-full px-4 py-3.5 text-sm text-gray-900 bg-white border-2 border-gray-300 rounded-2xl focus:ring-2 focus:ring-[#d32f2f]/20 focus:border-[#d32f2f] transition resize-y leading-relaxed"></textarea>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mt-2.5 text-xs text-gray-500">
                    <div class="flex items-center space-x-1.5 text-gray-500">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        <span>Privasi Terjaga: Nama dan kontak disamarkan otomatis sebelum diproses.</span>
                    </div>
                    <div class="font-bold text-gray-700 text-right">
                        <span x-text="(story ? story.length : 0)"></span> <span class="text-gray-400 font-normal">/ 1500 karakter</span>
                    </div>
                </div>
            </div>

            <!-- Pesan Error / Validasi -->
            <div x-show="errorMessage" x-cloak class="p-3.5 mb-5 text-xs text-red-700 bg-red-50 rounded-2xl border-2 border-red-200 flex items-start space-x-2">
                <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span x-text="errorMessage"></span>
            </div>

            <!-- Tombol Submit Action -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-gray-100">
                <div class="text-xs text-gray-500 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Tanpa komitmen biaya &bull; Draf awal dapat disesuaikan tim konsultan</span>
                </div>

                <button type="button" @click="submitStory()" :disabled="loading"
                    class="w-full sm:w-auto px-7 py-3.5 bg-[#d32f2f] hover:bg-[#b71c1c] text-white font-extrabold text-sm rounded-full shadow-md shadow-red-600/25 hover:shadow-lg transition-all inline-flex items-center justify-center space-x-2.5 disabled:opacity-60 cursor-pointer">
                    <template x-if="!loading">
                        <span class="inline-flex items-center space-x-2">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Analisis Cerita & Buat Rekomendasi</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                    </template>
                    <template x-if="loading">
                        <span class="inline-flex items-center space-x-2">
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>AI Sedang Membaca & Memahami Cerita Anda...</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>

        <!-- HASIL REKOMENDASI AI (Dihasilkan Dinamis) -->
        <div id="hasil-rekomendasi-ai" x-show="result" x-cloak class="mt-12 bg-white rounded-3xl shadow-xl shadow-gray-200/60 border border-gray-200 overflow-hidden transition-all duration-300">
            <!-- Header Hasil dengan Gradient Empirise & Badge Gambaran Awal -->
            <div class="bg-gradient-to-r from-[#d32f2f] via-[#c62828] to-[#991b1b] p-6 sm:p-8 text-white relative">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/20 text-white tracking-wide uppercase shadow-xs">
                            ✨ Gambaran Awal &bull; Rekomendasi AI
                        </span>
                    </div>
                    <span class="text-xs text-white/90 bg-black/20 px-3 py-1 rounded-full font-medium">
                        Tanpa Komitmen Biaya
                    </span>
                </div>
                <h3 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight">
                    Konsep & Gambaran Rencana Perjalanan Anda
                </h3>
                <p class="text-xs sm:text-sm text-white/80 mt-1 max-w-2xl">
                    Dirancang secara instan oleh AI Empirise berdasarkan kebutuhan spesifik dan preferensi cerita yang Anda sampaikan.
                </p>
            </div>

            <div class="p-6 sm:p-8 lg:p-10 space-y-8">
                <!-- 1. YANG KAMI PAHAMI DARI CERITA ANDA (CHG-01 Wajib) -->
                <div class="bg-gradient-to-br from-rose-50/70 via-white to-amber-50/30 border-2 border-rose-200/70 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center space-x-2 text-[#d32f2f] font-bold text-sm mb-3">
                        <div class="w-7 h-7 rounded-lg bg-red-100 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-[#d32f2f]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                            </svg>
                        </div>
                        <span class="tracking-tight">Yang Kami Pahami dari Cerita Anda</span>
                    </div>

                    <p class="text-sm sm:text-base text-gray-800 leading-relaxed italic bg-white/80 p-4 rounded-xl border border-rose-100 shadow-2xs" x-text="result?.pemahaman_ringkas"></p>
                    
                    <div class="mt-4 flex flex-wrap gap-2 items-center text-xs text-gray-600">
                        <span class="font-bold text-gray-800">Layanan yang Disarankan:</span>
                        <template x-for="(layanan, idx) in result?.layanan_disarankan || []" :key="idx">
                            <span class="bg-white px-3 py-1 rounded-full border border-rose-200 text-rose-800 font-semibold shadow-2xs inline-flex items-center space-x-1">
                                <svg class="w-3 h-3 text-[#d32f2f]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                <span x-text="layanan"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- 2. TIGA DESTINASI PILIHAN (CHG-07 Destinasi Bebas / Database) -->
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h4 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                                Tiga Destinasi yang Paling Sesuai
                            </h4>
                            <p class="text-xs text-gray-500">Dipilih berdasarkan kesesuaian cerita rombongan dan ketersediaan layanan</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <template x-for="(dest, idx) in result?.destinasi || []" :key="idx">
                            <div class="border-2 border-gray-200 rounded-2xl p-5 bg-white hover:border-red-300 hover:shadow-md transition flex flex-col justify-between group">
                                <div>
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <span class="w-6 h-6 rounded-full bg-red-100 text-[#d32f2f] text-xs font-bold flex items-center justify-center" x-text="idx + 1"></span>
                                        <span :class="dest.sumber === 'bebas' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200'" class="text-[10px] font-bold uppercase px-2.5 py-0.5 rounded-full border flex items-center space-x-1">
                                            <template x-if="dest.sumber === 'bebas'">
                                                <span>✨ Tujuan Bebas</span>
                                            </template>
                                            <template x-if="dest.sumber !== 'bebas'">
                                                <span>✓ Database Resmi</span>
                                            </template>
                                        </span>
                                    </div>
                                    <h5 class="font-extrabold text-gray-900 text-base group-hover:text-[#d32f2f] transition mb-2" x-text="dest.nama"></h5>
                                    <p class="text-xs text-gray-600 leading-relaxed mb-4" x-text="dest.alasan"></p>
                                </div>

                                <div class="pt-3 border-t border-gray-100">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="text-gray-500 font-medium">Tingkat Kesesuaian</span>
                                        <span class="font-extrabold text-[#d32f2f]" x-text="dest.kecocokan + '%'"></span>
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-[#d32f2f] h-1.5 rounded-full" :style="'width: ' + dest.kecocokan + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3. SUSUNAN HARI KEGIATAN (ITINERARY TIMELINE) -->
                <div x-show="result?.hari && result.hari.length > 0" class="pt-2">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h4 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                                Gambaran Rencana Hari Kegiatan
                            </h4>
                            <p class="text-xs text-gray-500">Estimasi pembagian kegiatan per hari yang fleksibel disesuaikan</p>
                        </div>
                    </div>

                    <!-- Tab Hari Selector -->
                    <div class="flex border-b border-gray-200 space-x-2 mb-5 overflow-x-auto pb-1 scrollbar-none">
                        <template x-for="day in result?.hari || []" :key="day.hari">
                            <button type="button" @click="activeDay = day.hari"
                                :class="activeDay === day.hari ? 'border-[#d32f2f] text-[#d32f2f] bg-red-50/70 font-bold' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-50'"
                                class="py-2.5 px-4 rounded-t-xl border-b-2 text-xs sm:text-sm whitespace-nowrap transition cursor-pointer flex items-center space-x-1.5">
                                <span class="w-2 h-2 rounded-full" :class="activeDay === day.hari ? 'bg-[#d32f2f]' : 'bg-gray-300'"></span>
                                <span x-text="'Hari ' + day.hari"></span>
                            </button>
                        </template>
                    </div>

                    <!-- Isi Kegiatan Hari Terpilih dengan Timeline UI -->
                    <template x-for="day in result?.hari || []" :key="day.hari">
                        <div x-show="activeDay === day.hari" class="bg-gray-50 rounded-2xl p-5 sm:p-6 border border-gray-200">
                            <div class="flex items-center space-x-2.5 mb-4">
                                <span class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold text-xs" x-text="'Hari ' + day.hari"></span>
                                <h5 class="font-extrabold text-gray-900 text-sm sm:text-base" x-text="day.judul"></h5>
                            </div>

                            <div class="relative pl-6 sm:pl-8 space-y-3.5 before:content-[''] before:absolute before:left-2 sm:before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-red-200">
                                <template x-for="(keg, kidx) in day.kegiatan" :key="kidx">
                                    <div class="relative flex items-start space-x-3">
                                        <div class="absolute -left-6 sm:-left-8 top-1.5 w-3 h-3 rounded-full bg-white border-2 border-[#d32f2f]"></div>
                                        <div class="bg-white p-3.5 rounded-xl border border-gray-200 shadow-2xs w-full text-xs sm:text-sm text-gray-700 leading-relaxed font-medium" x-text="keg"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- 4. PERTANYAAN LANJUTAN DARI AI -->
                <div x-show="result?.pertanyaan_lanjutan && result.pertanyaan_lanjutan.length > 0" class="bg-gray-50 p-5 rounded-2xl border border-gray-200">
                    <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-gray-800 mb-2">
                        <svg class="w-4 h-4 text-[#d32f2f]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Pertanyaan Pendukung untuk Konsultasi Resmi:</span>
                    </div>
                    <ul class="space-y-1.5 text-xs text-gray-700 list-none">
                        <template x-for="(tanya, tidx) in result.pertanyaan_lanjutan" :key="tidx">
                            <li class="flex items-start space-x-2">
                                <span class="text-[#d32f2f] font-bold">&bull;</span>
                                <span x-text="tanya"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- 5. DISCLAIMER RESMI (REQ-ITN-09 & R2) -->
                <div class="text-[11px] text-gray-600 bg-amber-50/70 border border-amber-200 p-4 rounded-2xl leading-relaxed flex items-start space-x-2.5">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <strong class="font-bold text-amber-900">Pemberitahuan Resmi:</strong>
                        <span x-text="result?.disclaimer"></span>
                    </div>
                </div>

                <!-- 6. TOMBOL AKSI LENGKAP (CHG-01 3.5 & CHG-02) -->
                <div class="pt-6 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                        <!-- Pesan & Deal Harga (CHG-02: Gerbang Login) -->
                        <a :href="'{{ route('order.gate') }}?cerita=' + encodeURIComponent(story) + '&tipe=' + encodeURIComponent(tipeKlien || '') + '&durasi=' + encodeURIComponent(durasiHari || '')"
                            class="w-full sm:w-auto px-6 py-3.5 bg-[#d32f2f] hover:bg-[#b71c1c] text-white font-bold text-sm rounded-full shadow-md shadow-red-600/25 hover:shadow-lg text-center transition inline-flex items-center justify-center space-x-2">
                            <span>Pesan & Kunci Tanggal</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>

                        <!-- Konsultasi Gratis dengan Admin -->
                        <a :href="'{{ route('consultation.create') }}?cerita=' + encodeURIComponent(story) + '&tipe=' + encodeURIComponent(tipeKlien || '') + '&durasi=' + encodeURIComponent(durasiHari || '')"
                            class="w-full sm:w-auto px-5 py-3.5 bg-white hover:bg-gray-50 text-gray-800 border-2 border-gray-300 font-bold text-sm rounded-full shadow-xs text-center transition inline-flex items-center justify-center space-x-2">
                            <span>Konsultasi Gratis via Web</span>
                        </a>
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                        <!-- Ubah Cerita -->
                        <button type="button" @click="scrollToForm()"
                            class="w-full sm:w-auto px-4 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-full text-center transition inline-flex items-center justify-center space-x-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            <span>Ubah Cerita</span>
                        </button>

                        <!-- Diskusi Cepat via WhatsApp (CHG-10) -->
                        <a :href="'https://wa.me/{{ $whatsappNumber }}?text=' + encodeURIComponent('Halo Tim Empirise Jalan-Jalan, saya ingin berdiskusi mengenai rencana kegiatan kami: ' + story.substring(0, 200))"
                            target="_blank" rel="noopener noreferrer"
                            class="w-full sm:w-auto px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-full shadow-xs text-center transition inline-flex items-center justify-center space-x-2">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
