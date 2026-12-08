<x-industri-layout activeModule="verifikasi-ikm" pageTitle="Verifikasi IKM" breadcrumb="Verifikasi Lanjutan & Legalitas Bidang Industri">

<div x-data="verifikasiPage">

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-xs text-red-700">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- ===== KARTU RINGKASAN ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Ditemukan (Kelurahan)</p>
            <p class="text-3xl font-extrabold text-slate-800 tabular-nums">{{ $totalDitemukan }}</p>
            <p class="text-xs text-slate-400 mt-1">Sumber data verifikasi lanjutan</p>
        </div>
        <div class="bg-white rounded-2xl border border-amber-100 shadow-sm p-5">
            <p class="text-xs font-semibold text-amber-500 uppercase tracking-wider mb-2">Belum Diverifikasi Lanjutan</p>
            <p class="text-3xl font-extrabold text-amber-500 tabular-nums">{{ $totalBelum }}</p>
            <p class="text-xs text-slate-400 mt-1">Menunggu tindak lanjut Bidang Industri</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-5">
            <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-2">Sudah Diverifikasi Lanjutan</p>
            <p class="text-3xl font-extrabold text-emerald-600 tabular-nums">{{ $totalSudah }}</p>
            <p class="text-xs text-slate-400 mt-1">Legalitas BPOM / PIRT / Halal tercatat</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

        <div class="px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Verifikasi IKM — Lanjutan &amp; Legalitas</h3>
                    <p class="text-xs text-slate-400">{{ $dataIkms->total() }} IKM berstatus Ditemukan dari verifikasi lapangan kelurahan</p>
                </div>
            </div>

            <form method="GET" action="{{ route('industri.verifikasi-ikm') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kecamatan</label>
                    <select name="kecamatan" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm w-full bg-white">
                        <option value="">Semua Kecamatan</option>
                        @foreach ($kecamatans as $kec)
                            <option value="{{ $kec }}" {{ request('kecamatan') === $kec ? 'selected' : '' }}>{{ $kec }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kelurahan</label>
                    <select name="kelurahan_id" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm w-full bg-white">
                        <option value="">Semua Kelurahan</option>
                        @foreach ($kelurahans as $kel)
                            <option value="{{ $kel->id }}" {{ (string) request('kelurahan_id') === (string) $kel->id ? 'selected' : '' }}>{{ $kel->nama_kelurahan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Verifikasi Lanjutan</label>
                    <select name="lanjutan" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm w-full bg-white">
                        <option value="">Semua</option>
                        <option value="belum" {{ request('lanjutan') === 'belum' ? 'selected' : '' }}>Belum Diverifikasi Lanjutan</option>
                        <option value="sudah" {{ request('lanjutan') === 'sudah' ? 'selected' : '' }}>Sudah Diverifikasi Lanjutan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama Usaha / NIB</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Ketik lalu Enter..."
                           class="rounded-lg border-gray-300 text-sm w-full bg-white">
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center gap-2 bg-emerald-600 text-white text-xs font-semibold px-5 py-2 rounded-xl hover:bg-emerald-700 transition-colors">Terapkan Filter</button>
                    @if(request()->hasAny(['kecamatan', 'kelurahan_id', 'lanjutan', 'q']))
                        <a href="{{ route('industri.verifikasi-ikm') }}" class="text-xs font-medium text-slate-500 hover:text-red-500">Reset Filter</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($dataIkms->isEmpty())
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <p class="text-sm font-semibold text-slate-500">Tidak ada IKM berstatus Ditemukan yang cocok</p>
                <p class="text-xs text-slate-400 mt-1">Data muncul setelah Petugas Kelurahan memverifikasi IKM sebagai Ditemukan</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[950px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider w-10">#</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Identitas IKM</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Kelurahan / Kecamatan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Verifikasi Lapangan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Verifikasi Lanjutan</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold text-slate-400 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($dataIkms as $i => $ikm)
                            <tr class="hover:bg-emerald-50/30 transition-colors">
                                <td class="px-5 py-3.5 text-xs text-slate-400 tabular-nums">{{ $dataIkms->firstItem() + $i }}</td>
                                <td class="px-5 py-3.5 max-w-[260px]">
                                    @if($ikm->hasRealNib())
                                        <span class="font-mono text-[11px] text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $ikm->nib_display }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200/80">Tidak ada NIB</span>
                                    @endif
                                    <p class="font-bold text-slate-800 mt-1 line-clamp-1">{{ $ikm->nama_usaha ?: '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $ikm->nama_pemilik ?: '—' }}</p>
                                    @if($ikm->kode_kbli)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-mono font-semibold bg-slate-100 text-slate-700 rounded border border-slate-200">KBLI {{ $ikm->kode_kbli }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $ikm->kelurahan?->nama_kelurahan ?? '—' }}
                                    @if($ikm->kelurahan?->kecamatan)
                                        <span class="block text-[10px] text-slate-400">{{ $ikm->kelurahan->kecamatan }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Ditemukan
                                    </span>
                                    <span class="block text-[10px] text-slate-400 mt-1">{{ $ikm->verified_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($ikm->sudahVerifikasiLanjutan())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">✓ Sudah Diverifikasi Lanjutan</span>
                                        <span class="block text-[10px] text-slate-400 mt-1">{{ $ikm->verified_industri_at->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span> Belum Diverifikasi Lanjutan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" @click="openDetail({{ json_encode($ikm) }})"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 active:scale-95 transition shadow-sm"
                                                title="Detail IKM">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            Detail
                                        </button>
                                        <button type="button" @click="openLanjutan({{ json_encode($ikm) }})"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 active:scale-95 transition shadow-sm"
                                                title="Verifikasi Lanjutan / Edit Verifikasi">
                                            {{ $ikm->sudahVerifikasiLanjutan() ? 'Edit Verifikasi' : 'Verifikasi Lanjutan' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs text-slate-400">Menampilkan {{ $dataIkms->firstItem() }}–{{ $dataIkms->lastItem() }} dari {{ $dataIkms->total() }} entri</p>
                <div>{{ $dataIkms->links() }}</div>
            </div>
        @endif
    </div>

    {{-- ===== MODAL VERIFIKASI LANJUTAN ===== --}}
    <div x-show="lanjutOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="lanjutOpen = false">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="lanjutOpen = false"></div>

        <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl overflow-hidden my-4 sm:my-8 z-10 border border-slate-100 flex flex-col max-h-[85vh]">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-700 px-6 py-5 text-white flex-shrink-0 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold leading-tight">Verifikasi Lanjutan &amp; Legalitas</h3>
                    <p class="text-xs text-emerald-100 mt-0.5">Bidang Industri — BPOM, PIRT, dan Sertifikat Halal</p>
                </div>
                <button type="button" @click="lanjutOpen = false" class="text-white/70 hover:text-white p-1.5 rounded-xl hover:bg-white/10 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form :action="lanjutAction" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                @method('PATCH')
                <div class="p-4 sm:p-6 space-y-5 flex-1 min-h-0 overflow-y-auto">

                    {{-- Ringkasan verifikasi lapangan (read-only) --}}
                    <template x-if="activeIkm">
                        <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-2xl text-xs space-y-1.5">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Acuan — Hasil Verifikasi Lapangan Kelurahan</p>
                            <p class="text-sm font-bold text-slate-800" x-text="activeIkm.nama_usaha"></p>
                            <p class="text-slate-500">
                                <span x-text="displayNib(activeIkm.nib)"></span> ·
                                <span x-text="(activeIkm.kelurahan?.nama_kelurahan || '—') + ', ' + (activeIkm.kelurahan?.kecamatan || '—')"></span>
                            </p>
                            <p class="text-slate-500">Diverifikasi: <b class="text-slate-700" x-text="fmtDate(activeIkm.verified_at)"></b>
                                oleh <b class="text-slate-700" x-text="activeIkm.verified_by?.name || 'Petugas Kelurahan'"></b></p>
                            <p class="text-slate-500">Catatan: <i x-text="activeIkm.catatan_petugas || 'Tidak ada catatan.'"></i></p>
                            <template x-for="item in dynamicItems(activeIkm).filter(d => d.tipe !== 'file')" :key="item.key">
                                <p class="text-slate-500"><span x-text="item.nama"></span>: <b class="text-slate-700" x-text="item.nilai || '—'"></b></p>
                            </template>
                        </div>
                    </template>

                    {{-- Sertifikasi BPOM / PIRT / Halal --}}
                    @foreach ([
                        ['key' => 'bpom',  'label' => 'Sertifikasi BPOM',                               'ph' => 'Nomor / keterangan BPOM (opsional)'],
                        ['key' => 'pirt',  'label' => 'Sertifikasi PIRT (Pangan Industri Rumah Tangga)', 'ph' => 'Nomor / keterangan PIRT (opsional)'],
                        ['key' => 'halal', 'label' => 'Sertifikat Halal',                               'ph' => 'Nomor / keterangan Halal (opsional)'],
                    ] as $f)
                        <div class="p-4 rounded-2xl border border-gray-100 bg-slate-50/50 space-y-2">
                            <label for="lanjut-status-{{ $f['key'] }}" class="block text-xs font-bold text-gray-800">{{ $f['label'] }} <span class="text-red-500">*</span></label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <select id="lanjut-status-{{ $f['key'] }}" name="status_{{ $f['key'] }}" x-model="form.status_{{ $f['key'] }}" required
                                        class="w-full text-xs border border-gray-200 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                                    <option value="">-- Pilih Status --</option>
                                    @foreach (\App\Models\DataIkm::STATUS_LEGALITAS as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="nomor_{{ $f['key'] }}" x-model="form.nomor_{{ $f['key'] }}" maxlength="255"
                                       placeholder="{{ $f['ph'] }}"
                                       class="w-full text-xs font-mono border border-gray-200 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                            </div>
                        </div>
                    @endforeach

                    <div>
                        <label for="lanjut-catatan" class="block text-xs font-bold text-gray-700 mb-1.5">Catatan Verifikasi Bidang Industri <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <textarea id="lanjut-catatan" name="catatan_industri" rows="3" x-model="form.catatan_industri" maxlength="1000"
                                  placeholder="Catatan hasil verifikasi lanjutan..."
                                  class="w-full text-xs border border-gray-200 rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-emerald-400 focus:outline-none resize-none"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-3 flex-shrink-0">
                    <button type="button" @click="lanjutOpen = false" class="px-5 py-2.5 rounded-xl border border-gray-200 text-xs font-medium text-gray-600 hover:bg-gray-100 transition">Batal</button>
                    <button type="submit" id="btn-simpan-lanjutan"
                            class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-xs font-bold hover:from-emerald-700 hover:to-teal-800 active:scale-95 transition shadow-sm">Simpan Verifikasi Lanjutan</button>
                </div>
            </form>
        </div>
    </div>

    @include('industri.partials.modal-detail-ikm')
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('verifikasiPage', () => ({
            ...ikmDetailState(),
            lanjutOpen: false,
            lanjutAction: '',
            activeIkm: null,
            form: { status_bpom: '', nomor_bpom: '', status_pirt: '', nomor_pirt: '', status_halal: '', nomor_halal: '', catatan_industri: '' },
            openLanjutan(ikm) {
                this.activeIkm = ikm;
                this.lanjutAction = '{{ url('/industri/verifikasi-ikm') }}/' + ikm.id;
                this.form = {
                    status_bpom: ikm.status_bpom || '', nomor_bpom: ikm.nomor_bpom || '',
                    status_pirt: ikm.status_pirt || '', nomor_pirt: ikm.nomor_pirt || '',
                    status_halal: ikm.status_halal || '', nomor_halal: ikm.nomor_halal || '',
                    catatan_industri: ikm.catatan_industri || '',
                };
                this.lanjutOpen = true;
            },
        }));
    });
</script>

</x-industri-layout>
