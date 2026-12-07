{{-- Lonceng notifikasi aktivitas verifikasi kelurahan (data dari View Composer di AppServiceProvider) --}}
@php
    // Waktu disimpan dalam timezone aplikasi (UTC) → tampilkan dalam WITA (Kota Gorontalo)
    $tzTampil    = 'Asia/Makassar';
    $hariIniWita = now($tzTampil)->toDateString();
    $kemarinWita = now($tzTampil)->subDay()->toDateString();
    $unreadCount = $unreadCount ?? $jumlahBelumDibaca ?? 0;
@endphp

<div class="relative flex-shrink-0 no-print" x-data="{ openNotif: false }" @keydown.escape.window="openNotif = false">
    <button type="button" @click="openNotif = !openNotif" id="btn-notif-bell"
            aria-label="Notifikasi aktivitas verifikasi" :aria-expanded="openNotif"
            class="relative flex items-center justify-center w-9 h-9 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition-all">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center">
                <span class="absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75 animate-ping"></span>
                <span class="relative inline-flex min-w-[1rem] h-4 px-1 items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
            </span>
        @endif
    </button>

    <div x-show="openNotif" x-cloak
         @click.outside="openNotif = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-[calc(100vw-2rem)] max-w-sm sm:max-w-none sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-100 ring-1 ring-black/5 overflow-hidden z-50 origin-top-right">

        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/70">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-bold text-slate-800">Aktivitas Verifikasi</p>
                    @if ($unreadCount > 0)
                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-600 text-[10px] font-bold border border-red-100">{{ $unreadCount }} belum dibaca</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400">Rekap per kelurahan &amp; tanggal</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notif.mark-read') }}" class="flex-shrink-0">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 hover:bg-blue-100/80 border border-blue-100 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Tandai Telah Dibaca
                    </button>
                </form>
            @elseif ($notifikasiVerifikasi->isNotEmpty())
                <span class="text-[11px] font-medium text-slate-400 flex-shrink-0">Semua dibaca</span>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-slate-50">
            @forelse ($notifikasiVerifikasi as $notif)
                @php
                    $waktu    = \Carbon\Carbon::parse($notif->waktu_terakhir, config('app.timezone'))->setTimezone($tzTampil)->locale('id');
                    $tgl      = $waktu->toDateString();
                    $isHari   = $tgl === $hariIniWita;
                    $isUnread = (bool) ($notif->is_unread ?? false);
                    $label    = $isHari ? 'Hari ini' : ($tgl === $kemarinWita ? 'Kemarin' : $waktu->translatedFormat('d M Y'));
                    $kapan    = $isHari ? 'hari ini' : ($label === 'Kemarin' ? 'kemarin' : 'tanggal ' . $waktu->translatedFormat('d M Y'));
                    $namaKel  = $notif->kelurahan?->nama_kelurahan ?? 'Tidak diketahui';
                @endphp
                <a href="{{ route('industri.data-ikm', ['kelurahan_id' => $notif->kelurahan_id]) }}"
                   class="block px-4 py-3 transition-colors {{ $isUnread ? 'bg-blue-50/30 hover:bg-blue-50/60' : 'hover:bg-slate-50/80' }}">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-2">
                                <p class="text-sm font-bold text-slate-800 truncate">Kelurahan {{ $namaKel }}</p>
                                @if ($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0" title="Belum dibaca"></span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $label }}, {{ $waktu->translatedFormat('d M Y') }} · Pukul {{ $waktu->format('H:i') }} WITA
                            </p>
                            <p class="text-xs text-slate-600 mt-1 leading-snug">
                                Pada {{ $kapan }}
                                pukul {{ $waktu->format('H:i') }}, <span class="font-semibold">Kelurahan {{ $namaKel }}</span>
                                telah melakukan <span class="font-semibold">{{ $notif->total_verifikasi }} verifikasi IKM</span>
                                ({{ $notif->jml_ditemukan }} ditemukan, {{ $notif->jml_tidak_ditemukan }} tidak ditemukan).
                            </p>
                        </div>
                    </div>
                </a>
            @empty
                <div class="px-4 py-10 text-center">
                    <svg class="w-10 h-10 mx-auto text-slate-200 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <p class="text-sm text-slate-400">Belum ada aktivitas verifikasi dari kelurahan</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
