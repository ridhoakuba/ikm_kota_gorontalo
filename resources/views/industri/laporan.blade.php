<x-industri-layout activeModule="laporan" pageTitle="Laporan & Tindak Lanjut" breadcrumb="Rekonsiliasi Data IKM untuk Pelaporan ke PTSP">

    <div x-data="{ ...ikmDetailState() }">

        {{-- ===== SUMMARY CARDS ===== --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-5">
                <p class="text-xs font-semibold text-red-500 uppercase tracking-wider mb-2">Tidak Ditemukan</p>
                <p class="text-3xl font-extrabold text-red-500 tabular-nums">{{ $totalTidakDitemukan }}</p>
                <p class="text-xs text-slate-400 mt-1">IKM tutup / pindah / tidak aktif</p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-100 shadow-sm p-5">
                <p class="text-xs font-semibold text-amber-500 uppercase tracking-wider mb-2">Belum Ditindaklanjuti</p>
                <p class="text-3xl font-extrabold text-amber-500 tabular-nums">{{ $totalBelumTindak }}</p>
                <p class="text-xs text-slate-400 mt-1">Masih menunggu penanganan</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-5">
                <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-2">Sudah Ditindaklanjuti</p>
                <p class="text-3xl font-extrabold text-emerald-600 tabular-nums">{{ $totalSudahTindak }}</p>
                <p class="text-xs text-slate-400 mt-1">Selesai direkonsiliasi</p>
            </div>
        </div>

        {{-- ===== TABEL LAPORAN ===== --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

            {{-- Header + Actions --}}
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-red-500 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Data IKM — Tidak Ditemukan / Tidak Aktif</h3>
                        <p class="text-xs text-slate-400">{{ $laporans->total() }} entri perlu rekonsiliasi</p>
                    </div>
                </div>

                {{-- Ekspor Buttons --}}
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <form method="GET" action="{{ route('industri.ekspor') }}" class="flex flex-wrap items-center gap-2">
                        @if(request('kecamatan'))
                            <input type="hidden" name="kecamatan" value="{{ request('kecamatan') }}">
                        @endif
                        <select name="status_verifikasi" id="ekspor-status" title="Status verifikasi yang diekspor"
                                class="text-xs border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <option value="tidak_ditemukan" {{ request('status_verifikasi', 'tidak_ditemukan') === 'tidak_ditemukan' ? 'selected' : '' }}>Tidak Ditemukan</option>
                            <option value="ditemukan" {{ request('status_verifikasi') === 'ditemukan' ? 'selected' : '' }}>Ditemukan</option>
                            <option value="semua" {{ request('status_verifikasi') === 'semua' ? 'selected' : '' }}>Semua Terverifikasi</option>
                        </select>
                        <select name="kelurahan_id" id="ekspor-kelurahan" title="Filter kelurahan"
                                class="text-xs border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 max-w-[150px]">
                            <option value="">Semua Kelurahan</option>
                            @foreach ($kelurahans as $kel)
                                <option value="{{ $kel->id }}" {{ (string) request('kelurahan_id') === (string) $kel->id ? 'selected' : '' }}>{{ $kel->nama_kelurahan }}</option>
                            @endforeach
                        </select>
                        <button type="submit" id="btn-ekspor-excel"
                                class="inline-flex items-center gap-2 bg-emerald-600 text-white text-xs font-semibold px-4 py-2 rounded-xl hover:bg-emerald-700 active:scale-95 transition-all duration-150 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Ekspor Excel
                        </button>
                    </form>
                    <a href="{{ route('industri.laporan.cetak-surat', request()->only(['kecamatan', 'kelurahan_id', 'tindak'])) }}"
                            id="btn-print"
                            title="Unduh Surat Keterangan PDF"
                            class="inline-flex items-center gap-2 bg-slate-700 text-white text-xs font-semibold px-4 py-2 rounded-xl hover:bg-slate-800 active:scale-95 transition-all duration-150 shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        Cetak Surat PDF
                    </a>
                </div>
            </div>

            {{-- Filter --}}
            <div class="px-6 py-3 border-b border-slate-50 bg-slate-50/60">
                <form method="GET" action="{{ route('industri.laporan') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center gap-3">
                    <select name="kecamatan" id="laporan-kecamatan"
                            class="w-full lg:w-auto text-sm border border-slate-200 rounded-xl px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-red-500 text-slate-700">
                        <option value="">Semua Kecamatan</option>
                        @foreach ($kecamatans as $kec)
                            <option value="{{ $kec }}" {{ request('kecamatan') === $kec ? 'selected' : '' }}>{{ $kec }}</option>
                        @endforeach
                    </select>
                    <select name="tindak" id="laporan-tindak"
                            class="w-full lg:w-auto text-sm border border-slate-200 rounded-xl px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-red-500 text-slate-700">
                        <option value="">Semua Status Tindak Lanjut</option>
                        <option value="0" {{ request('tindak') === '0' ? 'selected' : '' }}>⏳ Belum Ditindaklanjuti</option>
                        <option value="1" {{ request('tindak') === '1' ? 'selected' : '' }}>✅ Sudah Ditindaklanjuti</option>
                    </select>
                    <button type="submit" class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-xl hover:bg-red-700 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        Filter
                    </button>
                    @if(request()->hasAny(['kecamatan','tindak']))
                        <a href="{{ route('industri.laporan') }}" class="text-xs text-slate-400 hover:text-red-500 transition-colors text-center">Reset</a>
                    @endif
                </form>
            </div>

            @if ($laporans->isEmpty())
                <div class="flex flex-col items-center justify-center py-16 text-center">
                    <svg class="w-12 h-12 text-emerald-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-sm font-semibold text-slate-500">Tidak ada data yang perlu ditindaklanjuti</p>
                    <p class="text-xs text-slate-400 mt-1">Semua IKM sudah diverifikasi dengan baik 🎉</p>
                </div>
            @else
                <div class="overflow-x-auto" id="print-area">
                    <table class="w-full text-sm min-w-[850px]">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100">
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider w-10">#</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">NIB</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Nama Usaha & Pemilik</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Kelurahan</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Petugas Verifikasi</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Status Tindak</th>
                                <th class="px-5 py-3 text-center text-xs font-semibold text-slate-400 uppercase tracking-wider no-print">Aksi Rekonsiliasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach ($laporans as $i => $ikm)
                                <tr class="hover:bg-red-50/20 {{ $ikm->ditindaklanjuti ? 'opacity-70' : '' }}">
                                    <td class="px-5 py-3.5 text-xs text-slate-400 tabular-nums">{{ $laporans->firstItem() + $i }}</td>
                                    
                                    {{-- NIB --}}
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if($ikm->hasRealNib())
                                            <span class="font-mono text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $ikm->nib_display }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200/80">Tidak ada NIB</span>
                                        @endif
                                    </td>

                                    {{-- Nama Usaha & Pemilik --}}
                                    <td class="px-5 py-3.5 font-medium text-slate-800 max-w-[200px]">
                                        <p class="font-bold text-slate-900 text-sm line-clamp-1">{{ $ikm->nama_usaha ?: '—' }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $ikm->nama_pemilik ?: '—' }}</p>
                                    </td>

                                    {{-- Kelurahan & Kecamatan --}}
                                    <td class="px-5 py-3.5 text-xs text-slate-500">
                                        <span class="font-semibold text-slate-700">{{ $ikm->kelurahan?->nama_kelurahan ?? '—' }}</span>
                                        @if($ikm->kelurahan?->kecamatan)
                                            <span class="block text-[10px] text-slate-400">{{ $ikm->kelurahan->kecamatan }}</span>
                                        @endif
                                    </td>

                                    {{-- Petugas & Tanggal --}}
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        @if ($ikm->verifiedBy)
                                            <span class="font-semibold text-slate-800 block">{{ $ikm->verifiedBy->name }}</span>
                                        @else
                                            <span class="text-slate-400 italic">Petugas Lapangan</span>
                                        @endif
                                        @if ($ikm->verified_at)
                                            <span class="text-[10px] text-slate-400">{{ $ikm->verified_at->format('d M Y, H:i') }}</span>
                                        @endif
                                    </td>

                                    {{-- Status Tindak Lanjut --}}
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if ($ikm->ditindaklanjuti)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Selesai
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span> Menunggu
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="px-5 py-3.5 text-center no-print">
                                        <div class="flex items-center justify-center gap-2">
                                            
                                            {{-- Tombol Lihat Bukti Verifikasi --}}
                                            <button type="button"
                                                    @click="openDetail({{ json_encode($ikm) }})"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 active:scale-95 transition shadow-sm"
                                                    title="Lihat Bukti Foto & Koordinat Lapangan">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                Bukti Lapangan
                                            </button>

                                            {{-- Tombol Tandai Selesai Tindak Lanjut --}}
                                            @unless ($ikm->ditindaklanjuti)
                                                <form action="{{ route('industri.tindaklanjut', $ikm) }}" method="POST"
                                                      onsubmit="return confirm('Tandai IKM \'{{ $ikm->nama_usaha }}\' sebagai sudah selesai ditindaklanjuti/direkonsiliasi?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" id="btn-tindak-{{ $ikm->id }}"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 active:scale-95 transition-all duration-150 shadow-sm">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                        Selesai
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-300 italic px-2">Terdata</span>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 no-print">
                    <p class="text-xs text-slate-400">
                        Menampilkan {{ $laporans->firstItem() }}–{{ $laporans->lastItem() }} dari {{ $laporans->total() }} entri
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($laporans->onFirstPage())
                            <span class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-50 rounded-lg border border-slate-100 cursor-not-allowed">← Prev</span>
                        @else
                            <a href="{{ $laporans->previousPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
                               class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white rounded-lg border border-slate-200 hover:bg-slate-50 transition-colors">← Prev</a>
                        @endif
                        <span class="px-3 py-1.5 text-xs font-bold text-white bg-red-500 rounded-lg">{{ $laporans->currentPage() }}</span>
                        @if ($laporans->hasMorePages())
                            <a href="{{ $laporans->nextPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
                               class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white rounded-lg border border-slate-200 hover:bg-slate-50 transition-colors">Next →</a>
                        @else
                            <span class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-50 rounded-lg border border-slate-100 cursor-not-allowed">Next →</span>
                        @endif
                    </div>
                </div>
            @endif

        </div>

        @include('industri.partials.modal-detail-ikm')

    </div>

</x-industri-layout>
