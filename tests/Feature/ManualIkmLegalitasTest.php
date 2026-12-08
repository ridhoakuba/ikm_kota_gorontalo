<?php

namespace Tests\Feature;

use App\Models\DataIkm;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualIkmLegalitasTest extends TestCase
{
    use RefreshDatabase;

    private function industri(): User
    {
        return User::create([
            'name'     => 'Admin Industri',
            'email'    => 'industri@test.id',
            'password' => bcrypt('password'),
            'role'     => 'industri',
        ]);
    }

    private function kelurahan(string $nama = 'Limba B', string $kec = 'Kota Selatan'): Kelurahan
    {
        return Kelurahan::create(['nama_kelurahan' => $nama, 'kecamatan' => $kec]);
    }

    private function ikm(Kelurahan $kel, array $attrs = []): DataIkm
    {
        static $n = 0;
        $n++;

        return DataIkm::create($attrs + [
            'nib'               => 'NIB' . $n,
            'kelurahan_id'      => $kel->id,
            'nama_usaha'        => 'Usaha ' . $n,
            'nama_pemilik'      => 'Pemilik ' . $n,
            'alamat'            => 'Jl. Test ' . $n,
            'jenis_usaha'       => 'Industri Roti',
            'status_verifikasi' => 'menunggu',
        ]);
    }

    public function test_store_manual_creates_ikm_with_default_status(): void
    {
        $kel = $this->kelurahan();

        $this->actingAs($this->industri())
            ->post(route('industri.store-manual'), [
                'nib'          => '1234567890123',
                'nama_usaha'   => 'Roti Bunda',
                'nama_pemilik' => 'Siti',
                'alamat'       => 'Jl. Merdeka No. 1',
                'kecamatan'    => 'Kota Selatan',
                'kelurahan_id' => $kel->id,
                'kode_kbli'    => '10710',
                'jenis_usaha'  => 'Industri Roti dan Kue',
            ])
            ->assertRedirect(route('industri.data-ikm'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('data_ikms', [
            'nib'               => '1234567890123',
            'kode_kbli'         => '10710',
            'jenis_usaha'       => 'Industri Roti dan Kue',
            'status_verifikasi' => 'menunggu',
            'updated_by_role'   => 'industri',
            'kelurahan_id'      => $kel->id,
        ]);
    }

    public function test_store_manual_rejects_duplicate_nib_and_non_industri(): void
    {
        $kel = $this->kelurahan();
        $this->ikm($kel, ['nib' => 'DUP-1']);

        $payload = [
            'nib' => 'DUP-1', 'nama_usaha' => 'X', 'nama_pemilik' => 'Y',
            'alamat' => 'Z', 'kelurahan_id' => $kel->id, 'jenis_usaha' => 'K',
        ];

        $this->actingAs($this->industri())
            ->from(route('industri.data-ikm'))
            ->post(route('industri.store-manual'), $payload)
            ->assertSessionHasErrors('nib');
        $this->assertSame(1, DataIkm::where('nib', 'DUP-1')->count());

        $kelUser = User::create([
            'name' => 'Petugas', 'email' => 'kel@test.id', 'password' => bcrypt('password'),
            'role' => 'kelurahan', 'kelurahan_id' => $kel->id,
        ]);
        $this->actingAs($kelUser)
            ->post(route('industri.store-manual'), ['nib' => 'NEW'] + $payload)
            ->assertForbidden();
    }

    public function test_store_manual_rejects_kelurahan_outside_kecamatan(): void
    {
        $kel = $this->kelurahan('Limba B', 'Kota Selatan');

        $this->actingAs($this->industri())
            ->post(route('industri.store-manual'), [
                'nib' => 'N1', 'nama_usaha' => 'X', 'nama_pemilik' => 'Y', 'alamat' => 'Z',
                'kecamatan' => 'Kota Utara', 'kelurahan_id' => $kel->id, 'jenis_usaha' => 'K',
            ])
            ->assertSessionHasErrors('kelurahan_id');
        $this->assertDatabaseMissing('data_ikms', ['nib' => 'N1']);
    }

    public function test_filter_legalitas_and_badges(): void
    {
        $kel = $this->kelurahan();
        $this->ikm($kel, ['nama_usaha' => 'Warung Alfa', 'sertifikat_halal' => 'H-001']);
        $this->ikm($kel, ['nama_usaha' => 'Warung Beta', 'izin_bpom' => 'MD-001']);
        $this->ikm($kel, ['nama_usaha' => 'Warung Gamma', 'sertifikat_halal' => '']);

        $admin = $this->industri();

        $cases = [
            'sudah_halal' => ['Warung Alfa', ['Warung Beta', 'Warung Gamma']],
            'belum_halal' => ['Warung Beta', ['Warung Alfa']],
            'sudah_bpom'  => ['Warung Beta', ['Warung Alfa', 'Warung Gamma']],
            'belum_bpom'  => ['Warung Alfa', ['Warung Beta']],
        ];

        foreach ($cases as $filter => [$dilihat, $takDilihat]) {
            $res = $this->actingAs($admin)->get(route('industri.data-ikm', ['legalitas' => $filter]));
            $res->assertOk()->assertSee($dilihat);
            foreach ($takDilihat as $nama) {
                $res->assertDontSee($nama);
            }
        }

        $this->actingAs($admin)->get(route('industri.data-ikm'))
            ->assertOk()
            ->assertSee('Tambah IKM Manual')
            ->assertDontSee('Detail / Edit Verifikasi')
            ->assertSee('Detail IKM', false)
            ->assertSee('Verifikasi IKM')
            ->assertDontSee('Semua Legalitas')
            ->assertDontSee('✓ Halal', false)
            ->assertDontSee('✕ BPOM', false);
    }

    public function test_industri_can_update_legalitas_directly_without_required_instruments(): void
    {
        $kel  = $this->kelurahan();
        $ikm  = $this->ikm($kel);
        $user = $this->industri();

        $this->actingAs($user)
            ->patch(route('ikm.updateStatus', $ikm), [
                'status_verifikasi' => 'ditemukan',
                'sertifikat_halal'  => 'ID123',
                'izin_bpom'         => 'MD456',
                'pirt'              => '',
                'catatan_petugas'   => 'Dicek via dokumen',
            ])
            ->assertSessionHas('success');

        $ikm->refresh();
        $this->assertSame('ditemukan', $ikm->status_verifikasi);
        $this->assertSame('ID123', $ikm->sertifikat_halal);
        $this->assertSame('MD456', $ikm->izin_bpom);
        $this->assertNull($ikm->pirt);
        $this->assertSame('industri', $ikm->updated_by_role);
        $this->assertSame($user->id, $ikm->last_verified_by);
        $this->assertSame($user->id, $ikm->verified_by);
        $this->assertNull($ikm->data_verifikasi);
    }

    public function test_kelurahan_cannot_change_legalitas_and_is_audited_as_kelurahan(): void
    {
        $kel = $this->kelurahan();
        $ikm = $this->ikm($kel, ['sertifikat_halal' => 'KEEP']);
        $kelUser = User::create([
            'name' => 'Petugas', 'email' => 'kel@test.id', 'password' => bcrypt('password'),
            'role' => 'kelurahan', 'kelurahan_id' => $kel->id,
        ]);

        // Instrumen wajib default akan di-seed; kirim jawaban lengkap
        \App\Models\FormVerifikasi::seedDefaults();
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->actingAs($kelUser)
            ->patch(route('ikm.updateStatus', $ikm), [
                'status_verifikasi' => 'ditemukan',
                'sertifikat_halal'  => 'HACK',
                'izin_bpom'         => 'HACK',
                'jawaban' => [
                    'foto_tempat_usaha'  => \Illuminate\Http\UploadedFile::fake()->image('a.jpg'),
                    'koordinat_lokasi'   => '0.5, 123.0',
                    'status_operasional' => 'Aktif Berproduksi',
                ],
            ])
            ->assertSessionHas('success');

        $ikm->refresh();
        $this->assertSame('KEEP', $ikm->sertifikat_halal);
        $this->assertNull($ikm->izin_bpom);
        $this->assertSame('kelurahan', $ikm->updated_by_role);
        $this->assertSame($kelUser->id, $ikm->last_verified_by);
    }

    public function test_kbli_filter_and_import_parsing(): void
    {
        $kel = $this->kelurahan();
        $importer = new \App\Imports\IkmImport();

        // 1. Kolom 'kbli' (integer/string sesuai header Excel PTSP) & 'judul_kbli'
        $importer->model([
            'nib'              => 'NIB-KBLI-1',
            'nama_proyek'      => 'Usaha Roti',
            'nama_perusahaan'  => 'Budi',
            'alamat_usaha'     => 'Jl. A',
            'kelurahan_usaha'  => $kel->nama_kelurahan,
            'kbli'             => 10710,
            'judul_kbli'       => 'Industri Produk Roti dan Kue',
        ]);

        // 2. Tergabung di kolom judul_kbli
        $importer->model([
            'nib'              => 'NIB-KBLI-2',
            'nama_proyek'      => 'Usaha Konveksi',
            'nama_perusahaan'  => 'Ani',
            'alamat_usaha'     => 'Jl. B',
            'kelurahan_usaha'  => $kel->nama_kelurahan,
            'judul_kbli'       => '14111 - Industri Pakaian Jadi (Konveksi) Dari Tekstil',
        ]);

        // 3. KBLI dengan sufiks versi (16221v2025 -> 16221)
        $importer->model([
            'nib'              => 'NIB-KBLI-3',
            'nama_proyek'      => 'Kusen Jaya',
            'nama_perusahaan'  => 'Dedi',
            'alamat_usaha'     => 'Jl. C',
            'kelurahan_usaha'  => $kel->nama_kelurahan,
            'kbli'             => '16221v2025',
            'judul_kbli'       => 'Industri Barang Bangunan Dari Kayu',
        ]);

        // 4. KBLI kosong tetapi judul_kbli "Industri Barang Bangunan Dari Kayu" -> otomatis 16221
        $importer->model([
            'nib'              => 'NIB-KBLI-4',
            'nama_proyek'      => 'Pintu Kayu Mandiri',
            'nama_perusahaan'  => 'Eko',
            'alamat_usaha'     => 'Jl. D',
            'kelurahan_usaha'  => $kel->nama_kelurahan,
            'judul_kbli'       => 'Industri Barang Bangunan Dari Kayu',
        ]);

        // 5. Variasi judul dengan kode KBLI yang sama (10710) untuk menguji deduplikasi dropdown
        $importer->model([
            'nib'              => 'NIB-KBLI-5',
            'nama_proyek'      => 'Bakeri Lezat',
            'nama_perusahaan'  => 'Rina',
            'alamat_usaha'     => 'Jl. E',
            'kelurahan_usaha'  => $kel->nama_kelurahan,
            'kbli'             => '10710',
            'judul_kbli'       => 'Industri Produk Bakeri',
        ]);

        $this->assertDatabaseHas('data_ikms', [
            'nib'         => 'NIB-KBLI-1',
            'kode_kbli'   => '10710',
            'jenis_usaha' => 'Industri Produk Roti dan Kue',
        ]);
        $this->assertDatabaseHas('data_ikms', [
            'nib'         => 'NIB-KBLI-2',
            'kode_kbli'   => '14111',
            'jenis_usaha' => 'Industri Pakaian Jadi (Konveksi) Dari Tekstil',
        ]);
        $this->assertDatabaseHas('data_ikms', [
            'nib'         => 'NIB-KBLI-3',
            'kode_kbli'   => '16221',
            'jenis_usaha' => 'Industri Barang Bangunan Dari Kayu',
        ]);
        $this->assertDatabaseHas('data_ikms', [
            'nib'         => 'NIB-KBLI-4',
            'kode_kbli'   => '16221',
            'jenis_usaha' => 'Industri Barang Bangunan Dari Kayu',
        ]);

        $admin = $this->industri();

        // Filter menggunakan kode_kbli 10710 menampilkan semua variasi judul 10710 tanpa duplikasi opsi dropdown
        $res = $this->actingAs($admin)->get(route('industri.data-ikm', ['kbli' => '10710']));
        $res->assertOk()
            ->assertSee('Usaha Roti')
            ->assertSee('Bakeri Lezat')
            ->assertDontSee('Usaha Konveksi');

        // Pastikan kode 10710 hanya muncul 1 kali pada daftarKbli view data
        $daftarKbli = $res->viewData('daftarKbli');
        $this->assertSame(1, $daftarKbli->where('kode_kbli', '10710')->count());
        $this->assertSame(1, $daftarKbli->where('kode_kbli', '16221')->count());

        // Filter menggunakan judul_kbli (jenis_usaha)
        $this->actingAs($admin)
            ->get(route('industri.data-ikm', ['kbli' => 'Industri Pakaian Jadi (Konveksi) Dari Tekstil']))
            ->assertOk()
            ->assertSee('Usaha Konveksi')
            ->assertDontSee('Usaha Roti');
    }

    public function test_notif_bell_groups_verifications_per_kelurahan_and_date(): void
    {
        $admin = $this->industri();
        $kelA  = $this->kelurahan('Botu', 'Kota Timur');
        $kelB  = $this->kelurahan('Limba U', 'Kota Selatan');

        // Kelurahan Botu: 3 verifikasi hari ini (2 ditemukan, 1 tidak)
        foreach (['ditemukan', 'ditemukan', 'tidak_ditemukan'] as $st) {
            $this->ikm($kelA, ['status_verifikasi' => $st, 'verified_at' => now()]);
        }
        // Kelurahan Limba U: 1 verifikasi 3 hari lalu
        $this->ikm($kelB, ['status_verifikasi' => 'ditemukan', 'verified_at' => now()->subDays(3)]);
        // Menunggu & belum diverifikasi tidak boleh masuk notifikasi
        $this->ikm($kelB, ['status_verifikasi' => 'menunggu']);

        $res = $this->actingAs($admin)->get(route('industri.beranda'));
        $res->assertOk()
            ->assertSee('btn-notif-bell', false)
            ->assertSee('Kelurahan Botu')
            ->assertSee('3 verifikasi IKM')
            ->assertSee('2 ditemukan, 1 tidak ditemukan')
            ->assertSee('Kelurahan Limba U')
            ->assertSee('kelurahan_id=' . $kelA->id, false);
    }

    public function test_notif_bell_empty_state(): void
    {
        $this->actingAs($this->industri())
            ->get(route('industri.beranda'))
            ->assertOk()
            ->assertSee('Belum ada aktivitas verifikasi dari kelurahan');
    }

    public function test_notif_bell_unread_badge_and_mark_read_resets_count(): void
    {
        $admin = $this->industri();
        $kelA  = $this->kelurahan('Botu', 'Kota Timur');
        $kelB  = $this->kelurahan('Limba U', 'Kota Selatan');

        // Verifikasi historis (bukan hari ini): 5 hari lalu dan 10 hari lalu
        $this->ikm($kelA, ['status_verifikasi' => 'ditemukan', 'verified_at' => now()->subDays(5)]);
        $this->ikm($kelB, ['status_verifikasi' => 'tidak_ditemukan', 'verified_at' => now()->subDays(10)]);

        // 1. Sebelum ditandai dibaca: keduanya dihitung sebagai belum dibaca (2 belum dibaca),
        //    badge merah dan tombol "Tandai Telah Dibaca" muncul
        $resBefore = $this->actingAs($admin)->get(route('industri.beranda'));
        $resBefore->assertOk()
            ->assertSee('2 belum dibaca')
            ->assertSee('Tandai Telah Dibaca')
            ->assertSee(route('notif.mark-read'), false);

        // 2. Submit POST Tandai Telah Dibaca
        $markRes = $this->actingAs($admin)
            ->from(route('industri.beranda'))
            ->post(route('notif.mark-read'));
        $markRes->assertRedirect(route('industri.beranda'));

        // Pastikan timestamp tersimpan sebagai string standar di Cache
        $cachedVal = \Illuminate\Support\Facades\Cache::get("notif_read_at_user_{$admin->id}");
        $this->assertIsString($cachedVal);

        // 3. Setelah ditandai dibaca: badge belum dibaca & tombol hilang, diganti "Semua dibaca"
        $resAfter = $this->actingAs($admin)->get(route('industri.beranda'));
        $resAfter->assertOk()
            ->assertDontSee('Tandai Telah Dibaca')
            ->assertDontSee('belum dibaca')
            ->assertSee('Semua dibaca');

        // 4. Jika ada verifikasi baru setelah waktu baca, unread count naik kembali menjadi 1
        $this->ikm($kelA, ['status_verifikasi' => 'ditemukan', 'verified_at' => now()->addSeconds(5)]);

        $resNew = $this->actingAs($admin)->get(route('industri.beranda'));
        $resNew->assertOk()
            ->assertSee('1 belum dibaca')
            ->assertSee('Tandai Telah Dibaca');
    }

    public function test_cetak_surat_tidak_ditemukan_returns_pdf_download(): void
    {
        $kel = $this->kelurahan();
        $this->ikm($kel, [
            'nib'               => 'NON-NIB-01-ABCDEF12',
            'nama_usaha'        => 'Usaha Tutup',
            'status_verifikasi' => 'tidak_ditemukan',
            'verified_at'       => now(),
        ]);

        $admin = $this->industri();

        $this->actingAs($admin)->get(route('industri.laporan'))
            ->assertOk()
            ->assertSee(route('industri.laporan.cetak-surat'), false)
            ->assertDontSee('window.print()', false);

        $res = $this->actingAs($admin)->get(route('industri.laporan.cetak-surat'));
        $res->assertOk();
        $this->assertStringContainsString(
            'Surat_Keterangan_IKM_Tidak_Ditemukan_' . date('Y-m-d') . '.pdf',
            (string) $res->headers->get('content-disposition')
        );
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_ekspor_laporan_returns_xlsx_download(): void
    {
        $kel = $this->kelurahan();
        $this->ikm($kel, [
            'nama_usaha'        => 'Usaha Tutup',
            'kode_kbli'         => '10710',
            'status_verifikasi' => 'tidak_ditemukan',
            'verified_at'       => now(),
        ]);

        $admin = $this->industri();
        $res = $this->actingAs($admin)->get(route('industri.ekspor', ['status_verifikasi' => 'tidak_ditemukan']));

        $res->assertOk();
        $this->assertStringContainsString(
            'Laporan_IKM_Bermasalah_' . date('Y-m-d') . '.xlsx',
            (string) $res->headers->get('content-disposition')
        );
    }

    public function test_import_mixed_excel_with_and_without_nib_and_deduplication(): void
    {
        $kelDonggala = $this->kelurahan('Donggala', 'Hulonthalangi');
        $verifiedTime = now()->subDay()->startOfSecond();

        // Buat 1 data existing ber-NIB yang sudah diverifikasi sebelumnya
        $existingVerified = DataIkm::create([
            'nib'               => '0108250152629',
            'kelurahan_id'      => $kelDonggala->id,
            'nama_usaha'        => 'Nama Lama',
            'nama_pemilik'      => 'Pemilik Lama',
            'alamat'            => 'Alamat Lama',
            'kode_kbli'         => '11051',
            'jenis_usaha'       => 'Industri Air Kemasan',
            'status_verifikasi' => 'ditemukan',
            'catatan_petugas'   => 'Sudah dicek petugas kelurahan',
            'verified_at'       => $verifiedTime,
        ]);

        $importer = new \App\Imports\DataIkmImport();
        $this->assertInstanceOf(\Maatwebsite\Excel\Concerns\WithChunkReading::class, $importer);
        $this->assertInstanceOf(\Maatwebsite\Excel\Concerns\WithBatchInserts::class, $importer);

        // KASUS A: Baris dengan NIB valid yang sudah pernah diverifikasi -> update data usaha tanpa menimpa verifikasi
        $importer->model([
            'nib'              => '0108250152629',
            'nama_proyek'      => 'Industri Air Kemasan Baru',
            'nama_perusahaan'  => 'MEGA BAN PRATAMA',
            'alamat_usaha'     => '', // kosong -> fallback ke Wilayah Kelurahan Donggala
            'kecamatan_usaha'  => 'Hulonthalangi',
            'kelurahan_usaha'  => '  DONGGALA  ', // case-insensitive + trim matching
            'judul_kbli'       => 'Industri Air Kemasan',
        ]);

        $existingVerified->refresh();
        $this->assertSame('Industri Air Kemasan Baru', $existingVerified->nama_usaha);
        $this->assertSame('MEGA BAN PRATAMA', $existingVerified->nama_pemilik);
        $this->assertSame('Wilayah Kelurahan Donggala', $existingVerified->alamat);
        $this->assertSame('ditemukan', $existingVerified->status_verifikasi);
        $this->assertSame('Sudah dicek petugas kelurahan', $existingVerified->catatan_petugas);
        $this->assertEquals($verifiedTime, $existingVerified->verified_at);

        // KASUS B (1): Baris tanpa NIB (kosong / NaN) dan tanpa Nama Proyek & Alamat Usaha
        $importer->model([
            'nib'              => 'NaN',
            'nama_proyek'      => '',
            'nama_perusahaan'  => 'Sumarni Anahan',
            'alamat_usaha'     => '',
            'kecamatan_usaha'  => 'Hulonthalagi',
            'kelurahan_usaha'  => 'DONGGALA',
            'judul_kbli'       => 'Industri Produk Roti dan Kue',
        ]);

        $nonNibRecord = DataIkm::where('nama_usaha', 'Sumarni Anahan')
            ->where('kelurahan_id', $kelDonggala->id)
            ->first();

        $this->assertNotNull($nonNibRecord);
        $expectedPrefix = 'NON-NIB-' . str_pad((string) $kelDonggala->id, 2, '0', STR_PAD_LEFT) . '-';
        $this->assertStringStartsWith($expectedPrefix, (string) $nonNibRecord->nib);
        $this->assertSame('Sumarni Anahan', $nonNibRecord->nama_pemilik);
        $this->assertSame('Wilayah Kelurahan Donggala', $nonNibRecord->alamat);
        $this->assertSame('10710', $nonNibRecord->kode_kbli);
        $this->assertSame('menunggu', $nonNibRecord->status_verifikasi);

        // KASUS B (2): Baris duplikat tanpa NIB dengan nama_usaha & kelurahan_id yang sama -> harus di-skip
        $importer->model([
            'nib'              => '',
            'nama_proyek'      => '-',
            'nama_perusahaan'  => '  sumarni anahan  ',
            'alamat_usaha'     => 'Jl. Baru',
            'kecamatan_usaha'  => 'Hulonthalagi',
            'kelurahan_usaha'  => 'donggala',
            'judul_kbli'       => 'Industri Produk Roti dan Kue',
        ]);

        $this->assertSame(
            1,
            DataIkm::where('kelurahan_id', $kelDonggala->id)
                ->whereRaw('LOWER(TRIM(nama_usaha)) = ?', ['sumarni anahan'])
                ->count()
        );
    }

    public function test_kelurahan_can_save_tidak_ditemukan_without_required_dynamic_instruments(): void
    {
        $kel = $this->kelurahan('Ipilo', 'Kota Timur');
        $ikm = $this->ikm($kel, ['nib' => 'NON-NIB-02-75C1F2AE']);
        $kelUser = User::create([
            'name'         => 'Petugas Ipilo',
            'email'        => 'ipilo@test.id',
            'password'     => bcrypt('password'),
            'role'         => 'kelurahan',
            'kelurahan_id' => $kel->id,
        ]);

        \App\Models\FormVerifikasi::seedDefaults();

        // 1. Jika status 'ditemukan' tanpa mengisi instrumen wajib -> ditolak dengan session error
        $this->actingAs($kelUser)
            ->patch(route('ikm.updateStatus', $ikm), [
                'status_verifikasi' => 'ditemukan',
                'catatan_petugas'   => 'Coba tanpa instrumen',
            ])
            ->assertSessionHas('error');

        $ikm->refresh();
        $this->assertSame('menunggu', $ikm->status_verifikasi);

        // 2. Jika status 'tidak_ditemukan' tanpa mengisi instrumen wajib -> BERHASIL disimpan (bypass required instrumen)
        $this->actingAs($kelUser)
            ->patch(route('ikm.updateStatus', $ikm), [
                'status_verifikasi' => 'tidak_ditemukan',
                'catatan_petugas'   => 'Usaha tutup permanen dan pindah alamat',
            ])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $ikm->refresh();
        $this->assertSame('tidak_ditemukan', $ikm->status_verifikasi);
        $this->assertSame('Usaha tutup permanen dan pindah alamat', $ikm->catatan_petugas);
        $this->assertNotNull($ikm->verified_at);
        $this->assertSame($kelUser->id, $ikm->verified_by);
    }

    public function test_verification_syncs_new_nib_to_main_database_column_and_hides_non_nib_code(): void
    {
        $kel = $this->kelurahan('Bugis', 'Dumbo Raya');
        $ikm = $this->ikm($kel, [
            'nib'               => 'NON-NIB-11-75C1F2AE',
            'nama_usaha'        => 'Kue Tradisional Bugis',
            'status_verifikasi' => 'tidak_ditemukan',
            'verified_at'       => now(),
        ]);

        // 1. Pastikan accessor hasRealNib() & nib_display menyembunyikan kode NON-NIB-...
        $this->assertFalse($ikm->hasRealNib());
        $this->assertSame('Tidak ada NIB', $ikm->nib_display);

        // 2. Pastikan LaporanIkmExport juga menampilkan 'Tidak ada NIB' (bukan NON-NIB-...)
        $exporter = new \App\Exports\LaporanIkmExport();
        $mappedRow = $exporter->map($ikm);
        $this->assertSame('Tidak ada NIB', $mappedRow[1]);

        // 3. Pastikan tampilan tabel Admin Industri menampilkan badge 'Tidak ada NIB'
        $admin = $this->industri();
        $this->actingAs($admin)
            ->get(route('industri.data-ikm'))
            ->assertOk()
            ->assertSee('Tidak ada NIB');

        // 4. Saat petugas kelurahan memverifikasi sebagai 'ditemukan' dan menginput NIB baru,
        //    kolom utama data_ikms.nib langsung ter-update
        $kelUser = User::create([
            'name'         => 'Petugas Bugis',
            'email'        => 'bugis@test.id',
            'password'     => bcrypt('password'),
            'role'         => 'kelurahan',
            'kelurahan_id' => $kel->id,
        ]);

        \App\Models\FormVerifikasi::seedDefaults();
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->actingAs($kelUser)
            ->patch(route('ikm.updateStatus', $ikm), [
                'status_verifikasi' => 'ditemukan',
                'nib'               => '9120304050607',
                'catatan_petugas'   => 'Pelaku usaha menunjukkan NIB OSS',
                'jawaban' => [
                    'foto_tempat_usaha'  => \Illuminate\Http\UploadedFile::fake()->image('lokasi.jpg'),
                    'koordinat_lokasi'   => '0.541234, 123.061234',
                    'status_operasional' => 'Aktif Berproduksi',
                ],
            ])
            ->assertSessionHas('success');

        $ikm->refresh();
        $this->assertTrue($ikm->hasRealNib());
        $this->assertSame('9120304050607', $ikm->nib);
        $this->assertSame('9120304050607', $ikm->nib_display);
        $this->assertSame('ditemukan', $ikm->status_verifikasi);

        // 5. Di tabel Master Data IKM sekarang langsung tampil NIB baru
        $this->actingAs($admin)
            ->get(route('industri.data-ikm'))
            ->assertOk()
            ->assertSee('9120304050607');
    }

    public function test_reset_password_akun_kelurahan_and_login_with_default_password(): void
    {
        $admin = $this->industri();
        $kel   = $this->kelurahan('Biawu', 'Kota Selatan');

        $kelUser = User::create([
            'name'         => 'Admin Kelurahan Biawu',
            'email'        => 'biawu@gorontalokota.go.id',
            'password'     => 'password_rahasia_baru_99',
            'role'         => 'kelurahan',
            'kelurahan_id' => $kel->id,
        ]);

        // 1. Halaman manajemen akun kelurahan merender form reset tanpa syntax quote rusak
        $this->actingAs($admin)
            ->get(route('industri.akun-kelurahan'))
            ->assertOk()
            ->assertSee(route('industri.reset-password', $kelUser), false)
            ->assertSee('data-name="Admin Kelurahan Biawu"', false)
            ->assertDontSee('\"password\"', false);

        // 2. Admin Industri tidak boleh mereset akun Admin Industri sendiri (403)
        $this->actingAs($admin)
            ->post(route('industri.reset-password', $admin))
            ->assertForbidden();

        // 3. Admin Industri mereset password akun kelurahan
        $this->actingAs($admin)
            ->from(route('industri.akun-kelurahan'))
            ->post(route('industri.reset-password', $kelUser))
            ->assertRedirect(route('industri.akun-kelurahan'))
            ->assertSessionHas('success', 'Password akun Admin Kelurahan Biawu berhasil direset ke password awal ("password").');

        // Pastikan hash tersimpan benar (tidak double-hash)
        $kelUser->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $kelUser->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('password_rahasia_baru_99', $kelUser->password));

        // 4. Logout admin, lalu uji login akun kelurahan menggunakan password default "password"
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email'    => 'biawu@gorontalokota.go.id',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($kelUser);
    }
}


