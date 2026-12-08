<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataIkm extends Model
{
    use HasFactory;

    protected $fillable = [
        'nib',
        'kelurahan_id',
        'nama_usaha',
        'nama_pemilik',
        'alamat',
        'kode_kbli',
        'jenis_usaha',
        'status_verifikasi',
        'catatan_petugas',
        'ditindaklanjuti',
        'data_verifikasi',
        'verified_at',
        'verified_by',
        'sertifikat_halal',
        'izin_bpom',
        'pirt',
        'updated_by_role',
        'last_verified_by',
        'status_bpom',
        'nomor_bpom',
        'status_pirt',
        'nomor_pirt',
        'status_halal',
        'nomor_halal',
        'catatan_industri',
        'verified_industri_at',
        'verified_industri_by',
    ];

    protected $casts = [
        'status_verifikasi' => 'string',
        'ditindaklanjuti'   => 'boolean',
        'data_verifikasi'   => 'array',
        'verified_at'       => 'datetime',
        'verified_industri_at' => 'datetime',
    ];

    protected $appends = [
        'has_real_nib',
        'nib_display',
    ];

    protected $attributes = [
        'nama_usaha'        => '-',
        'nama_pemilik'      => '-',
        'alamat'            => '-',
        'jenis_usaha'       => '-',
        'status_verifikasi' => 'menunggu',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            if ($model->nama_usaha === null || trim((string) $model->nama_usaha) === '') {
                $model->nama_usaha = ($model->nama_pemilik !== null && trim((string) $model->nama_pemilik) !== '')
                    ? trim((string) $model->nama_pemilik)
                    : '-';
            }
            if ($model->nama_pemilik === null || trim((string) $model->nama_pemilik) === '') {
                $model->nama_pemilik = '-';
            }
            if ($model->alamat === null || trim((string) $model->alamat) === '') {
                $namaKel = $model->relationLoaded('kelurahan') && $model->kelurahan
                    ? $model->kelurahan->nama_kelurahan
                    : null;
                $model->alamat = $namaKel ? ('Wilayah Kelurahan ' . $namaKel) : '-';
            }
            if ($model->jenis_usaha === null) {
                $model->jenis_usaha = '-';
            }
        });
    }

    /**
     * Status verifikasi yang tersedia.
     */
    const STATUS_MENUNGGU        = 'menunggu';
    const STATUS_DITEMUKAN       = 'ditemukan';
    const STATUS_TIDAK_DITEMUKAN = 'tidak_ditemukan';

    /**
     * Role pihak yang terakhir memperbarui data (riwayat audit).
     */
    const UPDATED_BY_KELURAHAN = 'kelurahan';
    const UPDATED_BY_INDUSTRI  = 'industri';

    /**
     * Pilihan filter legalitas pada Master Data IKM.
     */
    const FILTER_LEGALITAS = [
        'belum_halal' => 'Belum Ada Halal',
        'sudah_halal' => 'Sudah Ada Halal',
        'belum_bpom'  => 'Belum Ada BPOM',
        'sudah_bpom'  => 'Sudah Ada BPOM',
    ];

    /**
     * Pilihan status legalitas pada Verifikasi Lanjutan Bidang Industri.
     */
    const STATUS_LEGALITAS = [
        'ada'       => 'Ada / Terdaftar',
        'proses'    => 'Dalam Proses',
        'tidak_ada' => 'Tidak Ada',
    ];

    /**
     * Apakah IKM sudah diverifikasi lanjutan oleh Bidang Industri.
     */
    public function sudahVerifikasiLanjutan(): bool
    {
        return $this->verified_industri_at !== null;
    }

    /**
     * Format teks "Status (Nomor)" untuk ekspor / tampilan.
     */
    public static function formatLegalitas(?string $status, ?string $nomor): string
    {
        $label = self::STATUS_LEGALITAS[$status] ?? null;
        if ($label === null) {
            return '-';
        }

        return $label;
    }

    /**
     * DataIkm dimiliki oleh satu Kelurahan.
     */
    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class);
    }

    /**
     * User (Petugas Kelurahan) yang melakukan verifikasi.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * User (Kelurahan / Industri) yang terakhir memperbarui data verifikasi.
     */
    public function lastVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_verified_by');
    }

    /**
     * Scope: saring berdasarkan status legalitas (Halal / BPOM).
     * Nilai yang diterima: belum_halal, sudah_halal, belum_bpom, sudah_bpom.
     */
    public function scopeFilterLegalitas($query, ?string $filter)
    {
        $kolom = match ($filter) {
            'belum_halal', 'sudah_halal' => 'sertifikat_halal',
            'belum_bpom', 'sudah_bpom'   => 'izin_bpom',
            default                      => null,
        };

        if ($kolom === null) {
            return $query;
        }

        if (str_starts_with($filter, 'sudah_')) {
            return $query->whereNotNull($kolom)->where($kolom, '!=', '');
        }

        return $query->where(fn ($q) => $q->whereNull($kolom)->orWhere($kolom, ''));
    }

    /**
     * Helper untuk mengambil nilai jawaban verifikasi berdasarkan slug instrumen.
     */
    public function getJawabanVerifikasi(string $slug): mixed
    {
        if (!is_array($this->data_verifikasi) || !isset($this->data_verifikasi[$slug])) {
            return null;
        }

        $val = $this->data_verifikasi[$slug];
        return is_array($val) ? ($val['nilai'] ?? null) : $val;
    }

    /**
     * Periksa apakah IKM sudah memiliki NIB asli (bukan null, kosong, '-', atau diawali 'NON-NIB-').
     */
    public function hasRealNib(): bool
    {
        $nib = trim((string) ($this->nib ?? ''));
        if ($nib === '' || $nib === '-' || str_starts_with(strtoupper($nib), 'NON-NIB-')) {
            return false;
        }

        return true;
    }

    /**
     * Accessor has_real_nib untuk serialisasi JSON (Alpine.js).
     */
    public function getHasRealNibAttribute(): bool
    {
        return $this->hasRealNib();
    }

    /**
     * Accessor nib_display: kembalikan 'Tidak ada NIB' jika belum memiliki NIB asli.
     */
    public function getNibDisplayAttribute(): string
    {
        return $this->hasRealNib() ? trim((string) $this->nib) : 'Tidak ada NIB';
    }
}
