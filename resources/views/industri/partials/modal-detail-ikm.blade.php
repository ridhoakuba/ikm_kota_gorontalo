{{-- ===================================================================== --}}
{{-- ===== MODAL DETAIL IKM (bersama: Data IKM, Verifikasi IKM, Laporan) ===== --}}
{{-- Butuh state Alpine dari ikmDetailState(): detailOpen, detailIkm, openDetail() --}}
{{-- ===================================================================== --}}
<script>
    window.ikmDetailState = function () {
        return {
            detailOpen: false,
            detailIkm: null,
            openDetail(ikm) { this.detailIkm = ikm; this.detailOpen = true; },
            isRealNib(nib) {
                const v = String(nib || '').trim();
                return v !== '' && v !== '-' && !v.toUpperCase().startsWith('NON-NIB-');
            },
            displayNib(nib) { return this.isRealNib(nib) ? String(nib).trim() : 'Tidak ada NIB'; },
            legalLabel(s) { return ({ ada: 'Ada / Terdaftar', proses: 'Dalam Proses', tidak_ada: 'Tidak Ada' })[s] || 'Belum diisi'; },
            legalClass(s) {
                return ({ ada: 'bg-emerald-100 text-emerald-700', proses: 'bg-amber-100 text-amber-700', tidak_ada: 'bg-slate-200 text-slate-600' })[s] || 'bg-slate-100 text-slate-400';
            },
            fmtDate(d) {
                return d ? new Date(d).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
            },
            statusLabel(s) {
                return ({ ditemukan: 'Ditemukan', tidak_ditemukan: 'Tidak Ditemukan', menunggu: 'Menunggu' })[s] || '—';
            },
            statusClass(s) {
                return ({ ditemukan: 'bg-emerald-100 text-emerald-700', tidak_ditemukan: 'bg-red-100 text-red-700', menunggu: 'bg-amber-100 text-amber-700' })[s] || 'bg-slate-100 text-slate-500';
            },
            dynamicItems(ikm) {
                let raw = ikm ? ikm.data_verifikasi : null;
                if (typeof raw === 'string') { try { raw = JSON.parse(raw); } catch (e) { raw = null; } }
                if (!raw || typeof raw !== 'object') return [];
                return Object.keys(raw).map(k => {
                    const it = raw[k];
                    return (it && typeof it === 'object') ? { key: k, nama: it.nama || k, tipe: it.tipe || 'text', nilai: it.nilai } : { key: k, nama: k, tipe: 'text', nilai: it };
                });
            },
            storageUrl: '{{ asset('storage') }}/',
        };
    };
</script>

<div x-show="detailOpen" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
     @keydown.escape.window="detailOpen = false">

    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="detailOpen = false"></div>

    <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl overflow-hidden my-4 sm:my-8 z-10 border border-slate-100 flex flex-col max-h-[85vh]">
        <div class="bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-5 text-white flex-shrink-0 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold leading-tight">Detail IKM</h3>
                <p class="text-xs text-slate-300 mt-0.5">Identitas, hasil verifikasi lapangan, dan verifikasi lanjutan</p>
            </div>
            <button type="button" @click="detailOpen = false" class="text-slate-400 hover:text-white p-1.5 rounded-xl hover:bg-white/10 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-4 sm:p-6 space-y-6 flex-1 min-h-0 overflow-y-auto" x-show="detailIkm">

            {{-- 1. IDENTITAS DASAR --}}
            <section>
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                    <span>1. Identitas Dasar IKM</span><span class="h-px bg-slate-200 flex-1"></span>
                </h4>
                <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-2xl text-xs space-y-1.5">
                    <p class="text-base font-bold text-slate-900" x-text="detailIkm?.nama_usaha"></p>
                    <p><span class="text-slate-400">Pemilik:</span> <span class="font-medium text-slate-700" x-text="detailIkm?.nama_pemilik || '—'"></span></p>
                    <p>
                        <span class="text-slate-400">NIB:</span>
                        <span class="px-2 py-0.5 rounded border font-semibold"
                              :class="isRealNib(detailIkm?.nib) ? 'font-mono bg-white text-slate-600 border-slate-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                              x-text="displayNib(detailIkm?.nib)"></span>
                    </p>
                    <p><span class="text-slate-400">Alamat:</span> <span class="text-slate-700" x-text="detailIkm?.alamat || '—'"></span></p>
                    <p><span class="text-slate-400">Kelurahan / Kecamatan:</span>
                        <span class="text-slate-700" x-text="(detailIkm?.kelurahan?.nama_kelurahan || '—') + ' / ' + (detailIkm?.kelurahan?.kecamatan || '—')"></span></p>
                    <p><span class="text-slate-400">KBLI:</span>
                        <span class="font-mono text-slate-700" x-text="detailIkm?.kode_kbli || '-'"></span> —
                        <span class="text-slate-700" x-text="detailIkm?.jenis_usaha || '—'"></span></p>
                </div>
            </section>

            {{-- 2. VERIFIKASI LAPANGAN KELURAHAN --}}
            <section>
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                    <span>2. Hasil Verifikasi Lapangan (Kelurahan)</span><span class="h-px bg-slate-200 flex-1"></span>
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3 text-xs">
                    <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Status</p>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold" :class="statusClass(detailIkm?.status_verifikasi)" x-text="statusLabel(detailIkm?.status_verifikasi)"></span>
                    </div>
                    <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Waktu Verifikasi</p>
                        <p class="mt-1 font-semibold text-slate-700" x-text="fmtDate(detailIkm?.verified_at)"></p>
                    </div>
                    <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Petugas</p>
                        <p class="mt-1 font-semibold text-slate-700" x-text="detailIkm?.verified_by?.name || (detailIkm?.verified_at ? 'Petugas Kelurahan' : '—')"></p>
                    </div>
                </div>

                <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-2xl text-xs text-amber-900 italic mb-3"
                     x-text="detailIkm?.catatan_petugas || 'Tidak ada catatan petugas kelurahan.'"></div>

                <p class="text-xs text-slate-400 italic text-center py-2" x-show="dynamicItems(detailIkm).length === 0">Belum ada isian form lapangan yang tersimpan.</p>
                <div class="space-y-2">
                    <template x-for="item in dynamicItems(detailIkm)" :key="item.key">
                        <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50/70 text-xs">
                            <p class="font-bold text-slate-800" x-text="item.nama"></p>
                            <template x-if="item.tipe === 'file'">
                                <div class="mt-1.5">
                                    <template x-if="item.nilai">
                                        <a :href="storageUrl + item.nilai" target="_blank" class="inline-flex items-center gap-2">
                                            <img :src="storageUrl + item.nilai" alt="Bukti" class="w-16 h-16 rounded-xl object-cover border border-slate-200">
                                            <span class="font-bold underline text-teal-600">Buka foto ↗</span>
                                        </a>
                                    </template>
                                    <span x-show="!item.nilai" class="text-slate-400 italic">Tidak ada file</span>
                                </div>
                            </template>
                            <template x-if="item.tipe === 'koordinat'">
                                <div class="mt-1.5 flex items-center gap-2">
                                    <code class="font-mono bg-white px-2 py-1 rounded-lg border border-slate-200 text-blue-700" x-text="item.nilai || 'Belum diisi'"></code>
                                    <a x-show="item.nilai" :href="'https://www.google.com/maps?q=' + encodeURIComponent(item.nilai)" target="_blank" class="font-semibold text-blue-700 underline">Google Maps ↗</a>
                                </div>
                            </template>
                            <template x-if="item.tipe !== 'file' && item.tipe !== 'koordinat'">
                                <p class="mt-1 text-slate-700" x-text="item.nilai || '—'"></p>
                            </template>
                        </div>
                    </template>
                </div>
            </section>

            {{-- 3. VERIFIKASI LANJUTAN BIDANG INDUSTRI --}}
            <section>
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                    <span>3. Verifikasi Lanjutan &amp; Legalitas (Bidang Industri)</span><span class="h-px bg-slate-200 flex-1"></span>
                </h4>
                <p class="text-xs text-slate-400 italic" x-show="!detailIkm?.verified_industri_at">Belum diverifikasi lanjutan oleh Bidang Industri.</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <template x-for="row in [
                        { label: 'Sertifikasi BPOM', s: detailIkm?.status_bpom, n: detailIkm?.nomor_bpom },
                        { label: 'Sertifikasi PIRT', s: detailIkm?.status_pirt, n: detailIkm?.nomor_pirt },
                        { label: 'Sertifikat Halal', s: detailIkm?.status_halal, n: detailIkm?.nomor_halal }
                    ]" :key="row.label">
                        <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50">
                            <p class="text-[10px] uppercase font-bold text-slate-400" x-text="row.label"></p>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold" :class="legalClass(row.s)" x-text="legalLabel(row.s)"></span>
                            <p class="mt-1.5 font-mono text-slate-600 break-all" x-text="row.n || '—'"></p>
                        </div>
                    </template>
                </div>
                <div class="mt-3 p-3 bg-blue-50/60 border border-blue-100 rounded-2xl text-xs text-blue-900 italic"
                     x-text="detailIkm?.catatan_industri || 'Tidak ada catatan Bidang Industri.'"></div>
                <p class="text-[11px] text-slate-400 mt-2" x-show="detailIkm?.verified_industri_at" x-text="'Diverifikasi lanjutan pada ' + fmtDate(detailIkm?.verified_industri_at)"></p>
            </section>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end flex-shrink-0">
            <button type="button" @click="detailOpen = false" class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-sm transition">Tutup</button>
        </div>
    </div>
</div>
