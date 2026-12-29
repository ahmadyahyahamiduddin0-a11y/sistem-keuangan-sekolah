<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Arus Kas {{ ucfirst($laporan['mode']) }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 12mm 14mm 14mm 14mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 2.2px solid #065f46; padding-bottom: 4px; }
        .kop-divider { border-top: 1px solid #065f46; margin-top: 1.5px; margin-bottom: 10px; }
        .kop-logo-cell { width: 64px; vertical-align: middle; text-align: left; }
        .kop-logo { max-width: 56px; max-height: 56px; }
        .kop-text-cell { vertical-align: middle; text-align: center; }
        .kop-spacer { width: 64px; }
        .school-name { font-size: 14pt; font-weight: bold; color: #064e3b; text-transform: uppercase; margin: 0; }
        .school-sub { font-size: 7.5pt; color: #475569; margin: 1.5px 0 0 0; }

        .doc-header { text-align: center; margin-bottom: 10px; }
        .doc-title { font-size: 11.5pt; font-weight: bold; color: #0f172a; text-transform: uppercase; margin: 0; }
        .doc-meta { font-size: 8pt; color: #475569; margin: 2px 0 0 0; }

        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary-table td {
            width: 25%;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
        }
        .sum-label { font-size: 6.8pt; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .sum-val { font-size: 9.5pt; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .text-emerald { color: #065f46; }
        .text-red { color: #b91c1c; }

        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .data-table th {
            background: #065f46;
            color: #ffffff;
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #065f46;
            text-align: left;
        }
        .data-table td {
            padding: 4px 6px;
            font-size: 7.3pt;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .data-table tbody tr:nth-child(even) { background: #f8fafc; }
        .data-table tfoot td {
            background: #ecfdf5;
            border-top: 1.5px solid #065f46;
            border-bottom: 1.5px solid #065f46;
            font-weight: bold;
            color: #064e3b;
            padding: 5px 6px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .nowrap { white-space: nowrap; }

        .sig-table { width: 100%; border-collapse: collapse; margin-top: 16px; page-break-inside: avoid; }
        .sig-table td { width: 50%; text-align: center; vertical-align: top; font-size: 8pt; padding: 0 20px; }
        .sig-space { height: 50px; }
        .sig-name { font-weight: bold; text-decoration: underline; color: #0f172a; }
        .sig-nip { font-size: 7.2pt; color: #475569; margin-top: 2px; }
        .footer-note { font-size: 6.8pt; color: #64748b; margin-top: 10px; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
    @php
        $kontakParts = array_filter([
            $profilSekolah['telepon_sekolah'] ? 'Telp: ' . $profilSekolah['telepon_sekolah'] : null,
            $profilSekolah['email_sekolah'] ? 'Email: ' . $profilSekolah['email_sekolah'] : null,
            $profilSekolah['website_sekolah'] ?: null,
        ]);
        $tglDari = \Carbon\Carbon::parse($filters['tanggal_dari'])->translatedFormat('d F Y');
        $tglSampai = \Carbon\Carbon::parse($filters['tanggal_sampai'])->translatedFormat('d F Y');
    @endphp

    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if ($profilSekolah['logo_data_uri'])
                    <img src="{{ $profilSekolah['logo_data_uri'] }}" alt="Logo" class="kop-logo">
                @endif
            </td>
            <td class="kop-text-cell">
                <p class="school-name">{{ $profilSekolah['nama_sekolah'] }}</p>
                @if ($profilSekolah['npsn'])<p class="school-sub">NPSN: {{ $profilSekolah['npsn'] }}</p>@endif
                @if ($profilSekolah['alamat_sekolah'])<p class="school-sub">{{ $profilSekolah['alamat_sekolah'] }}</p>@endif
                @if (!empty($kontakParts))<p class="school-sub">{{ implode(' | ', $kontakParts) }}</p>@endif
            </td>
            <td class="kop-spacer"></td>
        </tr>
    </table>
    <div class="kop-divider"></div>

    <div class="doc-header">
        <p class="doc-title">Laporan Arus Kas {{ $laporan['mode'] === 'bulanan' ? 'Bulanan' : 'Harian' }}</p>
        <p class="doc-meta">
            Periode: {{ $tglDari }} s.d. {{ $tglSampai }}
            &middot; Tahun Ajaran Aktif: {{ $profilSekolah['tahun_ajaran_aktif'] }}
            @if ($kelasTerpilih) &middot; Kelas: {{ $kelasTerpilih }} @endif
            &middot; Status: {{ strtoupper(str_replace('_', ' ', $filters['status'])) }}
        </p>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="sum-label">Saldo Awal</div>
                <div class="sum-val">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_awal']) }}</div>
            </td>
            <td>
                <div class="sum-label">Total Pemasukan</div>
                <div class="sum-val text-emerald">{{ \App\Support\FormatHelper::rupiah($laporan['total_masuk']) }}</div>
            </td>
            <td>
                <div class="sum-label">Total Pengeluaran</div>
                <div class="sum-val text-red">{{ \App\Support\FormatHelper::rupiah($laporan['total_keluar']) }}</div>
            </td>
            <td>
                <div class="sum-label">Saldo Akhir Periode</div>
                <div class="sum-val text-emerald">{{ \App\Support\FormatHelper::rupiah($laporan['saldo_akhir']) }}</div>
            </td>
        </tr>
    </table>

    @if ($laporan['mode'] === 'bulanan')
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
                    <th>Bulan</th>
                    <th class="text-center" style="width: 90px;">Jumlah Transaksi</th>
                    <th class="text-right" style="width: 130px;">Total Masuk (Rp)</th>
                    <th class="text-right" style="width: 130px;">Total Keluar (Rp)</th>
                    <th class="text-right" style="width: 130px;">Selisih Bersih (Rp)</th>
                    <th class="text-right" style="width: 130px;">Saldo Akhir (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($laporan['rekap_bulanan'] as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $row['bulan_label'] }}</strong></td>
                        <td class="text-center">{{ $row['jumlah_transaksi'] }}</td>
                        <td class="text-right text-emerald">{{ number_format($row['masuk'], 0, ',', '.') }}</td>
                        <td class="text-right text-red">{{ number_format($row['keluar'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['selisih'], 0, ',', '.') }}</td>
                        <td class="text-right"><strong>{{ number_format($row['saldo_akhir'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Tidak ada data transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL PERIODE</td>
                    <td class="text-center">{{ $laporan['transactions']->count() }}</td>
                    <td class="text-right">{{ number_format($laporan['total_masuk'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($laporan['total_keluar'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($laporan['selisih'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($laporan['saldo_akhir'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 26px;">No</th>
                    <th style="width: 68px;">Tanggal</th>
                    <th style="width: 105px;">Kode</th>
                    <th style="width: 120px;">Sumber / Kategori</th>
                    <th>Uraian</th>
                    <th class="text-center" style="width: 68px;">Status</th>
                    <th class="text-right" style="width: 88px;">Masuk (Rp)</th>
                    <th class="text-right" style="width: 88px;">Keluar (Rp)</th>
                    <th class="text-right" style="width: 96px;">Saldo (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="8"><strong>Saldo Awal sebelum {{ \Carbon\Carbon::parse($filters['tanggal_dari'])->format('d/m/Y') }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($laporan['saldo_awal'], 0, ',', '.') }}</strong></td>
                </tr>
                @forelse ($laporan['transactions'] as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="nowrap">{{ $row['tanggal']->format('d/m/Y') }}</td>
                        <td class="nowrap">{{ $row['kode'] }}</td>
                        <td><strong>{{ $row['sumber'] }}</strong><br><span style="color:#64748b;font-size:6.5pt;">{{ $row['kategori'] }}</span></td>
                        <td>{{ $row['uraian'] }}</td>
                        <td class="text-center" style="text-transform: uppercase; font-size: 6.5pt;">{{ str_replace('_', ' ', $row['status']) }}</td>
                        <td class="text-right text-emerald nowrap">{{ $row['masuk'] > 0 ? number_format($row['masuk'], 0, ',', '.') : '-' }}</td>
                        <td class="text-right text-red nowrap">{{ $row['keluar'] > 0 ? number_format($row['keluar'], 0, ',', '.') : '-' }}</td>
                        <td class="text-right nowrap"><strong>{{ number_format($row['saldo_berjalan'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center">Tidak ada data transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">TOTAL &amp; SALDO AKHIR PERIODE</td>
                    <td class="text-right nowrap">{{ number_format($laporan['total_masuk'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($laporan['total_keluar'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($laporan['saldo_akhir'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <table class="sig-table">
        <tr>
            <td>
                Mengetahui,<br>Kepala Sekolah
                <div class="sig-space"></div>
                <div class="sig-name">{{ $profilSekolah['nama_kepala_sekolah'] ?: '........................................' }}</div>
                <div class="sig-nip">{{ $profilSekolah['nip_kepala_sekolah'] ? 'NIP. ' . $profilSekolah['nip_kepala_sekolah'] : '' }}</div>
            </td>
            <td>
                {{ now()->translatedFormat('d F Y') }}<br>Bendahara Sekolah
                <div class="sig-space"></div>
                <div class="sig-name">{{ $profilSekolah['nama_bendahara'] ?: '........................................' }}</div>
                <div class="sig-nip">{{ $profilSekolah['nip_bendahara'] ? 'NIP. ' . $profilSekolah['nip_bendahara'] : '' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dicetak dari {{ $profilSekolah['nama_sekolah'] }} &middot; Sistem Keuangan Sekolah pada {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
