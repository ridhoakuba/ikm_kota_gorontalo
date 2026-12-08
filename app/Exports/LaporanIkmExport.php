<?php

namespace App\Exports;

use App\Models\DataIkm;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanIkmExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private int $no = 0;

    /**
     * @param string      $status      'ditemukan' | 'tidak_ditemukan' | 'semua' (ditemukan + tidak_ditemukan)
     * @param string|null $kecamatan   Nama kecamatan (opsional)
     * @param int|string|null $kelurahanId ID kelurahan (opsional)
     */
    public function __construct(
        private string $status = 'tidak_ditemukan',
        private ?string $kecamatan = null,
        private int|string|null $kelurahanId = null,
    ) {
    }

    public function collection(): Collection
    {
        $query = DataIkm::with('kelurahan');

        if ($this->status === 'ditemukan' || $this->status === 'tidak_ditemukan') {
            $query->where('status_verifikasi', $this->status);
        } else {
            $query->whereIn('status_verifikasi', ['ditemukan', 'tidak_ditemukan']);
        }

        if ($this->kecamatan) {
            $query->whereHas('kelurahan', fn ($q) => $q->where('kecamatan', $this->kecamatan));
        }
        if ($this->kelurahanId) {
            $query->where('kelurahan_id', $this->kelurahanId);
        }

        return $query->latest()->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'NIB',
            'Nama Usaha',
            'Nama Pemilik',
            'Kelurahan',
            'Kecamatan',
            'No KBLI',
            'Jenis Usaha',
            'Status Verifikasi',
            'Catatan Petugas',
            'Sudah Ditindaklanjuti',
            'Tanggal Verifikasi',
            'Status BPOM',
            'Nomor BPOM',
            'Status PIRT',
            'Nomor PIRT',
            'Status Sertifikat Halal',
            'Nomor Sertifikat Halal',
            'Catatan Bidang Industri',
        ];
    }

    public function map($ikm): array
    {
        $this->no++;

        $statusLabel = match ($ikm->status_verifikasi) {
            'ditemukan'       => 'Ditemukan',
            'tidak_ditemukan' => 'Tidak Ditemukan',
            default           => 'Menunggu',
        };

        return [
            $this->no,
            $ikm->nib_display,
            $ikm->nama_usaha ?? '-',
            $ikm->nama_pemilik ?? '-',
            $ikm->kelurahan?->nama_kelurahan ?? '-',
            $ikm->kelurahan?->kecamatan ?? '-',
            $ikm->kode_kbli ?? '-',
            $ikm->jenis_usaha ?? '-',
            $statusLabel,
            $ikm->catatan_petugas ?? '-',
            $ikm->ditindaklanjuti ? 'Ya' : 'Belum',
            $ikm->verified_at
                ? Carbon::parse($ikm->verified_at)->format('d/m/Y H:i')
                : ($ikm->updated_at ? Carbon::parse($ikm->updated_at)->format('d/m/Y H:i') : '-'),
            DataIkm::formatLegalitas($ikm->status_bpom, $ikm->nomor_bpom),
            $ikm->nomor_bpom ?: '-',
            DataIkm::formatLegalitas($ikm->status_pirt, $ikm->nomor_pirt),
            $ikm->nomor_pirt ?: '-',
            DataIkm::formatLegalitas($ikm->status_halal, $ikm->nomor_halal),
            $ikm->nomor_halal ?: '-',
            $ikm->catatan_industri ?: '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFEF4444']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }
}
