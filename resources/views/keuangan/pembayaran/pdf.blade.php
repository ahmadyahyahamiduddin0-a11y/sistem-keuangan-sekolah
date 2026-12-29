<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $kuitansi['kode_kuitansi'] }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 6mm 9mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7.5pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }

        .watermark {
            position: fixed;
            top: 38%;
            left: 15%;
            width: 70%;
            text-align: center;
            font-size: 38pt;
            font-weight: bold;
            letter-spacing: 6px;
            opacity: 0.14;
            transform: rotate(-18deg);
            z-index: -1;
        }

        .watermark-cancel {
            color: #dc2626;
            border: 4px solid #dc2626;
            padding: 6px 0;
        }

        .watermark-pending {
            color: #b45309;
            border: 4px solid #b45309;
            padding: 6px 0;
            font-size: 24pt;
        }

        /* Kop Sekolah */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #065f46;
            padding-bottom: 3px;
        }

        .kop-divider {
            border-top: 1px solid #065f46;
            margin-top: 1.5px;
            margin-bottom: 6px;
        }

        .kop-logo-cell {
            width: 50px;
            vertical-align: middle;
            text-align: left;
        }

        .kop-logo {
            max-width: 44px;
            max-height: 44px;
        }

        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
        }

        .school-name {
            font-size: 11.5pt;
            font-weight: bold;
            color: #064e3b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .school-sub {
            font-size: 6.8pt;
            color: #475569;
            margin: 1px 0 0 0;
        }

        .kop-spacer {
            width: 50px;
        }

        /* Title Strip */
        .title-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }

        .doc-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 0;
        }

        .receipt-badge {
            display: inline-block;
            background-color: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            padding: 2px 7px;
            font-size: 7.8pt;
            font-weight: bold;
            border-radius: 3px;
        }

        .receipt-badge-cancel {
            background-color: #fef2f2;
            border-color: #fca5a5;
            color: #991b1b;
        }

        /* Metadata Box */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }

        .meta-table td {
            padding: 2px 6px;
            font-size: 7.3pt;
            vertical-align: top;
        }

        .meta-label {
            color: #475569;
            width: 84px;
            white-space: nowrap;
        }

        .meta-sep {
            width: 8px;
            text-align: center;
            color: #64748b;
        }

        .meta-val {
            font-weight: bold;
            color: #0f172a;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }

        .items-table th {
            background-color: #065f46;
            color: #ffffff;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 3.5px 6px;
            border: 1px solid #065f46;
            text-align: left;
        }

        .items-table td {
            padding: 3px 6px;
            font-size: 7.3pt;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .total-row td {
            background-color: #ecfdf5 !important;
            border-top: 1.5px solid #065f46;
            border-bottom: 1.5px solid #065f46;
            font-weight: bold;
            color: #064e3b;
            font-size: 8.2pt;
            padding: 3.5px 6px;
        }

        /* Terbilang Box */
        .terbilang-box {
            border: 1px dashed #065f46;
            background-color: #f0fdf4;
            padding: 3.5px 8px;
            font-size: 7.2pt;
            margin-bottom: 6px;
            color: #064e3b;
        }

        .terbilang-label {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 6.7pt;
            letter-spacing: 0.4px;
        }

        .keterangan-text {
            font-size: 7pt;
            color: #475569;
            margin-top: 1px;
        }

        /* Signatures */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            page-break-inside: avoid;
        }

        .sig-table td {
            width: 33.33%;
            vertical-align: top;
            font-size: 7.2pt;
            text-align: center;
            padding: 0 6px;
        }

        .sig-role-header {
            height: 22px;
            vertical-align: bottom;
        }

        .sig-space {
            height: 28px;
        }

        .sig-name {
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #475569;
            display: inline-block;
            min-width: 120px;
            padding-bottom: 1px;
        }

        .sig-sub {
            font-size: 6.5pt;
            color: #64748b;
            margin-top: 1.5px;
        }

        .footer-note {
            margin-top: 6px;
            padding-top: 3px;
            border-top: 1px solid #e2e8f0;
            font-size: 6.2pt;
            color: #64748b;
            width: 100%;
        }

        .footer-note td {
            padding: 0;
        }

        .strike {
            text-decoration: line-through;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $siswa = $kuitansi['siswa'];
        $status = $kuitansi['status_pembatalan'];
        $kontakParts = array_filter([
            $profilSekolah['telepon_sekolah'] ? 'Telp: ' . $profilSekolah['telepon_sekolah'] : null,
            $profilSekolah['email_sekolah'] ? 'Email: ' . $profilSekolah['email_sekolah'] : null,
            $profilSekolah['website_sekolah'] ?: null,
        ]);
    @endphp

    @if ($status === 'dibatalkan')
        <div class="watermark watermark-cancel">DIBATALKAN</div>
    @elseif ($status === 'pengajuan_batal')
        <div class="watermark watermark-pending">PENGAJUAN BATAL</div>
    @endif

    {{-- Kop Sekolah --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo" class="kop-logo">
                @endif
            </td>
            <td class="kop-text-cell">
                <p class="school-name">{{ $profilSekolah['nama_sekolah'] }}</p>
                @if ($profilSekolah['npsn'])
                    <p class="school-sub">NPSN: {{ $profilSekolah['npsn'] }}</p>
                @endif
                @if ($profilSekolah['alamat_sekolah'])
                    <p class="school-sub">{{ $profilSekolah['alamat_sekolah'] }}</p>
                @endif
                @if (!empty($kontakParts))
                    <p class="school-sub">{{ implode(' | ', $kontakParts) }}</p>
                @endif
            </td>
            <td class="kop-spacer"></td>
        </tr>
    </table>
    <div class="kop-divider"></div>

    {{-- Judul & Nomor Kuitansi --}}
    <table class="title-table">
        <tr>
            <td>
                <p class="doc-title">Kuitansi Pembayaran Siswa</p>
            </td>
            <td class="text-right">
                <span class="receipt-badge {{ $status === 'dibatalkan' ? 'receipt-badge-cancel' : '' }}">
                    No: {{ $kuitansi['kode_kuitansi'] }}
                </span>
            </td>
        </tr>
    </table>

    {{-- Informasi Siswa & Transaksi --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Telah Terima Dari</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa?->nama_lengkap ?? '-' }}</td>
            <td class="meta-label">Tanggal Bayar</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $kuitansi['tanggal_bayar']->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIS</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa?->nis ?? '-' }}</td>
            <td class="meta-label">Metode Bayar</td>
            <td class="meta-sep">:</td>
            <td class="meta-val" style="text-transform: uppercase;">{{ $kuitansi['metode'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kelas / TA</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa?->kelas?->nama_kelas ?? '-' }} ({{ $siswa?->kelas?->tahunAjaran?->nama_tahun ?? '-' }})</td>
            <td class="meta-label">Status</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">
                @if ($status === 'dibatalkan')
                    <span style="color: #dc2626;">DIBATALKAN</span>
                @elseif ($status === 'pengajuan_batal')
                    <span style="color: #b45309;">PENGAJUAN BATAL</span>
                @else
                    <span style="color: #065f46;">SAH / DITERIMA</span>
                @endif
            </td>
        </tr>
    </table>

    {{-- Tabel Rincian Item Bayar --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th>Uraian Pembayaran / Pos</th>
                <th style="width: 120px;">Periode</th>
                <th class="text-center" style="width: 68px;">Status</th>
                <th class="text-right" style="width: 110px;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($kuitansi['items'] as $idx => $item)
                @php
                    $tagihan = $item->tagihanSiswa;
                    $pos = $tagihan?->posPembayaran;
                    $periode = $tagihan?->bulan
                        ? \App\Support\FormatHelper::namaBulan($tagihan->bulan) . ' ' . $tagihan->tahun
                        : 'Bebas (' . ($tagihan?->tahun ?? '-') . ')';
                    $statusTagihan = $tagihan?->status ? strtoupper($tagihan->status) : '-';
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $pos?->nama_pos ?? '-' }}</strong></td>
                    <td>{{ $periode }}</td>
                    <td class="text-center">{{ $statusTagihan }}</td>
                    <td class="text-right {{ $status === 'dibatalkan' ? 'strike' : '' }}">
                        {{ number_format((float) $item->nominal_bayar, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL BAYAR</td>
                <td class="text-right {{ $status === 'dibatalkan' ? 'strike' : '' }}">
                    Rp {{ number_format($kuitansi['total_nominal'], 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Terbilang & Keterangan --}}
    <div class="terbilang-box">
        <span class="terbilang-label">Terbilang:</span>
        <em><strong>{{ $terbilang }}</strong></em>
        @if ($kuitansi['keterangan'])
            <div class="keterangan-text"><strong>Keterangan:</strong> {{ $kuitansi['keterangan'] }}</div>
        @endif
    </div>

    {{-- Kolom Tanda Tangan --}}
    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role-header">Penyetor / Wali Siswa,</div>
                <div class="sig-space"></div>
                <div><span class="sig-name">{{ $siswa?->nama_wali ?: '........................' }}</span></div>
                <div class="sig-sub">Orang Tua / Wali</div>
            </td>
            <td>
                @if ($profilSekolah['nama_bendahara'])
                    <div class="sig-role-header">Mengetahui,</div>
                    <div class="sig-space"></div>
                    <div><span class="sig-name">{{ $profilSekolah['nama_bendahara'] }}</span></div>
                    <div class="sig-sub">
                        Bendahara{{ $profilSekolah['nip_bendahara'] ? ' · NIP. ' . $profilSekolah['nip_bendahara'] : '' }}
                    </div>
                @endif
            </td>
            <td>
                <div class="sig-role-header">{{ $kuitansi['tanggal_bayar']->translatedFormat('d F Y') }}<br>Petugas Kasir,</div>
                <div class="sig-space"></div>
                <div><span class="sig-name">{{ $kuitansi['petugas']?->name ?? '........................' }}</span></div>
                <div class="sig-sub">Penerima Pembayaran</div>
            </td>
        </tr>
    </table>

    {{-- Footer Note --}}
    <table class="footer-note">
        <tr>
            <td>Kuitansi ini merupakan bukti pembayaran yang sah. Simpan baik-baik sebagai arsip.</td>
            <td class="text-right">Dicetak: {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>
</body>
</html>
