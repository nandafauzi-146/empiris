@props([])

<section class="content-section border-b border-neutral-200/80 bg-white dark:border-white/10 dark:bg-[#0d0d11]" id="rencana-ai-beranda"
    x-data="{
        story: '',
        samples: [
            { label: 'Gathering Kantor di Yogya',       text: 'Gathering 40 orang staf divisi pemasaran di Yogyakarta. Kami mencari suasana santai, kegiatan team building ringan untuk mempererat keakraban, akomodasi hotel nyaman, serta wisata kuliner khas selama 3 hari 2 malam.' },
            { label: 'Studi Lapangan Kampus ke Bali',   text: 'Studi lapangan 60 mahasiswa dan 4 dosen pendamping ke Bali selama 4 hari. Fokus pada pengamatan tata ruang tradisional, observasi pelestarian cagar budaya, serta eksplorasi lanskap alam dan komunitas lokal.' },
            { label: 'Outbound Instansi di Dieng',      text: 'Kegiatan penyegaran dan outbound fun games untuk 35 pegawai instansi di kawasan pegunungan sejuk Dieng selama 2 hari 1 malam. Butuh pemandu berpengalaman, udara sejuk, dan suasana relaksasi.' },
            { label: 'Wisata Keluarga ke Bromo',        text: 'Perjalanan wisata keluarga besar 25 orang termasuk anak-anak dan lansia ke Bromo selama 3 hari. Butuh transportasi nyaman, akomodasi yang ramah keluarga, dan pemandu yang sabar.' },
            { label: 'Team Building Startup ke Lombok', text: 'Team building untuk 20 karyawan startup teknologi ke Lombok selama 3 hari. Ingin perpaduan kegiatan outdoor seru di pantai, sesi workshop kreativitas, dan waktu bebas untuk eksplorasi budaya lokal.' },
            { label: 'Rekreasi Sekolah ke Malang',      text: 'Rekreasi tahunan sekolah menengah atas 150 siswa dan 10 guru ke Malang selama 2 hari. Agenda utama wisata edukasi, fun games ringan, dan kunjungan destinasi ikonik yang sesuai usia remaja.' },
        ],
        applySample(text) {
            this.story = text;
            this.$nextTick(() => document.getElementById('cerita-beranda')?.focus());
        },
        goToConsultation() {
            if (!this.story || this.story.trim().length < 10) {
                return;
            }
            const url = new URL('{{ route('consultation.create') }}', window.location.origin);
            url.searchParams.set('cerita', this.story.trim());
            window.location.href = url.toString();
        }
    }">
    <div class="page-shell max-w-3xl mx-auto px-4 sm:px-6">
        <x-section-heading
            title="Ceritakan Rencana Anda, AI Kami Memahami Dulu"
            subtitle="Tuliskan kebutuhan rombongan Anda. AI Empirise merancang rekomendasi destinasi dan gambaran rencana instan — gratis, tanpa komitmen."
        />

        <div class="bg-white dark:bg-[#16161b] rounded-3xl shadow-none border border-neutral-200/70 dark:border-white/10 p-6 sm:p-8">
            <label for="cerita-beranda" class="block text-sm font-bold text-neutral-900 dark:text-zinc-100 mb-2">
                Ceritakan Kebutuhan Kegiatan Anda <span class="text-brand dark:text-rose-400">*</span>
            </label>

            <textarea
                id="cerita-beranda"
                x-model="story"
                rows="4"
                maxlength="1500"
                @keydown.ctrl.enter="goToConsultation()"
                placeholder="Contoh: Kami dari kantor 40 orang ingin gathering di Yogyakarta selama 3 hari, ada team building santai dan wisata kuliner..."
                class="w-full px-4 py-3.5 text-sm text-neutral-900 placeholder:text-neutral-600 placeholder:opacity-100 bg-neutral-50/70 hover:bg-white focus:bg-white border border-neutral-300 rounded-2xl focus:ring-2 focus:ring-brand/20 focus:border-brand focus:outline-hidden dark:text-zinc-100 dark:placeholder:text-zinc-400 dark:bg-[#1c1c23] dark:hover:bg-[#22222b] dark:focus:bg-[#1c1c23] dark:border-white/15 dark:focus:ring-rose-400/30 dark:focus:border-rose-400 transition-colors duration-150 resize-y leading-relaxed"
            ></textarea>

            <div class="mt-4">
                <div class="flex items-center gap-1.5 text-xs text-neutral-600 dark:text-zinc-400 font-medium mb-2.5">
                    <svg class="w-3.5 h-3.5 text-brand dark:text-rose-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path></svg>
                    <span>Inspirasi cepat (klik untuk mencoba langsung):</span>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <template x-for="(sample, i) in samples" :key="i">
                        <button
                            type="button"
                            @click="applySample(sample.text)"
                            :class="story === sample.text
                                ? 'bg-brand text-white border-brand shadow-none dark:bg-red-600 dark:border-red-500 dark:text-white'
                                : 'bg-white text-neutral-700 border-neutral-200/80 shadow-none hover:border-rose-200 hover:bg-rose-50/40 hover:-translate-y-0.5 hover:shadow-[0_6px_14px_-8px_rgba(0,0,0,0.06)] hover:text-brand-700 active:bg-rose-100/60 dark:bg-[#1c1c23] dark:text-zinc-200 dark:border-white/12 dark:hover:shadow-none dark:hover:border-rose-400/45 dark:hover:bg-[#25252f] dark:hover:text-rose-200 dark:active:bg-[#2c2c38]'"
                            class="min-h-10 px-3.5 py-2 rounded-xl border text-xs font-semibold inline-flex items-center justify-center leading-snug focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400 transition-[transform,box-shadow,border-color,background-color,color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer text-left"
                        >
                            <span x-text="sample.label"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3">
                <span class="text-xs text-neutral-600 dark:text-zinc-400 flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-neutral-500 dark:text-zinc-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    Gratis &bull; Tanpa komitmen biaya &bull; Privasi aman
                </span>
                <button
                    type="button"
                    @click="goToConsultation()"
                    :disabled="!story || story.trim().length < 10"
                    class="w-full sm:w-auto h-12 px-8 bg-brand hover:bg-brand-hover active:bg-brand-700 text-white font-bold text-sm rounded-xl shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-red-600 dark:hover:bg-red-500 dark:active:bg-red-700 dark:focus-visible:outline-rose-400 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2 transition-colors duration-150 cursor-pointer"
                >
                    <span>Lanjutkan</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</section>
