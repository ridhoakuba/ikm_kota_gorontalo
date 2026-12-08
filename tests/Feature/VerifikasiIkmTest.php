<?php

namespace Tests\Feature;

use App\Exports\LaporanIkmExport;
use App\Models\DataIkm;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiIkmTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'adm@test.id'], [
            'name' => 'Admin Industri',
            'password' => 'password', 'role' => 'industri',
        ]);
    }

    private function ikm(Kelurahan $kel, string $nama, string $status, array $extra = []): DataIkm
    {
        static $n = 0;
        $n++;

        return DataIkm::create($extra + [
            'nib' => 'NIB-V' . $n, 'kelurahan_id' => $kel->id,
            'nama_usaha' => $nama, 'nama_pemilik' => 'Pemilik ' . $n,
            'alamat' => 'Jl. ' . $n, 'jenis_usaha' => 'Industri Roti',
            'status_verifikasi' => $status,
            'verified_at' => $status === 'menunggu' ? null : now(),
        ]);
    }

    public function test_menu_verifikasi_ikm_lists_only_ditemukan_with_sidebar_badge(): void
    {
        $kel = Kelurahan::create(['nama_kelurahan' => 'Botu', 'kecamatan' => 'Dumbo Raya']);
        $this->ikm($kel, 'Usaha Ditemukan A', 'ditemukan');
        $this->ikm($kel, 'Usaha Ditemukan B', 'ditemukan', ['verified_industri_at' => now(), 'status_bpom' => 'ada']);
        $this->ikm($kel, 'Usaha Menunggu', 'menunggu');
        $this->ikm($kel, 'Usaha Tutup', 'tidak_ditemukan');

        $res = $this->actingAs($this->admin())->get(route('industri.verifikasi-ikm'));
        $res->assertOk()
            ->assertSee('Usaha Ditemukan A')
            ->assertSee('Usaha Ditemukan B')
            ->assertDontSee('Usaha Menunggu')
            ->assertDontSee('Usaha Tutup')
            ->assertSee('Lanjutan &amp; Legalitas', false)
            ->assertSee('id="badge-verifikasi-lanjutan"', false);

        $this->actingAs($this->admin())
            ->get(route('industri.verifikasi-ikm', ['lanjutan' => 'belum']))
            ->assertSee('Usaha Ditemukan A')
            ->assertDontSee('Usaha Ditemukan B');

        $this->actingAs($this->admin())
            ->get(route('industri.verifikasi-ikm', ['q' => 'Ditemukan B']))
            ->assertSee('Usaha Ditemukan B')
            ->assertDontSee('Usaha Ditemukan A');
    }

    public function test_simpan_verifikasi_lanjutan_stores_structured_data(): void
    {
        $kel = Kelurahan::create(['nama_kelurahan' => 'Botu', 'kecamatan' => 'Dumbo Raya']);
        $ikm = $this->ikm($kel, 'Roti Enak', 'ditemukan');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('industri.verifikasi-ikm.update', $ikm), [
                'status_bpom' => 'ada', 'nomor_bpom' => 'MD 123',
                'status_pirt' => 'proses', 'nomor_pirt' => '',
                'status_halal' => 'tidak_ada', 'nomor_halal' => '',
                'catatan_industri' => 'Siap dibina',
            ])
            ->assertSessionHas('success');

        $ikm->refresh();
        $this->assertSame('ada', $ikm->status_bpom);
        $this->assertSame('MD 123', $ikm->nomor_bpom);
        $this->assertSame('proses', $ikm->status_pirt);
        $this->assertNull($ikm->nomor_pirt);
        $this->assertSame('tidak_ada', $ikm->status_halal);
        $this->assertSame('Siap dibina', $ikm->catatan_industri);
        $this->assertNotNull($ikm->verified_industri_at);
        $this->assertSame($admin->id, (int) $ikm->verified_industri_by);
        // Hasil verifikasi lapangan kelurahan tidak berubah
        $this->assertSame('ditemukan', $ikm->status_verifikasi);

        // Status tidak valid ditolak, dan IKM non-ditemukan tidak bisa diverifikasi lanjutan
        $this->actingAs($admin)->patch(route('industri.verifikasi-ikm.update', $ikm), [
            'status_bpom' => 'xx', 'status_pirt' => 'ada', 'status_halal' => 'ada',
        ])->assertSessionHasErrors('status_bpom');

        $tutup = $this->ikm($kel, 'Tutup', 'tidak_ditemukan');
        $this->actingAs($admin)->patch(route('industri.verifikasi-ikm.update', $tutup), [
            'status_bpom' => 'ada', 'status_pirt' => 'ada', 'status_halal' => 'ada',
        ])->assertForbidden();

        // Petugas kelurahan tidak boleh mengakses
        $kelUser = User::create([
            'name' => 'Petugas', 'email' => 'k@test.id', 'password' => 'password',
            'role' => 'kelurahan', 'kelurahan_id' => $kel->id,
        ]);
        $this->actingAs($kelUser)->get(route('industri.verifikasi-ikm'))->assertForbidden();
    }

    public function test_data_ikm_page_is_master_only_with_detail_edit_delete(): void
    {
        $kel = Kelurahan::create(['nama_kelurahan' => 'Botu', 'kecamatan' => 'Dumbo Raya']);
        $ikm = $this->ikm($kel, 'Usaha Master', 'ditemukan');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('industri.data-ikm'))
            ->assertOk()
            ->assertDontSee('Detail / Edit Verifikasi')
            ->assertSee('openDetail(', false)
            ->assertSee('openEditMaster(', false)
            ->assertSee('Verifikasi Lanjutan &amp; Legalitas (Bidang Industri)', false);

        $this->actingAs($admin)->patch(route('industri.data-ikm.update', $ikm), [
            'nib' => '1234567890123', 'nama_usaha' => 'Usaha Baru', 'nama_pemilik' => 'Budi',
            'alamat' => 'Jl. Baru', 'kelurahan_id' => $kel->id, 'kode_kbli' => '10710',
            'jenis_usaha' => 'Industri Produk Roti dan Kue',
        ])->assertSessionHas('success');

        $ikm->refresh();
        $this->assertSame('Usaha Baru', $ikm->nama_usaha);
        $this->assertSame('1234567890123', $ikm->nib);
        $this->assertSame('ditemukan', $ikm->status_verifikasi);

        $this->actingAs($admin)->delete(route('industri.data-ikm.destroy', $ikm))->assertSessionHas('success');
        $this->assertDatabaseMissing('data_ikms', ['id' => $ikm->id]);
    }

    public function test_laporan_export_filters_and_new_columns(): void
    {
        $kelA = Kelurahan::create(['nama_kelurahan' => 'Botu', 'kecamatan' => 'Dumbo Raya']);
        $kelB = Kelurahan::create(['nama_kelurahan' => 'Pohe', 'kecamatan' => 'Kota Barat']);
        $this->ikm($kelA, 'Ditemukan Botu', 'ditemukan', [
            'status_bpom' => 'ada', 'nomor_bpom' => 'MD-9', 'status_halal' => 'proses',
            'catatan_industri' => 'catatan industri', 'nib' => 'NON-NIB-01-AAAA1111',
        ]);
        $this->ikm($kelB, 'Tutup Pohe', 'tidak_ditemukan');
        $this->ikm($kelB, 'Masih Menunggu', 'menunggu');

        $names = fn (LaporanIkmExport $e) => $e->collection()->pluck('nama_usaha')->all();

        $this->assertSame(['Ditemukan Botu'], $names(new LaporanIkmExport('ditemukan')));
        $this->assertSame(['Tutup Pohe'], $names(new LaporanIkmExport('tidak_ditemukan')));
        $this->assertEqualsCanonicalizing(['Ditemukan Botu', 'Tutup Pohe'], $names(new LaporanIkmExport('semua')));
        $this->assertSame(['Tutup Pohe'], $names(new LaporanIkmExport('semua', 'Kota Barat')));
        $this->assertSame(['Ditemukan Botu'], $names(new LaporanIkmExport('semua', null, $kelA->id)));

        $exp = new LaporanIkmExport('ditemukan');
        $row = $exp->map($exp->collection()->first());
        $this->assertSame('Tidak ada NIB', $row[1]);
        $this->assertContains('Status BPOM', $exp->headings());
        $this->assertContains('Catatan Bidang Industri', $exp->headings());
        $this->assertSame('Ada / Terdaftar', $row[12]);
        $this->assertSame('MD-9', $row[13]);
        $this->assertSame('Dalam Proses', $row[16]);
        $this->assertSame('catatan industri', $row[18]);

        $res = $this->actingAs($this->admin())
            ->get(route('industri.ekspor', ['status_verifikasi' => 'semua']));
        $res->assertOk();
        $this->assertStringContainsString('Laporan_IKM_Terverifikasi_', (string) $res->headers->get('content-disposition'));

        // Halaman laporan memakai modal detail bersama & tombol cetak surat tetap ada
        $this->actingAs($this->admin())->get(route('industri.laporan'))
            ->assertOk()
            ->assertSee('Verifikasi Lanjutan &amp; Legalitas (Bidang Industri)', false)
            ->assertSee(route('industri.laporan.cetak-surat'), false);
    }
}
