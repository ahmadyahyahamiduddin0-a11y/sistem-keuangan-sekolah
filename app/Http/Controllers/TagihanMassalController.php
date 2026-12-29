<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Support\FormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagihanMassalController extends Controller
{
    public function index(Request $request): View
    {
        $kelasList = Kelas::with('tahunAjaran')
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama_kelas')
            ->get();
        $posList = PosPembayaran::orderBy('tipe')->orderBy('nama_pos')->get();

        $search = trim((string) $request->query('q', ''));
        $kelasId = $request->query('kelas_id');
        $posId = $request->query('pos_pembayaran_id');
        $bulan = $request->query('bulan');
        $tahun = $request->query('tahun');
        $status = $request->query('status');

        $tagihan = TagihanSiswa::with(['siswa.kelas', 'posPembayaran'])
            ->when($search !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s
                ->where('nama_lengkap', 'like', "%{$search}%")
                ->orWhere('nis', 'like', "%{$search}%")))
            ->when($kelasId, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $kelasId)))
            ->when($posId, fn ($q) => $q->where('pos_pembayaran_id', $posId))
            ->when($bulan !== null && $bulan !== '', fn ($q) => $q->where('bulan', (int) $bulan))
            ->when($tahun !== null && $tahun !== '', fn ($q) => $q->where('tahun', (int) $tahun))
            ->when(in_array($status, ['belum', 'cicil', 'lunas'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total_tagihan' => (float) TagihanSiswa::sum('nominal_tagihan'),
            'total_terbayar' => (float) TagihanSiswa::sum('total_terbayar'),
            'jumlah_belum' => TagihanSiswa::where('status', 'belum')->count(),
            'jumlah_lunas' => TagihanSiswa::where('status', 'lunas')->count(),
        ];

        return view('keuangan.tagihan.index', compact(
            'tagihan',
            'kelasList',
            'posList',
            'search',
            'kelasId',
            'posId',
            'bulan',
            'tahun',
            'status',
            'summary',
        ));
    }

    public function create(): View
    {
        $tahunAjaranList = TahunAjaran::orderByDesc('is_active')->orderByDesc('nama_tahun')->get();
        $tahunAktif = $tahunAjaranList->firstWhere('is_active', true);

        $kelasList = Kelas::with('tahunAjaran')
            ->withCount(['siswa' => fn ($q) => $q->where('status', 'aktif')])
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama_kelas')
            ->get();

        // Deteksi prefix angkatan unik dari nama kelas (mis: X, XI, XII atau 7, 8, 9)
        $angkatanList = $kelasList
            ->map(function (Kelas $kelas) {
                $parts = preg_split('/\s+/', trim($kelas->nama_kelas));
                return $parts[0] ?? '';
            })
            ->filter()
            ->unique()
            ->values();

        $posList = PosPembayaran::orderBy('tipe')->orderBy('nama_pos')->get();

        $defaultTahunAwal = $tahunAktif && preg_match('/^(\d{4})/', $tahunAktif->nama_tahun, $m)
            ? (int) $m[1]
            : (int) date('Y');

        return view('keuangan.tagihan-massal.create', compact(
            'tahunAjaranList',
            'tahunAktif',
            'kelasList',
            'angkatanList',
            'posList',
            'defaultTahunAwal',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pos_pembayaran_id' => ['required', 'exists:pos_pembayaran,id'],
            'target_type' => ['required', Rule::in(['kelas', 'angkatan', 'semua'])],
            'kelas_id' => ['required_if:target_type,kelas', 'nullable', 'exists:kelas,id'],
            'angkatan' => ['required_if:target_type,angkatan', 'nullable', 'string', 'max:20'],
            'tahun_ajaran_id' => ['nullable', 'exists:tahun_ajaran,id'],
            'nominal_tagihan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'mode_bulan' => ['nullable', Rule::in(['tahun_ajaran_12', 'kalender_12', 'pilih_bulan'])],
            'tahun_awal' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan_terpilih' => ['nullable', 'array'],
            'bulan_terpilih.*' => ['integer', 'min:1', 'max:12'],
        ], [
            'pos_pembayaran_id.required' => 'Pos pembayaran wajib dipilih.',
            'target_type.required' => 'Target siswa wajib dipilih.',
            'kelas_id.required_if' => 'Pilih kelas target terlebih dahulu.',
            'angkatan.required_if' => 'Pilih angkatan target terlebih dahulu.',
            'nominal_tagihan.required' => 'Nominal tagihan wajib diisi.',
            'nominal_tagihan.numeric' => 'Nominal tagihan harus berupa angka.',
            'tahun_awal.required' => 'Tahun wajib diisi.',
        ]);

        $pos = PosPembayaran::findOrFail($validated['pos_pembayaran_id']);

        $siswaQuery = Siswa::aktif();

        if ($validated['target_type'] === 'kelas') {
            $siswaQuery->where('kelas_id', $validated['kelas_id']);
        } elseif ($validated['target_type'] === 'angkatan') {
            $angkatan = trim((string) $validated['angkatan']);
            $siswaQuery->whereHas('kelas', function ($q) use ($angkatan, $validated) {
                $q->where(function ($sub) use ($angkatan) {
                    $sub->where('nama_kelas', $angkatan)
                        ->orWhere('nama_kelas', 'like', "{$angkatan} %");
                });
                if (! empty($validated['tahun_ajaran_id'])) {
                    $q->where('tahun_ajaran_id', $validated['tahun_ajaran_id']);
                }
            });
        } elseif (! empty($validated['tahun_ajaran_id'])) {
            $siswaQuery->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $validated['tahun_ajaran_id']));
        }

        $siswaIds = $siswaQuery->pluck('id');

        if ($siswaIds->isEmpty()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('warning', 'Tidak ditemukan siswa berstatus aktif pada target yang dipilih.');
        }

        $tahunAwal = (int) $validated['tahun_awal'];
        $periodeList = [];

        if ($pos->tipe === 'bulanan') {
            $modeBulan = $validated['mode_bulan'] ?? 'tahun_ajaran_12';

            if ($modeBulan === 'tahun_ajaran_12') {
                // Juli..Desember pada tahunAwal, Januari..Juni pada tahunAwal + 1
                foreach (FormatHelper::URUTAN_TAHUN_AJARAN as $bulan) {
                    $periodeList[] = [
                        'bulan' => $bulan,
                        'tahun' => $bulan >= 7 ? $tahunAwal : $tahunAwal + 1,
                    ];
                }
            } elseif ($modeBulan === 'kalender_12') {
                for ($bulan = 1; $bulan <= 12; $bulan++) {
                    $periodeList[] = [
                        'bulan' => $bulan,
                        'tahun' => $tahunAwal,
                    ];
                }
            } else {
                $selectedMonths = collect($validated['bulan_terpilih'] ?? [])->unique()->sort()->values();
                if ($selectedMonths->isEmpty()) {
                    return redirect()
                        ->back()
                        ->withInput()
                        ->withErrors(['bulan_terpilih' => 'Pilih minimal satu bulan untuk mode pilih bulan.']);
                }
                foreach ($selectedMonths as $bulan) {
                    $periodeList[] = [
                        'bulan' => (int) $bulan,
                        'tahun' => $tahunAwal,
                    ];
                }
            }
        } else {
            $periodeList[] = [
                'bulan' => null,
                'tahun' => $tahunAwal,
            ];
        }

        $created = 0;
        $skipped = 0;
        $now = now();

        DB::transaction(function () use ($siswaIds, $pos, $periodeList, $validated, $now, &$created, &$skipped) {
            foreach ($siswaIds as $siswaId) {
                $batch = [];
                foreach ($periodeList as $periode) {
                    $exists = TagihanSiswa::where('siswa_id', $siswaId)
                        ->where('pos_pembayaran_id', $pos->id)
                        ->where('tahun', $periode['tahun'])
                        ->when(
                            $periode['bulan'] === null,
                            fn ($q) => $q->whereNull('bulan'),
                            fn ($q) => $q->where('bulan', $periode['bulan'])
                        )
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $batch[] = [
                        'siswa_id' => $siswaId,
                        'pos_pembayaran_id' => $pos->id,
                        'bulan' => $periode['bulan'],
                        'tahun' => $periode['tahun'],
                        'nominal_tagihan' => $validated['nominal_tagihan'],
                        'total_terbayar' => 0,
                        'status' => 'belum',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! empty($batch)) {
                    TagihanSiswa::insert($batch);
                    $created += count($batch);
                }
            }
        });

        $jumlahSiswa = $siswaIds->count();
        $message = "Generate selesai untuk {$jumlahSiswa} siswa: {$created} tagihan baru dibuat";
        if ($skipped > 0) {
            $message .= ", {$skipped} dilewati (sudah ada).";
        } else {
            $message .= '.';
        }

        return redirect()
            ->route('tagihan.index', ['pos_pembayaran_id' => $pos->id])
            ->with($created > 0 ? 'success' : 'info', $message);
    }
}
