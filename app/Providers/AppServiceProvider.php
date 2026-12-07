<?php

namespace App\Providers;

use App\Models\DataIkm;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Notifikasi lonceng topbar Admin Industri: rekap verifikasi per kelurahan & tanggal.
        // Composer dipasang pada komponen lonceng (dipakai kedua layout industri) agar query
        // hanya dijalankan ketika lonceng benar-benar dirender.
        View::composer('components.notif-bell', function ($view) {
            $notifikasiVerifikasi = DataIkm::with('kelurahan')
                ->selectRaw("kelurahan_id, DATE(verified_at) as tanggal, MAX(verified_at) as waktu_terakhir, COUNT(*) as total_verifikasi, SUM(CASE WHEN status_verifikasi = 'ditemukan' THEN 1 ELSE 0 END) as jml_ditemukan, SUM(CASE WHEN status_verifikasi = 'tidak_ditemukan' THEN 1 ELSE 0 END) as jml_tidak_ditemukan")
                ->whereNotNull('verified_at')
                ->where('status_verifikasi', '!=', 'menunggu')
                ->groupBy('kelurahan_id', DB::raw('DATE(verified_at)'))
                ->orderByDesc('waktu_terakhir')
                ->limit(15)
                ->get();

            // Ambil waktu baca terakhir per user dari Cache / Session (disimpan sebagai string standar
            // Y-m-d H:i:s agar terhindar dari TypeError atau __PHP_Incomplete_Class)
            $userId    = auth()->id();
            $cacheKey  = $userId ? "notif_read_at_user_{$userId}" : null;
            $rawReadAt = ($cacheKey ? Cache::get($cacheKey) : null) ?? session('notif_read_at');

            $lastReadAt = null;
            if (is_string($rawReadAt) && trim($rawReadAt) !== '') {
                try {
                    $lastReadAt = Carbon::parse($rawReadAt);
                } catch (\Throwable $e) {
                    $lastReadAt = null;
                }
            } elseif ($rawReadAt instanceof \DateTimeInterface) {
                $lastReadAt = Carbon::instance($rawReadAt);
            }

            // Tandai status is_unread pada setiap item rekap verifikasi
            $notifikasiVerifikasi->each(function ($notif) use ($lastReadAt) {
                if (empty($notif->waktu_terakhir)) {
                    $notif->is_unread = false;
                    return;
                }

                $waktuNotif = Carbon::parse((string) $notif->waktu_terakhir);
                $notif->is_unread = $lastReadAt === null || $waktuNotif->gt($lastReadAt);
            });

            $jumlahBelumDibaca  = $notifikasiVerifikasi->where('is_unread', true)->count();
            $unreadCount        = $jumlahBelumDibaca;
            $jumlahNotifHariIni = $notifikasiVerifikasi
                ->where('tanggal', now()->toDateString())
                ->count();

            $view->with(compact(
                'notifikasiVerifikasi',
                'jumlahBelumDibaca',
                'unreadCount',
                'jumlahNotifHariIni'
            ));
        });
    }
}
