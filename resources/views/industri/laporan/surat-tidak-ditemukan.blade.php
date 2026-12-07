<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Keterangan Hasil Verifikasi Lapangan IKM</title>
<style>
    @page { margin: 2cm 2cm 2cm 2.2cm; }
    body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; line-height: 1.4; }
    table { border-collapse: collapse; }
    .kop { width: 100%; border-bottom: 3px double #000; padding-bottom: 6px; margin-bottom: 14px; }
    .kop td { border: none; vertical-align: middle; }
    .center { text-align: center; }
    .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 13pt; margin: 6px 0 0; }
    .nomor { text-align: center; margin: 2px 0 14px; }
    p.isi { text-align: justify; text-indent: 1.2cm; margin: 0 0 10px; }
    .data { width: 100%; font-size: 10pt; margin: 8px 0 12px; }
    .data th, .data td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
    .data th { background: #e8e8e8; text-align: center; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    .ttd { width: 100%; margin-top: 18px; page-break-inside: avoid; }
    .ttd td { border: none; }
</style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width:15%;">
                <img src="{{ public_path('images/logo-gorontalo.png') }}" style="height:75px;" alt="Logo">
            </td>
            <td class="center" style="width:85%;">
                <div style="font-size:14pt; font-weight:bold;">PEMERINTAH KOTA GORONTALO</div>
                <div style="font-size:16pt; font-weight:bold;">DINAS PERDAGANGAN DAN PERINDUSTRIAN</div>
                <div style="font-size:10pt; font-style:italic;">Jl. Drs. Achmad Nadjamuddin, Telp. (0435) – 821861 Kode Pos 96128 Gorontalo</div>
            </td>
        </tr>
    </table>

    <div class="judul">SURAT KETERANGAN HASIL VERIFIKASI LAPANGAN IKM</div>
    <div class="nomor">Nomor : 530 / DISPERINDAG-IND / ....... / {{ date('Y') }}</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:5%;">No</th>
                <th style="width:15%;">NIB</th>
                <th style="width:20%;">Nama Usaha / Pemilik</th>
                <th style="width:20%;">Alamat &amp; Kelurahan</th>
                <th style="width:20%;">KBLI &amp; Jenis Usaha</th>
                <th style="width:20%;">Keterangan / Catatan Lapangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ikms as $i => $ikm)
                <tr>
                    <td style="text-align:center;">{{ $i + 1 }}</td>
                    <td>{{ $ikm->nib_display }}</td>
                    <td><b>{{ $ikm->nama_usaha ?: '-' }}</b><br>{{ $ikm->nama_pemilik ?: '-' }}</td>
                    <td>{{ $ikm->alamat ?: '-' }}<br>Kel. {{ $ikm->kelurahan?->nama_kelurahan ?? '-' }}@if($ikm->kelurahan?->kecamatan), Kec. {{ $ikm->kelurahan->kecamatan }}@endif</td>
                    <td>{{ $ikm->kode_kbli ?: '-' }}<br>{{ $ikm->jenis_usaha ?: '-' }}</td>
                    <td>{{ $ikm->catatan_petugas ?: 'Tidak ditemukan di lokasi terdaftar.' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td style="width:55%;"></td>
            <td class="center" style="width:45%;">
                Gorontalo, {{ $tanggalSurat }}<br>
                Kepala Bidang Perindustrian,
                <div style="height:70px;"></div>
                <div style="border-bottom:1px solid #000; display:inline-block; min-width:200px;">&nbsp;</div><br>
                NIP. ........................................
            </td>
        </tr>
    </table>
</body>
</html>
