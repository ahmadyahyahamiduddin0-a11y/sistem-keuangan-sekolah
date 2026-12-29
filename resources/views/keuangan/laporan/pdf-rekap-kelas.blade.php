<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pembayaran &amp; Tunggakan per Kelas</title>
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
        .text-amber { color: #b45309; }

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
            padding: 4.5px 6px;
            font-size: 7.4pt;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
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

        .sig-table { width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; }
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
        $t = $laporan['totals'];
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
        <p class="doc-title">Rekap Pembayaran &amp; Tunggakan per Kelas</p>
        <p class="doc-meta">
            Periode Pembayaran: {{ $tglDari }} s.d. {{ $tglSampai }}
            @if ($kelasTerpilih) &middot; Kelas: {{ $kelasTerpilih }} @endif
            &middot; Status Tagihan: {{ strtoupper($filters['status']) }}
            &middot; TA Aktif: {{ $profilSekolah['tahun_ajaran_aktif'] }}
        </p>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="sum-label">Total Tagihan</div>
                <div class="sum-val">{{ \App\Support\FormatHelper::rupiah($t['total_tagihan']) }}</div>
            </td>
            <td>
                <div class="sum-label">Total Terbayar (Kumulatif)</div>
                <div class="sum-val text-emerald">{{ \App\Support\FormatHelper::rupiah($t['total_terbayar']) }} ({{ number_format($t['persen_lunas'], 1, ',', '.') }}%)</div>
            </td>
            <td>
                <div class="sum-label">Pembayaran Periode</div>
                <div class="sum-val">{{ \App\Support\FormatHelper::rupiah($t['pembayaran_periode']) }}</div>
            </td>
            <td>
                <div class="sum-label">Total Tunggakan</div>
                <div class="sum-val text-amber">{{ \App\Support\FormatHelper::rupiah($t['total_tunggakan']) }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 26px;">No</th>
                <th>Kelas / Jurusan</th>
                <th class="text-center" style="width: 55px;">Siswa</th>
                <th class="text-center" style="width: 72px;">L / C / B</th>
                <th class="text-right" style="width: 105px;">Total Tagihan (Rp)</th>
                <th class="text-right" style="width: 105px;">Total Terbayar (Rp)</th>
                <th class="text-right" style="width: 105px;">Bayar Periode (Rp)</th>
                <th class="text-right" style="width: 105px;">Tunggakan (Rp)</th>
                <th class="text-right" style="width: 60px;">Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['rows'] as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $row['nama_kelas'] }}</strong><br><span style="color:#64748b;font-size:6.5pt;">{{ $row['jurusan'] }} &middot; TA {{ $row['tahun_ajaran'] }}</span></td>
                    <td class="text-center">{{ $row['jumlah_siswa'] }}</td>
                    <td class="text-center nowrap">{{ $row['tagihan_lunas'] }} / {{ $row['tagihan_cicil'] }} / {{ $row['tagihan_belum'] }}</td>
                    <td class="text-right nowrap">{{ number_format($row['total_tagihan'], 0, ',', '.') }}</td>
                    <td class="text-right text-emerald nowrap">{{ number_format($row['total_terbayar'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['pembayaran_periode'], 0, ',', '.') }}</td>
                    <td class="text-right text-amber nowrap"><strong>{{ number_format($row['total_tunggakan'], 0, ',', '.') }}</strong></td>
                    <td class="text-right nowrap">{{ number_format($row['persen_lunas'], 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center">Belum ada data kelas yang sesuai filter.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ $t['jumlah_siswa'] }}</td>
                <td class="text-center nowrap">{{ $t['tagihan_lunas'] }} / {{ $t['tagihan_cicil'] }} / {{ $t['tagihan_belum'] }}</td>
                <td class="text-right nowrap">{{ number_format($t['total_tagihan'], 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($t['total_terbayar'], 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($t['pembayaran_periode'], 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($t['total_tunggakan'], 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($t['persen_lunas'], 1, ',', '.') }}%</td>
            </tr>
        </tfoot>
    </table>

    <p style="font-size: 6.8pt; color: #64748b; margin: -6px 0 0 0;">Keterangan kolom L / C / B: L = Tagihan Lunas, C = Tagihan Cicil, B = Tagihan Belum Bayar.</p>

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
