<?php

namespace App\Imports;

use App\Models\DataIkm;
use App\Models\Kelurahan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class IkmImport implements ToModel, WithHeadingRow, WithChunkReading, WithBatchInserts
{
    /**
     * Counter indeks baris untuk pembentukan hash unik virtual NIB (NON-NIB-...).
     */
    protected int $rowIndex = 0;

    /**
     * Cache memori objek Kelurahan berdasarkan nama kelurahan (lowercase) untuk mempercepat import ribuan baris.
     *
     * @var array<string, Kelurahan>
     */
    protected array $kelurahanCache = [];

    /**
     * Transformasi setiap baris Excel menjadi model DataIkm.
     *
     * Kolom Excel yang dibaca:
     *   - nib                            → NIB (jika kosong/NaN dibuatkan NON-NIB-...)
     *   - nama_proyek                    → disimpan ke nama_usaha (fallback: nama_perusahaan -> nama_pemilik)
     *   - nama_perusahaan                → disimpan ke nama_pemilik
     *   - alamat_usaha                   → disimpan ke alamat (fallback: "Wilayah Kelurahan " . $namaKelurahan)
     *   - kelurahan_usaha                → disimpan ke kelurahan_id (trim & case-insensitive matching)
     *   - kecamatan_usaha                → disimpan ke kelurahans.kecamatan
     *   - kbli / no_kbli / kode_kbli     → disimpan ke kode_kbli (5 digit bersih)
     *   - judul_kbli                     → disimpan ke jenis_usaha
     */
    public function model(array $row): ?DataIkm
    {
        $rawNib          = $this->cleanValue($row['nib'] ?? $row['no_nib'] ?? $row['nomor_induk_berusaha'] ?? null);
        $rawNamaProyek   = $this->cleanValue($row['nama_proyek'] ?? $row['nama_usaha'] ?? null);
        $rawPerusahaan   = $this->cleanValue($row['nama_perusahaan'] ?? $row['nama_pemilik'] ?? null);
        $rawAlamat       = $this->cleanValue($row['alamat_usaha'] ?? $row['alamat'] ?? null);
        $rawKelurahan    = $this->cleanValue($row['kelurahan_usaha'] ?? $row['kelurahan'] ?? null);
        $rawKecamatan    = $this->cleanValue($row['kecamatan_usaha'] ?? $row['kecamatan'] ?? null);
        $judulKbli       = $this->cleanValue($row['judul_kbli'] ?? $row['jenis_usaha'] ?? null);

        // Lewati baris kosong atau baris dari sheet referensi yang tidak memiliki data IKM
        if (
            $this->isEmptyPlaceholder($rawNib)
            && $this->isEmptyPlaceholder($rawNamaProyek)
            && $this->isEmptyPlaceholder($rawPerusahaan)
            && $this->isEmptyPlaceholder($rawKelurahan)
            && $this->isEmptyPlaceholder($judulKbli)
        ) {
            return null;
        }

        // Jika baris tidak memiliki kelurahan sekaligus tidak memiliki nama proyek & nama perusahaan, lewati
        if (
            $this->isEmptyPlaceholder($rawKelurahan)
            && $this->isEmptyPlaceholder($rawNamaProyek)
            && $this->isEmptyPlaceholder($rawPerusahaan)
        ) {
            return null;
        }

        $this->rowIndex++;
        $index = $this->rowIndex;

        // 1. Cari atau buat Kelurahan berdasarkan kecocokan nama 'Kelurahan Usaha' (trim & case-insensitive)
        $kelurahan = $this->resolveKelurahan($rawKelurahan, $rawKecamatan);
        $namaKelurahan = $kelurahan->nama_kelurahan;

        // 2. Pemetaan & Fallback Data Kosong:
        //    - Nama Pemilik: Ambil dari kolom 'Nama Perusahaan'. Jika kosong, fallback ke 'Nama Proyek' atau '-'.
        $namaPemilik = !$this->isEmptyPlaceholder($rawPerusahaan)
            ? $rawPerusahaan
            : (!$this->isEmptyPlaceholder($rawNamaProyek) ? $rawNamaProyek : '-');

        //    - Nama Usaha: Ambil dari kolom 'Nama Proyek'. Jika kosong, gunakan 'Nama Perusahaan'.
        //      Jika keduanya kosong, gunakan nama pemilik.
        if (!$this->isEmptyPlaceholder($rawNamaProyek)) {
            $namaUsaha = $rawNamaProyek;
        } elseif (!$this->isEmptyPlaceholder($rawPerusahaan)) {
            $namaUsaha = $rawPerusahaan;
        } else {
            $namaUsaha = $namaPemilik;
        }

        //    - Alamat Usaha: Jika kolom 'Alamat Usaha' kosong, isi otomatis dengan "Wilayah Kelurahan " . $namaKelurahan
        $alamat = !$this->isEmptyPlaceholder($rawAlamat)
            ? $rawAlamat
            : ('Wilayah Kelurahan ' . $namaKelurahan);

        // 3. Ambil & normalisasi kode_kbli (ambil 5 digit angka pertama, mis. 16221v2025 -> 16221)
        $rawKbli = trim((string) ($row['kbli'] ?? $row['no_kbli'] ?? $row['kode_kbli'] ?? $this->findKbliColumnValue($row) ?? ''));

        // Jika kode_kbli dan judul_kbli tergabung dalam satu kolom (misal "10710 - Industri...")
        if ($rawKbli !== '' && $judulKbli === '' && preg_match('/^(\d{4,5}[a-zA-Z0-9]*)\s*[-:]\s*(.+)$/u', $rawKbli, $matches)) {
            $rawKbli = trim($matches[1]);
            $judulKbli = trim($matches[2]);
        }
        if ($judulKbli !== '' && preg_match('/^[\(\[]?(\d{4,5}[a-zA-Z0-9]*)[\)\]]?\s*(?:[-:]\s*|\s+)(.+)$/u', $judulKbli, $matches)) {
            if ($rawKbli === '') {
                $rawKbli = trim($matches[1]);
            }
            $judulKbli = trim($matches[2]);
        }

        $cleanKbli = self::sanitizeKodeKbli($rawKbli, $judulKbli);
        $jenisUsaha = $judulKbli !== '' ? $judulKbli : '-';

        // 4. Logika Pencegahan Tabrakan & Duplikasi (Deduplikasi)
        $hasValidNib = !$this->isEmptyPlaceholder($rawNib);

        if ($hasValidNib) {
            // =========================================================================
            // KASUS A: Baris memiliki NIB valid
            // =========================================================================
            $nib = $rawNib;
            $existing = DataIkm::where('nib', $nib)->first();

            if ($cleanKbli === null && $existing && !empty($existing->kode_kbli)) {
                $cleanKbli = self::sanitizeKodeKbli((string) $existing->kode_kbli, $judulKbli);
            }

            $attributes = [
                'kelurahan_id' => $kelurahan->id,
                'nama_usaha'   => $namaUsaha,
                'nama_pemilik' => $namaPemilik,
                'alamat'       => $alamat,
                'kode_kbli'    => $cleanKbli,
                'jenis_usaha'  => $jenisUsaha,
            ];

            // PENTING: Jangan timpa status_verifikasi, catatan_petugas, atau verified_at
            // jika data di database sudah pernah diverifikasi sebelumnya.
            if ($existing) {
                $isAlreadyVerified = $existing->status_verifikasi !== DataIkm::STATUS_MENUNGGU
                    || $existing->verified_at !== null;

                if ($isAlreadyVerified) {
                    $attributes['status_verifikasi'] = $existing->status_verifikasi;
                    $attributes['catatan_petugas']   = $existing->catatan_petugas;
                    $attributes['verified_at']       = $existing->verified_at;
                } else {
                    $attributes['status_verifikasi'] = $existing->status_verifikasi ?: DataIkm::STATUS_MENUNGGU;
                }
            } else {
                $attributes['status_verifikasi'] = DataIkm::STATUS_MENUNGGU;
            }

            DataIkm::updateOrCreate(['nib' => $nib], $attributes);

            return null;
        }

        // =========================================================================
        // KASUS B: Baris yang NIB-nya kosong / NaN
        // =========================================================================
        // a. Cek apakah sudah ada data di tabel data_ikms dengan nama_usaha yang sama di kelurahan_id yang sama
        $normalizedNamaUsaha = mb_strtolower(trim($namaUsaha));
        $duplicateExists = DataIkm::where('kelurahan_id', $kelurahan->id)
            ->whereRaw('LOWER(TRIM(nama_usaha)) = ?', [$normalizedNamaUsaha])
            ->exists();

        // b. Jika kombinasi (nama_usaha + kelurahan_id) SUDAH ADA, lewati (skip) baris tersebut
        if ($duplicateExists) {
            return null;
        }

        // c. Jika BELUM ADA, buatkan kode unik virtual untuk kolom nib
        $kelurahanId = $kelurahan->id;
        $virtualNib = 'NON-NIB-'
            . str_pad((string) $kelurahanId, 2, '0', STR_PAD_LEFT)
            . '-'
            . strtoupper(substr(md5($namaUsaha . $namaKelurahan . $index), 0, 8));

        DataIkm::updateOrCreate(
            ['nib' => $virtualNib],
            [
                'kelurahan_id'      => $kelurahanId,
                'nama_usaha'        => $namaUsaha,
                'nama_pemilik'      => $namaPemilik,
                'alamat'            => $alamat,
                'kode_kbli'         => $cleanKbli,
                'jenis_usaha'       => $jenisUsaha,
                'status_verifikasi' => DataIkm::STATUS_MENUNGGU,
            ]
        );

        return null;
    }

    /**
     * Ukuran pembacaan per chunk agar hemat memori untuk ribuan baris.
     */
    public function chunkSize(): int
    {
        return 500;
    }

    /**
     * Ukuran batch insert untuk optimasi performa.
     */
    public function batchSize(): int
    {
        return 500;
    }

    /**
     * Bersihkan spasi berlebih pada nilai sel Excel.
     */
    protected function cleanValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    /**
     * Periksa apakah nilai string merupakan nilai kosong atau placeholder ('', '-', '0', 'NaN', 'null').
     */
    protected function isEmptyPlaceholder(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        $trimmed = strtolower(trim($value));

        return in_array($trimmed, ['', '-', '0', 'nan', 'null', 'n/a', '#n/a'], true);
    }

    /**
     * Cari relasi Kelurahan berdasarkan nama 'Kelurahan Usaha' secara case-insensitive & trimmed.
     */
    protected function resolveKelurahan(string $rawKelurahan, string $rawKecamatan = ''): Kelurahan
    {
        $cleanName = trim(preg_replace('/^(?:kel\.?|kelurahan)\s+/iu', '', trim($rawKelurahan)));
        if ($cleanName === '') {
            $cleanName = $rawKelurahan !== '' ? trim($rawKelurahan) : '-';
        }

        $kecamatan = !$this->isEmptyPlaceholder($rawKecamatan) ? $rawKecamatan : null;
        $cacheKey = mb_strtolower($cleanName);

        if (isset($this->kelurahanCache[$cacheKey])) {
            $cached = $this->kelurahanCache[$cacheKey];
            if (empty($cached->kecamatan) && !empty($kecamatan)) {
                $cached->update(['kecamatan' => $kecamatan]);
            }

            return $cached;
        }

        // 1. Cari kecocokan langsung secara case-insensitive & trimmed di tabel kelurahans
        $kelurahan = Kelurahan::whereRaw('LOWER(TRIM(nama_kelurahan)) = ?', [$cacheKey])->first();

        // 2. Jika belum ketemu, cek pemetaan variasi penulisan / typo umum Kelurahan di Kota Gorontalo
        if (!$kelurahan) {
            $aliasMap = [
                'tuladenggi'      => 'tuladengi',
                'molosipat u'     => 'molosifat u',
                'leato utaraa'    => 'leato utara',
                'leato utar'      => 'leato utara',
                'lilbuo'          => 'libuo',
                'helut'           => 'heledulaa utara',
                'heledula utara'  => 'heledulaa utara',
                'helsel'          => 'heledulaa selatan',
                'heledula selatan'=> 'heledulaa selatan',
                'pedebuolo'       => 'padebuolo',
            ];

            if (isset($aliasMap[$cacheKey])) {
                $kelurahan = Kelurahan::whereRaw('LOWER(TRIM(nama_kelurahan)) = ?', [$aliasMap[$cacheKey]])->first();
            }
        }

        // 3. Jika masih belum ditemukan di tabel kelurahans, buat otomatis agar relasi kelurahan_id selalu aman
        if (!$kelurahan) {
            $kelurahan = Kelurahan::firstOrCreate(
                ['nama_kelurahan' => $cleanName],
                ['kecamatan' => $kecamatan]
            );
        } elseif (empty($kelurahan->kecamatan) && !empty($kecamatan)) {
            $kelurahan->update(['kecamatan' => $kecamatan]);
        }

        $this->kelurahanCache[$cacheKey] = $kelurahan;

        return $kelurahan;
    }

    /**
     * Normalisasi string kode KBLI:
     * - Ambil 5 digit angka pertama (contoh: "16221v2025" -> "16221").
     * - Jika kosong, cari dari judul KBLI (termasuk "Industri Barang Bangunan Dari Kayu" -> "16221").
     */
    public static function sanitizeKodeKbli(?string $rawKbli, ?string $judulKbli = null): ?string
    {
        $rawKbli = trim((string) ($rawKbli ?? ''));
        $cleanKbli = null;

        if (preg_match('/(\d{5})/', $rawKbli, $matches)) {
            $cleanKbli = $matches[1];
        } elseif ($rawKbli !== '') {
            $cleanKbli = $rawKbli;
        }

        if ($cleanKbli === null && $judulKbli !== null && trim($judulKbli) !== '') {
            $cleanKbli = self::resolveKodeKbliFromJudul($judulKbli);
        }

        return $cleanKbli;
    }

    /**
     * Cari kolom di baris Excel yang mengandung kata 'kbli' (selain judul/uraian/nama).
     */
    private function findKbliColumnValue(array $row): mixed
    {
        foreach ($row as $key => $value) {
            $k = strtolower((string) $key);
            if (str_contains($k, 'kbli') && !str_contains($k, 'judul') && !str_contains($k, 'uraian') && !str_contains($k, 'nama')) {
                if (!is_null($value) && trim((string) $value) !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Petakan Judul KBLI standar OSS/BPS ke Kode KBLI 5 digit jika kolom kode kosong.
     */
    public static function resolveKodeKbliFromJudul(string $judul): ?string
    {
        $normalized = strtolower(preg_replace('/\s+/', ' ', trim($judul)));

        $map = [
            'industri barang bangunan dari kayu' => '16221',
            'reparasi dan perawatan sepeda motor' => '45407',
            'industri air minum isi ulang' => '11052',
            'industri air kemasan' => '11051',
            'industri air minum dan air mineral' => '11051',
            'reparasi mobil' => '45201',
            'industri pakaian jadi (konveksi) dari tekstil' => '14111',
            'industri pakaian jadi (konfeksi) dari tekstil' => '14111',
            'industri pakaian jadi rajutan' => '14301',
            'industri pompa lainnya, kompresor, kran dan klep/katup' => '28130',
            'industri bumbu masak dan penyedap masakan' => '10772',
            'industri bumbu masakan lainnya' => '10772',
            'penjahitan dan pembuatan pakaian sesuai pesanan' => '14120',
            'industri penjahitan dan pembuatan pakaian sesuai pesanan' => '14120',
            'industri penjahitan dan pembuatan (bukan konfeksi) pakaian sesuai pesanan/kustomisasi' => '14120',
            'industri produk masak lainnya' => '10779',
            'industri minuman ringan' => '11040',
            'industri minuman' => '11090',
            'industri minyak goreng kelapa' => '10422',
            'industri minyak mentah kelapa' => '10421',
            'industri produk makanan lainnya' => '10799',
            'industri produk makanan lainnya ytdl' => '10799',
            'indsutri makanan' => '10799',
            'industri dodol' => '10792',
            'industri cokelat dan kembang gula dari cokelat' => '10732',
            'industri makanan dari coklat dan kembang gula' => '10732',
            'industri penggilingan logam bukan besi' => '24203',
            'industri ekstrusi logam bukan besi' => '24204',
            'industri pengecoran logam bukan besi dan baja' => '24320',
            'industri besi dan baja dasar (iron and steel making)' => '24101',
            'indsutri besi dan dasar baja dasar (iron and steel making)' => '24101',
            'industri furnitur dari bahan lainnya ytdl' => '31009',
            'industri furnitur lainnya' => '31009',
            'industri furnitur dari kayu' => '31001',
            'industri furniture dari kayu' => '31001',
            'industri furnitur dari rotan dan atau bambu' => '31002',
            'industri furniture dari rotan dan atau bambu' => '31002',
            'industri furniture dari logam' => '31004',
            'portal web dan/atau platform digital dengan tujuan komersial' => '63122',
            'portal web dan/atau platform digital tanpa tujuan komersial' => '63121',
            'industri mesin dan peralatan kantor lainnya' => '28179',
            'kegiatan jasa penunjang pencetakan' => '18120',
            'reparasi furnitur dan perlengkapan rumah' => '95240',
            'industri kain sulaman' => '13912',
            'industri kain sulaman/bordir' => '13912',
            'industri bantal dan sejenisnya' => '13922',
            'industri pencetakan umum' => '18111',
            'industri percetakan umum' => '18111',
            'pencetakan umum' => '18111',
            'industri produk roti dan kue' => '10710',
            'industri produk bakeri' => '10710',
            'industri roti dan kue' => '10710',
            'pembuatan roti dan kue' => '10710',
            'pembuat kue' => '10710',
            'industri kue' => '10710',
            'industri kue kering' => '10710',
            'industri profuk kue kering' => '10710',
            'industri kue kering basah' => '10710',
            'industri kue kering/basah' => '10710',
            'industri kue basah/ kering' => '10710',
            'indsutri kue basah/kering' => '10710',
            'industri kue kering dan kue basah' => '10710',
            'pembuatan kue basah/ kering' => '10710',
            'pembuatan kue pia picah, cake' => '10710',
            'industri gips' => '23952',
            'industri kapur' => '23951',
            'industri barang dari semen' => '23953',
            'industri semen dan pasir' => '23953',
            'industri batu bata dari tanah liat/keramik' => '23921',
            'industri gula merah' => '10722',
            'reparasi alat-alat elektronik konsumen' => '95210',
            'reparasi dan pemeliharaan alat-alat elektronik konsumen' => '95210',
            'industri peralatan pengontrol dan pendistribusian listrik' => '27120',
            'industri kabel listrik dan elektronik lainnya' => '27320',
            'industri kapal dan perahu' => '30111',
            'industri suku cadang dan aksesori kendaraan bermotor roda empat atau lebih' => '29300',
            'industri karoseri kendaraan bermotor roda empat atau lebih dan industri trailer dan semi trailer' => '29200',
            'industri kembang gula lainnya' => '10733',
            'industri kerajinan ukiran dari kayu bukan furnitur' => '16292',
            'industri penggergajian kayu' => '16101',
            'industri barang anyaman dari rotan dan bambu' => '16291',
            'industri barang anyaman dari tanaman bukan rotan dan bambu' => '16292',
            'industri kerajinan ytdl' => '32909',
            'industri pengolahan lainnya ytdl' => '32909',
            'industri makanan dan masakan olahan' => '10750',
            'industri kerupuk, keripik, peyek dan sejenisnya' => '10794',
            'industri kerupuk, keripik, peyek, dan sejenisnya' => '10794',
            'industri tempe kedelai' => '10391',
            'industri tahu kedelai' => '10392',
            'industri makanan dari kedele dan kacang-kacangan lainnya bukan kecap, tempe dan tahu' => '10393',
            'industri kimia dasar organik yang bersumber dari hasil pertanian' => '20115',
            'reparasi komputer dan peralatan sejenisnya' => '95110',
            'reparasi dan pemeliharaan komputer dan peralatan sejenisnya' => '95110',
            'industri komputer dan/atau perakitan komputer' => '26210',
            'industri peralatan audio dan video elektronik lainnya' => '26490',
            'industri peralatan komunikasi lainnya' => '26399',
            'industri kue basah' => '10792',
            'indsutri kue basah' => '10792',
            'industri pengolahan es sejenisnya yang dapat dimakan (bukan es batu dan es balok)' => '10532',
            'industri makaroni, mie dan produk sejenisnya' => '10740',
            'reparasi mesin untuk keperluan khusus' => '33122',
            'jasa reparasi mesin untuk keperluan khusus' => '33122',
            'reparasi mesin untuk keperluan umum' => '33121',
            'jasa reparasi mesin untuk keperluan umum' => '33121',
            'industri jasa reparasi mesin untuk keperluan umum' => '33121',
            'reparasi alat ukur, alat uji dan peralatan navigasi dan pengontrol' => '33131',
            'industri logam dasar mulia' => '24201',
            'industri pembuatan logam dasar mulia' => '24201',
            'industri barang perhiasan dari logam mulia untuk keperluan pribadi' => '32112',
            'industri pembuatan logam dasar bukan besi' => '24202',
            'industri pengolahan kopi' => '10761',
            'industri pengolahan dan pengawetan ikan dan biota air (bukan udang) dalam kaleng' => '10213',
            'pengolahan dan pengawetan ikan dengan pengalengan' => '10213',
            'pengolahan dan pengawetan ikan dengan metode lainnya' => '10219',
            'industri pengolahan dan pengawetan lainnya untuk ikan' => '10219',
            'industri pengolahan ikan' => '10219',
            'industri pengasapan ikan' => '10214',
            'industri pembekuan ikan' => '10212',
            'pengolahan dan pengawetan ikan dengan fermentasi' => '10215',
            'pengolahan dan pengawetan ikan dengan pelumatan' => '10216',
            'pengolahan dan pengawetan biota air lainnya dengan metode lainnya' => '10299',
            'industri minuman lainnya' => '11090',
            'produksi es' => '35302',
            'industri pengasinan buah-buahan dan sayuran' => '10311',
            'industri pengolahan dan pengawetan buah-buahan dan sayuran dalam kaleng' => '10320',
            'industri makanan sereal' => '10616',
            'industri tepung beras dan tepung jagung' => '10612',
            'industri penggilingan dan pembersihan padi-padian dan biji-bijian' => '10631',
            'indsutri penggilingan padi dan penyosohan beras' => '10631',
            'industri gilingan padi' => '10631',
            'gilingan padi' => '10631',
            'industri mesin dan perkakas mesin untuk pengelasan yang menggunakan arus listrik' => '28224',
            'industri mesin dan perkakas mesin untuk pengerjaan logam' => '28221',
            'industri perkakas tangan yang digerakkan tenaga' => '28180',
            'industri mesin pendingin' => '28193',
            'industri mesin pengolahan makanan, minuman dan tembakau' => '28250',
            'industri mesin keperluan khusus lainnya' => '28299',
            'industri mesin pembangkit listrik' => '27111',
            'industri mesin pertanian dan kehutanan' => '28210',
            'industri-industri oven, perapian dan tungku pembakar sejenis yang tidak menggunakan arus listrik' => '28151',
            'industri-industri oven, perapian dan tungku pembakar sejenis yg tdk menggunakan arus listrik' => '28151',
            'industri peralatan penerangan lainnya' => '27409',
            'industri mesin untuk keperluan umum lainnya ytdl' => '28199',
            'industri pengolahan herbal (herb infusion)' => '10762',
            'industri simplisia (bahan obat tradisional)' => '21021',
            'industri minyak atsiri' => '20294',
            'industri produk masak dari kelapa' => '10773',
            'industri minyak goreng kelapa sawit' => '10437',
            'industri minyak mentah inti kelapa sawit (crude palm kernel oil)' => '10432',
            'industri mortar atau beton siap pakai' => '23957',
            'industri pakaian jadi (konfeksi) dari kulit dan tiruan kulit' => '14112',
            'industri pakaian jadi (konveksi) dari kulit' => '14112',
            'industri pakaian jadi sulaman/bordir' => '14132',
            'industri pencetakan kain' => '13134',
            'industri rajutan kaos kaki dan sejenisnya' => '14303',
            'industri pelumatan buah-buahan dan sayuran' => '10312',
            'industri pencetakan 3d printing' => '18113',
            'industri pencetakan khusus' => '18112',
            'industri pengeringan buah-buahan dan sayuran' => '10313',
            'industri pengolahan dan pengawetan lainnya buah-buahan dan sayuran bukan kacang-kacangan' => '10319',
            'industri pengolahan dan pengawetan lainnya untuk biota air lainnya' => '10299',
            'industri pengolahan dan pengawetan produk daging dan daging unggas' => '10130',
            'pengolahan dan pengawetan daging dan produk daging' => '10130',
            'industri pengolahan es krim' => '10531',
            'industri pengolahan susu segar dan krim' => '10510',
            'industri pengolahan produk dari susu lainnya' => '10590',
            'industri pengolahan sari buah dan sayuran' => '10330',
            'industri peragian/fermentasi ikan' => '10215',
            'reparasi peralatan komunikasi' => '95120',
            'reparasi dan pemeliharaan peralatan komunikasi' => '95120',
            'industri peralatan listrik lainnya' => '27900',
            'industri produk logam struktural bukan aluminium untuk konstruksi ringan' => '25119',
            'industri barang dari logam siap pasang untuk konstruksi lainnya' => '25119',
            'industri barang dari logam siap pasang' => '25119',
            'industri alat potong dan perkakas tangan yang digunakan dalam rumah tangga' => '25931',
            'indsutri alat potong dan perkakas tangan yang digunakan dalam rumah tangga' => '25931',
            'industri keperluan rumah tangga dari logam bukan peralatan dapur dan peralatan meja' => '25992',
            'industri barang dari logam untuk peralatan rumah tangga' => '25992',
            'industri produk obat tradisional untuk manusia' => '21022',
            'industri bahan kosmetik dan kosmetik, termasuk pasta gigi' => '20232',
            'industri bahan kosmetik dan kosmetik termasuk pasta gigi' => '20232',
            'industri pupuk alam/non sintetis hara makro primer' => '20121',
            'industri ransum pakan hewan' => '10801',
            'industri sabun dan bahan pembersih keperluan rumah tangga' => '20231',
            'industri sepeda motor roda dua dan tiga' => '30911',
            'industri tali' => '13941',
            'industri tepung campuran dan adonan tepung' => '10615',
            'jasa industri untuk berbagai pengerjaan khusus logam dan barang dari logam' => '25920',
            'jasa kalibrasi/metrologi' => '71203',
            'jasa pengujian laboratorium' => '71202',
            'pemulihan material barang logam' => '38301',
            'penelitian dan pengembangan ilmu pengetahuan alam dan teknologi rekayasa lainnya' => '72102',
            'penerbitan piranti lunak (software)' => '58200',
            'penerbitan surat kabar, jurnal dan buletin atau majalah' => '58130',
            'pengolahan dan pengawetan ikan menjadi produk olahan' => '10216',
            'perdagangan eceran bahan kimia' => '47736',
            'reparasi peralatan rumah tangga dan peralatan rumah dan kebun' => '95220',
            'reparasi dan pemeliharaan peralatan rumah tangga dan peralatan rumah dan kebun' => '95220',
            'reparasi barang rumah tangga dan pribadi lainnya' => '95299',
            'reparasi dan pemeliharaan kapal, perahu, dan bangunan terapung' => '33151',
            'reparasi kapal, perahu dan bangunan terapung' => '33151',
            'reparasi dan pemeliharaan produk logam pabrikasi lainnya' => '33119',
            'reparasi produk logam pabrikasi lainnya' => '33119',
            'reparasi motor listrik, generator dan transformator' => '33141',
            'reparasi peralatan lainnya' => '33190',
            'reparasi peralatan listrik lainnya' => '33149',
            'reproduksi media rekaman suara dan piranti lunak' => '18201',
            'reproduksi media rekaman film dan video' => '18202',
            'reproduksi media rekaman film dan vidio' => '18202',
        ];

        return $map[$normalized] ?? null;
    }
}
