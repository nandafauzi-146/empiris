@props(['embedded' => false])

<section @class([
    'pt-2' => $embedded,
    'content-section border-b border-neutral-200/80 bg-white dark:border-white/10 dark:bg-[#0d0d11]' => ! $embedded,
]) id="rencana-ai" x-data="{
    story: '',
    tipeKlien: '',
    durasiHari: 2,
    customDurationMode: false,
    hasilDiinginkan: '',
    selectedHasil: [],
    activeSampleLabel: '',
    sampleAppliedFeedback: false,
    sampleFeedbackTimer: null,
    loading: false,
    errorMessage: '',
    result: null,
    activeDay: 1,
    customBusActive: true,
    busCapacityFilter: 'all',
    selectedBus: 'big',
    additionalFacilities: [],
    busCatalog: {
        hiace: {
            name: 'HiAce Commuter',
            seats: '12–14 kursi',
            tagline: 'Ringkas dan fleksibel untuk rombongan kecil.',
            standardFacilities: ['AC', 'Reclining seat', 'Audio USB', 'Charger']
        },
        elf: {
            name: 'Elf Long',
            seats: '17–19 kursi',
            tagline: 'Ideal untuk trip keluarga atau tim divisi.',
            standardFacilities: ['AC', 'TV', 'DVD', 'Charger']
        },
        medium: {
            name: 'Medium Bus',
            seats: '29–35 kursi',
            tagline: 'Lincah untuk rombongan menengah dan jalur sempit.',
            standardFacilities: ['AC', 'TV', 'DVD', 'Karaoke', 'Charger']
        },
        executive: {
            name: 'Executive Bus',
            seats: '32–40 kursi',
            tagline: 'Kabin VIP lega dengan legroom lebih luas.',
            standardFacilities: ['AC', 'Smart TV', 'DVD', 'Karaoke', 'USB Tiap Kursi']
        },
        big: {
            name: 'Big Bus',
            seats: '45–50 kursi',
            tagline: 'Pilihan umum untuk study tour dan company outing.',
            standardFacilities: ['AC', 'TV', 'DVD', 'Karaoke', 'Charger']
        },
        double_decker: {
            name: 'Double Decker',
            seats: '50–64 kursi',
            tagline: 'Kapasitas maksimal dua dek untuk rombongan besar.',
            standardFacilities: ['Dual Zone AC', '2× LED TV', 'DVD', 'Karaoke', 'USB Tiap Kursi']
        }
    },
    extraFacilityOptions: [
        'Karaoke',
        'Toilet',
        'USB charger di tiap kursi',
        'Wi-Fi',
        'Selimut & bantal',
        'Kulkas / dispenser',
        'Tirai & lampu baca',
        'Mic untuk pemandu'
    ],
    toggleFacility(opt) {
        if (this.additionalFacilities.includes(opt)) {
            this.additionalFacilities = this.additionalFacilities.filter(f => f !== opt);
        } else {
            this.additionalFacilities.push(opt);
        }
    },
    selectBus(type) {
        this.selectedBus = type === 'shd' ? 'executive' : type;
    },
    bookBus(type) {
        this.customBusActive = true;
        this.selectedBus = type === 'shd' ? 'executive' : type;
        const busInfo = this.busCatalog[this.selectedBus];
        if (this.getStoryWithoutActivityDate().length < 10 && busInfo) {
            const draft = `Sewa ${busInfo.name} (${busInfo.seats}) untuk perjalanan rombongan kami. Mohon informasi ketersediaan unit dan estimasi penawaran.`;
            this.story = this.tanggalRencana
                ? `${draft}\n\nTanggal kegiatan: ${this.formatDisplayDate(this.tanggalRencana)}`
                : draft;
            this.errorMessage = '';
        }
        this.$nextTick(() => {
            const submitBtn = document.getElementById('story-submit-btn');
            if (submitBtn) {
                submitBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                submitBtn.focus({ preventScroll: true });
            }
        });
    },
    datePickerOpen: false,
    tanggalRencana: '',
    tempSelectedDate: '2026-11-25',
    currentCalMonth: 10,
    currentCalYear: 2026,
    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
    monthShortNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
    get calendarTitle() {
        return this.monthNames[this.currentCalMonth] + ' ' + this.currentCalYear;
    },
    get calendarDays() {
        const days = [];
        const firstDayIndex = new Date(this.currentCalYear, this.currentCalMonth, 1).getDay();
        const startingDay = (firstDayIndex === 0) ? 6 : (firstDayIndex - 1);
        const daysInMonth = new Date(this.currentCalYear, this.currentCalMonth + 1, 0).getDate();
        const daysInPrevMonth = new Date(this.currentCalYear, this.currentCalMonth, 0).getDate();

        for (let i = startingDay - 1; i >= 0; i--) {
            days.push({ day: daysInPrevMonth - i, isCurrentMonth: false, dateStr: '', status: 'tersedia' });
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = this.currentCalYear + '-' + String(this.currentCalMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            let status = 'tersedia';
            if (d === 29) {
                status = 'penuh';
            } else if ([13, 27, 30].includes(d)) {
                status = 'terbatas';
            }
            days.push({ day: d, isCurrentMonth: true, dateStr: dateStr, status: status });
        }
        const totalCells = days.length <= 35 ? 35 : 42;
        const remaining = totalCells - days.length;
        for (let d = 1; d <= remaining; d++) {
            days.push({ day: d, isCurrentMonth: false, dateStr: '', status: 'tersedia' });
        }
        return days;
    },
    prevCalMonth() {
        if (this.currentCalMonth === 0) {
            this.currentCalMonth = 11;
            this.currentCalYear--;
        } else {
            this.currentCalMonth--;
        }
    },
    nextCalMonth() {
        if (this.currentCalMonth === 11) {
            this.currentCalMonth = 0;
            this.currentCalYear++;
        } else {
            this.currentCalMonth++;
        }
    },
    selectDate(d) {
        if (!d.isCurrentMonth) return;
        this.tempSelectedDate = d.dateStr;
    },
    getTempDateDisplay() {
        if (!this.tempSelectedDate) return '25 Nov 2026';
        const parts = this.tempSelectedDate.split('-');
        if (parts.length !== 3) return this.tempSelectedDate;
        return parseInt(parts[2]) + ' ' + (this.monthShortNames[parseInt(parts[1]) - 1] || '') + ' ' + parts[0];
    },
    getTempDateStatus() {
        if (!this.tempSelectedDate) return 'tersedia';
        const parts = this.tempSelectedDate.split('-');
        const day = parseInt(parts[2]);
        if (day === 29) return 'penuh';
        if ([13, 27, 30].includes(day)) return 'terbatas';
        return 'tersedia';
    },
    confirmDate() {
        this.setActivityDate(this.tempSelectedDate);
        this.datePickerOpen = false;
    },
    setActivityDate(date) {
        const previousNote = this.tanggalRencana
            ? `Tanggal kegiatan: ${this.formatDisplayDate(this.tanggalRencana)}`
            : '';
        let story = this.story.trimEnd();

        if (previousNote && story.endsWith(previousNote)) {
            story = story.slice(0, -previousNote.length).trimEnd();
        }

        const nextNote = date ? `Tanggal kegiatan: ${this.formatDisplayDate(date)}` : '';
        const updatedStory = `${story}${nextNote ? `${story ? '\n\n' : ''}${nextNote}` : ''}`;

        if (updatedStory.length > 1500) {
            this.errorMessage = 'Cerita maksimal 1500 karakter. Persingkat cerita agar tanggal kegiatan dapat disertakan.';
            return false;
        }

        this.story = updatedStory;
        this.tanggalRencana = date;
        this.errorMessage = '';

        return true;
    },
    formatDisplayDate(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        return parseInt(parts[2]) + ' ' + (this.monthNames[parseInt(parts[1]) - 1] || '') + ' ' + parts[0];
    },
    getStoryWithoutActivityDate() {
        const note = this.tanggalRencana
            ? `Tanggal kegiatan: ${this.formatDisplayDate(this.tanggalRencana)}`
            : '';
        const story = this.story.trim();

        return note && story.endsWith(note)
            ? story.slice(0, -note.length).trim()
            : story;
    },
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
        this.errorMessage = '';
        if (this.tanggalRencana) {
            this.setActivityDate(this.tanggalRencana);
        }
        this.tipeKlien = sample.tipe;
        this.durasiHari = sample.durasi;
        this.customDurationMode = ![1, 2, 3, 4].includes(Number(sample.durasi));
        this.selectedHasil = sample.hasil ? [sample.hasil] : [];
        this.hasilDiinginkan = this.selectedHasil.join(', ');
        this.activeSampleLabel = sample.label;
        this.sampleAppliedFeedback = true;
        if (this.sampleFeedbackTimer) {
            clearTimeout(this.sampleFeedbackTimer);
        }
        this.sampleFeedbackTimer = setTimeout(() => {
            this.sampleAppliedFeedback = false;
        }, 2200);
        this.$nextTick(() => {
            const el = document.getElementById('textarea-cerita');
            if (el) {
                el.focus();
            }
        });
    },
    selectPresetDuration(days) {
        this.durasiHari = days;
        this.customDurationMode = false;
    },
    enableCustomDuration() {
        this.customDurationMode = true;
        if ([1, 2, 3, 4].includes(Number(this.durasiHari)) || !this.durasiHari) {
            this.durasiHari = 5;
        }
        this.$nextTick(() => {
            document.getElementById('durasi-kustom-input')?.focus();
        });
    },
    toggleHasil(label) {
        if (this.selectedHasil.includes(label)) {
            this.selectedHasil = this.selectedHasil.filter(item => item !== label);
        } else {
            this.selectedHasil = [...this.selectedHasil, label];
        }
        this.hasilDiinginkan = this.selectedHasil.join(', ');
    },
    resetForm() {
        this.story = '';
        this.errorMessage = '';
        this.activeSampleLabel = '';
        this.sampleAppliedFeedback = false;
        if (this.tanggalRencana) {
            this.setActivityDate(this.tanggalRencana);
        }
    },
    init() {
        this.datePickerOpen = false;
        const params = new URLSearchParams(window.location.search);
        const ceritaParam = params.get('cerita');
        if (ceritaParam && ceritaParam.trim().length >= 10) {
            this.story = ceritaParam.trim();
        }
        if (params.get('tipe')) {
            this.tipeKlien = params.get('tipe');
        }
        if (params.get('durasi')) {
            this.durasiHari = parseInt(params.get('durasi')) || 2;
            this.customDurationMode = ![1, 2, 3, 4].includes(Number(this.durasiHari));
        }
        const armadaMap = {
            'hiace-commuter': 'hiace',
            hiace: 'hiace',
            'elf-long': 'elf',
            elf: 'elf',
            'medium-bus': 'medium',
            medium: 'medium',
            'executive-bus': 'executive',
            executive: 'executive',
            shd: 'executive',
            'big-bus': 'big',
            big: 'big',
            'double-decker': 'double_decker',
            double_decker: 'double_decker',
        };
        const armadaParam = params.get('armada');
        if (armadaParam && armadaMap[armadaParam]) {
            this.selectedBus = armadaMap[armadaParam];
            this.customBusActive = true;
        }
        const busParam = params.get('bus');
        if (busParam && armadaMap[busParam]) {
            this.selectedBus = armadaMap[busParam];
            this.customBusActive = true;
        }
        if (params.get('fasilitas')) {
            const fas = params.get('fasilitas').split(',').map(s => s.trim()).filter(Boolean);
            if (fas.length > 0) {
                this.additionalFacilities = fas;
            }
        }
        const tglParam = params.get('tanggal');
        if (tglParam && /^\d{4}-\d{2}-\d{2}$/.test(tglParam)) {
            this.tanggalRencana = tglParam;
            this.tempSelectedDate = tglParam;
            this.setActivityDate(tglParam);
        }
    },
    scrollToForm() {
        document.getElementById('form-cerita-klien')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        this.$nextTick(() => {
            document.getElementById('textarea-cerita')?.focus();
        });
    },
    async submitStory() {
        if (this.getStoryWithoutActivityDate().length < 10) {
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
                    hasil_diinginkan: this.hasilDiinginkan || null,
                    tanggal_rencana: this.tanggalRencana || null
                })
            });

            const data = await res.json();
            if (!res.ok) {
                this.errorMessage = data.message || 'Terjadi kendala saat memproses cerita Anda. Silakan coba kembali sesaat lagi.';
            } else {
                this.result = data.data;
                this.activeDay = (this.result.hari && this.result.hari.length > 0) ? this.result.hari[0].hari : 1;
                if (this.result.solusi_armada?.rekomendasi_bus) {
                    const recBus = this.result.solusi_armada.rekomendasi_bus;
                    const mappedRec = recBus === 'shd' ? 'executive' : recBus;
                    if (this.busCatalog[mappedRec]) {
                        this.selectedBus = mappedRec;
                    }
                    if (Array.isArray(this.result.solusi_armada.fasilitas_disarankan) && this.result.solusi_armada.fasilitas_disarankan.length > 0) {
                        this.additionalFacilities = [...this.result.solusi_armada.fasilitas_disarankan];
                    }
                }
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
    <div @class([
        'w-full' => $embedded,
        'page-shell max-w-4xl mx-auto px-4 sm:px-6' => ! $embedded,
    ])>
        <!-- Section Header -->
        <div class="text-center max-w-2xl mx-auto mb-8 sm:mb-10">
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-neutral-900 dark:text-zinc-100 tracking-tight leading-tight">
                Ceritakan Rencana Anda, <br class="hidden sm:inline">
                <span class="text-brand dark:text-rose-400">AI Kami Memahami Dulu Kebutuhannya</span>
            </h2>

            <p class="mt-2.5 text-sm sm:text-base text-neutral-600 dark:text-zinc-400 leading-relaxed">
                Tuliskan kebutuhan rombongan, suasana perjalanan, atau harapan Anda. AI Empirise akan merangkum esensi kebutuhan dan merancang draf rencana awal secara instan.
            </p>
        </div>

        <!-- Form Card Input Cerita (Clean, Intuitive & User Friendly) -->
        <div id="form-cerita-klien" class="bg-white dark:bg-[#16161b] rounded-3xl shadow-none border border-neutral-200/70 dark:border-white/10 p-5 sm:p-8 lg:p-9 space-y-6 transition-[transform,box-shadow,border-color,background-color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
            
            <!-- 1. Textarea Utama Cerita Klien -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <label for="textarea-cerita" class="block text-sm font-bold text-neutral-900 dark:text-zinc-100">
                        Ceritakan Kebutuhan Kegiatan Anda <span class="text-brand dark:text-rose-400">*</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <span x-show="sampleAppliedFeedback" x-cloak
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-400/35 text-[11px] font-semibold transition-opacity duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
                            Contoh diterapkan
                        </span>
                        <button type="button" x-show="story && story.length > 0" @click="resetForm()" class="text-xs font-semibold text-neutral-600 hover:text-brand dark:text-zinc-400 dark:hover:text-rose-300 rounded px-1 py-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-colors duration-200 cursor-pointer">
                            Hapus teks
                        </button>
                    </div>
                </div>

                <div class="relative">
                    <textarea id="textarea-cerita" x-model="story" @input="activeSampleLabel = ''; sampleAppliedFeedback = false" rows="4" maxlength="1500"
                        placeholder="Tuliskan di sini... Contoh: Kami dari kantor 40 orang ingin gathering di Yogya selama 3 hari. Cari hotel nyaman, ada team building santai di pantai, dan wisata kuliner malam..."
                        :class="sampleAppliedFeedback ? 'border-brand ring-2 ring-brand/20 bg-white dark:border-rose-400 dark:ring-rose-400/30 dark:bg-[#1c1c23]' : 'border-neutral-200/90 bg-neutral-50/50 hover:bg-white focus:bg-white focus:border-brand focus:ring-2 focus:ring-brand/20 dark:border-white/14 dark:bg-[#1c1c23] dark:hover:bg-[#22222b] dark:focus:bg-[#1c1c23] dark:focus:border-rose-400 dark:focus:ring-rose-400/30'"
                        class="w-full px-4 py-3.5 text-sm text-neutral-900 placeholder:text-neutral-600 placeholder:opacity-100 dark:text-zinc-100 dark:placeholder:text-zinc-400 border rounded-2xl transition-[border-color,box-shadow,background-color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] resize-y leading-relaxed focus:outline-hidden"></textarea>
                </div>

                <!-- Contoh Cepat (Klik untuk Mencoba) -->
                <div class="mt-3.5">
                    <div class="flex items-center gap-1.5 text-xs text-neutral-600 dark:text-zinc-400 font-medium mb-2.5">
                        <svg class="w-3.5 h-3.5 text-brand dark:text-rose-400 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path></svg>
                        <span>Inspirasi cepat (klik untuk mengisi cerita otomatis):</span>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <template x-for="(sample, idx) in samples" :key="idx">
                            <button type="button" @click="applySample(sample)"
                                :class="activeSampleLabel === sample.label
                                    ? 'bg-brand text-white border-brand shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                    : 'bg-white text-neutral-700 border-neutral-200/80 shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 hover:text-brand-700 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                                class="min-h-10 px-3.5 py-2 rounded-xl border text-xs font-semibold inline-flex items-center justify-center gap-1.5 text-left leading-snug focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer">
                                <span x-text="sample.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 2. Pilihan Pendukung: Segmen, Tanggal, Durasi & Fokus -->
            <div class="pt-6 border-t border-neutral-200/80 dark:border-white/10 space-y-6">
                
                <!-- Segmen Rombongan -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-zinc-300 mb-2.5">
                        Anda Mewakili Siapa? <span class="text-neutral-600 dark:text-zinc-400 font-normal lowercase">(opsional)</span>
                    </label>
                    <div class="flex flex-wrap gap-2.5">
                        <!-- Korporat -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'korporat' ? '' : 'korporat')"
                            :class="tipeKlien === 'korporat'
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-11 px-4 py-2.5 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            <span>Korporat</span>
                        </button>

                        <!-- Kampus -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'kampus' ? '' : 'kampus')"
                            :class="tipeKlien === 'kampus'
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-11 px-4 py-2.5 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5"></path></svg>
                            <span>Kampus</span>
                        </button>

                        <!-- Instansi -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'instansi' ? '' : 'instansi')"
                            :class="tipeKlien === 'instansi'
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-11 px-4 py-2.5 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                            <span>Instansi</span>
                        </button>

                        <!-- Komunitas / Umum -->
                        <button type="button" @click="tipeKlien = (tipeKlien === 'umum' ? '' : 'umum')"
                            :class="tipeKlien === 'umum'
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-11 px-4 py-2.5 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Komunitas</span>
                        </button>
                    </div>
                </div>

                <!-- Tanggal Kegiatan (Field Kalender Sesuai Figma) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-zinc-300 mb-2.5">
                        Tanggal Kegiatan <span class="text-neutral-600 dark:text-zinc-400 font-normal lowercase">(opsional)</span>
                    </label>
                    <div class="relative">
                        <button type="button" @click="datePickerOpen = true"
                            :class="datePickerOpen ? 'border-brand ring-2 ring-brand/20 bg-white dark:border-rose-400 dark:ring-rose-400/30 dark:bg-[#1c1c23]' : 'border-neutral-200/80 bg-white hover:border-rose-200 hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] dark:border-white/14 dark:bg-[#1c1c23] dark:hover:border-rose-400/45 dark:hover:bg-[#23232c] dark:hover:shadow-none'"
                            class="w-full min-h-12 px-4 py-2 rounded-xl border text-left shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer flex items-center justify-between group">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-rose-50 text-brand dark:bg-rose-500/15 dark:text-rose-300 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                                <template x-if="tanggalRencana">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs sm:text-sm font-bold text-neutral-900 dark:text-zinc-100" x-text="formatDisplayDate(tanggalRencana)"></span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-400/35 inline-flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Tersedia</span>
                                        </span>
                                    </div>
                                </template>
                                <template x-if="!tanggalRencana">
                                    <span class="text-xs sm:text-sm text-neutral-600 dark:text-zinc-400 font-medium">Pilih tanggal kegiatan...</span>
                                </template>
                            </div>
                            <div class="flex items-center gap-2">
                                <template x-if="tanggalRencana">
                                    <span @click.stop="setActivityDate('')" class="text-xs font-semibold text-neutral-600 hover:text-brand dark:text-zinc-400 dark:hover:text-rose-300 transition px-1 py-0.5">Hapus</span>
                                </template>
                                <svg class="w-4 h-4 text-neutral-500 group-hover:text-neutral-700 dark:text-zinc-400 dark:group-hover:text-zinc-200 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Durasi Perjalanan -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-zinc-300 mb-2.5">
                        Perkiraan Durasi Kegiatan
                    </label>
                    <div class="flex flex-wrap gap-2.5">
                        <template x-for="presetDay in [1, 2, 3, 4]" :key="presetDay">
                            <button type="button" @click="selectPresetDuration(presetDay)"
                                :class="!customDurationMode && Number(durasiHari) === presetDay
                                    ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                    : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                                class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span x-text="presetDay + ' Hari'"></span>
                            </button>
                        </template>

                        <button type="button" @click="enableCustomDuration()"
                            :class="customDurationMode || ![1, 2, 3, 4].includes(Number(durasiHari))
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <span>Lainnya</span>
                        </button>
                    </div>

                    <!-- Input Durasi Kustom (Jelas & Nyaman Diisi) -->
                    <div x-show="customDurationMode || ![1, 2, 3, 4].includes(Number(durasiHari))" x-cloak
                        class="mt-3 p-3.5 rounded-2xl border border-neutral-200/80 bg-neutral-50/70 dark:border-white/10 dark:bg-[#1c1c23] flex flex-wrap items-center gap-3 transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
                        <label for="durasi-kustom-input" class="text-xs font-semibold text-neutral-700 dark:text-zinc-200">
                            Durasi kustom:
                        </label>
                        <div class="inline-flex items-center gap-2">
                            <input id="durasi-kustom-input" type="number" min="1" max="14" x-model.number="durasiHari"
                                class="w-24 px-3 py-1.5 text-sm font-bold text-center text-neutral-900 bg-white border border-neutral-300 rounded-xl focus:border-brand focus:ring-2 focus:ring-brand/20 dark:text-zinc-100 dark:bg-[#141419] dark:border-white/15 dark:focus:border-rose-400 dark:focus:ring-rose-400/30 focus:outline-hidden">
                            <span class="text-sm font-semibold text-neutral-700 dark:text-zinc-200">Hari</span>
                        </div>
                        <span class="text-xs text-neutral-600 dark:text-zinc-400">Isi 1–14 hari sesuai rencana rombongan</span>
                    </div>
                </div>

                <!-- Fokus Hasil Kegiatan -->
                <div>
                    <div class="mb-2.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-zinc-300">
                            Fokus Hasil yang Diinginkan <span class="text-neutral-600 dark:text-zinc-400 font-normal lowercase">(opsional)</span>
                        </label>
                        <p class="text-xs text-neutral-600 dark:text-zinc-400 mt-1">Bisa pilih lebih dari satu fokus kegiatan.</p>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <!-- 1. Bonding -->
                        <button type="button" @click="toggleHasil('Bonding & Keakraban')"
                            :class="selectedHasil.includes('Bonding & Keakraban')
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Bonding</span>
                        </button>

                        <!-- 2. Refreshing -->
                        <button type="button" @click="toggleHasil('Refreshing & Relaksasi')"
                            :class="selectedHasil.includes('Refreshing & Relaksasi')
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Refreshing</span>
                        </button>

                        <!-- 3. Edukasi -->
                        <button type="button" @click="toggleHasil('Edukasi & Wawasan')"
                            :class="selectedHasil.includes('Edukasi & Wawasan')
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            <span>Edukasi</span>
                        </button>

                        <!-- 4. Outbound -->
                        <button type="button" @click="toggleHasil('Petualangan & Outbound')"
                            :class="selectedHasil.includes('Petualangan & Outbound')
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Outbound</span>
                        </button>

                        <!-- 5. Kuliner -->
                        <button type="button" @click="toggleHasil('Kuliner & Budaya')"
                            :class="selectedHasil.includes('Kuliner & Budaya')
                                ? 'bg-brand text-white border-brand font-semibold shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 font-medium shadow-none hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:border-rose-200 hover:bg-rose-50/40 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-4 py-2 rounded-xl border text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer inline-flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V4m0 4c-1.5 0-3-.5-3-2V4m6 4c-1.5 0-3-.5-3-2V4m7 7v10M17 4v4a3 3 0 003 3v0a3 3 0 003-3V4"></path></svg>
                            <span>Kuliner</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- 3. Custom Bus (Opsional) & Solusi Armada AI -->
            <div class="pt-6 border-t border-neutral-200/80 dark:border-white/10">
                <div class="bg-white dark:bg-[#141418] rounded-3xl border border-neutral-200/70 dark:border-white/10 p-5 sm:p-7 shadow-none transition-[transform,box-shadow,border-color,background-color] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)]">
                    <!-- Header Custom Bus -->
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 text-brand dark:bg-rose-500/15 dark:text-rose-300 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8m-8 4h8m-9 8v1a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-1m-12 0h12a2 2 0 002-2V6a3 3 0 00-3-3H6a3 3 0 00-3 3v11a2 2 0 002 2zM6 15h.01M18 15h.01"></path>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base sm:text-lg font-bold text-neutral-900 dark:text-zinc-100 tracking-tight">Custom bus (opsional)</h3>
                                    <span x-show="result?.solusi_armada" x-cloak class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-200 dark:border-rose-400/35 uppercase tracking-wider">
                                        Solusi AI
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-neutral-600 dark:text-zinc-400 mt-0.5 leading-relaxed">
                                    Butuh bus untuk perjalanan? Pilih tipe bus dan fasilitas yang diinginkan.
                                </p>
                            </div>
                        </div>

                        <!-- Toggle Switch -->
                        <button type="button" @click="customBusActive = !customBusActive" role="switch" :aria-checked="customBusActive"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand/40 dark:focus-visible:ring-rose-400/50 mt-1"
                            :class="customBusActive ? 'bg-brand dark:bg-red-600' : 'bg-neutral-200 dark:bg-zinc-700'">
                            <span class="sr-only">Aktifkan custom bus</span>
                            <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                                :class="customBusActive ? 'translate-x-5' : 'translate-x-0'"></span>
                        </button>
                    </div>

                    <!-- Banner Solusi Armada AI (Tampil saat AI selesai menganalisis) -->
                    <div x-show="customBusActive && result?.solusi_armada" x-cloak class="mt-5 p-4 bg-gradient-to-r from-rose-50/90 via-rose-50/40 to-white border border-rose-200/90 dark:from-[#21191d] dark:via-[#1b171b] dark:to-[#18181d] dark:border-rose-400/30 rounded-2xl flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-brand dark:bg-red-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path></svg>
                        </div>
                        <div class="text-xs leading-relaxed">
                            <p class="font-bold text-rose-950 dark:text-zinc-100 flex items-center gap-1.5">
                                <span>Solusi Rekomendasi Armada dari AI:</span>
                                <span class="text-brand dark:text-rose-300" x-text="result?.solusi_armada?.tipe_bus_label"></span>
                            </p>
                            <p class="text-neutral-700 dark:text-zinc-300 mt-1" x-text="result?.solusi_armada?.alasan"></p>
                        </div>
                    </div>

                    <!-- Isi Konfigurasi Bus (Ditampilkan jika Switch ON) -->
                    @php
                        $plannerBusFleet = \App\Support\BusFleetCatalog::all();
                        $plannerCapacityFilters = \App\Support\BusFleetCatalog::capacityFilters();
                    @endphp
                    <div x-show="customBusActive" x-transition class="mt-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter kapasitas armada">
                                @foreach ($plannerCapacityFilters as $filter)
                                    <button
                                        type="button"
                                        @click="busCapacityFilter = '{{ $filter['key'] }}'"
                                        :class="busCapacityFilter === '{{ $filter['key'] }}'
                                            ? 'border-brand bg-brand text-white dark:border-red-500 dark:bg-red-600 dark:text-white'
                                            : 'border-neutral-200/80 bg-white text-neutral-700 hover:border-rose-200 hover:bg-rose-50/50 hover:text-rose-700 active:bg-rose-100/70 dark:border-white/14 dark:bg-[#1c1c23] dark:text-zinc-200 dark:hover:border-rose-400/45 dark:hover:bg-rose-500/15 dark:hover:text-rose-200 dark:active:bg-rose-500/25'"
                                        class="inline-flex min-h-9 cursor-pointer items-center rounded-full border px-3.5 py-1.5 text-xs font-semibold tabular-nums shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-colors duration-200"
                                    >
                                        {{ $filter['label'] }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="text-xs text-neutral-600 dark:text-zinc-400">
                                Dipilih: <span class="font-semibold text-neutral-900 dark:text-zinc-100" x-text="busCatalog[selectedBus]?.name || 'Big Bus'"></span>
                                <span class="tabular-nums text-neutral-600 dark:text-zinc-400" x-text="'(' + (busCatalog[selectedBus]?.seats || '45–50 kursi') + ')'"></span>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 items-stretch gap-5 md:grid-cols-2">
                            @foreach ($plannerBusFleet as $bus)
                                <div
                                    class="h-full"
                                    x-show="busCapacityFilter === 'all' || busCapacityFilter === '{{ $bus['category'] }}'"
                                    x-transition:enter="transition duration-250 ease-[cubic-bezier(0.16,1,0.3,1)]"
                                    x-transition:enter-start="opacity-0 scale-[0.98]"
                                    x-transition:enter-end="opacity-100 scale-100"
                                >
                                    <x-bus-rental-card
                                        :bus-key="$bus['busKey']"
                                        :interactive-select="true"
                                        :slug="'planner-'.$bus['slug']"
                                        :name="$bus['name']"
                                        :tagline="$bus['tagline']"
                                        :image="$bus['image']"
                                        :alt="$bus['alt']"
                                        :seat-label="$bus['seatLabel']"
                                        :starting-price="$bus['startingPrice']"
                                        :rates="$bus['rates']"
                                        :amenities="$bus['amenities']"
                                        :includes="$bus['includes']"
                                        :excludes="$bus['excludes']"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pesan Error / Validasi -->
            <div x-show="errorMessage" x-cloak class="p-3.5 mb-5 text-xs text-red-700 bg-red-50 rounded-2xl border border-red-200 dark:text-red-200 dark:bg-red-500/15 dark:border-red-400/35 flex items-start space-x-2">
                <svg class="w-4 h-4 text-red-600 dark:text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span x-text="errorMessage"></span>
            </div>

            <!-- Tombol Submit Action (Symmetrical & High Contrast) -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-5 border-t border-neutral-200/80 dark:border-white/10">
                <div class="text-xs text-neutral-600 dark:text-zinc-400 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Gratis &bull; Tanpa komitmen biaya &bull; Privasi aman</span>
                </div>

                <button id="story-submit-btn" type="button" @click="submitStory()" :disabled="loading"
                    class="w-full sm:w-auto h-12 px-8 bg-brand hover:bg-brand-hover active:bg-brand-700 text-white font-bold text-sm rounded-xl shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-red-600 dark:hover:bg-red-500 dark:active:bg-red-700 dark:focus-visible:outline-rose-400 transition-colors duration-150 inline-flex items-center justify-center gap-2.5 disabled:opacity-60 cursor-pointer">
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
        <div id="hasil-rekomendasi-ai" x-show="result" x-cloak class="mt-10 rounded-2xl border border-neutral-200 bg-white shadow-none dark:border-white/10 dark:bg-[#16161b] overflow-hidden transition-colors duration-150">
            <!-- Header Editorial Hasil Rekomendasi -->
            <div class="bg-[var(--color-brand)] px-5 py-6 text-white sm:px-8 sm:py-7">
                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-white/20 pb-3.5 mb-4">
                    <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.12em] text-white">
                        <span class="size-1.5 rounded-full bg-white" aria-hidden="true"></span>
                        <span>Gambaran Awal &middot; Rekomendasi AI</span>
                    </span>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium tabular-nums">
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-white/20 bg-black/25 px-2.5 py-1 text-white">
                            <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span x-text="(result?.destinasi?.length || 0) + ' Opsi Destinasi'"></span>
                        </span>
                        <span x-show="result?.hari?.length" class="inline-flex items-center gap-1.5 rounded-md border border-white/20 bg-black/25 px-2.5 py-1 text-white">
                            <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span x-text="(result?.hari?.length || 0) + ' Hari Rencana'"></span>
                        </span>
                        <span class="inline-flex items-center rounded-md border border-white/20 bg-black/25 px-2.5 py-1 text-white">Tanpa Komitmen Biaya</span>
                    </div>
                </div>
                <h3 class="text-xl font-bold tracking-tight text-white sm:text-2xl lg:text-3xl">
                    Konsep &amp; Gambaran Rencana Perjalanan Anda
                </h3>
                <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-white sm:text-sm">
                    Disusun khusus dari cerita dan preferensi rombongan Anda sebagai panduan awal sebelum konsultasi resmi bersama tim Empirise.
                </p>
            </div>

            <div class="space-y-8 p-5 sm:p-8">
                <!-- 1. YANG KAMI PAHAMI DARI CERITA ANDA -->
                <section class="rounded-xl border border-neutral-200/80 bg-neutral-50/70 p-5 dark:border-white/10 dark:bg-[#1c1c23]" aria-labelledby="ai-understanding-title">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg border border-neutral-200 bg-white text-neutral-800 dark:border-white/12 dark:bg-[#141418] dark:text-zinc-100" aria-hidden="true">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h4 id="ai-understanding-title" class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-base">Yang Kami Pahami dari Cerita Anda</h4>
                            <p class="mt-0.5 text-xs text-neutral-600 dark:text-zinc-400">Ringkasan kebutuhan utama yang ditangkap AI dari deskripsi Anda</p>
                        </div>
                    </div>

                    <p class="mt-4 border-l-2 border-[var(--color-brand)] pl-4 text-sm leading-relaxed text-neutral-800 dark:text-zinc-100 sm:text-base" x-text="result?.pemahaman_ringkas"></p>

                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-neutral-200/80 pt-3.5 text-xs dark:border-white/10">
                        <span class="mr-1 font-semibold text-neutral-700 dark:text-zinc-300">Layanan yang Disarankan:</span>
                        <template x-for="(layanan, idx) in result?.layanan_disarankan || []" :key="idx">
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-neutral-200 bg-white px-2.5 py-1 font-medium text-neutral-900 dark:border-white/15 dark:bg-[#141418] dark:text-zinc-100">
                                <span class="size-1.5 shrink-0 rounded-full bg-[var(--color-brand)]" aria-hidden="true"></span>
                                <span x-text="layanan"></span>
                            </span>
                        </template>
                    </div>
                </section>

                <!-- 2. SOLUSI REKOMENDASI ARMADA & FASILITAS DARI AI -->
                <section x-show="customBusActive" class="rounded-xl border border-neutral-200/80 bg-white p-5 dark:border-white/10 dark:bg-[#1c1c23]" aria-labelledby="ai-fleet-title">
                    <div class="flex flex-col justify-between gap-3 border-b border-neutral-200/80 pb-3.5 dark:border-white/10 sm:flex-row sm:items-center">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-800 dark:border-white/12 dark:bg-[#141418] dark:text-zinc-100" aria-hidden="true">
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m-8 4h8m-9 8v1a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-1m-12 0h12a2 2 0 002-2V6a3 3 0 00-3-3H6a3 3 0 00-3 3v11a2 2 0 002 2zM6 15h.01M18 15h.01"></path></svg>
                            </span>
                            <div class="min-w-0">
                                <h4 id="ai-fleet-title" class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-base">Solusi Armada &amp; Transportasi dari AI</h4>
                                <p class="mt-0.5 text-xs text-neutral-600 dark:text-zinc-400">Disesuaikan otomatis dengan estimasi peserta, profil rombongan, dan kenyamanan rute</p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 self-start whitespace-nowrap items-center rounded-md bg-[var(--color-brand)] px-3 py-1.5 text-xs font-semibold tabular-nums text-white sm:self-auto" x-text="(busCatalog[selectedBus]?.name || 'Big Bus') + ' • ' + (busCatalog[selectedBus]?.seats || '45-50 kursi')"></span>
                    </div>

                    <p class="mt-3.5 text-xs leading-relaxed text-neutral-800 dark:text-zinc-200 sm:text-sm" x-text="result?.solusi_armada?.alasan || busCatalog[selectedBus]?.tagline"></p>

                    <div class="mt-4 grid grid-cols-1 gap-4 border-t border-neutral-200/80 pt-3.5 text-xs dark:border-white/10 sm:grid-cols-2">
                        <div>
                            <span class="block font-semibold text-neutral-900 dark:text-zinc-100">Fasilitas Standar Bus</span>
                            <span class="mt-1 block text-neutral-600 dark:text-zinc-400">AC, Reclining seat, Audio, TV / LCD</span>
                        </div>
                        <div class="sm:border-l sm:border-neutral-200/80 sm:pl-4 dark:sm:border-white/10">
                            <span class="block font-semibold text-neutral-900 dark:text-zinc-100">Tambahan Fasilitas Dipilih</span>
                            <span class="mt-1 block font-medium text-neutral-700 dark:text-zinc-300" x-text="additionalFacilities.length > 0 ? additionalFacilities.join(', ') : 'Belum memilih fasilitas tambahan'"></span>
                        </div>
                    </div>
                </section>

                <!-- 3. TIGA DESTINASI PILIHAN DENGAN GAMBAR -->
                <section aria-labelledby="ai-destinations-title">
                    <div class="mb-4">
                        <h4 id="ai-destinations-title" class="text-base font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-lg">
                            Rekomendasi Destinasi untuk Perjalanan Anda
                        </h4>
                        <p class="mt-0.5 text-xs text-neutral-600 dark:text-zinc-400 sm:text-sm">Dipilih berdasarkan karakter rombongan, tujuan kegiatan, dan kenyamanan perjalanan</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <template x-for="(dest, idx) in result?.destinasi || []" :key="idx">
                            <article class="group flex flex-col justify-between overflow-hidden rounded-xl border border-neutral-200/80 bg-white transition-colors duration-150 hover:border-neutral-300 dark:border-white/10 dark:bg-[#1b1b22] dark:hover:border-white/25">
                                <div>
                                    <!-- Gambar Hero Destinasi -->
                                    <div class="relative h-44 w-full overflow-hidden bg-neutral-100 dark:bg-zinc-900">
                                        <img
                                            :src="dest.gambar_url || '{{ asset('images/figma/hero-solo.png') }}'"
                                            :alt="dest.nama"
                                            loading="lazy"
                                            onerror="this.onerror=null;this.src='{{ asset('images/figma/hero-solo.png') }}';"
                                            class="h-full w-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.03]"
                                        >
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>

                                        <span class="absolute top-3 left-3 inline-flex items-center rounded-md bg-white px-2.5 py-1 text-xs font-semibold tabular-nums text-neutral-900">
                                            <span x-text="'Pilihan #' + (idx + 1)"></span>
                                        </span>

                                        <span class="absolute top-3 right-3 inline-flex items-center rounded-md bg-[var(--color-brand)] px-2.5 py-1 text-xs font-semibold tabular-nums text-white" x-text="dest.kecocokan + '% Cocok'"></span>

                                        <div class="absolute right-4 bottom-3 left-4">
                                            <h5 class="text-base font-bold leading-snug text-white sm:text-lg" x-text="dest.nama"></h5>
                                        </div>
                                    </div>

                                    <!-- Alasan Pemilihan -->
                                    <div class="p-4">
                                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-neutral-600 dark:text-zinc-400">Alasan Direkomendasikan</p>
                                        <p class="text-xs leading-relaxed text-neutral-700 dark:text-zinc-200 sm:text-sm" x-text="dest.alasan"></p>
                                    </div>
                                </div>

                                <!-- Indikator Kesesuaian -->
                                <div class="border-t border-neutral-200/80 bg-neutral-50/70 px-4 py-3 dark:border-white/10 dark:bg-[#16161b]">
                                    <div class="mb-1.5 flex items-center justify-between text-xs">
                                        <span class="font-medium text-neutral-600 dark:text-zinc-400">Tingkat Kesesuaian Cerita</span>
                                        <span class="font-semibold tabular-nums text-neutral-900 dark:text-zinc-100" x-text="dest.kecocokan + '%'"></span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-200 dark:bg-white/12">
                                        <div class="h-1.5 rounded-full bg-[var(--color-brand)] transition-all duration-300" :style="'width: ' + dest.kecocokan + '%'"></div>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>
                </section>

                <!-- 4. SUSUNAN HARI KEGIATAN (ITINERARY TIMELINE) -->
                <section x-show="result?.hari && result.hari.length > 0" aria-labelledby="ai-itinerary-title">
                    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                        <div>
                            <h4 id="ai-itinerary-title" class="text-base font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-lg">
                                Gambaran Rencana Hari Kegiatan
                            </h4>
                            <p class="mt-0.5 text-xs text-neutral-600 dark:text-zinc-400 sm:text-sm">Pembagian alur kegiatan harian yang fleksibel untuk disesuaikan kembali bersama tim kami</p>
                        </div>

                        <!-- Tab Hari Selector -->
                        <div class="inline-flex shrink-0 items-center gap-1 overflow-x-auto rounded-lg border border-neutral-200 bg-neutral-100/90 p-1 dark:border-white/10 dark:bg-[#1c1c23]">
                            <template x-for="day in result?.hari || []" :key="day.hari">
                                <button
                                    type="button"
                                    @click="activeDay = day.hari"
                                    :class="activeDay === day.hari ? 'bg-[var(--color-brand)] text-white' : 'text-neutral-700 hover:bg-white hover:text-neutral-900 dark:text-zinc-300 dark:hover:bg-white/10 dark:hover:text-white'"
                                    class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold tabular-nums transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-brand)]"
                                >
                                    <span x-text="'Hari ' + day.hari"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Isi Kegiatan Hari Terpilih -->
                    <template x-for="day in result?.hari || []" :key="day.hari">
                        <div x-show="activeDay === day.hari" class="rounded-xl border border-neutral-200/80 bg-white p-5 dark:border-white/10 dark:bg-[#1c1c23]">
                            <div class="flex flex-wrap items-center gap-2.5 border-b border-neutral-200/80 pb-3.5 dark:border-white/10">
                                <span class="rounded-md bg-[var(--color-brand)] px-2.5 py-1 text-xs font-semibold tabular-nums text-white" x-text="'Hari ' + day.hari"></span>
                                <h5 class="text-sm font-semibold text-neutral-900 dark:text-zinc-100 sm:text-base" x-text="day.judul"></h5>
                            </div>

                            <ol class="divide-y divide-neutral-200/80 dark:divide-white/10">
                                <template x-for="(keg, kidx) in day.kegiatan" :key="kidx">
                                    <li class="flex items-start gap-3.5 py-3.5 first:pt-4 last:pb-1">
                                        <span class="grid size-6 shrink-0 place-items-center rounded-md border border-neutral-200 bg-neutral-50 text-xs font-semibold tabular-nums text-neutral-900 dark:border-white/15 dark:bg-[#141418] dark:text-zinc-100" x-text="String(kidx + 1).padStart(2, '0')"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600 dark:text-zinc-400" x-text="'Agenda ' + (kidx + 1)"></div>
                                            <p class="mt-0.5 text-xs font-medium leading-relaxed text-neutral-800 dark:text-zinc-100 sm:text-sm" x-text="keg"></p>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </template>
                </section>

                <!-- 5. PERTANYAAN LANJUTAN DARI AI -->
                <section x-show="result?.pertanyaan_lanjutan && result.pertanyaan_lanjutan.length > 0" class="rounded-xl border border-neutral-200/80 bg-neutral-50/70 p-5 dark:border-white/10 dark:bg-[#1c1c23]" aria-labelledby="ai-questions-title">
                    <div class="flex items-center gap-2.5 border-b border-neutral-200/80 pb-3 dark:border-white/10">
                        <span class="grid size-7 shrink-0 place-items-center rounded-lg border border-neutral-200 bg-white text-neutral-800 dark:border-white/12 dark:bg-[#141418] dark:text-zinc-100" aria-hidden="true">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                        <div>
                            <h4 id="ai-questions-title" class="text-xs font-semibold uppercase tracking-wider text-neutral-900 dark:text-zinc-100 sm:text-sm">Pertanyaan Pendukung untuk Konsultasi Resmi</h4>
                            <p class="text-xs text-neutral-600 dark:text-zinc-400">Detail tambahan yang membantu tim kami menyiapkan penawaran lebih akurat</p>
                        </div>
                    </div>
                    <ol class="mt-3.5 grid grid-cols-1 gap-x-6 gap-y-3 md:grid-cols-2">
                        <template x-for="(tanya, tidx) in result.pertanyaan_lanjutan" :key="tidx">
                            <li class="flex items-start gap-2.5 text-xs leading-relaxed text-neutral-800 dark:text-zinc-200 sm:text-sm">
                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md border border-neutral-200 bg-white text-[11px] font-semibold tabular-nums text-neutral-900 dark:border-white/15 dark:bg-[#141418] dark:text-zinc-100" x-text="tidx + 1"></span>
                                <span x-text="tanya"></span>
                            </li>
                        </template>
                    </ol>
                </section>

                <!-- 6. DISCLAIMER RESMI -->
                <div class="flex items-start gap-2.5 rounded-xl border border-amber-300/80 bg-amber-50/70 p-4 text-xs leading-relaxed text-neutral-800 dark:border-amber-400/25 dark:bg-amber-500/10 dark:text-amber-100">
                    <svg class="mt-0.5 size-4 shrink-0 text-amber-700 dark:text-amber-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <strong class="font-semibold text-neutral-900 dark:text-amber-100">Pemberitahuan Resmi:</strong>
                        <span x-text="result?.disclaimer"></span>
                    </div>
                </div>

                <!-- 7. TOMBOL AKSI LENGKAP -->
                <div class="flex flex-col items-stretch justify-between gap-3 border-t border-neutral-200/80 pt-5 dark:border-white/10 lg:flex-row lg:items-center">
                    <div class="w-full lg:w-auto">
                        <form action="{{ route('order.gate') }}" method="POST">
                            @csrf
                            <input type="hidden" name="cerita" x-bind:value="story">
                            <input type="hidden" name="layanan" x-bind:value="result?.layanan_disarankan?.[0] || ''">
                            <input type="hidden" name="tipe_klien" x-bind:value="tipeKlien">
                            <input type="hidden" name="durasi_hari" x-bind:value="durasiHari">
                            <input type="hidden" name="tanggal_rencana" x-bind:value="tanggalRencana">
                            <input type="hidden" name="minat" x-bind:value="customBusActive ? ('Preferensi armada: ' + (busCatalog[selectedBus]?.name || selectedBus) + (additionalFacilities.length ? '; fasilitas tambahan: ' + additionalFacilities.join(', ') : '')) : ''">
                            <button
                                type="submit"
                                class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[var(--color-brand)] px-6 text-center text-sm font-semibold text-white transition-colors duration-150 hover:bg-[var(--color-brand-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-brand)] lg:w-auto"
                            >
                                <span>Pesan &amp; Kunci Tanggal</span>
                                <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </button>
                        </form>
                    </div>

                    <div class="w-full lg:w-auto">
                        <button
                            type="button"
                            @click="scrollToForm()"
                            class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-neutral-300 bg-white px-4 text-center text-sm font-semibold text-neutral-900 transition-colors duration-150 hover:bg-neutral-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-brand)] dark:border-white/15 dark:bg-[#1f1f27] dark:text-zinc-100 dark:hover:bg-[#2a2a35] lg:w-auto"
                        >
                            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            <span>Ubah Cerita</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL KALENDER PEMILIHAN TANGGAL (Persis Desain Screenshot) -->
    <div x-show="datePickerOpen" x-cloak style="display: none;"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex flex-col items-center justify-center p-4"
        @keydown.escape.window="datePickerOpen = false">

        <!-- Backdrop Click to Close -->
        <div class="fixed inset-0" @click="datePickerOpen = false"></div>

        <!-- Wrapper 2 Kartu Mengambang Bertingkat (Sesuai Desain Figma) -->
        <div class="relative z-10 max-w-sm w-full flex flex-col items-center" @click.stop>

            <!-- Kartu 1: Kalender Bulan & Grid Tanggal -->
            <div class="bg-white dark:bg-[#18181f] border border-transparent dark:border-white/12 rounded-3xl w-full shadow-2xl p-6 sm:p-7 overflow-hidden">
                <!-- Header: Month Year + Arrows + Close Button -->
                <div class="flex items-center justify-between pb-1">
                    <h3 class="text-xl font-extrabold text-neutral-900 dark:text-zinc-100 tracking-tight" x-text="calendarTitle"></h3>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="prevCalMonth()" aria-label="Bulan sebelumnya"
                            class="w-7 h-7 flex items-center justify-center text-brand hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-white/10 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="nextCalMonth()" aria-label="Bulan berikutnya"
                            class="w-7 h-7 flex items-center justify-center text-brand hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-white/10 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <button type="button" @click="datePickerOpen = false" aria-label="Tutup kalender"
                            class="w-7 h-7 ml-1 bg-neutral-100 hover:bg-neutral-200 text-neutral-600 dark:bg-zinc-800 dark:hover:bg-zinc-700 dark:text-zinc-300 rounded-full flex items-center justify-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Weekday Names (Sen, Sel, Rab, Kam, Jum, Sab, Min) -->
                <div class="grid grid-cols-7 text-center text-xs text-neutral-600 dark:text-zinc-400 font-medium my-3">
                    <div>Sen</div>
                    <div>Sel</div>
                    <div>Rab</div>
                    <div>Kam</div>
                    <div>Jum</div>
                    <div>Sab</div>
                    <div>Min</div>
                </div>

                <!-- Days Matrix (7 Kolom) -->
                <div class="grid grid-cols-7 text-center gap-y-2.5 items-center">
                    <template x-for="(d, idx) in calendarDays" :key="idx">
                        <div>
                            <!-- Hari Bulan Lain (Muted) -->
                            <template x-if="!d.isCurrentMonth">
                                <span class="text-xs text-neutral-500 dark:text-zinc-500 font-medium select-none block py-1.5" x-text="d.day"></span>
                            </template>

                            <!-- Hari Bulan Ini -->
                            <template x-if="d.isCurrentMonth">
                                <div @click="selectDate(d)" class="cursor-pointer group flex flex-col items-center">
                                    <!-- Tanggal Terpilih: Merah Solid dengan Shadow (Persis Screenshot) -->
                                    <template x-if="tempSelectedDate === d.dateStr">
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-brand dark:bg-red-600 text-white font-bold text-xs sm:text-sm flex items-center justify-center shadow-none tabular-nums select-none"
                                            x-text="d.day"></div>
                                    </template>

                                    <!-- Tanggal dengan Soft Tint (e.g. tgl 5 seperti di screenshot) -->
                                    <template x-if="tempSelectedDate !== d.dateStr && d.day === 5">
                                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-rose-50 text-neutral-900 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-zinc-100 dark:hover:bg-rose-500/25 font-bold text-xs sm:text-sm flex items-center justify-center select-none transition"
                                            x-text="d.day"></div>
                                    </template>

                                    <!-- Tanggal Normal -->
                                    <template x-if="tempSelectedDate !== d.dateStr && d.day !== 5">
                                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full text-neutral-900 hover:bg-neutral-100 dark:text-zinc-100 dark:hover:bg-white/10 font-bold text-xs sm:text-sm flex flex-col items-center justify-center select-none transition">
                                            <span x-text="d.day"></span>
                                            <!-- Titik Indikator Status -->
                                            <template x-if="d.status === 'terbatas'">
                                                <span class="w-1 h-1 rounded-full bg-amber-400 -mt-0.5"></span>
                                            </template>
                                            <template x-if="d.status === 'penuh'">
                                                <span class="w-1 h-1 rounded-full bg-red-500 -mt-0.5"></span>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Garis Pemisah & Legend -->
                <div class="mt-4 pt-3.5 border-t border-neutral-200 dark:border-white/10">
                    <div class="flex items-center justify-start gap-4 text-xs text-neutral-600 dark:text-zinc-300 px-1">
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Tersedia</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            <span>Terbatas</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                            <span>Penuh</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Konfirmasi Tanggal & Tombol Aksi (Kartu Kedua di Bawahnya Sesuai Figma) -->
            <div class="bg-white dark:bg-[#18181f] border border-transparent dark:border-white/12 rounded-3xl w-full shadow-2xl p-5 mt-3 flex flex-col items-center text-center">
                <p class="text-sm font-semibold text-neutral-700 dark:text-zinc-200 mb-1" x-text="getTempDateDisplay()"></p>
                <div class="mb-3">
                    <span :class="{
                        'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-400/35': getTempDateStatus() === 'tersedia',
                        'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-400/35': getTempDateStatus() === 'terbatas',
                        'bg-red-50 text-red-800 border-red-200 dark:bg-red-500/15 dark:text-red-300 dark:border-red-400/35': getTempDateStatus() === 'penuh'
                    }" class="px-3 py-1 rounded-full text-xs font-semibold border inline-flex items-center gap-1.5 shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full" :class="{
                            'bg-emerald-500': getTempDateStatus() === 'tersedia',
                            'bg-amber-400': getTempDateStatus() === 'terbatas',
                            'bg-red-500': getTempDateStatus() === 'penuh'
                        }"></span>
                        <span class="capitalize" x-text="getTempDateStatus()"></span>
                    </span>
                </div>
                <button type="button" @click="confirmDate()"
                    class="w-full h-12 bg-brand hover:bg-brand-hover active:bg-brand-700 text-white font-bold text-sm rounded-2xl shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-red-600 dark:hover:bg-red-500 dark:active:bg-red-700 dark:focus-visible:outline-rose-400 transition-colors duration-150 cursor-pointer flex items-center justify-center">
                    Pilih tanggal ini
                </button>
            </div>
        </div>
    </div>
</section>
